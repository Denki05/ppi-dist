<?php

namespace App\Services\Receiving;

use App\Entities\Gudang\Receiving;
use App\Entities\Gudang\ReceivingDetail;
use App\Entities\Gudang\ReceivingQcLogs;
use App\Entities\Gudang\ReceivingQtyRevision;
use App\Entities\Gudang\StockMove;
use App\Entities\Master\ProductMinStock;
use Illuminate\Support\Facades\DB;

/**
 * Revisi qty receiving yang sudah ACC.
 *
 * Aturan utama:
 * - hanya qty_ri yang dikoreksi; qty_po tidak diubah;
 * - selisih receiving dihitung ulang = qty_po - qty_ri;
 * - pergerakan RI dikoreksi pada baris yang sama, lalu saldo seluruh
 *   pergerakan sesudahnya dihitung ulang berurutan (created_at, id);
 * - stok fisik disesuaikan sebesar delta saja; reserved_quantity tidak disentuh;
 * - semua perubahan dalam satu transaksi database dan tercatat di audit.
 */
class ReceivingQtyRevisionService
{
    public function simulate($receivingId, $detailId, $newQty)
    {
        $newQty = $this->normalizeQty($newQty);
        if ($newQty === null || $newQty <= 0) {
            return $this->fail('Qty baru harus lebih dari 0.');
        }

        $receiving = Receiving::whereNull('deleted_at')->find($receivingId);
        if (!$receiving) {
            return $this->fail('Receiving tidak ditemukan.');
        }
        if ((int) $receiving->status !== (int) Receiving::STATUS['ACC']) {
            return $this->fail('Revisi qty hanya untuk receiving berstatus ACC.');
        }

        $detail = ReceivingDetail::whereNull('deleted_at')
            ->where('receiving_id', $receiving->id)
            ->find($detailId);
        if (!$detail) {
            return $this->fail('Detail receiving tidak ditemukan pada receiving ini.');
        }

        $plan = $this->buildPlan($receiving, $detail, $newQty);
        if (!$plan['ok']) {
            return $plan;
        }

        return [
            'ok' => true,
            'message' => 'Simulasi revisi siap diterapkan.',
            'data' => $plan['data'],
        ];
    }

