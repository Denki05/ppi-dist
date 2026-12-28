<?php

namespace App\Http\Controllers\Superuser\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Entities\Reports\CustomerTypeBrandReports;
Use App\Entities\Penjualan\SalesOrder;
use App\Entities\Setting\UserMenu;
use App\Exports\Reports\MatrixReportExport;
use App\Services\Report\MatrixReportBuilder;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Exception;
use Auth;
use DB;
use PDF;


class ReportCustomerTypeBrandController extends Controller
{
    public function __construct(){
        $this->view = "superuser.report.customer_type_brand.";
        $this->route = "superuser.report.customer_type_brand";
        $this->user_menu = new UserMenu;
        $this->access = null;
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            $access = $this->user_menu;
            $access = $access->where('user_id',$user->id)
                             ->whereHas('menu',function($query2){
                                $query2->where('route_name',$this->route);
                             })
                             ->first();
            $this->access = $access;
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        // Check if the user is a superuser and has access
        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access)) {
                return redirect()->route('superuser.index')->with('error', 'Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        // Retrieve the data
        $data['data'] = CustomerTypeBrandReports::first();

        // Get the current year
        $currentYear = Carbon::now()->year;

        // Array with month names
        $months = [
            'January', 'February', 'March', 'April', 'May', 'June',
            'July', 'August', 'September', 'October', 'November', 'December'
        ];

        // Prepare month options array
        $monthOptions = [];
        foreach ($months as $index => $month) {
            $monthOptions[] = [
                'value' => $index + 1, // month index (1 to 12)
                'label' => $month // Month name with year
            ];
        }

        // Pass month options to the view along with other data
        $data['monthOptions'] = $monthOptions;

        // Return the view with the data
        return view($this->view . "index", $data);
    }


    public function postData(Request $request)
    {
        try {
            $start = $request->query('period_from');
            $end   = $request->query('period_to');

            if (!$start || !$end) {
                return redirect()->back()->with('error', 'Error: Rentang tanggal harus diisi.');
            }

            $startDate = Carbon::parse($start)->startOfDay();
            $endDate   = Carbon::parse($end)->endOfDay();

            // ==========================================================
            // Sub-query: hitung ulang subtotal_item per DO dari item asli
            // subtotal_item = SUM((price - usd_disc) * qty) * idr_rate
            // ==========================================================
            $subtotalSub = DB::table('penjualan_do_item')
                ->join('penjualan_do', 'penjualan_do.id', '=', 'penjualan_do_item.do_id')
                ->select(
                    'penjualan_do_item.do_id',
                    DB::raw('SUM((penjualan_do_item.price - penjualan_do_item.usd_disc) * penjualan_do_item.qty) * MAX(penjualan_do.idr_rate) AS subtotal_item')
                )
                ->groupBy('penjualan_do_item.do_id');

            $logSummary = [
                'total'     => 0,
                'mismatch'  => 0,
                'matched'   => 0,
            ];

            DB::table('penjualan_do')
                ->leftJoin('penjualan_do_details', 'penjualan_do_details.do_id', '=', 'penjualan_do.id')
                ->leftJoin('penjualan_do_item', 'penjualan_do_item.do_id', '=', 'penjualan_do.id')
                ->leftJoin('penjualan_so', 'penjualan_do.so_id', '=', 'penjualan_so.id')
                ->leftJoin('master_customer_other_addresses', 'penjualan_do.customer_other_address_id', '=', 'master_customer_other_addresses.id')
                ->leftJoin('master_customers', 'master_customer_other_addresses.customer_id', '=', 'master_customers.id')
                ->leftJoin('master_customer_categories', 'master_customers.category_id', '=', 'master_customer_categories.id')
                ->joinSub($subtotalSub, 'calc', function ($join) {
                    $join->on('calc.do_id', '=', 'penjualan_do.id');
                })
                ->select(
                    DB::raw('SUM(penjualan_do_item.qty) AS invoice_qty'),
                    'master_customers.id AS customerID',
                    'master_customer_other_addresses.id AS otherAddressID',
                    'master_customer_other_addresses.name AS customer_name',
                    'master_customer_other_addresses.officer AS officer',
                    'master_customer_categories.name AS customer_type',
                    'master_customer_other_addresses.text_kota AS customer_kota',
                    'master_customer_other_addresses.text_provinsi AS customer_provinsi',
                    'master_customer_other_addresses.zone AS customer_zone',
                    'penjualan_do.do_code AS invoice_code',
                    'penjualan_so.so_date AS invoice_date',
                    'penjualan_so.brand_name AS invoice_brand',
                    'penjualan_so.type_so AS invoice_type',
                    'penjualan_do_details.delivery_cost_idr AS invoice_delivery_order_cost',
                    'penjualan_do_details.discount_1_idr AS discount_1_idr',
                    'penjualan_do_details.discount_2_idr AS discount_2_idr',
                    'penjualan_do_details.discount_idr AS discount_idr',
                    'penjualan_do_details.voucher_idr AS voucher_idr',
                    'penjualan_do_details.purchase_total_idr AS old_purchase_total_idr',
                    'penjualan_do_details.grand_total_idr AS old_grand_total_idr',
                    DB::raw('MAX(calc.subtotal_item) AS subtotal_item')
                )
                ->where('penjualan_do.status', 6)
                ->whereBetween('penjualan_so.so_date', [$startDate, $endDate])
                ->where(function ($query) {
                    $query->where('master_customers.status', 1)
                        ->orWhere('master_customers.existence', 1);
                })
                ->groupBy('penjualan_do.do_code')
                ->orderBy('penjualan_do.do_code')
                ->chunk(100, function ($results) use (&$logSummary) {
                    foreach ($results as $row) {

                        // ===== Hitung ulang persis seperti pembuatan invoice =====
                        $subtotal_item = $row->subtotal_item ?? 0;
                        $discount_1    = $row->discount_1_idr ?? 0;
                        $discount_2    = $row->discount_2_idr ?? 0;
                        $discount_tbh  = $row->discount_idr ?? 0;
                        $voucher       = $row->voucher_idr ?? 0;
                        $delivery      = $row->invoice_delivery_order_cost ?? 0;

                        $purchase_total = $subtotal_item
                            - $discount_1
                            - $discount_2
                            - $discount_tbh
                            - $voucher;

                        $grand_total = $purchase_total + $delivery;

                        // ===== Bandingkan dengan nilai lama yang tersimpan =====
                        $old_purchase = $row->old_purchase_total_idr ?? 0;
                        $old_grand    = $row->old_grand_total_idr ?? 0;

                        $selisih_purchase = round($purchase_total - $old_purchase, 2);
                        $selisih_grand    = round($grand_total - $old_grand, 2);

                        $isMismatch = (abs($selisih_purchase) > 1 || abs($selisih_grand) > 1);

                        $logSummary['total']++;
                        $isMismatch ? $logSummary['mismatch']++ : $logSummary['matched']++;

                        // ===== Log detail per nota =====
                        Log::channel('single')->info('[POST DATA] ' . $row->invoice_code, [
                            'subtotal_item'      => $subtotal_item,
                            'discount_1_idr'     => $discount_1,
                            'discount_2_idr'     => $discount_2,
                            'discount_idr'       => $discount_tbh,
                            'voucher_idr'        => $voucher,
                            'delivery_cost_idr'  => $delivery,
                            'purchase_total_NEW' => round($purchase_total, 2),
                            'purchase_total_OLD' => $old_purchase,
                            'selisih_purchase'   => $selisih_purchase,
                            'grand_total_NEW'    => round($grand_total, 2),
                            'grand_total_OLD'    => $old_grand,
                            'selisih_grand'      => $selisih_grand,
                            'status'             => $isMismatch ? 'MISMATCH' : 'OK',
                        ]);

                        // ===== Simpan ke report (tetap pakai hasil hitung ulang) =====
                        $attributes = ['invoice_code' => $row->invoice_code];

                        $values = [
                            'customer_id'                   => $row->customerID,
                            'other_address_id'              => $row->otherAddressID,
                            'customer_name'                 => $row->customer_name,
                            // 'officer'                       => $row->officer,
                            'customer_type'                 => $row->customer_type,
                            'customer_kota'                 => $row->customer_kota,
                            'customer_provinsi'             => $row->customer_provinsi,
                            'customer_zone'                 => $row->customer_zone,
                            'invoice_date'                  => $row->invoice_date,
                            'invoice_brand'                 => $row->invoice_brand,
                            'invoice_type'                  => $row->invoice_type,
                            'invoice_qty'                   => $row->invoice_qty ?? 0,
                            'invoice_purchase'               => round($purchase_total, 2),
                            'invoice_delivery_order_cost'   => $delivery,
                            'created_at'                    => now(),
                            'updated_at'                    => now(),
                        ];

                        $report = CustomerTypeBrandReports::firstOrNew($attributes);
                        $report->fill($values);
                        $report->save();
                    }
                });

            // ===== Ringkasan akhir =====
            Log::channel('single')->info('[POST DATA] SUMMARY', $logSummary);

            return redirect()->back()->with(
                'message',
                "Berhasil Sync data! Total: {$logSummary['total']}, Cocok: {$logSummary['matched']}, Selisih: {$logSummary['mismatch']}. Cek storage/logs/laravel.log untuk detail."
            );
        } catch (\Exception $e) {
            Log::error('Sync data failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function print_report(Request $request)
    {
        $validatedData = $request->validate([
            'start' => 'required|date',
            'end' => 'required|date|after_or_equal:start',
            'type' => 'nullable|integer|in:1,2',
            'nominal' => 'nullable|integer|in:1,2',
        ]);

        $data = $this->buildLocalReportData(
            $validatedData['start'],
            $validatedData['end'],
            (int) ($validatedData['type'] ?? 1),
            (int) ($validatedData['nominal'] ?? 1)
        );

        return $this->renderLocalPdf($data, $request->boolean('download'));
    }

    public function removeDt(Request $request)
    {
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        DB::table('report_customer_type_brand')
            ->whereMonth('invoice_date', $currentMonth)
            ->whereYear('invoice_date', $currentYear)
            ->delete();

        return redirect()->back()->with('message', 'Berhasil remove data!');
    }

    public function exportReport(Request $request)
    {
        $validatedData = $request->validate([
            'start' => 'required|date',
            'end' => 'required|date|after_or_equal:start',
            'type' => 'required|integer|in:1,2',
            'nominal' => 'required|integer|in:1,2',
            'action' => 'required|string|in:print,excel',
        ]);

        $data = $this->buildLocalReportData(
            $validatedData['start'],
            $validatedData['end'],
            (int) $validatedData['type'],
            (int) $validatedData['nominal']
        );

        if ($validatedData['action'] === 'print') {
            return $this->renderLocalPdf($data);
        }

        $fileName = 'register-customer-' . date('Ymd-His') . '.xlsx';

        return Excel::download(
            new MatrixReportExport(
                $data['groupedData'],
                $data['globalTotals'],
                $data['brands'],
                $data['groupLabel'],
                $data['showNominal']
            ),
            $fileName
        );
    }

    /**
     * Data laporan Register Customer langsung dari tabel report, tanpa
     * Crystal Report. Dipakai untuk PDF dan Excel agar isinya konsisten.
     */
    private function buildLocalReportData($start, $end, $type, $nominal)
    {
        $rows = CustomerTypeBrandReports::whereBetween('invoice_date', [$start, $end])->get();

        $groupField = $type === 2 ? 'customer_zone' : 'customer_type';
        $groupLabel = $type === 2 ? 'Zona' : 'Kategori';

        $matrix = MatrixReportBuilder::build($rows, $groupField);

        $matrix['showNominal'] = $nominal === 1;
        $matrix['groupLabel'] = $groupLabel;
        $matrix['reportTitle'] = $type === 2
            ? 'LAPORAN REGISTER CUSTOMER BY ZONE'
            : 'LAPORAN REGISTER CUSTOMER TYPE BRAND';
        $matrix['periodLabel'] = date('d-m-Y', strtotime($start)) . ' s/d ' . date('d-m-Y', strtotime($end));

        return $matrix;
    }

    private function renderLocalPdf(array $data, $download = false)
    {
        $pdf = PDF::loadView('superuser.report.partials.matrix_pdf', $data)
            ->setPaper('a3', 'landscape');

        $fileName = 'register-customer-' . date('Ymd-His') . '.pdf';

        return $download ? $pdf->download($fileName) : $pdf->stream($fileName);
    }

    public function export_officer(Request $request)
    {
        $validated = $request->validate([
            'start' => 'required|date',
            'end' => 'required|date|after_or_equal:start',
            'officer' => 'nullable|string',
            'officer_name' => 'nullable|string',
        ]);

        $start = $validated['start'];
        $end = $validated['end'];
        $officerName = $validated['officer_name'] ?? ($validated['officer'] ?? 'All');
        if ($officerName === null || trim($officerName) === '') {
            $officerName = 'All';
        }

        $query = CustomerTypeBrandReports::whereBetween('invoice_date', [$start, $end]);
        if (strtolower($officerName) !== 'all') {
            $query->where('officer', $officerName);
        }

        $matrix = MatrixReportBuilder::build($query->get(), 'customer_type');
        $data = $matrix + [
            'showNominal' => true,
            'groupLabel' => 'Kategori',
            'reportTitle' => 'LAPORAN REGISTER CUSTOMER - OFFICER ' . strtoupper($officerName),
            'periodLabel' => date('d-m-Y', strtotime($start)) . ' s/d ' . date('d-m-Y', strtotime($end)),
        ];

        $fileName = 'officer_report_' . time() . '.pdf';
        $filePath = public_path("report/{$fileName}");

        if (!is_dir(public_path('report'))) {
            mkdir(public_path('report'), 0775, true);
        }

        PDF::loadView('superuser.report.partials.matrix_pdf', $data)
            ->setPaper('a3', 'landscape')
            ->save($filePath);

        return response()->json([
            'success' => true,
            'pdf_url' => asset("report/{$fileName}"),
        ]);
    }
}
