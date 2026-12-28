<?php

namespace App\Services\ProductDocuments;

use App\Entities\Master\Product;
use App\Entities\Master\ProductBatch;
use App\Entities\Master\ProductCoaMsdsDocument;
use App\Helper\LogActivity;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductCoaMsdsService
{
    public function docTypes()
    {
        return config('coa_msds.doc_types', ['coa' => 'COA', 'msds' => 'MSDS']);
    }

    public function docTypeLabel($docType)
    {
        $types = $this->docTypes();

        return isset($types[$docType]) ? $types[$docType] : strtoupper((string) $docType);
    }

    public function storageDisk()
    {
        return 'local';
    }

    public function storageRoot()
    {
        return trim((string) config('coa_msds.storage_path', 'product-documents'), '/');
    }

    /**
     * Normalisasi nomor batch: trim + rapikan spasi ganda.
     * Case dipertahankan karena format vendor tidak konsisten.
     */
    public function normalizeBatch($raw)
    {
        $value = preg_replace('/\s+/', ' ', trim((string) $raw));

        return $value === '' ? null : $value;
    }

    /**
     * Pecah sel no_batch yang bisa berisi multi-batch.
     * Pemisah multi-batch yang dipakai data nyata adalah ';'.
     * '/' DIPERTAHANKAN karena dipakai di dalam satu kode batch
     * (mis. EA-0343917/24C154168).
     */
    public function splitBatchValues($raw)
    {
        $raw = (string) $raw;

        if ($raw === '') {
            return [];
        }

        $parts = preg_split('/[;]/', $raw);
        $result = [];

        foreach ($parts as $part) {
            $normalized = $this->normalizeBatch($part);

            // '0'/'00' adalah placeholder kosong pada data receiving, bukan batch nyata.
            if ($normalized !== null && preg_match('/^0+$/', $normalized) !== 1 && !in_array($normalized, $result, true)) {
                $result[] = $normalized;
            }
        }

        return $result;
    }

    public function batchSlug($noBatch)
    {
        $slug = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $noBatch);
        $slug = trim($slug, '_');

        return $slug !== '' ? $slug : 'batch';
    }

    /**
     * Sinkronkan batch produk dari receiving_detail.no_batch.
     * Upsert per (product_id, no_batch); tidak menimpa expired_date
     * yang sudah diisi manual.
     */
    public function syncBatchesForProduct($productId)
    {
        $productId = (string) $productId;

        $packIds = DB::table('master_products_packaging')
            ->where('product_id', $productId)
            ->whereNull('deleted_at')
            ->pluck('id');

        if ($packIds->isEmpty()) {
            return ['added' => 0, 'found' => 0];
        }

        $rows = DB::table('receiving_detail as rd')
            ->join('receiving as r', 'r.id', '=', 'rd.receiving_id')
            ->whereIn('rd.product_packaging_id', $packIds)
            ->whereNull('rd.deleted_at')
            ->whereNotNull('rd.no_batch')
            ->where('rd.no_batch', '!=', '')
            ->select('rd.no_batch', 'rd.receiving_id', 'rd.created_at',
                'r.acc_at', 'r.pbm_date', 'r.created_at as receiving_created_at')
            ->orderBy('rd.created_at')
            ->get();

        $found = [];

        foreach ($rows as $row) {
            // Tanggal terima batch = tanggal ACC receiving (fallback pbm_date/created_at).
            $receivedAt = $row->acc_at ?: ($row->pbm_date ?: $row->receiving_created_at);
            $receivedAt = $receivedAt ? substr((string) $receivedAt, 0, 10) : null;

            foreach ($this->splitBatchValues($row->no_batch) as $batch) {
                if (!isset($found[$batch])
                    || ($receivedAt && (!isset($found[$batch]['received_at']) || $receivedAt > $found[$batch]['received_at']))) {
                    $found[$batch] = [
                        'no_batch' => $batch,
                        'no_batch_raw' => trim((string) $row->no_batch),
                        'source_receiving_id' => $row->receiving_id,
                        'received_at' => $receivedAt,
                    ];
                }
            }
        }

        $added = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($found as $item) {
            $existing = ProductBatch::where('product_id', $productId)
                ->where('no_batch', $item['no_batch'])
                ->first();

            if ($existing) {
                $dirty = false;
                if (empty($existing->source_receiving_id) && !empty($item['source_receiving_id'])) {
                    $existing->source_receiving_id = $item['source_receiving_id'];
                    $dirty = true;
                }
                if (!empty($item['received_at'])
                    && (empty($existing->received_at) || $item['received_at'] > $existing->received_at->format('Y-m-d'))) {
                    $existing->received_at = $item['received_at'];
                    $dirty = true;
                }
                if ($dirty) {
                    $existing->save();
                }
                continue;
            }

            ProductBatch::create([
                'product_id' => $productId,
                'no_batch' => $item['no_batch'],
                'no_batch_raw' => $item['no_batch_raw'],
                'source_receiving_id' => $item['source_receiving_id'],
                'received_at' => $item['received_at'],
                'status' => 1,
            ]);

            $added++;
        }

        return ['added' => $added, 'found' => count($found)];
    }

    public function syncAllBatches($chunk = 200)
    {
        $total = ['added' => 0, 'products' => 0];

        Product::query()->orderBy('id')->chunk($chunk, function ($products) use (&$total) {
            foreach ($products as $product) {
                $result = $this->syncBatchesForProduct($product->id);
                $total['added'] += $result['added'];
                $total['products']++;
            }
        });

        return $total;
    }

    /**
     * Buat/ubah batch manual untuk produk.
     */
    public function saveBatch($productId, $noBatchRaw, $expiredDate = null)
    {
        $noBatch = $this->normalizeBatch($noBatchRaw);

        if ($noBatch === null) {
            throw new \InvalidArgumentException('Nomor batch wajib diisi.');
        }

        $expired = null;
        if ($expiredDate !== null && trim((string) $expiredDate) !== '') {
            try {
                $expired = \Carbon\Carbon::parse($expiredDate)->format('Y-m-d');
            } catch (\Exception $e) {
                throw new \InvalidArgumentException('Format tanggal expired tidak valid.');
            }
        }

        $batch = ProductBatch::where('product_id', $productId)
            ->where('no_batch', $noBatch)
            ->first();

        if ($batch) {
            $batch->expired_date = $expired !== null ? $expired : $batch->expired_date;
            $batch->status = 1;
            $batch->save();
        } else {
            $batch = ProductBatch::create([
                'product_id' => $productId,
                'no_batch' => $noBatch,
                'no_batch_raw' => trim((string) $noBatchRaw),
                'expired_date' => $expired,
                'status' => 1,
            ]);
        }

        return $batch;
    }

    /**
     * Upload/ganti dokumen COA/MSDS. Versi lama tetap tersimpan di storage
     * privat tetapi tidak pernah di-serve (hanya is_active yang bisa diunduh).
     *
     * @throws \RuntimeException
     */
    public function upload($productId, $batchId, $docType, UploadedFile $file, $user, $notes = null)
    {
        $productId = (string) $productId;
        $batchId = (int) $batchId;

        if (!isset($this->docTypes()[$docType])) {
            throw new \RuntimeException('Jenis dokumen tidak dikenal.');
        }

        $batch = ProductBatch::where('id', $batchId)
            ->where('product_id', $productId)
            ->where('status', 1)
            ->first();

        if (!$batch) {
            throw new \RuntimeException('Batch tidak ditemukan untuk produk ini.');
        }

        $document = null;
        $attempt = 0;

        while ($document === null) {
            $attempt++;

            try {
                $document = DB::transaction(function () use ($productId, $batchId, $docType, $file, $user, $notes, $batch) {
                    // Kunci baris agar dua upload bersamaan mendapat versi berurutan.
                    ProductCoaMsdsDocument::for($productId, $batchId, $docType)
                        ->lockForUpdate()
                        ->get();

                    $version = ((int) ProductCoaMsdsDocument::for($productId, $batchId, $docType)->max('version')) + 1;

                    $checksum = hash_file('sha256', $file->getRealPath());
                    $ext = $this->safeExtension($file);
                    $storedName = 'v' . str_pad((string) $version, 3, '0', STR_PAD_LEFT)
                        . '_' . substr($checksum, 0, 8) . '.' . $ext;
                    $relativePath = $this->storageRoot()
                        . '/' . $this->batchSlug($productId)
                        . '/' . $this->batchSlug($batch->no_batch)
                        . '/' . $docType
                        . '/' . $storedName;

                    Storage::disk($this->storageDisk())->put($relativePath, file_get_contents($file->getRealPath()));

                    ProductCoaMsdsDocument::for($productId, $batchId, $docType)
                        ->active()
                        ->update(['is_active' => false]);

                    return ProductCoaMsdsDocument::create([
                        'product_id' => $productId,
                        'batch_id' => $batchId,
                        'doc_type' => $docType,
                        'file_path' => $relativePath,
                        'original_name' => $file->getClientOriginalName(),
                        'mime' => $file->getMimeType(),
                        'size' => $file->getSize(),
                        'checksum' => $checksum,
                        'version' => $version,
                        'is_active' => true,
                        'uploaded_by' => $user->id,
                        'notes' => $notes,
                    ]);
                });
            } catch (QueryException $e) {
                if ($attempt < 5 && $this->isRetryableDbError($e)) {
                    usleep(50000 * $attempt);
                    continue;
                }

                throw $e;
            }
        }

        LogActivity::addToLog(
            'Upload ' . $this->docTypeLabel($docType)
            . ' produk #' . $productId . ' batch ' . $batch->no_batch
            . ' v' . $document->version . ' (' . $document->original_name . ')'
        );

        return $document;
    }

    public function history($productId, $batchId, $docType, $limit = 50)
    {
        return ProductCoaMsdsDocument::for($productId, $batchId, $docType)
            ->with('uploadedBy')
            ->orderByDesc('version')
            ->limit($limit)
            ->get()
            ->map(function ($doc) {
                return $this->present($doc);
            })
            ->all();
    }

    /**
     * File untuk diunduh — HANYA versi aktif.
     * Mengembalikan null bila dokumen tidak ada / bukan aktif.
     */
    public function downloadableFile($documentId)
    {
        $document = ProductCoaMsdsDocument::find($documentId);

        if (!$document || !$document->is_active) {
            return null;
        }

        $disk = Storage::disk($this->storageDisk());

        if (!$disk->exists($document->file_path)) {
            return null;
        }

        return [
            'path' => $document->file_path,
            'mime' => $document->mime,
            'name' => $this->downloadName($document),
        ];
    }

    public function downloadName(ProductCoaMsdsDocument $document)
    {
        $productCode = $document->product ? $document->product->code : ('produk_' . $document->product_id);
        $batch = $document->batch ? $document->batch->no_batch : ('batch_' . $document->batch_id);
        $ext = pathinfo($document->original_name, PATHINFO_EXTENSION);

        return 'COA_MSDS_' . $this->docTypeLabel($document->doc_type)
            . '_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $productCode)
            . '_' . $this->batchSlug($batch)
            . '_v' . str_pad((string) $document->version, 3, '0', STR_PAD_LEFT)
            . ($ext !== '' ? '.' . $ext : '');
    }

    public function present(ProductCoaMsdsDocument $doc)
    {
        return [
            'id' => $doc->id,
            'doc_type' => $doc->doc_type,
            'doc_label' => $this->docTypeLabel($doc->doc_type),
            'filename' => $doc->original_name,
            'size' => $doc->size,
            'size_human' => $doc->size > 0 ? $this->humanSize($doc->size) : null,
            'mime' => $doc->mime,
            'version' => $doc->version,
            'is_active' => (bool) $doc->is_active,
            'can_download' => (bool) $doc->is_active,
            'uploaded_at' => $doc->created_at ? $doc->created_at->format('d M Y H:i') : null,
            'uploaded_by' => $doc->uploadedBy ? $doc->uploadedBy->name : null,
            'notes' => $doc->notes,
        ];
    }

    public function presentBatch(ProductBatch $batch, $stockEstimate = null)
    {
        $documents = ProductCoaMsdsDocument::where('batch_id', $batch->id)
            ->where('is_active', true)
            ->get()
            ->keyBy('doc_type');

        $expired = $batch->expired_date !== null
            && \Carbon\Carbon::parse($batch->expired_date)->lt(\Carbon\Carbon::today());

        return [
            'id' => $batch->id,
            'no_batch' => $batch->no_batch,
            'no_batch_raw' => $batch->no_batch_raw,
            'expired_date' => $batch->expired_date ? \Carbon\Carbon::parse($batch->expired_date)->format('Y-m-d') : null,
            'expired_human' => $batch->expired_date ? \Carbon\Carbon::parse($batch->expired_date)->format('d M Y') : null,
            'received_at' => $batch->received_at ? $batch->received_at->format('Y-m-d') : null,
            'received_human' => $batch->received_at ? $batch->received_at->format('d M Y') : null,
            'is_expired' => $expired,
            'status' => (int) $batch->status,
            // Estimasi stock FIFO — null bila batch tidak punya data receiving.
            'est_qty_in' => $stockEstimate !== null && isset($stockEstimate[$batch->no_batch])
                ? round($stockEstimate[$batch->no_batch]['qty_in'], 2) : null,
            'est_remaining' => $stockEstimate !== null && isset($stockEstimate[$batch->no_batch])
                ? round($stockEstimate[$batch->no_batch]['remaining'], 2) : null,
            'est_in_stock' => $stockEstimate !== null && isset($stockEstimate[$batch->no_batch])
                ? $stockEstimate[$batch->no_batch]['remaining'] > 0.0001 : null,
            'documents' => collect($this->docTypes())->map(function ($label, $type) use ($documents) {
                $doc = isset($documents[$type]) ? $documents[$type] : null;

                return [
                    'doc_type' => $type,
                    'doc_label' => $label,
                    'has_file' => $doc !== null,
                    'document' => $doc ? $this->present($doc) : null,
                ];
            })->values()->all(),
        ];
    }

    public function presentProduct(Product $product, $includeInactive = false)
    {
        $stockEstimate = $this->stockEstimateForProduct($product->id);

        // Batch terbaru (received_at) di atas; batch tanpa tanggal receiving di bawah.
        $batches = ProductBatch::where('product_id', $product->id)
            ->when(!$includeInactive, function ($q) {
                $q->where('status', 1);
            })
            ->orderByRaw('received_at IS NULL, received_at DESC')
            ->orderBy('no_batch')
            ->get()
            ->map(function ($batch) use ($stockEstimate) {
                return $this->presentBatch($batch, $stockEstimate);
            })
            ->all();

        $docCount = ProductCoaMsdsDocument::where('product_id', $product->id)
            ->where('is_active', true)
            ->count();

        return [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'brand_name' => $product->brand_name,
            'batch_count' => count($batches),
            'document_count' => $docCount,
            'batches' => $batches,
        ];
    }

    /**
     * Estimasi sisa stock per batch dengan asumsi FIFO.
     *
     * CATATAN: gudang_move_stock TIDAK mencatat stock per batch (hanya per
     * product_packaging_id). Estimasi ini dialokasikan: qty masuk per batch
     * diambil dari receiving_detail.quantity_ri (receiving status ACC),
     * lalu total stock_out dialokasikan ke batch TERLAMA dulu.
     * Angka ini ESTIMASI — adjustment/opname tidak tercatat per batch.
     *
     * @return array [no_batch => ['qty_in' => float, 'remaining' => float]]
     */
    public function stockEstimateForProduct($productId)
    {
        $productId = (string) $productId;

        $packIds = DB::table('master_products_packaging')
            ->where('product_id', $productId)
            ->whereNull('deleted_at')
            ->pluck('id')
            ->all();

        if (empty($packIds)) {
            return [];
        }

        // Qty masuk per (kemasan, batch) dari receiving yang sudah ACC.
        $rows = DB::table('receiving_detail as rd')
            ->join('receiving as r', 'r.id', '=', 'rd.receiving_id')
            ->whereIn('rd.product_packaging_id', $packIds)
            ->where('r.status', 4) // ACC
            ->whereNull('rd.deleted_at')
            ->whereNull('r.deleted_at')
            ->select('rd.product_packaging_id', 'rd.no_batch', 'rd.quantity_ri')
            ->get();

        // Saldo stock terkini per kemasan dari master_product_min_stocks
        // (quantity diupdate live oleh StockService pada setiap transaksi
        // masuk/keluar — ini sumber stock authoritative, bukan move_stock).
        // product_id → master_products_packaging → master_product_min_stocks.
        $balPerPack = DB::table('master_product_min_stocks as ms')
            ->join('master_products_packaging as pp', 'pp.id', '=', 'ms.product_packaging_id')
            ->where('pp.product_id', $productId)
            ->whereNull('pp.deleted_at')
            ->select('ms.product_packaging_id', DB::raw('SUM(ms.quantity) as qty'))
            ->groupBy('ms.product_packaging_id')
            ->pluck('qty', 'product_packaging_id')
            ->map(function ($v) {
                return max(0, (float) $v);
            })
            ->all();

        // received_at per batch untuk urutan FIFO (dari product_batches).
        $batchDates = ProductBatch::where('product_id', $productId)
            ->pluck('received_at', 'no_batch');

        // Kelompokkan qty per kemasan → batch.
        $perPack = [];
        foreach ($rows as $row) {
            $parts = $this->splitBatchValues($row->no_batch);
            if (!$parts) {
                continue;
            }
            $qtyEach = ((float) $row->quantity_ri) / count($parts);
            foreach ($parts as $b) {
                $perPack[$row->product_packaging_id][$b]['qty'] =
                    ($perPack[$row->product_packaging_id][$b]['qty'] ?? 0) + $qtyEach;
            }
        }

        $result = []; // no_batch => ['qty_in'=>, 'remaining'=>]

        foreach ($perPack as $packId => $batchMap) {
            $totalIn = 0;
            foreach ($batchMap as $info) {
                $totalIn += $info['qty'];
            }

            $bal = $balPerPack[$packId] ?? 0;
            $consumed = max(0, $totalIn - $bal); // dialokasikan ke batch terlama

            // Urutkan batch terlama dulu (FIFO). Tanpa tanggal → anggap terbaru.
            $items = [];
            foreach ($batchMap as $b => $info) {
                $d = isset($batchDates[$b]) && $batchDates[$b]
                    ? $batchDates[$b]->format('Y-m-d')
                    : '9999-12-31';
                $items[] = ['batch' => $b, 'qty' => $info['qty'], 'date' => $d];
            }
            usort($items, function ($a, $b2) {
                return strcmp($a['date'], $b2['date']);
            });

            foreach ($items as $it) {
                $loss = min($consumed, $it['qty']);
                $consumed -= $loss;
                $rem = $it['qty'] - $loss;

                if (!isset($result[$it['batch']])) {
                    $result[$it['batch']] = ['qty_in' => 0, 'remaining' => 0];
                }
                $result[$it['batch']]['qty_in'] += $it['qty'];
                $result[$it['batch']]['remaining'] += $rem;
            }
        }

        return $result;
    }

    /**
     * Aktif/nonaktifkan batch (untuk menyembunyikan batch yang stock-nya
     * sudah habis — stock per batch tidak dilacak di gudang_move_stock,
     * jadi penyembunyian dilakukan manual oleh user).
     */
    public function setBatchStatus($productId, $batchId, $status)
    {
        $batch = ProductBatch::where('id', (int) $batchId)
            ->where('product_id', (string) $productId)
            ->first();

        if (!$batch) {
            throw new \RuntimeException('Batch tidak ditemukan.');
        }

        $batch->status = $status ? 1 : 0;
        $batch->save();

        return $batch;
    }

    public function brands()
    {
        return Product::query()
            ->whereNull('deleted_at')
            ->where('status', '!=', 0)
            ->whereNotNull('brand_name')
            ->where('brand_name', '!=', '')
            ->distinct()
            ->orderBy('brand_name')
            ->pluck('brand_name')
            ->values()
            ->all();
    }

    public function searchProducts($search, $brand = null, $limit = 50)
    {
        $query = Product::query()
            ->whereNull('deleted_at')
            ->where('status', '!=', 0);

        $brand = trim((string) $brand);

        if ($brand !== '') {
            $query->where('brand_name', $brand);
        }

        $search = trim((string) $search);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', '%' . $search . '%')
                    ->orWhere('name', 'like', '%' . $search . '%')
                    ->orWhere('alias', 'like', '%' . $search . '%');
            });
        }

        return $query->orderBy('name')
            ->limit($limit)
            ->get(['id', 'code', 'name', 'brand_name'])
            ->map(function ($product) {
                $docCount = ProductCoaMsdsDocument::where('product_id', $product->id)
                    ->where('is_active', true)
                    ->count();
                $batchCount = ProductBatch::where('product_id', $product->id)
                    ->where('status', 1)
                    ->count();

                return [
                    'id' => $product->id,
                    'code' => $product->code,
                    'name' => $product->name,
                    'brand_name' => $product->brand_name,
                    'batch_count' => $batchCount,
                    'document_count' => $docCount,
                ];
            })
            ->all();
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

    protected function safeExtension(UploadedFile $file)
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $ext = preg_replace('/[^a-z0-9]/', '', $ext);

        if ($ext === '') {
            $mimeMap = [
                'application/pdf' => 'pdf',
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
            ];
            $mime = $file->getMimeType();
            $ext = isset($mimeMap[$mime]) ? $mimeMap[$mime] : 'bin';
        }

        return $ext;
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
}
