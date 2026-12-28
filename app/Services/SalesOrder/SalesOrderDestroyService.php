<?php

namespace App\Services\SalesOrder;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Entities\Penjualan\SalesOrder;
use App\Entities\Penjualan\SalesOrderItem;
use App\Entities\Penjualan\PackingOrder;
use App\Entities\Penjualan\PackingOrderItem;
use App\Entities\Penjualan\PackingOrderDetail;
use App\Entities\Penjualan\PackingOrderCost;
use App\Entities\Penjualan\PackingOrderLogPrint;
use App\Entities\Penjualan\DeliveryOrderMutationItem;
use App\Helper\LogActivity;

class SalesOrderDestroyService
{
    public function destroy($salesOrder)
    {
        $update = SalesOrder::where('id', $salesOrder->id)->update(['deleted_by' => Auth::id()]);
        $destroy = SalesOrder::where('id', $salesOrder->id)->delete();

        $so_item = SalesOrderItem::where('so_id', $salesOrder->id)->get();

        foreach ($so_item as $value) {
            $check_do_item = PackingOrderItem::where('so_item_id', $value->id)->first();
            $check_do_mutation_item = DeliveryOrderMutationItem::where('so_item_id', $value->id)->first();
            if ($check_do_item || $check_do_mutation_item) {
                return ['success' => false, 'message' => 'Gagal menghapus Item. Item SO ini sudah digunakan di Packing Order / Delivery Order Mutation'];
            }
        }

        $destroy_item = SalesOrderItem::where('so_id', $salesOrder->id)->delete();

        return ['success' => true, 'message' => 'Success'];
    }

    public function destroyItem($request)
    {
        $request->validate(['id' => 'required']);
        $post = $request->all();

        $check_do_item = PackingOrderItem::where('so_item_id', $post["id"])->first();
        $check_do_mutation_item = DeliveryOrderMutationItem::where('so_item_id', $post["id"])->first();

        if ($check_do_item || $check_do_mutation_item) {
            return ['success' => false, 'message' => 'Gagal menghapus SO. Item di SO sudah digunakan di Packing Order / Delivery Order Mutation'];
        }

        $update = SalesOrderItem::where('id', $post["id"])->update(['deleted_by' => Auth::id()]);
        $destroy = SalesOrderItem::where('id', $post["id"])->delete();

        return ['success' => true, 'message' => 'Item berhasil dihapus'];
    }

    public function destroyLanjutan($salesOrder)
    {
        $dos = PackingOrder::where('so_id', $salesOrder->id)->get();

        // DO berstatus selain Revisi (7) berarti invoice/pengiriman masih
        // berjalan -> SO tidak boleh dihapus. DO Revisi = invoice batal dan
        // SO dikembalikan ke status LANJUTAN, jadi aman dihapus bersama SO.
        $hasActiveDo = $dos->contains(function ($do) {
            return (int) $do->status !== 7;
        });

        if ($hasActiveDo || ($salesOrder->count_rev > 0 && $dos->isEmpty())) {
            return ['success' => false, 'message' => 'Invoice sudah terbuat!'];
        }

        DB::beginTransaction();
        try {
            foreach ($dos as $do) {
                PackingOrderItem::where('do_id', $do->id)->delete();
                PackingOrderDetail::where('do_id', $do->id)->delete();
                PackingOrderCost::where('do_id', $do->id)->delete();
                PackingOrderLogPrint::where('do_id', $do->id)->delete();
                $do->delete();
            }

            $salesOrder->deleted_by = Auth::id();
            foreach ($salesOrder->so_detail as $detail) {
                SalesOrderItem::where('id', $detail->id)->delete();
            }
            $salesOrder->delete();

            LogActivity::addToLog('Deleted SO-Lanjutan: ' . $salesOrder->so_code);
            DB::commit();
            return ['success' => true, 'message' => 'Success'];
        } catch (\Throwable $e) {
            DB::rollBack();
            return ['success' => false, 'message' => 'Gagal menghapus SO: ' . $e->getMessage()];
        }
    }
}
