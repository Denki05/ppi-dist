<?php

namespace App\Http\Controllers\Superuser\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Entities\Setting\UserMenu;
use Illuminate\Support\Facades\DB;
use Auth;
use PDF;

class ReportEmployeePerformanceController extends Controller
{
    public function __construct(){
        $this->view = "superuser.report.employee_performance.";
        $this->route = "superuser.report.employee_performance";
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

    public function index() 
    {
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access)){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        return view($this->view."index");
    }

    public function print_report(Request $request)
    {
        $type = (int) ($request->input('type') ?: $request->input('radios-inline', 1));
        if (!$request->has('nominal') && $request->has('radios-inline-nominal')) {
            $request->merge(['nominal' => $request->input('radios-inline-nominal')]);
        }

        if ($type === 2) {
            return $this->print_officer($request);
        }

        return $this->print_pic($request);
    }

    public function print_pic(Request $request)
    {
        return $this->renderLocalPdf($request, 'pic', 'PER PIC');
    }

    public function print_officer(Request $request)
    {
        return $this->renderLocalPdf($request, 'officer', 'PER OFFICER');
    }

    /**
     * Omset sales langsung dari data DO, tanpa Crystal Report.
     */
    private function renderLocalPdf(Request $request, $column, $label)
    {
        $validated = $request->validate([
            'start' => 'required|date',
            'end' => 'required|date|after_or_equal:start',
            'nominal' => 'nullable|integer|in:1,2',
        ]);

        $start = $validated['start'];
        $end = $validated['end'];
        $showNominal = (int) ($validated['nominal'] ?? 1) !== 2;

        $rows = DB::table('penjualan_do')
            ->join('penjualan_do_item', 'penjualan_do.id', '=', 'penjualan_do_item.do_id')
            ->whereBetween('penjualan_do.created_at', [$start . ' 00:00:00', $end . ' 23:59:59'])
            ->whereNotNull('penjualan_do.' . $column)
            ->where('penjualan_do.' . $column, '<>', '')
            ->select(
                'penjualan_do.' . $column . ' AS name',
                DB::raw('SUM(penjualan_do_item.qty) AS total_qty'),
                DB::raw('SUM(penjualan_do_item.total) AS total_omset')
            )
            ->groupBy('penjualan_do.' . $column)
            ->orderBy('penjualan_do.' . $column)
            ->get();

        $data = [
            'reportTitle' => 'LAPORAN OMSET SALES ' . $label,
            'periodLabel' => date('d-m-Y', strtotime($start)) . ' s/d ' . date('d-m-Y', strtotime($end)),
            'rows' => $rows,
            'showNominal' => $showNominal,
            'grandQty' => $rows->sum('total_qty'),
            'grandOmset' => $rows->sum('total_omset'),
        ];

        $pdf = PDF::loadView('superuser.report.employee_performance.pdf', $data)
            ->setPaper('a4', 'portrait');
        $fileName = 'omset-sales-' . strtolower(str_replace(' ', '-', $label)) . '-' . date('Ymd-His') . '.pdf';

        return $request->boolean('download') ? $pdf->download($fileName) : $pdf->stream($fileName);
    }
}