    public function apply($receivingId, $detailId, $newQty, $reason, $userId)
    {
        $newQty = $this->normalizeQty($newQty);
        if ($newQty === null || $newQty <= 0) {
            return $this->fail('Qty baru harus lebih dari 0.');
        }

        $reason = trim((string) $reason);
        if ($reason === '') {
            return $this->fail('Alasan revisi wajib diisi.');
        }
        if (!$userId) {
            return $this->fail('Pengguna revisi tidak valid.');
        }

        try {
            return DB::transaction(function () use ($receivingId, $detailId, $newQty, $reason, $userId) {
                $receiving = Receiving::whereNull('deleted_at')
                    ->lockForUpdate()
                    ->find($receivingId);
                if (!$receiving) {
                    return $this->fail('Receiving tidak ditemukan.');
                }
                if ((int) $receiving->status !== (int) Receiving::STATUS['ACC']) {
                    return $this->fail('Revisi qty hanya untuk receiving berstatus ACC.');
                }

                $detail = ReceivingDetail::whereNull('deleted_at')
                    ->where('receiving_id', $receiving->id)
                    ->lockForUpdate()
                    ->find($detailId);
                if (!$detail) {
                    return $this->fail('Detail receiving tidak ditemukan pada receiving ini.');
                }

                $plan = $this->buildPlan($receiving, $detail, $newQty);
                if (!$plan['ok']) {
                    return $plan;
                }
                $data = $plan['data'];

                // Kunci stok produk-gudang agar transaksi stok lain tidak berjalan bersamaan.
                $stock = ProductMinStock::where('warehouse_id', $receiving->warehouse_id)
                    ->where('product_packaging_id', $detail->product_packaging_id)
                    ->lockForUpdate()
                    ->first();
                if (!$stock) {
                    return $this->fail('Data stok produk di gudang ini tidak ditemukan.');
                }

                $oldStock = (float) $stock->quantity;
                $newStock = round($oldStock + (float) $data['delta'], 2);
                if ($newStock < 0) {
                    return $this->fail('Revisi membuat stok fisik negatif (' . $this->fmt($newStock) . ').');
                }

                $before = $this->snapshot($receiving, $detail, $stock);
                $move = StockMove::whereNull('deleted_at')
                    ->where('warehouse_id', $receiving->warehouse_id)
                    ->where('product_packaging_id', $detail->product_packaging_id)
                    ->where('code_transaction', 'RI-' . $receiving->code)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();
                if (!$move) {
                    return $this->fail('Pergerakan kartu stok RI-' . $receiving->code . ' tidak ditemukan.');
                }

                // 1. Koreksi pergerakan RI (baris yang sama, tanggal asli dipertahankan).
                $oldIn = (float) $move->stock_in;
                $newIn = round($oldIn + (float) $data['delta'], 4);
                if ($newIn < 0) {
                    return $this->fail('Revisi membuat qty masuk kartu stok negatif.');
                }
                $move->stock_in = $newIn;
                $move->updated_by = $userId;
                $move->save();

                // 2. Hitung ulang saldo mulai dari baris RI sampai akhir.
                $running = (float) $move->stock_balance;
                $subsequent = StockMove::whereNull('deleted_at')
                    ->where('warehouse_id', $receiving->warehouse_id)
                    ->where('product_packaging_id', $detail->product_packaging_id)
                    ->where(function ($q) use ($move) {
                        $q->where('created_at', '>', $move->created_at)
                          ->orWhere(function ($q2) use ($move) {
                              $q2->where('created_at', '=', $move->created_at)
                                 ->where('id', '>', $move->id);
                          });
                    })
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $running = round($running + (float) $data['delta'], 4);
                $move->stock_balance = $running;
                $move->save();

                foreach ($subsequent as $row) {
                    $running = round($running + (float) $row->stock_in - (float) $row->stock_out, 4);
                    if (abs((float) $row->stock_balance - $running) > 0.00001) {
                        $row->stock_balance = $running;
                        $row->save();
                    }
                }

                // 3. Stok fisik hanya berubah sebesar delta.
                $stock->quantity = $newStock;
                $stock->save();

                // 4. Detail receiving: qty_ri dan selisih (qty_po tetap).
                $detail->quantity_ri = $newQty;
                $detail->selisih = round((float) $detail->quantity_po - $newQty, 2);
                $detail->save();

                // 5. Log QC: koreksi log yang sudah masuk stok; jangan membuat log baru.
                $this->applyQcAdjustment($detail, $data, $userId);

                $after = $this->snapshot($receiving, $detail, $stock);

                $revision = ReceivingQtyRevision::create([
                    'receiving_id' => $receiving->id,
                    'receiving_detail_id' => $detail->id,
                    'receiving_code' => $receiving->code,
                    'product_packaging_id' => $detail->product_packaging_id,
                    'warehouse_id' => $receiving->warehouse_id,
                    'old_quantity_ri' => $data['old_quantity_ri'],
                    'new_quantity_ri' => $newQty,
                    'delta' => $data['delta'],
                    'old_quantity_po' => $data['old_quantity_po'],
                    'old_selisih' => $data['old_selisih'],
                    'new_selisih' => $data['new_selisih'],
                    'old_stock' => $oldStock,
                    'new_stock' => $newStock,
                    'reason' => $reason,
                    'qc_mode' => $data['qc_mode'],
                    'before_snapshot' => $before,
                    'after_snapshot' => $after,
                    'requested_by' => $userId,
                    'approved_by' => $userId,
                    'approved_at' => now(),
                ]);

                return [
                    'ok' => true,
                    'message' => 'Revisi qty receiving berhasil diterapkan.',
                    'data' => [
                        'revision_id' => $revision->id,
                        'old_quantity_ri' => $data['old_quantity_ri'],
                        'new_quantity_ri' => $newQty,
                        'delta' => $data['delta'],
                        'old_stock' => $oldStock,
                        'new_stock' => $newStock,
                    ],
                ];
            });
        } catch (\Throwable $e) {
            return $this->fail('Gagal menerapkan revisi: ' . $e->getMessage());
        }
    }

