<?php

namespace App\Services\DesignDrive;

use App\Entities\Master\ProductDocument;
use App\Helper\LogActivity;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductDocumentService
{
    const SYNC_NOTE = 'Terdeteksi otomatis dari Design Drive';

    protected $client;

    protected $driveError = false;

    protected $driveErrorCodes = [];

    public function __construct(DesignDriveClient $client)
    {
        $this->client = $client;
    }

    public function driveError()
    {
        return $this->driveError;
    }

    public function driveErrorCodes()
    {
        return $this->driveErrorCodes;
    }

    /**
     * Slot yang sudah punya folder terkonfirmasi.
     */
    public function slots()
    {
        $slots = [];

        foreach (config('design_drive.slots', []) as $key => $slot) {
            if (empty($slot['folder'])) {
                continue;
            }

            $slots[$key] = $slot;
        }

        return $slots;
    }

    public function slot($key)
    {
        $slots = $this->slots();

        return isset($slots[$key]) ? $slots[$key] : null;
    }

    public function status()
    {
        $result = [];
        $slots = $this->slots();

        $this->driveError = false;
        $this->driveErrorCodes = [];

        $folders = [];

        foreach ($slots as $slot) {
            if (!in_array($slot['folder'], $folders, true)) {
                $folders[] = $slot['folder'];
            }
        }

        $listing = ['files' => [], 'errors' => []];

        if (count($folders) > 0) {
            try {
                $response = $this->client->listFilesMany($folders);

                if (is_array($response)) {
                    $listing = [
                        'files' => isset($response['files']) && is_array($response['files']) ? $response['files'] : [],
                        'errors' => isset($response['errors']) && is_array($response['errors']) ? $response['errors'] : [],
                    ];
                }
            } catch (\Exception $e) {
                \Log::warning('ProductDocument Drive list failed: ' . $e->getMessage(), [
                    'folders' => $folders,
                ]);

                $listing = [
                    'files' => [],
                    'errors' => array_fill_keys($folders, 'DRIVE_UNAVAILABLE'),
                ];
            }
        }

        $loggedErrors = [];

        foreach ($slots as $key => $slot) {
            $folder = $slot['folder'];
            $error = isset($listing['errors'][$folder]) ? $listing['errors'][$folder] : null;

            if ($error !== null) {
                $this->driveError = true;
                $this->driveErrorCodes[$folder] = $error;

                if (!isset($loggedErrors[$folder])) {
                    $loggedErrors[$folder] = true;
                    \Log::warning('ProductDocument Drive list failed for folder', [
                        'folder' => $folder,
                        'code' => $error,
                    ]);
                }
            }

            $slotFiles = [];

            if ($error === null) {
                $folderFiles = isset($listing['files'][$folder]) && is_array($listing['files'][$folder])
                    ? $listing['files'][$folder]
                    : [];

                $slotFiles = $this->filterSlotFiles($slot, $folderFiles);
                $this->syncActiveFromDrive($key, $slot, $slotFiles);
            }

            $active = ProductDocument::slot($key)->active()->orderByDesc('version')->first();

            $result[] = [
                'slot_key' => $key,
                'label' => $slot['label'],
                'brand' => $slot['brand'],
                'doc_type' => $slot['doc_type'],
                'folder' => $folder,
                'has_file' => $active !== null,
                'document' => $active ? $this->present($active) : null,
                'versions' => ProductDocument::slot($key)->count(),
                'drive_error' => $error !== null,
                'drive_files' => $error === null ? $this->driveFiles($key, $slotFiles) : [],
            ];
        }

        return $result;
    }

    /**
     * Ambil file di folder yang sesuai jenis dokumen slot (PL atau PD).
     * PL dan PD berbagi folder yang sama sehingga harus dipisah berdasarkan nama file.
     */
    protected function filterSlotFiles($slot, $files)
    {
        if (!is_array($files) || count($files) === 0) {
            return [];
        }

        $docType = isset($slot['doc_type']) ? $slot['doc_type'] : '';
        $matched = [];

        foreach ($files as $file) {
            if (!isset($file['name'])) {
                continue;
            }

            if ($this->matchesDocType($file['name'], $docType)) {
                $matched[] = $file;
            }
        }

        return $this->sortLatest($matched);
    }

    protected function matchesDocType($name, $docType)
    {
        $name = strtolower($name);

        if ($docType === 'product_list') {
            return strpos($name, 'product_list') !== false
                || strpos($name, 'product-list') !== false
                || strpos($name, 'productlist') !== false
                || preg_match('/(^|[^a-z])pd([^a-z]|$)/', $name) === 1;
        }

        if ($docType === 'price_list') {
            return strpos($name, 'price_list') !== false
                || strpos($name, 'price-list') !== false
                || strpos($name, 'pricelist') !== false
                || preg_match('/(^|[^a-z])pl([^a-z]|$)/', $name) === 1;
        }

        return true;
    }

    protected function sortLatest(array $files)
    {
        usort($files, function ($a, $b) {
            $dateA = $this->dateFromName($a['name']);
            $dateB = $this->dateFromName($b['name']);

            if ($dateA !== $dateB) {
                return strcmp($dateB, $dateA);
            }

            return strcasecmp($b['name'], $a['name']);
        });

        return $files;
    }

    protected function dateFromName($name)
    {
        if (preg_match_all('/(20\d{2})(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])/', (string) $name, $matches, PREG_SET_ORDER)) {
            $last = end($matches);

            return $last[0];
        }

        return '';
    }

    protected function dateObjectFromName($name)
    {
        $ymd = $this->dateFromName($name);

        if ($ymd === '') {
            return null;
        }

        try {
            return \Carbon\Carbon::createFromFormat('Ymd', $ymd)->startOfDay();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Design Drive tidak punya flag "aktif"; file terbaru yang cocok di folder
     * dianggap dokumen aktif. Sinkronkan ke product_documents agar file yang
     * sudah ada di Drive tampil sebagai dokumen aktif di popup.
     */
    protected function syncActiveFromDrive($slotKey, $slot, array $files)
    {
        if (count($files) === 0) {
            return;
        }

        $file = $files[0];
        $tracked = ProductDocument::slot($slotKey)->pluck('filename')->all();
        $trackedLower = array_map('strtolower', $tracked);

        if (in_array(strtolower($file['name']), $trackedLower, true)) {
            return;
        }

        $active = ProductDocument::slot($slotKey)->active()->orderByDesc('version')->first();

        // Slot yang pernah dihapus Admin (semua nonaktif) tidak dihidupkan ulang otomatis.
        if (count($tracked) > 0 && $active === null) {
            return;
        }

        try {
            DB::transaction(function () use ($slotKey, $slot, $file) {
                ProductDocument::slot($slotKey)->lockForUpdate()->get();

                $version = ((int) ProductDocument::slot($slotKey)->max('version')) + 1;
                $createdAt = $this->dateObjectFromName($file['name']);

                ProductDocument::slot($slotKey)->active()->update(['is_active' => false]);

                $document = ProductDocument::create([
                    'slot_key' => $slotKey,
                    'brand' => $slot['brand'],
                    'doc_type' => $slot['doc_type'],
                    'folder_path' => $slot['folder'],
                    'drive_file_id' => $slot['folder'] . '/' . $file['name'],
                    'filename' => $file['name'],
                    'mime' => 'application/pdf',
                    'size' => isset($file['size']) && $file['size'] !== null ? (int) $file['size'] : 0,
                    'checksum' => null,
                    'version' => $version,
                    'is_active' => true,
                    'uploaded_by' => Auth::guard('superuser')->id() ?: (Auth::id() ?: 0),
                    'notes' => self::SYNC_NOTE,
                ]);

                if ($createdAt !== null) {
                    $document->created_at = $createdAt;
                    $document->updated_at = $createdAt;
                    $document->save();
                }
            });
        } catch (\Exception $e) {
            \Log::warning('ProductDocument sync failed: ' . $e->getMessage(), [
                'slot' => $slotKey,
                'file' => $file['name'],
            ]);
        }
    }

    /**
     * File yang benar-benar ada di folder Drive untuk slot ini.
     */
    protected function driveFiles($slotKey, array $files)
    {
        if (count($files) === 0) {
            return [];
        }

        $tracked = ProductDocument::slot($slotKey)->pluck('filename')->all();
        $tracked = array_map('strtolower', $tracked);

        $result = [];

        foreach ($files as $file) {
            $size = isset($file['size']) ? $file['size'] : null;

            $result[] = [
                'name' => $file['name'],
                'size' => $size,
                'size_human' => $size !== null && $size > 0 ? $this->humanSize($size) : null,
                'modified_at' => !empty($file['modified_at'])
                    ? date('d M Y H:i', strtotime($file['modified_at']))
                    : null,
                'tracked' => in_array(strtolower($file['name']), $tracked, true),
            ];
        }

        return $result;
    }

    public function present(ProductDocument $doc)
    {
        $synced = $doc->notes === self::SYNC_NOTE;

        return [
            'id' => $doc->id,
            'slot_key' => $doc->slot_key,
            'filename' => $doc->filename,
            'size' => $doc->size,
            'size_human' => $doc->size > 0 ? $this->humanSize($doc->size) : null,
            'version' => $doc->version,
            'is_active' => (bool) $doc->is_active,
            'can_download' => $doc->is_active || $doc->drive_file_id !== null,
            'synced' => $synced,
            'uploaded_at' => $doc->created_at
                ? $doc->created_at->format($synced ? 'd M Y' : 'd M Y H:i')
                : null,
            'uploaded_by' => $synced
                ? 'Sinkronisasi Design Drive'
                : ($doc->uploadedBy ? $doc->uploadedBy->name : null),
            'notes' => $doc->notes,
        ];
    }

    public function humanSize($bytes)
    {
        $bytes = (int) $bytes;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0, ',', '.') . ' KB';
        }

        return $bytes . ' B';
    }

    /**
     * @throws DesignDriveException
     */
    public function upload($slotKey, UploadedFile $file, $user, $notes = null)
    {
        $slot = $this->slot($slotKey);

        if (!$slot) {
            throw new DesignDriveException('Jenis dokumen tidak dikenali.', 'SLOT_NOT_FOUND', 404);
        }

        // Selalu replace=0: bila nama file sama, Drive membuat nama unik (_1, _2, ...)
        // sehingga file versi lama tidak tertimpa dan tetap tersedia sebagai riwayat.
        $response = $this->client->upload(
            $slot['folder'],
            $file,
            false,
            $user->username
        );

        // Drive menyimpan nama yang sudah disanitasi (mis. spasi -> "_").
        // Simpan nama aktual dari Drive agar cocok dengan isi folder.
        $filename = !empty($response['filename'])
            ? $response['filename']
            : $this->safeName($file->getClientOriginalName());

        $size = isset($response['size']) && $response['size'] !== null
            ? (int) $response['size']
            : $file->getSize();

        $document = null;
        $attempt = 0;

        while ($document === null) {
            $attempt++;

            try {
                $document = DB::transaction(function () use ($slotKey, $slot, $file, $user, $notes, $response, $filename, $size) {
                    // Kunci baris slot agar dua upload bersamaan mendapat nomor versi berurutan.
                    ProductDocument::slot($slotKey)->lockForUpdate()->get();

                    // Versi dihitung setelah upload Drive sukses dan di dalam transaksi.
                    $version = ((int) ProductDocument::slot($slotKey)->max('version')) + 1;

                    ProductDocument::slot($slotKey)->active()->update(['is_active' => false]);

                    return ProductDocument::create([
                        'slot_key' => $slotKey,
                        'brand' => $slot['brand'],
                        'doc_type' => $slot['doc_type'],
                        'folder_path' => $slot['folder'],
                        'drive_file_id' => isset($response['file_id']) ? $response['file_id'] : null,
                        'filename' => $filename,
                        'mime' => !empty($response['mime']) ? $response['mime'] : $file->getMimeType(),
                        'size' => $size,
                        'checksum' => isset($response['checksum']) ? $response['checksum'] : null,
                        'version' => $version,
                        'is_active' => true,
                        'uploaded_by' => $user->id,
                        'notes' => $notes,
                    ]);
                });
            } catch (\Exception $e) {
                if ($attempt < 5 && $this->isRetryableDbError($e)) {
                    usleep(50000 * $attempt);
                    continue;
                }

                $ref = $this->makeRef();

                \Log::critical('ProductDocument DB save failed after Drive upload [ref ' . $ref . ']', [
                    'ref' => $ref,
                    'slot' => $slotKey,
                    'user_id' => $user->id,
                    'drive_response' => $response,
                    'exception' => $e->getMessage(),
                ]);

                throw new DesignDriveException(
                    'Dokumen terunggah tetapi gagal dicatat. Hubungi IT dengan kode ' . $ref . '.',
                    'DB_SAVE_FAILED',
                    500
                );
            }
        }

        LogActivity::addToLog(
            'Upload dokumen ' . $slot['label'] . ' v' . $document->version . ' (' . $document->filename . ')'
        );

        return $document;
    }

    protected function isRetryableDbError(\Exception $e)
    {
        if (!$e instanceof QueryException) {
            return false;
        }

        $message = strtolower($e->getMessage());

        return strpos($message, 'duplicate entry') !== false
            || strpos($message, 'unique constraint') !== false
            || strpos($message, 'unique violation') !== false
            || strpos($message, 'deadlock') !== false
            || strpos($message, 'lock wait timeout') !== false;
    }

    protected function makeRef()
    {
        return strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 8));
    }

    public function history($slotKey, $limit = 20)
    {
        return ProductDocument::slot($slotKey)
            ->with('uploadedBy')
            ->orderByDesc('version')
            ->limit($limit)
            ->get()
            ->map(function ($doc) {
                return $this->present($doc);
            })
            ->all();
    }

    protected function safeName($name)
    {
        $name = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', (string) $name);

        return trim($name) !== '' ? $name : 'dokumen.pdf';
    }
}
