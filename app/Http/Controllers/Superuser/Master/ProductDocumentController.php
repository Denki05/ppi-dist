<?php

namespace App\Http\Controllers\Superuser\Master;

use App\Entities\Master\ProductDocument;
use App\Entities\Setting\UserMenu;
use App\Http\Controllers\Controller;
use App\Services\DesignDrive\DesignDriveException;
use App\Services\DesignDrive\ProductDocumentService;
use App\Services\MenuAccessService;
use Auth;
use Illuminate\Http\Request;

class ProductDocumentController extends Controller
{
    protected $route = 'superuser.master.product';

    protected $service;

    protected $access = null;

    protected $uploadProfiles = ['Admin Sales', 'Finance Staff', 'Admin', 'Developer'];

    protected $viewProfiles = ['Admin Sales', 'Finance Staff', 'Admin', 'Developer', 'Management'];

    public function __construct(ProductDocumentService $service)
    {
        $this->service = $service;

        $this->middleware(function ($request, $next) {
            $user = Auth::user();

            $this->access = UserMenu::where('user_id', $user->id)
                ->whereHas('menu', function ($query) {
                    $query->where('route_name', $this->route);
                })
                ->first();

            return $next($request);
        });
    }

    protected function profile()
    {
        return MenuAccessService::profileKeyForUser(Auth::user());
    }

    protected function allowed(array $profiles)
    {
        return in_array($this->profile(), $profiles, true);
    }

    protected function deny()
    {
        return response()->json([
            'success' => false,
            'message' => 'Anda tidak punya akses untuk aksi ini.',
        ], 403);
    }

    public function index()
    {
        if (!$this->allowed($this->viewProfiles)) {
            return $this->deny();
        }

        return response()->json([
            'success' => true,
            'enabled' => (bool) config('design_drive.enabled'),
            'can_upload' => $this->allowed($this->uploadProfiles),
            'max_size_kb' => (int) config('design_drive.max_size_kb', 20480),
            'allowed_mimes' => config('design_drive.allowed_mimes', ['pdf']),
            'slots' => $this->service->status(),
        ]);
    }

    public function upload(Request $request)
    {
        if (!$this->allowed($this->uploadProfiles)) {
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
            return response()->json([
                'success' => false,
                'code' => $e->errorCode(),
                'message' => $e->getMessage(),
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Dokumen berhasil diunggah.',
            'document' => $this->service->present($document),
            'slots' => $this->service->status(),
        ]);
    }

    public function history($slotKey)
    {
        if (!$this->allowed($this->viewProfiles)) {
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
        if (!$this->allowed($this->viewProfiles)) {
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
            $file = app(\App\Services\DesignDrive\DesignDriveClient::class)->fetch($path);
        } catch (DesignDriveException $e) {
            return response()->json([
                'success' => false,
                'code' => $e->errorCode(),
                'message' => $e->getMessage(),
            ], 502);
        }

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response()->stream(function () use ($file) {
            echo $file['body'];
        }, 200, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => $disposition . '; filename="' . $document->filename . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Lihat/unduh salah satu file lama di folder Drive slot (versi sebelumnya).
     * Hanya folder yang terdaftar di registry yang boleh diakses.
     */
    public function downloadFile(Request $request, $slotKey)
    {
        if (!$this->allowed($this->viewProfiles)) {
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
            $file = app(\App\Services\DesignDrive\DesignDriveClient::class)
                ->fetch($slot['folder'] . '/' . $name);
        } catch (DesignDriveException $e) {
            return response()->json([
                'success' => false,
                'code' => $e->errorCode(),
                'message' => $e->getMessage(),
            ], 502);
        }

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';
        $safe = str_replace(['"', "\r", "\n"], '', $name);

        return response()->stream(function () use ($file) {
            echo $file['body'];
        }, 200, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => $disposition . '; filename="' . $safe . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
