<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class FixMissingStock6K051 extends Command
{
    protected $signature = 'stock:fix-6k051-missing {--apply : Apply the fix (dry-run by default)}';

    protected $description = 'Fix missing stock card entries for DO 6K051 and relabel wrong entries for 6K052';

    public function handle()
    {
        $apply = (bool) $this->option('apply');

        if (!$apply) {
            $this->info('DRY-RUN MODE - No changes will be made. Use --apply to execute.');
        } else {
            $this->warn('APPLY MODE - Changes will be made to the database.');
        }

        $this->info("\n=== Fixing Stock Card Entries for 6K051 and 6K052 ===\n");

        // Step 1: Relabel wrong entries from 6K051 to 6K052
        $this->info('Step 1: Relabeling wrong entries from 6K051 to 6K052...');

        $wrongMoves = DB::table('gudang_move_stock')
            ->where('code_transaction', '6K051')
            ->whereIn('product_packaging_id', ['10656-4', '11222-4'])
            ->whereNull('deleted_at')
            ->get();

        if ($wrongMoves->isEmpty()) {
            $this->warn('No wrong entries found to relabel.');
        } else {
            $this->info("Found {$wrongMoves->count()} wrong entries:");
            foreach ($wrongMoves as $move) {
                $this->line("  - ID: {$move->id}, Pack: {$move->product_packaging_id}, Code: {$move->code_transaction}");
            }

            if ($apply) {
                DB::beginTransaction();
                try {
                    foreach ($wrongMoves as $move) {
                        DB::table('gudang_move_stock')
                            ->where('id', $move->id)
                            ->update([
                                'code_transaction' => '6K052',
                                'updated_at' => now(),
                            ]);
                    }
                    DB::commit();
                    $this->info('✓ Successfully relabeled entries to 6K052');
                } catch (\Exception $e) {
                    DB::rollBack();
                    $this->error('✗ Failed to relabel: ' . $e->getMessage());
                    return 1;
                }
            } else {
                $this->info('[DRY-RUN] Would relabel ' . $wrongMoves->count() . ' entries from 6K051 to 6K052');
            }
        }

        // Step 2: Create missing stock card entries for 6K051
        $this->info("\nStep 2: Creating missing stock card entries for 6K051...");

        $do1 = DB::table('penjualan_do')->where('do_code', '6K051')->first();
        $items1 = DB::table('penjualan_do_item')->where('do_id', $do1->id)->get();

        $missingEntries = [];
        foreach ($items1 as $item) {
            $existing = DB::table('gudang_move_stock')
                ->where('code_transaction', '6K051')
                ->where('warehouse_id', $do1->warehouse_id)
                ->where('product_packaging_id', $item->product_packaging_id)
                ->whereNull('deleted_at')
                ->exists();

            if (!$existing) {
                $missingEntries[] = [
                    'pack_id' => $item->product_packaging_id,
                    'qty' => (float) $item->qty,
                ];
            }
        }

        if (empty($missingEntries)) {
            $this->warn('No missing entries found for 6K051.');
        } else {
            $this->info("Found " . count($missingEntries) . " missing entries:");
            foreach ($missingEntries as $entry) {
                $this->line("  - Pack: {$entry['pack_id']}, Qty: {$entry['qty']}");
            }

            if ($apply) {
                DB::beginTransaction();
                try {
                    foreach ($missingEntries as $entry) {
                        // Get timestamp from stock deduction log
                        $log = DB::table('do_stock_deduction_logs')
                            ->where('do_id', $do1->id)
                            ->where('product_packaging_id', $entry['pack_id'])
                            ->where('status', 2)
                            ->first();

                        $transactionDate = $log ? Carbon::parse($log->updated_at) : now();

                        // Saldo basis = baris terakhir SEBELUM tanggal transaksi (bukan saldo terakhir saat ini),
                        // supaya baris backdate tidak merusak rantai saldo kartu stok.
                        $lastMove = DB::table('gudang_move_stock')
                            ->where('warehouse_id', $do1->warehouse_id)
                            ->where('product_packaging_id', $entry['pack_id'])
                            ->whereNull('deleted_at')
                            ->where('created_at', '<=', $transactionDate)
                            ->orderBy('created_at', 'desc')
                            ->orderBy('id', 'desc')
                            ->first();

                        $lastBalance = $lastMove ? (float) $lastMove->stock_balance : 0.0;
                        $newBalance = $lastBalance - $entry['qty'];

                        DB::table('gudang_move_stock')->insert([
                            'warehouse_id' => $do1->warehouse_id,
                            'product_packaging_id' => $entry['pack_id'],
                            'code_transaction' => '6K051',
                            'stock_in' => 0,
                            'stock_out' => $entry['qty'],
                            'stock_balance' => $newBalance,
                            'note' => 'Koreksi kartu stok DO 6K051 - ' . $entry['pack_id'],
                            'created_at' => $transactionDate,
                            'updated_at' => now(),
                        ]);

                        $this->line("  ✓ Created entry for {$entry['pack_id']}: Balance {$lastBalance} -> {$newBalance}");
                    }

                    // Recalculate rantai saldo sesudah baris baru agar kartu stok tetap nyambung
                    foreach ($missingEntries as $entry) {
                        $chain = DB::table('gudang_move_stock')
                            ->where('warehouse_id', $do1->warehouse_id)
                            ->where('product_packaging_id', $entry['pack_id'])
                            ->whereNull('deleted_at')
                            ->orderBy('created_at', 'asc')
                            ->orderBy('id', 'asc')
                            ->get(['id', 'stock_in', 'stock_out', 'stock_balance']);

                        $running = 0;
                        foreach ($chain as $m) {
                            $running += ((float) $m->stock_in - (float) $m->stock_out);
                            if (abs((float) $m->stock_balance - $running) > 0.001) {
                                DB::table('gudang_move_stock')
                                    ->where('id', $m->id)
                                    ->update(['stock_balance' => $running, 'updated_at' => now()]);
                            }
                        }
                    }
                    DB::commit();
                    $this->info('✓ Successfully created missing stock card entries for 6K051');
                } catch (\Exception $e) {
                    DB::rollBack();
                    $this->error('✗ Failed to create entries: ' . $e->getMessage());
                    return 1;
                }
            } else {
                $this->info('[DRY-RUN] Would create ' . count($missingEntries) . ' stock card entries for 6K051');
            }
        }

        // Step 3: Verification
        $this->info("\nStep 3: Verification...");

        $moves1 = DB::table('gudang_move_stock')
            ->where('code_transaction', '6K051')
            ->whereNull('deleted_at')
            ->count();

        $moves2 = DB::table('gudang_move_stock')
            ->where('code_transaction', '6K052')
            ->whereNull('deleted_at')
            ->count();

        $this->info("Stock moves for 6K051: $moves1 (expected: 6)");
        $this->info("Stock moves for 6K052: $moves2 (expected: 2)");

        if ($apply) {
            if ($moves1 == 6 && $moves2 == 2) {
                $this->info("\n✓ Fix completed successfully!");
                return 0;
            } else {
                $this->error("\n✗ Verification failed. Expected 6 moves for 6K051 and 2 for 6K052.");
                return 1;
            }
        } else {
            $this->info("\n[Dry-run complete. Run with --apply to execute changes.]");
            return 0;
        }
    }
}
