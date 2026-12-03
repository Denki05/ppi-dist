<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$warehouse_id = 2;

echo "=== CHECKING STOCK AFTER DUMMY RECEIVING ID 432 ===\n\n";

// Cek receiving ID 432
$receiving = DB::table('receiving')->where('id', 432)->first();
if ($receiving) {
    echo "Receiving ID 432 found:\n";
    echo "  Code: {$receiving->code}\n";
    echo "  Date: {$receiving->pbm_date}\n";
    echo "  Warehouse ID: {$receiving->warehouse_id}\n";
    echo "  Status: {$receiving->status}\n";
    echo "  Created: {$receiving->created_at}\n\n";
} else {
    echo "Receiving ID 432 NOT FOUND\n\n";
}

// Cek receiving detail untuk ID 432
$receiving_details = DB::table('receiving_detail')->where('receiving_id', 432)->get();
echo "Receiving details for ID 432: " . $receiving_details->count() . "\n";
foreach ($receiving_details as $detail) {
    echo "  - Pack ID: {$detail->product_packaging_id}, Qty RI: {$detail->quantity_ri}\n";
}
echo "\n";

// Cek semua produk 6K051 & 6K052
$all_products = [
    '6K051' => [
        '651410010-4' => 1.00,
        '641511026-4' => 0.50,
        '641609040-4' => 0.50,
        '12030/4-4' => 0.50,
        '651503014-4' => 0.50, // Silver C
        '641804001-4' => 0.50,
    ],
    '6K052' => [
        '10656-4' => 0.50, // Haramis
        '11222-4' => 0.50, // Malaki Muzaffar
    ]
];

foreach ($all_products as $do_code => $products) {
    echo "--- DO $do_code ---\n";
    foreach ($products as $pack_id => $expected_qty) {
        echo "\nProduct: $pack_id (Expected deduction: $expected_qty)\n";

        // Current physical stock (index)
        $physical = DB::table('master_product_min_stocks')
            ->where('warehouse_id', $warehouse_id)
            ->where('product_packaging_id', $pack_id)
            ->first();

        if ($physical) {
            echo "  Physical Stock (Index): {$physical->quantity}\n";
        } else {
            echo "  Physical Stock: NOT FOUND\n";
            continue;
        }

        // Current ledger balance (from latest stock move)
        $last_move = DB::table('gudang_move_stock')
            ->where('warehouse_id', $warehouse_id)
            ->where('product_packaging_id', $pack_id)
            ->whereNull('deleted_at')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        if ($last_move) {
            echo "  Ledger Balance (Latest): {$last_move->stock_balance}\n";
            echo "  Last Move Date: {$last_move->created_at}\n";
            echo "  Last Move Code: {$last_move->code_transaction}\n";
        } else {
            echo "  Ledger Balance: NO MOVES\n";
        }

        // Check if this product has stock move for this DO
        $do_move = DB::table('gudang_move_stock')
            ->where('code_transaction', $do_code)
            ->where('warehouse_id', $warehouse_id)
            ->where('product_packaging_id', $pack_id)
            ->whereNull('deleted_at')
            ->first();

        if ($do_move) {
            echo "  Has stock move for $do_code: YES (Out: {$do_move->stock_out}, In: {$do_move->stock_in}, Date: {$do_move->created_at})\n";
        } else {
            echo "  Has stock move for $do_code: NO\n";
        }

        // Calculate gap
        $last_balance = $last_move ? (float)$last_move->stock_balance : 0;
        $physical_qty = (float)$physical->quantity;
        $gap = $physical_qty - $last_balance;

        echo "  Gap (Physical - Ledger): $gap " . (abs($gap) < 0.0001 ? '✓ OK' : '✗ MISMATCH') . "\n";
    }
    echo "\n";
}

// Cek khusus Silver C December 2026
echo "\n=== SILVER C (651503014-4) DECEMBER 2026 DETAIL ===\n";
$silver_pack = '651503014-4';

$dec_moves = DB::table('gudang_move_stock')
    ->where('warehouse_id', $warehouse_id)
    ->where('product_packaging_id', $silver_pack)
    ->whereNull('deleted_at')
    ->whereMonth('created_at', 12)
    ->whereYear('created_at', 2026)
    ->orderBy('created_at')
    ->orderBy('id')
    ->get();

echo "December 2026 moves: " . $dec_moves->count() . "\n";

$nov_last = DB::table('gudang_move_stock')
    ->where('warehouse_id', $warehouse_id)
    ->where('product_packaging_id', $silver_pack)
    ->whereNull('deleted_at')
    ->where('created_at', '<', '2026-12-01')
    ->orderBy('created_at', 'desc')
    ->orderBy('id', 'desc')
    ->first();

$running_balance = $nov_last ? (float)$nov_last->stock_balance : 0;
echo "November end balance: $running_balance\n\n";

echo "December movements:\n";
foreach ($dec_moves as $move) {
    $running_balance += (float)$move->stock_in - (float)$move->stock_out;
    echo "  {$move->created_at} ({$move->code_transaction}): In: {$move->stock_in}, Out: {$move->stock_out}, Balance: {$move->stock_balance}, Running: $running_balance\n";
}

echo "\nDecember end balance should be: $running_balance\n";

// Cek apakah ada RI-11SPP26L001
echo "\n=== CHECK FOR RI-11SPP26L001 ===\n";
$ri_move = DB::table('gudang_move_stock')
    ->where('code_transaction', 'RI-11SPP26L001')
    ->where('product_packaging_id', $silver_pack)
    ->whereNull('deleted_at')
    ->first();

if ($ri_move) {
    echo "✓ Found RI-11SPP26L001:\n";
    echo "  ID: {$ri_move->id}\n";
    echo "  Warehouse: {$ri_move->warehouse_id}\n";
    echo "  Pack: {$ri_move->product_packaging_id}\n";
    echo "  In: {$ri_move->stock_in}\n";
    echo "  Out: {$ri_move->stock_out}\n";
    echo "  Balance: {$ri_move->stock_balance}\n";
    echo "  Created: {$ri_move->created_at}\n";
} else {
    echo "✗ RI-11SPP26L001 NOT FOUND in database\n";
}
