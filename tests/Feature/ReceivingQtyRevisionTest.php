<?php

namespace Tests\Feature;

use App\Services\Receiving\ReceivingQtyRevisionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReceivingQtyRevisionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('receiving', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code');
            $table->tinyInteger('type')->default(0);
            $table->unsignedInteger('warehouse_id');
            $table->date('pbm_date')->nullable();
            $table->tinyInteger('status')->default(4);
            $table->unsignedInteger('acc_by')->nullable();
            $table->date('acc_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('receiving_detail', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('receiving_id');
            $table->unsignedInteger('po_id')->nullable();
            $table->string('product_packaging_id');
            $table->decimal('quantity_po', 16, 2)->default(0);
            $table->decimal('quantity_ri', 16, 2)->default(0);
            $table->decimal('selisih', 16, 2)->default(0);
            $table->string('no_batch')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('receiving_qc_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('receiving_details_id');
            $table->string('product_packaging_id');
            $table->decimal('qty_qc', 16, 2)->default(0);
            $table->tinyInteger('status_qc')->default(1);
            $table->tinyInteger('is_sellable')->default(0);
            $table->tinyInteger('is_approved')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('master_product_min_stocks', function (Blueprint $table) {
            $table->increments('id');
            $table->string('product_packaging_id');
            $table->unsignedInteger('warehouse_id');
            $table->decimal('quantity', 16, 2)->default(0);
            $table->decimal('reserved_quantity', 16, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('gudang_move_stock', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code_transaction');
            $table->unsignedInteger('warehouse_id');
            $table->string('product_packaging_id');
            $table->decimal('stock_in', 16, 4)->default(0);
            $table->decimal('stock_out', 16, 4)->default(0);
            $table->decimal('stock_balance', 16, 4)->default(0);
            $table->text('note')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        require_once database_path('migrations/2026_12_30_000001_create_receiving_qty_revisions_table.php');
        (new \CreateReceivingQtyRevisionsTable)->up();

        DB::table('receiving')->insert([
            'id' => 435, 'code' => '11SPP26L003', 'type' => 0, 'warehouse_id' => 2,
            'pbm_date' => '2026-12-11', 'status' => 4, 'created_at' => '2026-12-11 08:33:03',
            'updated_at' => '2026-12-14 09:20:45',
        ]);
        DB::table('receiving_detail')->insert([
            'id' => 2585, 'receiving_id' => 435, 'po_id' => 464,
            'product_packaging_id' => '611907034-4', 'quantity_po' => 75, 'quantity_ri' => 75,
            'selisih' => 0, 'no_batch' => '2606071',
        ]);
        DB::table('receiving_qc_logs')->insert([
            'id' => 656, 'receiving_details_id' => 2585,
            'product_packaging_id' => '611907034-4', 'qty_qc' => 75,
            'status_qc' => 1, 'is_sellable' => 1, 'is_approved' => 1,
        ]);
        DB::table('master_product_min_stocks')->insert([
            'id' => 427, 'product_packaging_id' => '611907034-4', 'warehouse_id' => 2,
            'quantity' => 14.5, 'reserved_quantity' => 0,
        ]);
        DB::table('gudang_move_stock')->insert([
            ['id' => 5343, 'code_transaction' => '6L022', 'warehouse_id' => 2, 'product_packaging_id' => '611907034-4',
             'stock_in' => 0, 'stock_out' => 7, 'stock_balance' => 11, 'created_at' => '2026-12-09 14:37:35', 'updated_at' => '2026-12-09 14:37:35'],
            ['id' => 5373, 'code_transaction' => 'RI-11SPP26L003', 'warehouse_id' => 2, 'product_packaging_id' => '611907034-4',
             'stock_in' => 75, 'stock_out' => 0, 'stock_balance' => 86, 'created_at' => '2026-12-11 09:12:59', 'updated_at' => '2026-12-11 09:12:59'],
            ['id' => 5399, 'code_transaction' => '6L041', 'warehouse_id' => 2, 'product_packaging_id' => '611907034-4',
             'stock_in' => 0, 'stock_out' => 1, 'stock_balance' => 85, 'created_at' => '2026-12-12 12:35:17', 'updated_at' => '2026-12-12 12:35:17'],
            ['id' => 5410, 'code_transaction' => '6L036', 'warehouse_id' => 2, 'product_packaging_id' => '611907034-4',
             'stock_in' => 0, 'stock_out' => 50, 'stock_balance' => 35, 'created_at' => '2026-12-14 14:54:43', 'updated_at' => '2026-12-14 14:54:43'],
            ['id' => 5464, 'code_transaction' => '6L048', 'warehouse_id' => 2, 'product_packaging_id' => '611907034-4',
             'stock_in' => 0, 'stock_out' => 5.5, 'stock_balance' => 29.5, 'created_at' => '2026-12-16 15:55:03', 'updated_at' => '2026-12-16 15:55:03'],
            ['id' => 5536, 'code_transaction' => '6L065', 'warehouse_id' => 2, 'product_packaging_id' => '611907034-4',
             'stock_in' => 0, 'stock_out' => 3, 'stock_balance' => 26.5, 'created_at' => '2026-12-18 16:18:10', 'updated_at' => '2026-12-18 16:18:10'],
            ['id' => 5568, 'code_transaction' => '6L076', 'warehouse_id' => 2, 'product_packaging_id' => '611907034-4',
             'stock_in' => 0, 'stock_out' => 3, 'stock_balance' => 23.5, 'created_at' => '2026-12-21 16:02:24', 'updated_at' => '2026-12-21 16:02:24'],
            ['id' => 5589, 'code_transaction' => '6L083', 'warehouse_id' => 2, 'product_packaging_id' => '611907034-4',
             'stock_in' => 0, 'stock_out' => 9, 'stock_balance' => 14.5, 'created_at' => '2026-12-22 16:06:53', 'updated_at' => '2026-12-22 16:06:53'],
        ]);
    }

    public function test_simulation_does_not_change_data_and_returns_timeline()
    {
        $service = new ReceivingQtyRevisionService();
        $result = $service->simulate(435, 2585, 75.5);

        $this->assertTrue($result['ok'], $result['message']);
        $this->assertSame(75.5, (float) $result['data']['new_quantity_ri']);
        $this->assertSame(0.5, (float) $result['data']['delta']);
        $this->assertSame(15.0, (float) $result['data']['new_stock']);
        $this->assertTrue($result['data']['can_apply']);
        $this->assertCount(7, $result['data']['timeline']);
        $this->assertSame(14.5, (float) DB::table('master_product_min_stocks')->where('id', 427)->value('quantity'));
        $this->assertSame(75.0, (float) DB::table('receiving_detail')->where('id', 2585)->value('quantity_ri'));
        $this->assertSame(0, DB::table('receiving_qty_revisions')->count());
    }

    public function test_apply_updates_receiving_qc_stock_and_all_following_balances()
    {
        $service = new ReceivingQtyRevisionService();
        $result = $service->apply(435, 2585, 75.5, 'Salah input qty, seharusnya 75.5 kg', 33);

        $this->assertTrue($result['ok'], $result['message']);
        $this->assertSame(75.5, (float) DB::table('receiving_detail')->where('id', 2585)->value('quantity_ri'));
        $this->assertSame(-0.5, (float) DB::table('receiving_detail')->where('id', 2585)->value('selisih'));
        $this->assertSame(75.5, (float) DB::table('receiving_qc_logs')->where('id', 656)->value('qty_qc'));
        $this->assertSame(15.0, (float) DB::table('master_product_min_stocks')->where('id', 427)->value('quantity'));

        $balances = DB::table('gudang_move_stock')->orderBy('id')->pluck('stock_balance')->map(function ($v) {
            return (float) $v;
        })->all();
        $this->assertSame([11.0, 86.5, 85.5, 35.5, 30.0, 27.0, 24.0, 15.0], $balances);
        $this->assertSame(75.5, (float) DB::table('gudang_move_stock')->where('id', 5373)->value('stock_in'));

        $revision = DB::table('receiving_qty_revisions')->first();
        $this->assertNotNull($revision);
        $this->assertSame('Salah input qty, seharusnya 75.5 kg', $revision->reason);
        $this->assertSame(33, (int) $revision->requested_by);
        $this->assertSame(33, (int) $revision->approved_by);
        $this->assertNotNull($revision->before_snapshot);
        $this->assertNotNull($revision->after_snapshot);
    }

    public function test_apply_rejects_non_acc_and_negative_stock()
    {
        $service = new ReceivingQtyRevisionService();
        DB::table('receiving')->where('id', 435)->update(['status' => 3]);
        $result = $service->apply(435, 2585, 75.5, 'Alasan revisi cukup panjang', 33);
        $this->assertFalse($result['ok']);
        $this->assertSame(75.0, (float) DB::table('receiving_detail')->where('id', 2585)->value('quantity_ri'));

        DB::table('receiving')->where('id', 435)->update(['status' => 4]);
        $result = $service->apply(435, 2585, 1, 'Alasan revisi cukup panjang', 33);
        $this->assertFalse($result['ok']);
        $this->assertSame(75.0, (float) DB::table('receiving_detail')->where('id', 2585)->value('quantity_ri'));
        $this->assertSame(14.5, (float) DB::table('master_product_min_stocks')->where('id', 427)->value('quantity'));
    }

    public function test_apply_without_qc_log_does_not_create_qc_log()
    {
        DB::table('receiving_qc_logs')->delete();
        $service = new ReceivingQtyRevisionService();
        $result = $service->apply(435, 2585, 75.5, 'Koreksi data historis tanpa log QC', 33);

        $this->assertTrue($result['ok'], $result['message']);
        $this->assertSame(0, DB::table('receiving_qc_logs')->count());
        $this->assertSame('none', DB::table('receiving_qty_revisions')->value('qc_mode'));
        $this->assertSame(15.0, (float) DB::table('master_product_min_stocks')->where('id', 427)->value('quantity'));
    }
}
