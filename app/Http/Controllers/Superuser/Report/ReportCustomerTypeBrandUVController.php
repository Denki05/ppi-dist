<?php

namespace App\Http\Controllers\Superuser\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Entities\Reports\CustomerTypeBrandReports;
use App\Entities\Reports\CustomerTypeBrandReportsLog;
use App\Exports\Reports\MatrixReportExport;
use App\Services\Report\MatrixReportBuilder;
Use App\Entities\Penjualan\SalesOrder;
use Maatwebsite\Excel\Facades\Excel;
use App\Entities\Setting\UserMenu;
use Carbon\Carbon;
use Exception;
use PDF;
use Auth;
use DB;


class ReportCustomerTypeBrandUVController extends Controller
{
    public function __construct(){
        $this->view = "superuser.report.customer_type_brand_uv.";
        $this->route = "superuser.report.customer_type_brand_uv";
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

    public function print_report(Request $request)
    {
        // Endpoint lama (Crystal) diarahkan ke generator PDF lokal.
        return $this->print_report_2($request);
    }

    public function print_report_2(Request $request)
    {
        $validated = $request->validate([
            'start' => 'required|date',
            'end' => 'required|date|after_or_equal:start',
            'type' => 'nullable|integer|in:1,2',
            'nominal' => 'nullable|integer|in:1,2',
        ]);

        $start = $validated['start'];
        $end = $validated['end'];
        $type = (int) ($validated['type'] ?? 1);
        $nominal = (int) ($validated['nominal'] ?? 1);

        $rows = CustomerTypeBrandReportsLog::whereBetween('invoice_date', [$start, $end])->get();
        $groupField = $type === 2 ? 'customer_zone' : 'customer_type';

        $matrix = MatrixReportBuilder::build($rows, $groupField);

        $data = $matrix + [
            'showNominal' => $nominal !== 2,
            'groupLabel' => $type === 2 ? 'Zona' : 'Kategori',
            'reportTitle' => $type === 2
                ? 'LAPORAN REGISTER CUSTOMER UV BY ZONE'
                : 'LAPORAN REGISTER CUSTOMER UV',
            'periodLabel' => date('d-m-Y', strtotime($start)) . ' s/d ' . date('d-m-Y', strtotime($end)),
        ];

        $pdf = PDF::loadView('superuser.report.partials.matrix_pdf', $data)
            ->setPaper('a3', 'landscape');
        $fileName = 'register-customer-uv-' . date('Ymd-His') . '.pdf';

        return $request->boolean('download') ? $pdf->download($fileName) : $pdf->stream($fileName);
    }
    public function removeDt(Request $request)
    {
        DB::table('report_customer_type_brand_history')->truncate();
        DB::table('failed_invoices_log')->truncate();

        return redirect()->back()->with('message', 'Berhasil remove data!');
    }
    public function exportReport(Request $request)
    {
        $validated = $request->validate([
            'start' => 'required|date',
            'end' => 'required|date|after_or_equal:start',
            'type' => 'nullable|integer|in:1,2',
            'nominal' => 'nullable|integer|in:1,2',
        ]);

        $start = $validated['start'];
        $end = $validated['end'];
        $type = (int) ($validated['type'] ?? 1);
        $nominal = (int) ($validated['nominal'] ?? 1);

        $rows = CustomerTypeBrandReportsLog::whereBetween('invoice_date', [$start, $end])->get();
        $groupField = $type === 2 ? 'customer_zone' : 'customer_type';

        $matrix = MatrixReportBuilder::build($rows, $groupField);

        return Excel::download(
            new MatrixReportExport(
                $matrix['groupedData'],
                $matrix['globalTotals'],
                $matrix['brands'],
                $type === 2 ? 'Zona' : 'Kategori',
                $nominal !== 2
            ),
            'register-customer-uv-' . date('Ymd-His') . '.xlsx'
        );
    }
}
