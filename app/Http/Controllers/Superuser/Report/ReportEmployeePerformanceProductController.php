<?php

namespace App\Http\Controllers\Superuser\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Entities\Setting\UserMenu;
use Illuminate\Support\Facades\DB;
use Auth;
use PDF;

class ReportEmployeePerformanceProductController extends Controller
{
    public function __construct(){
        $this->view = "superuser.report.employee_performance_product.";
        $this->route = "superuser.report.employee_performance_product";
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

        $data['sales'] = DB::table('penjualan_do')->select('officer')->distinct()->get();

        return view($this->view."index", $data);
    }

    /**
     * Kinerja produk per sales dari data DO, tanpa Crystal Report.
     */
    public function printReport(Request $request)
    {
        $validated = $request->validate([
            'start' => 'required|date',
            'end' => 'required|date|after_or_equal:start',
            'sales' => 'nullable',
        ]);

        $start = $validated['start'];
        $end = $validated['end'];

        $sales = $request->input('sales', []);
        if (!is_array($sales)) {
            $sales = explode(',', (string) $sales);
        }
        $sales = array_values(array_filter(array_map(function ($item) {
            return trim((string) $item);
        }, $sales), function ($item) {
            return $item !== '' && strtolower($item) !== 'all';
        }));

        $query = DB::table('penjualan_do')
            ->join('penjualan_do_item', 'penjualan_do.id', '=', 'penjualan_do_item.do_id')
            ->leftJoin('master_products_packaging', 'penjualan_do_item.product_packaging_id', '=', 'master_products_packaging.id')
            ->leftJoin('master_products', 'master_products_packaging.product_id', '=', 'master_products.id')
            ->whereBetween('penjualan_do.created_at', [$start . ' 00:00:00', $end . ' 23:59:59'])
            ->whereNotNull('penjualan_do.officer')
            ->where('penjualan_do.officer', '<>', '');

        if (!empty($sales)) {
            $query->whereIn('penjualan_do.officer', $sales);
        }

        $rows = $query
            ->select(
                'penjualan_do.officer AS sales_name',
                'master_products.brand_name AS brand_name',
                'master_products_packaging.code AS product_code',
                'master_products_packaging.name AS product_name',
                DB::raw('SUM(penjualan_do_item.qty) AS total_qty'),
                DB::raw('SUM(penjualan_do_item.total) AS total_omset')
            )
            ->groupBy(
                'penjualan_do.officer',
                'master_products.brand_name',
                'master_products_packaging.code',
                'master_products_packaging.name'
            )
            ->orderBy('penjualan_do.officer')
            ->orderBy('master_products.brand_name')
            ->orderBy('master_products_packaging.name')
            ->get();

        $grouped = $rows->groupBy('sales_name')->map(function ($items) {
            return [
                'items' => $items,
                'total_qty' => $items->sum('total_qty'),
                'total_omset' => $items->sum('total_omset'),
            ];
        });

        $data = [
            'reportTitle' => 'LAPORAN KINERJA SALES',
            'periodLabel' => date('d-m-Y', strtotime($start)) . ' s/d ' . date('d-m-Y', strtotime($end)),
            'grouped' => $grouped,
            'grandQty' => $rows->sum('total_qty'),
            'grandOmset' => $rows->sum('total_omset'),
        ];

        $pdf = PDF::loadView('superuser.report.employee_performance_product.pdf', $data)
            ->setPaper('a4', 'landscape');
        $fileName = 'kinerja-sales-' . date('Ymd-His') . '.pdf';

        return $request->boolean('download') ? $pdf->download($fileName) : $pdf->stream($fileName);
    }
}