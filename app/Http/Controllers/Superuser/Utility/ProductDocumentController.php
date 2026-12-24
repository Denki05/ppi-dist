<?php

namespace App\Http\Controllers\Superuser\Utility;

use App\Entities\Master\ProductDocument;
use App\Http\Controllers\Controller;
use App\Services\DesignDrive\DesignDriveClient;
use App\Services\DesignDrive\DesignDriveException;
use App\Services\DesignDrive\ProductDocumentService;
use App\Services\MenuAccessService;
use Auth;
use Illuminate\Http\Request;

class ProductDocumentController extends Controller
{
    protected $route = 'superuser.utility.product_document';

    protected $service;

    public function __construct(ProductDocumentService $service)
    {
        $this->service = $service;
    }

    protected function menuAllows($ability)
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        if ((int) ($user->is_superuser ?? 0) === 1) {
            return true;
        }

        return MenuAccessService::allows($user, $this->route, $ability);
    }

    protected function canView()
    {
        return $this->menuAllows('read');
    }

    protected function canUpload()
    {
        return $this->canView()
            && ($this->menuAllows('create') || $this->menuAllows('update'));
    }

    protected function deny()
    {
        return response()->json([
            'success' => false,
            'message' => 'Anda tidak punya akses untuk aksi ini.',
        ], 403);
    }

    protected function statusPayload($slots)
    {
        $driveError = $this->service->driveError();

        return [
            'slots' => $slots,
            'drive_error' => (bool) $driveError,
            'warning' => $driveError
                ? 'Design Drive tidak dapat dihubungi. Dokumen yang sudah tercatat tetap ditampilkan.'
                : null,
        ];
    }

    /**
     * Halaman menu Utilitas > Dokumen PL / PD.
     */
    public function index()
    {
        if (!$this->canView()) {
            return redirect()->route('superuser.index')
                ->with('error', 'Anda tidak punya akses untuk membuka menu terkait');
        }

        return view('superuser.utility.product_document.index');
    }

    /**
     * Status JSON seluruh slot untuk halaman dokumen.
     */
    public function status()
    {
        if (!$this->canView()) {
            return $this->deny();
        }

        $slots = $this->service->status();

        return response()->json(array_merge([
            'success' => true,
            'enabled' => (bool) config('design_drive.enabled'),
            'can_upload' => $this->canUpload(),
            'max_size_kb' => (int) config('design_drive.max_size_kb', 20480),
            'allowed_mimes' => config('design_drive.allowed_mimes', ['pdf']),
        ], $this->statusPayload($slots)));
    }

    public function upload(Request $request)
    {
        if (!$this->canUpload()) {
            return $this->deny();
        }

        if (!config('design_drive.enabled')) {
            return response()->json([
                'success' => false,
                'message' => 'Unggah dokumen belum diaktifkan. Hubungi IT.',
            ], 503);
        }

        $mimes = implode(',', config('design_drive.allowed_mimes', ['pdf']));
        $maxKb = (int) config('design_drive.max_size_kb', 20480);

        $request->validate([
            'slot_key' => 'required|string',
            'file' => 'required|file|mimes:' . $mimes . '|max:' . $maxKb,
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $document = $this->service->upload(
                $request->input('slot_key'),
                $request->file('file'),
                Auth::user(),
                $request->input('notes')
            );
        } catch (DesignDriveException $e) {
            $ref = strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 6));

            \Log::error('ProductDocument upload failed [ref ' . $ref . ']', [
                'ref' => $ref,
                'slot' => $request->input('slot_key'),
                'user_id' => Auth::id(),
                'code' => $e->errorCode(),
                'message' => $e->getMessage(),
                'http_status' => $e->httpStatus(),
            ]);

            $message = $this->friendlyUploadMessage($e);

            if ($e->errorCode() !== 'DB_SAVE_FAILED') {
                $message .= ' (Ref: ' . $ref . ')';
            }

            return response()->json([
                'success' => false,
                'code' => $e->errorCode(),
                'message' => $message,
                'ref' => $ref,
            ], $e->httpStatus());
        }

        $slots = $this->service->status();

        return response()->json(array_merge([
            'success' => true,
            'message' => 'Dokumen berhasil diunggah.',
            'document' => $this->service->present($document),
        ], $this->statusPayload($slots)));
    }

    protected function friendlyUploadMessage(DesignDriveException $e)
    {
        switch ($e->errorCode()) {
            case 'SLOT_NOT_FOUND':
                return 'Jenis dokumen tidak dikenali.';

            case 'CONNECTION_FAILED':
            case 'DRIVE_TIMEOUT':
            case 'DRIVE_UNAVAILABLE':
                return 'Design Drive tidak merespons. Coba lagi atau hubungi IT.';

            case 'FOLDER_NOT_FOUND':
                return 'Folder tujuan tidak ditemukan di Design Drive.';

            case 'SSO_KEY_MISSING':
            case 'INVALID_MODULE':
            case 'INVALID_SIGNATURE':
                return 'Integrasi Design Drive belum siap. Hubungi IT.';

            case 'DB_SAVE_FAILED':
                return $e->getMessage();

            default:
                return $e->getMessage();
        }
    }

    public function history($slotKey)
    {
        if (!$this->canView()) {
            return $this->deny();
        }

        if (!$this->service->slot($slotKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Jenis dokumen tidak dikenali.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->service->history($slotKey),
        ]);
    }

    public function download(Request $request, $id)
    {
        if (!$this->canView()) {
            return $this->deny();
        }

        $document = ProductDocument::find($id);

        if (!$document) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen tidak ditemukan.',
            ], 404);
        }

        $path = $document->drive_file_id
            ? $document->drive_file_id
            : $document->folder_path . '/' . $document->filename;

        try {
            $file = app(DesignDriveClient::class)->fetch($path);
        } catch (DesignDriveException $e) {
            return response()->json([
                'success' => false,
                'code' => $e->errorCode(),
                'message' => $e->getMessage(),
            ], $e->httpStatus());
        }

        return $this->fileResponse($request, $file, $document->filename);
    }

    /**
     * Lihat/unduh salah satu file lama di folder Drive slot (versi sebelumnya).
     * Hanya folder yang terdaftar di registry yang boleh diakses.
     */
    public function downloadFile(Request $request, $slotKey)
    {
        if (!$this->canView()) {
            return $this->deny();
        }

        $slot = $this->service->slot($slotKey);

        if (!$slot) {
            return response()->json([
                'success' => false,
                'message' => 'Jenis dokumen tidak dikenali.',
            ], 404);
        }

        $name = (string) $request->query('name', '');

        if ($name === ''
            || $name !== basename($name)
            || strpos($name, '\\') !== false
            || strpos($name, '..') !== false
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Nama file tidak valid.',
            ], 422);
        }

        try {
            $file = app(DesignDriveClient::class)
                ->fetch($slot['folder'] . '/' . $name);
        } catch (DesignDriveException $e) {
            return response()->json([
                'success' => false,
                'code' => $e->errorCode(),
                'message' => $e->getMessage(),
            ], $e->httpStatus());
        }

        return $this->fileResponse($request, $file, $name);
    }

    protected function fileResponse(Request $request, array $file, $filename)
    {
        $filename = (string) $filename;
        $fallback = str_replace(['"', '\\', "\r", "\n"], '', $filename);
        $fallback = preg_replace('/[^\x20-\x7E]/', '_', $fallback);

        if (trim($fallback) === '') {
            $fallback = 'dokumen.pdf';
        }

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response()->stream(function () use ($file) {
            echo $file['body'];
        }, 200, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => $disposition . '; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($filename),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
