<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Entities\Gudang\Receiving;
use App\Services\StockService;

class ReceivingInsertBackdate extends Command
{
    protected $signature = 'receiving:insert-backdate
                            {code : Kode receiving yang akan disisipkan (mis. 11SPP26J013)}
                            {--date= : Tanggal efektif kartu stok (Y-m-d H:i:s). Default: pbm_date + 15:00}
                            {--user=1 : ID user untuk acc_by / created_by}
                            {--apply : Terapkan perubahan (tanpa flag ini hanya dry-run)}';

    protected $description = 'Sisipkan receiving yang terlewat (status QC tanpa log QC) ke stok & kartu stok secara backdate, lalu ACC';

    public function handle()
    {
        $code = $this->argument('code');
        $apply = (bool) $this->option('apply');
        $userId = (int) $this->option('user');

        $this->info($apply
            ? 'APPLY MODE - perubahan akan ditulis ke database.'
            : 'DRY-RUN MODE - tidak ada perubahan. Tambahkan --apply untuk eksekusi.');

        $receiving = DB::table('receiving')->where('code', $code)->whereNull('deleted_at')->first();

        if (!$receiving) {
            $this->error("Receiving {$code} tidak ditemukan.");
            return 1;
        }

        $effective = $this->option('date')
            ? $this->option('date')
            : ($receiving->pbm_date ? $receiving->pbm_date . ' 15:00:00' : null);

        if (!$effective) {
            $this->error('Tanggal efektif tidak bisa ditentukan (pbm_date kosong). Gunakan --date.');
            return 1;
        }

        $this->line("Receiving : {$receiving->code} (id {$receiving->id})");
        $this->line("Gudang    : {$receiving->warehouse_id}");
        $this->line("PBM date  : {$receiving->pbm_date}");
        $this->line("Status    : {$receiving->status} (" . (array_search($receiving->status, Receiving::STATUS) ?: '-') . ')');
        $this->line("Efektif   : {$effective}");

        if ((int) $receiving->status !== Receiving::STATUS['QC']) {
            $this->error('Hanya receiving berstatus QC yang bisa disisipkan lewat command ini.');
            return 1;
        }

        if (DB::table('gudang_move_stock')->where('code_transaction', 'RI-' . $code)->exists()) {
            $this->error("Kartu stok RI-{$code} sudah ada. Command dibatalkan (idempotent).");
            return 1;
        }

        $details = DB::table('receiving_detail')
            ->where('receiving_id', $receiving->id)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get();

        if ($details->isEmpty()) {
            $this->error('Receiving tidak memiliki detail.');
            return 1;
        }

        $rows = [];
        foreach ($details as $d) {
            $qtyQc = (float) DB::table('receiving_qc_logs')
                ->where('receiving_details_id', $d->id)
                ->whereNull('deleted_at')
                ->sum('qty_qc');

            $sumber = 'LOG QC';
            if ($qtyQc <= 0) {
                $qtyQc = (float) $d->quantity_po;
                $sumber = 'QTY PO';
            }

            if ($qtyQc <= 0) {
                $this->error("Detail {$d->id} ({$d->product_packaging_id}) tidak punya qty QC maupun qty PO yang valid.");
                return 1;
            }

            $stock = DB::table('master_product_min_stocks')
                ->where('warehouse_id', $receiving->warehouse_id)
                ->where('product_packaging_id', $d->product_packaging_id)
                ->first();

            $rows[] = [
                'detail_id' => $d->id,
                'pack'      => $d->product_packaging_id,
                'po_id'     => $d->po_id,
                'batch'     => $d->no_batch,
                'qty'       => $qtyQc,
                'sumber'    => $sumber,
                'stok_awal' => $stock ? (float) $stock->quantity : null,
            ];
        }

        $this->line('');
        $this->table(
            ['Detail', 'Produk', 'PO', 'Batch', 'Qty Masuk', 'Sumber', 'Stok Sekarang', 'Stok Setelah'],
            array_map(function ($r) {
                return [
                    $r['detail_id'],
                    $r['pack'],
                    $r['po_id'],
                    $r['batch'],
                    $r['qty'],
                    $r['sumber'],
                    $r['stok_awal'] === null ? 'BELUM ADA BARIS' : $r['stok_awal'],
                    $r['stok_awal'] === null ? 'BARU' : $r['stok_awal'] + $r['qty'],
                ];
            }, $rows)
        );

        $this->line('PO summary tidak dipotong oleh command ini.');

        if (!$apply) {
            $this->line('');
            $this->warn('Dry-run selesai. Jalankan ulang dengan --apply untuk menerapkan.');
            return 0;
        }

        $stockService = new StockService();

        DB::beginTransaction();
        try {
            foreach ($rows as $r) {
                $adaLogQc = DB::table('receiving_qc_logs')
                    ->where('receiving_details_id', $r['detail_id'])
                    ->whereNull('deleted_at')
                    ->exists();

                if (!$adaLogQc) {
                    DB::table('receiving_qc_logs')->insert([
                        'receiving_details_id' => $r['detail_id'],
                        'product_packaging_id' => $r['pack'],
                        'qty_qc'               => $r['qty'],
                        'status_qc'            => 1,
                        'is_sellable'          => 0,
                        'is_approved'          => 1,
                        'created_at'           => $effective,
                        'updated_at'           => $effective,
                    ]);
                }

                DB::table('receiving_detail')->where('id', $r['detail_id'])->update([
                    'quantity_ri' => $r['qty'],
                    'selisih'     => (float) DB::table('receiving_detail')->where('id', $r['detail_id'])->value('quantity_po') - $r['qty'],
                    'updated_at'  => now(),
                ]);

                $stockService->replayHistoricalLog(
                    $receiving->warehouse_id,
                    $r['pack'],
                    $r['qty'],
                    'IN',
                    'RI-' . $code,
                    $effective,
                    'Receiving ACC - ' . $code . ' (penyisipan backdate, batch ' . $r['batch'] . ')'
                );
            }

            DB::table('receiving')->where('id', $receiving->id)->update([
                'status'     => Receiving::STATUS['ACC'],
                'acc_by'     => $userId,
                'acc_at'     => now()->toDateString(),
                'updated_at' => now(),
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('GAGAL, seluruh perubahan di-rollback: ' . $e->getMessage());
            return 1;
        }

        $this->line('');
        $this->info("Receiving {$code} berhasil disisipkan dan di-ACC.");

        $this->table(
            ['Produk', 'Kartu Stok Akhir', 'Stok Fisik', 'Status'],
            array_map(function ($r) use ($receiving) {
                $last = DB::table('gudang_move_stock')
                    ->where('warehouse_id', $receiving->warehouse_id)
                    ->where('product_packaging_id', $r['pack'])
                    ->orderBy('created_at', 'desc')
                    ->orderBy('id', 'desc')
                    ->value('stock_balance');
                $fisik = DB::table('master_product_min_stocks')
                    ->where('warehouse_id', $receiving->warehouse_id)
                    ->where('product_packaging_id', $r['pack'])
                    ->value('quantity');

                return [
                    $r['pack'],
                    $last,
                    $fisik,
                    (float) $last === (float) $fisik ? 'MATCH' : 'MISMATCH',
                ];
            }, $rows)
        );

        return 0;
    }
}