    private function buildPlan(Receiving $receiving, ReceivingDetail $detail, $newQty)
    {
        $oldQty = round((float) $detail->quantity_ri, 2);
        $delta = round($newQty - $oldQty, 4);
        $qtyPo = round((float) $detail->quantity_po, 2);

        if (abs($delta) < 0.00001) {
            return $this->fail('Qty baru sama dengan qty saat ini; tidak ada perubahan.');
        }

        $qcLogs = ReceivingQcLogs::whereNull('deleted_at')
            ->where('receiving_details_id', $detail->id)
            ->orderBy('id')
            ->get();

        $qcTotal = round((float) $qcLogs->sum('qty_qc'), 2);
        // Log QC yang sudah masuk stok adalah log approved; is_sellable bisa 0 atau 1
        // tergantung jalur approval (ACC receiving atau approve QC sellable).
        $stockedQc = $qcLogs->filter(function ($log) {
            return (int) $log->is_approved === 1;
        });

        $qcMode = 'none';
        if ($qcLogs->count() > 0) {
            if ($qcLogs->count() === 1 && $stockedQc->count() === 1) {
                $qcMode = 'single_stocked_log';
            } elseif ($stockedQc->count() > 0) {
                $qcMode = 'multiple_stocked_logs';
            } else {
                $qcMode = 'no_stocked_log';
            }
        }

        $warnings = [];
        if ($qcLogs->count() === 0) {
            $warnings[] = 'Log QC tidak ditemukan. Revisi akan dicatat sebagai koreksi data historis tanpa membuat log QC baru.';
        } elseif ($qcMode === 'multiple_stocked_logs') {
            $warnings[] = 'Terdapat lebih dari satu log QC yang masuk stok. Sistem akan mengoreksi log terakhir yang masuk stok.';
        } elseif ($qcMode === 'no_stocked_log') {
            $warnings[] = 'Log QC ada tetapi tidak ada yang berstatus masuk stok. Revisi qty receiving tetap memerlukan peninjauan.';
        }
        if (abs($qcTotal - $oldQty) > 0.01) {
            $warnings[] = 'Total QC (' . $this->fmt($qcTotal) . ') berbeda dengan qty diterima (' . $this->fmt($oldQty) . ').';
        }
        if ($newQty > $qtyPo) {
            $warnings[] = 'Qty baru melebihi qty PO; selisih penerimaan menjadi negatif.';
        }

        $stock = ProductMinStock::where('warehouse_id', $receiving->warehouse_id)
            ->where('product_packaging_id', $detail->product_packaging_id)
            ->first();
        $oldStock = $stock ? (float) $stock->quantity : null;
        $newStock = $oldStock === null ? null : round($oldStock + $delta, 2);

        $move = StockMove::whereNull('deleted_at')
            ->where('warehouse_id', $receiving->warehouse_id)
            ->where('product_packaging_id', $detail->product_packaging_id)
            ->where('code_transaction', 'RI-' . $receiving->code)
            ->orderBy('id')
            ->first();

        $timeline = [];
        if ($move) {
            $timeline[] = [
                'id' => $move->id,
                'code' => $move->code_transaction,
                'date' => (string) $move->created_at,
                'in_before' => (float) $move->stock_in,
                'in_after' => round((float) $move->stock_in + $delta, 4),
                'out' => (float) $move->stock_out,
                'balance_before' => (float) $move->stock_balance,
                'balance_after' => round((float) $move->stock_balance + $delta, 4),
            ];

            $subsequent = StockMove::whereNull('deleted_at')
                ->where('warehouse_id', $receiving->warehouse_id)
                ->where('product_packaging_id', $detail->product_packaging_id)
                ->where(function ($q) use ($move) {
                    $q->where('created_at', '>', $move->created_at)
                      ->orWhere(function ($q2) use ($move) {
                          $q2->where('created_at', '=', $move->created_at)
                             ->where('id', '>', $move->id);
                      });
                })
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            $running = round((float) $move->stock_balance + $delta, 4);
            foreach ($subsequent as $row) {
                $running = round($running + (float) $row->stock_in - (float) $row->stock_out, 4);
                $timeline[] = [
                    'id' => $row->id,
                    'code' => $row->code_transaction,
                    'date' => (string) $row->created_at,
                    'in_before' => (float) $row->stock_in,
                    'in_after' => (float) $row->stock_in,
                    'out' => (float) $row->stock_out,
                    'balance_before' => (float) $row->stock_balance,
                    'balance_after' => $running,
                ];
            }
        } else {
            $warnings[] = 'Pergerakan RI-' . $receiving->code . ' tidak ditemukan di kartu stok.';
        }

        $blockers = [];
        if (!$move) {
            $blockers[] = 'Pergerakan RI tidak ditemukan.';
        }
        if ($oldStock === null) {
            $blockers[] = 'Data stok produk di gudang ini tidak ditemukan.';
        } elseif ($newStock < 0) {
            $blockers[] = 'Revisi membuat stok fisik negatif (' . $this->fmt($newStock) . ').';
        }
        if ($qcMode === 'no_stocked_log') {
            $blockers[] = 'Log QC ada tetapi tidak ada yang masuk stok; perlu peninjauan.';
        }

        return [
            'ok' => true,
            'data' => [
                'receiving_id' => $receiving->id,
                'receiving_code' => $receiving->code,
                'receiving_detail_id' => $detail->id,
                'product_packaging_id' => $detail->product_packaging_id,
                'warehouse_id' => $receiving->warehouse_id,
                'old_quantity_ri' => $oldQty,
                'new_quantity_ri' => $newQty,
                'delta' => $delta,
                'old_quantity_po' => $qtyPo,
                'old_selisih' => round($qtyPo - $oldQty, 2),
                'new_selisih' => round($qtyPo - $newQty, 2),
                'old_stock' => $oldStock,
                'new_stock' => $newStock,
                'qc_mode' => $qcMode,
                'qc_total' => $qcTotal,
                'qc_logs' => $qcLogs->map(function ($log) {
                    return [
                        'id' => $log->id,
                        'qty_qc' => (float) $log->qty_qc,
                        'status_qc' => (int) $log->status_qc,
                        'is_sellable' => (int) $log->is_sellable,
                        'is_approved' => (int) $log->is_approved,
                    ];
                })->values()->all(),
                'timeline' => $timeline,
                'warnings' => $warnings,
                'blockers' => $blockers,
                'can_apply' => count($blockers) === 0,
            ],
        ];
    }

