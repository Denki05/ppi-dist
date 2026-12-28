<?php

namespace App\Http\Controllers\Superuser\Utility;

use App\Entities\Master\Product;
use App\Http\Controllers\Controller;
use App\Services\MenuAccessService;
use App\Services\ProductDocuments\ProductCoaMsdsService;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductCoaMsdsController extends Controller
{
    protected $route = 'superuser.utility.product_coa_msds';

    protected $service;

    public function __construct(ProductCoaMsdsService $service)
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

    protected function findProduct($id)
    {
        $id = trim((string) $id);

        if ($id === '') {
            return null;
        }

        return Product::find($id);
    }

    /**
     * Halaman menu Utilitas > Dokumen COA/MSDS.
     */
    public function index()
    {
        if (!$this->canView()) {
            return redirect()->route('superuser.index')
                ->with('error', 'Anda tidak punya akses untuk membuka menu terkait');
        }

        return view('superuser.utility.product_coa_msds.index');
    }

    public function status()
    {
        if (!$this->canView()) {
            return $this->deny();
        }

        return response()->json([
            'success' => true,
            'enabled' => (bool) config('coa_msds.enabled'),
            'can_upload' => $this->canUpload(),
            'max_size_kb' => (int) config('coa_msds.max_size_kb', 20480),
            'allowed_mimes' => config('coa_msds.allowed_mimes', ['pdf']),
            'doc_types' => $this->service->docTypes(),
        ]);
    }

    /**
     * Daftar brand untuk filter awal (sebelum memilih produk).
     */
    public function brands()
    {
        if (!$this->canView()) {
            return $this->deny();
        }

        return response()->json([
            'success' => true,
            'data' => $this->service->brands(),
        ]);
    }

    /**
     * Pencarian produk untuk dipilih.
     * Wajib dipilih brand terlebih dahulu di UI; parameter brand memfilter hasil.
     */
    public function products(Request $request)
    {
        if (!$this->canView()) {
            return $this->deny();
        }

        $search = trim((string) $request->query('q', ''));
        $brand = trim((string) $request->query('brand', ''));

        return response()->json([
            'success' => true,
            'data' => $this->service->searchProducts($search, $brand),
        ]);
    }

    /**
     * Detail produk: batch + status dokumen COA/MSDS.
     * product id dikirim via query ?id= karena bisa mengandung '/'.
     */
    public function product(Request $request)
    {
        if (!$this->canView()) {
            return $this->deny();
        }

        $product = $this->findProduct($request->query('id'));

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->service->presentProduct(
                $product,
                $request->boolean('include_inactive')
            ),
        ]);
    }

    /**
     * Sinkronkan batch produk dari receiving_detail.no_batch.
     */
    public function syncBatches(Request $request)
    {
        if (!$this->canUpload()) {
            return $this->deny();
        }

        $product = $this->findProduct($request->input('product_id'));

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan.',
            ], 404);
        }

        $result = $this->service->syncBatchesForProduct($product->id);

        return response()->json([
            'success' => true,
            'message' => $result['added'] > 0
                ? $result['added'] . ' batch baru ditambahkan (' . $result['found'] . ' ditemukan di receiving).'
                : 'Tidak ada batch baru (' . $result['found'] . ' ditemukan di receiving).',
            'data' => $result,
        ]);
    }

    /**
     * Buat/ubah batch manual (no_batch + expired_date).
     */
    public function saveBatch(Request $request)
    {
        if (!$this->canUpload()) {
            return $this->deny();
        }

        $request->validate([
            'product_id' => 'required|string|max:50',
            'no_batch' => 'required|string|max:100',
            'expired_date' => 'nullable|date',
        ]);

        $product = $this->findProduct($request->input('product_id'));

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan.',
            ], 404);
        }

        try {
            $batch = $this->service->saveBatch(
                $product->id,
                $request->input('no_batch'),
                $request->input('expired_date')
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Batch tersimpan.',
            'data' => $this->service->presentBatch($batch->fresh()),
        ]);
    }

    /**
     * Aktif/nonaktifkan batch — untuk menyembunyikan batch yang stock-nya
     * sudah habis (stock per batch tidak dilacak sistem).
     */
    public function batchStatus(Request $request)
    {
        if (!$this->canUpload()) {
            return $this->deny();
        }

        $request->validate([
            'product_id' => 'required|string|max:50',
            'batch_id' => 'required|integer',
            'status' => 'required|integer|in:0,1',
        ]);

        $product = $this->findProduct($request->input('product_id'));

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan.',
            ], 404);
        }

        try {
            $this->service->setBatchStatus(
                $product->id,
                (int) $request->input('batch_id'),
                (int) $request->input('status')
            );
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => ((int) $request->input('status') === 1 ? 'Batch diaktifkan.' : 'Batch disembunyikan.'),
            'data' => $this->service->presentProduct($product, true),
        ]);
    }

    /**
     * Upload/ganti dokumen COA/MSDS untuk (produk, batch, doc_type).
     */
    public function upload(Request $request)
    {
        if (!$this->canUpload()) {
            return $this->deny();
        }

        if (!config('coa_msds.enabled')) {
            return response()->json([
                'success' => false,
                'message' => 'Unggah dokumen belum diaktifkan. Hubungi IT.',
            ], 503);
        }

        $mimes = implode(',', config('coa_msds.allowed_mimes', ['pdf']));
        $maxKb = (int) config('coa_msds.max_size_kb', 20480);
        $docTypes = implode(',', array_keys($this->service->docTypes()));

        $request->validate([
            'product_id' => 'required|string|max:50',
            'batch_id' => 'required|integer',
            'doc_type' => 'required|in:' . $docTypes,
            'file' => 'required|file|mimes:' . $mimes . '|max:' . $maxKb,
            'notes' => 'nullable|string|max:500',
        ]);

        $product = $this->findProduct($request->input('product_id'));

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan.',
            ], 404);
        }

        try {
            $document = $this->service->upload(
                $product->id,
                (int) $request->input('batch_id'),
                $request->input('doc_type'),
                $request->file('file'),
                Auth::user(),
                $request->input('notes')
            );
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('ProductCoaMsds upload failed', [
                'product_id' => $request->input('product_id'),
                'batch_id' => $request->input('batch_id'),
                'doc_type' => $request->input('doc_type'),
                'user_id' => Auth::id(),
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unggah gagal. Coba lagi atau hubungi IT.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Dokumen berhasil diunggah.',
            'document' => $this->service->present($document),
            'data' => $this->service->presentProduct($product->fresh()),
        ]);
    }

    /**
     * Riwayat versi untuk (produk, batch, doc_type) via query params.
     */
    public function history(Request $request)
    {
        if (!$this->canView()) {
            return $this->deny();
        }

        $docType = (string) $request->query('doc_type', '');

        if (!isset($this->service->docTypes()[$docType])) {
            return response()->json([
                'success' => false,
                'message' => 'Jenis dokumen tidak dikenal.',
            ], 404);
        }

        $product = $this->findProduct($request->query('product_id'));
        $batchId = (int) $request->query('batch_id', 0);

        if (!$product || $batchId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter tidak valid.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $this->service->history($product->id, $batchId, $docType),
        ]);
    }

    /**
     * Unduh file aktif. Versi lama (is_active=false) selalu ditolak.
     */
    public function download(Request $request, $documentId)
    {
        if (!$this->canView()) {
            return $this->deny();
        }

        $file = $this->service->downloadableFile($documentId);

        if (!$file) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen tidak ditemukan atau bukan versi aktif.',
            ], 404);
        }

        $disk = Storage::disk('local');
        $downloadName = $file['name'];
        $fallback = str_replace(['"', '\\', "\r", "\n"], '', $downloadName);
        $fallback = preg_replace('/[^\x20-\x7E]/', '_', $fallback);

        if (trim($fallback) === '') {
            $fallback = 'dokumen';
        }

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return $disk->response($file['path'], $downloadName, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => $disposition . '; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
