<?php

namespace App\DataTables\Report;

use App\DataTables\Table;
use App\Entities\Finance\Invoicing;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use DB;

class PiutangFakturTable extends Table
{
    /**
     * Get query source of dataTable.
     *
     */
    private function query(Request $request)
    {
        $model = Invoicing::where('finance_invoicing.status', 1)
            ->leftJoin('finance_payable_detail', 'finance_invoicing.id', '=', 'finance_payable_detail.invoice_id')
            ->leftJoin('finance_payable', 'finance_payable_detail.payable_id', '=', 'finance_payable.id')
            ->leftJoin('master_customer_other_addresses', 'finance_invoicing.customer_other_address_id', '=', 'master_customer_other_addresses.id')
            ->leftJoin('penjualan_do', 'finance_invoicing.do_id', '=', 'penjualan_do.id')
            ->leftJoin('penjualan_so', 'penjualan_do.so_id', '=', 'penjualan_so.id')
            ->leftJoin('penjualan_do_details', 'penjualan_do.id', '=', 'penjualan_do_details.do_id')
            ->leftJoin('master_customers', 'master_customer_other_addresses.customer_id', '=', 'master_customers.id')
            ->leftJoin('penjualan_retur', 'penjualan_do.id', '=', 'penjualan_retur.do_id')
            ->leftJoin('penjualan_retur_cost', 'penjualan_retur.id', '=', 'penjualan_retur_cost.retur_id')
            ->select(
                'master_customer_other_addresses.name AS customer_name', 
                'master_customer_other_addresses.text_kota AS customer_kota',
                Schema::hasColumn('master_customer_other_addresses', 'officer')
                    ? 'master_customer_other_addresses.officer AS officer'
                    : DB::raw("'' AS officer"),
                'finance_invoicing.code AS no_faktur',
                DB::raw('
                    CASE
                        WHEN (penjualan_do_details.grand_total_idr = 
                            (COALESCE(penjualan_do_details.purchase_total_idr,0) + COALESCE(penjualan_do_details.delivery_cost_idr,0)))
                        THEN penjualan_do_details.grand_total_idr
                        ELSE (penjualan_do_details.purchase_total_idr + penjualan_do_details.delivery_cost_idr)
                    END
                AS nilai_faktur'),
                'penjualan_do_details.delivery_cost_idr AS ongkos_kirim',
                'penjualan_so.so_date AS tanggal_faktur', 
                'master_customers.tempo_limit AS tempo_limit', 
                DB::raw('IFNULL(SUM(finance_payable_detail.total), 0) AS pembayaran'),
                DB::raw('
                    CASE
                        WHEN penjualan_do_details.grand_total_idr - IFNULL(SUM(finance_payable_detail.total), 0) - COALESCE(penjualan_retur_cost.purchase_total_idr, 0) <= 0 THEN "PAID"
                        ELSE "UNPAID"
                    END AS status_faktur
                ')
            )
            ->whereBetween('penjualan_so.so_date', [$request->startDate, $request->endDate])
            ->where(function ($query) use ($request) {
                $customers = $request->customer;
                if (is_string($customers)) {
                    $customers = explode(',', $customers);
                }

                if (!empty($customers) && $customers !== 'all' && !in_array('all', (array) $customers, true)) {
                    $query->whereIn('master_customer_other_addresses.id', (array) $customers);
                }
            })
            ->where('penjualan_so.type_so', 'nonppn')
            ->groupBy('finance_invoicing.code')
            ->having('status_faktur', '=', 'UNPAID')
            ->orderBy('customer_name')
            ->orderBy('customer_kota')
            ->orderBy('no_faktur')
            ->get();

        // dd($model);
        return $model;
    }
    

    public function exportRows(Request $request)
    {
        return $this->query($request)->map(function ($model) use ($request) {
            $invoiceDate = Carbon::parse($model->tanggal_faktur);
            $dueDate = $model->tempo_limit > 0
                ? $invoiceDate->copy()->addDays($model->tempo_limit)
                : null;
            $endDate = Carbon::parse($request->endDate);
            $amount = (float) $model->nilai_faktur;
            $debt = $amount - (float) $model->pembayaran;

            return [
                'customer' => trim($model->customer_name . ' ' . $model->customer_kota),
                'invoice' => $model->no_faktur,
                'invoice_date' => $invoiceDate->format('d-m-Y'),
                'due_date' => $dueDate ? $dueDate->format('d-m-Y') : 'N/A',
                'amount' => $amount,
                'debt' => $debt,
                'tempo' => $dueDate ? $dueDate->diffInDays($endDate, false) . ' Hari' : 'N/A',
                'status' => $model->status_faktur,
            ];
        })->values();
    }

    /**
     * Build DataTable class.
     */
    public function build(Request $request)
    {
        $table = Table::of($this->query($request));

        $table->addIndexColumn();

        $table->addColumn('account_customer', function (Invoicing $model) {
            return $model->customer_name . ' ' . $model->customer_kota;
        });

        $table->editColumn('tanggal_faktur', function (Invoicing $model) {
            return [
            'display' => Carbon::parse($model->tanggal_faktur)->format('d-m-Y'),
            'timestamp' => $model->created_at
            ];
        });

        $table->addColumn('jatuh_tempo', function (Invoicing $model) {
            // Calculate due date based on tanggal_buat and tempo_limit
            $tanggalBuat = Carbon::parse($model->tanggal_faktur);
            $tempoLimit = $model->tempo_limit;  // Assuming tempo_limit is in days

            if ($tempoLimit > 0) {
                $jatuhTempo = $tanggalBuat->addDays($tempoLimit);
                return $jatuhTempo->format('d-m-Y');
            } else {
                return 'N/A';  // Handle cases where tempo_limit is 0 or negative
            }
        });

        $table->addColumn('nilai_faktur', function (Invoicing $model) {
            return $model->nilai_faktur;
        });

        $table->addColumn('hutang_asing', function (Invoicing $model) {
            return $model->nilai_faktur - $model->pembayaran;
        });

        $table->addColumn('diff_days', function (Invoicing $model) use ($request) {
            // Calculate the difference in days between jatuh_tempo and request->endDate
            $tanggalBuat = Carbon::parse($model->tanggal_faktur);
            $tempoLimit = $model->tempo_limit;
        
            if ($tempoLimit > 0) {
                $jatuhTempo = $tanggalBuat->addDays($tempoLimit);
                $endDate = Carbon::parse($request->endDate);
        
                // Calculate the difference in days
                $diffDays = $jatuhTempo->diffInDays($endDate, false); // false for signed difference
        
                return $diffDays. ' Hari';
            } else {
                return 'N/A';  // Handle cases where tempo_limit is 0 or negative
            }
        });
        
        return $table->make(true);
    }

}