    private function applyQcAdjustment(ReceivingDetail $detail, array $data, $userId)
    {
        if ($data['qc_mode'] === 'none') {
            return;
        }

        $query = ReceivingQcLogs::whereNull('deleted_at')
            ->where('receiving_details_id', $detail->id)
            ->where('is_approved', 1);

        $log = $query->orderBy('id', 'desc')->first();
        if (!$log) {
            return;
        }

        $newQty = round((float) $log->qty_qc + (float) $data['delta'], 2);
        if ($newQty < 0) {
            return;
        }

        $log->qty_qc = $newQty;
        $log->save();
    }

    private function snapshot(Receiving $receiving, ReceivingDetail $detail, ProductMinStock $stock)
    {
        $moves = StockMove::whereNull('deleted_at')
            ->where('warehouse_id', $receiving->warehouse_id)
            ->where('product_packaging_id', $detail->product_packaging_id)
            ->where('code_transaction', 'RI-' . $receiving->code)
            ->orderBy('id')
            ->get(['id', 'code_transaction', 'stock_in', 'stock_out', 'stock_balance', 'created_at']);

        return [
            'quantity_ri' => (float) $detail->quantity_ri,
            'quantity_po' => (float) $detail->quantity_po,
            'selisih' => (float) $detail->selisih,
            'stock' => (float) $stock->quantity,
            'reserved_stock' => (float) $stock->reserved_quantity,
            'moves' => $moves->map(function ($m) {
                return [
                    'id' => $m->id,
                    'code' => $m->code_transaction,
                    'stock_in' => (float) $m->stock_in,
                    'stock_out' => (float) $m->stock_out,
                    'stock_balance' => (float) $m->stock_balance,
                    'created_at' => (string) $m->created_at,
                ];
            })->all(),
        ];
    }

    private function normalizeQty($value)
    {
        if (!is_numeric($value)) {
            return null;
        }
        return round((float) $value, 2);
    }

    private function fmt($value)
    {
        return number_format((float) $value, 2, ',', '.');
    }

    private function fail($message)
    {
        return ['ok' => false, 'message' => $message, 'data' => null];
    }
}
