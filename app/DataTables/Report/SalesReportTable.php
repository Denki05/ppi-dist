<?php

namespace App\DataTables\Report;

use App\DataTables\Table;
use App\Entities\Master\CustomerOtherAddress;
use App\Entities\Penjualan\SalesOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use DB;

class SalesReportTable extends Table
{
    public function query(Request $request)
    {
        $startDate = $request->start_date . " 00:00:00";
        $endDate = $request->end_date . " 23:59:59";

        // Hitung ulang subtotal item per DO, sama seperti postData Register Customer:
        // SUM((price - usd_disc) * qty) * idr_rate
        $subtotalSub = DB::table('penjualan_do_item')
            ->join('penjualan_do as po_rate', 'po_rate.id', '=', 'penjualan_do_item.do_id')
            ->select(
                'penjualan_do_item.do_id',
                DB::raw('SUM((penjualan_do_item.price - penjualan_do_item.usd_disc) * penjualan_do_item.qty) * MAX(po_rate.idr_rate) AS subtotal_item')
            )
            ->groupBy('penjualan_do_item.do_id');

        // purchase_total hasil hitung ulang dari item:
        // subtotal_item - discount_1_idr - discount_2_idr - discount_idr - voucher_idr
        $purchaseTotal = 'ROUND(
            IFNULL(calc.subtotal_item, 0)
            - IFNULL(penjualan_do_details.discount_1_idr, 0)
            - IFNULL(penjualan_do_details.discount_2_idr, 0)
            - IFNULL(penjualan_do_details.discount_idr, 0)
            - IFNULL(penjualan_do_details.voucher_idr, 0)
        , 2)';

        $model = SalesOrder::leftJoin('master_customer_other_addresses', 'penjualan_so.customer_other_address_id', '=', 'master_customer_other_addresses.id')
            ->leftJoin('penjualan_do', 'penjualan_so.id', '=', 'penjualan_do.so_id')
            ->leftJoin('penjualan_do_details', 'penjualan_do.id', '=', 'penjualan_do_details.do_id')
            ->leftJoinSub($subtotalSub, 'calc', function ($join) {
                $join->on('calc.do_id', '=', 'penjualan_do.id');
            })
            ->select(
                'master_customer_other_addresses.name AS customer_name',
                'master_customer_other_addresses.text_kota AS customer_city',
                'penjualan_so.so_code AS so_code',
                'penjualan_so.so_date AS so_date',
                'penjualan_do.id AS id',
                'penjualan_do.do_code AS invoice_code',
                'penjualan_so.brand_name AS invoice_brand',
                DB::raw("SUM(CASE WHEN penjualan_do.type_transaction = 'CASH' THEN $purchaseTotal ELSE 0 END) AS invoice_cash"),
                DB::raw("SUM(CASE WHEN penjualan_do.type_transaction IN ('TEMPO', 'COD', 'MARKETPLACE') THEN $purchaseTotal ELSE 0 END) AS invoice_tempo")
            )
            ->where('penjualan_so.status', 4)
            ->where('penjualan_so.status', '!=', 7)
            ->whereBetween('penjualan_so.so_date', [$startDate, $endDate])
            ->groupBy('penjualan_do.id', 'master_customer_other_addresses.name', 'penjualan_do.do_code');

        // Filter berdasarkan customer jika diberikan
        if ($request->filled('customer')) {
            $customerInput = is_array($request->customer)
                ? $request->customer
                : explode(',', $request->customer);

            if (!in_array('all', $customerInput)) {
                $model->whereIn('penjualan_so.customer_other_address_id', $customerInput);
            }
        }

        if ($request->filled('brand')) {
            $brandInput = is_array($request->brand)
                ? $request->brand
                : explode(',', $request->brand);

            if (!in_array('all', $brandInput)) {
                $model->whereIn('penjualan_so.brand_name', $brandInput);
            }
        }

        return $model->get();
    }

    public function build(Request $request)
    {
        $table = Table::of($this->query($request));

        $table->addIndexColumn();

        $table->editColumn('so_date', function (SalesOrder $model) {
            return $model->so_date ? Carbon::parse($model->so_date)->format('d/m/Y') : '-';
        });

        $table->addColumn('combined_column', function (SalesOrder $model) {
            return $model->customer_name . ' ' . $model->customer_city;
        });

        $table->editColumn('invoice_cash', function (SalesOrder $model) {
            return 'Rp ' . number_format($model->invoice_cash, 0, ',', '.');
        });

        $table->editColumn('invoice_tempo', function (SalesOrder $model) {
            return 'Rp ' . number_format($model->invoice_tempo, 0, ',', '.');
        });

        $table->rawColumns(['combined_column']);

        return $table->make(true);
    }
}