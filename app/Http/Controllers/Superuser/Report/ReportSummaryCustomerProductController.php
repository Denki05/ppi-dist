<?php

namespace App\Http\Controllers\Superuser\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Entities\Master\CustomerOtherAddress;
use App\Entities\Master\BrandLokal;
use App\Entities\Master\ProductPack;
use App\Entities\Setting\UserMenu;
use App\Services\MenuAccessService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Auth;
use Exception;

class ReportSummaryCustomerProductController extends Controller
{
    public function __construct()
    {
        $this->view = "superuser.report.summary_customer_product.";
        $this->route = "superuser.report.summary_customer_product";
        $this->user_menu = new UserMenu;
        $this->access = null;
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            $access = $this->user_menu;
            $access = $access->where('user_id', $user->id)
                             ->whereHas('menu', function ($query2) {
                                 $query2->where('route_name', $this->route);
                             })
                             ->first();
            $this->access = $access;
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access)) {
                return redirect()->route('superuser.index')->with('error', 'Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $data['customers'] = CustomerOtherAddress::get();
        $data['brand'] = BrandLokal::get();

        return view('superuser.report.summary_customer_product.index', $data);
    }

    public function getProductsByBrand(Request $request)
    {
        if ($request->ajax()) {
            if (!MenuAccessService::canSeeRoute(Auth::user(), $this->route . '.index')) {
                return response()->json(['message' => 'Forbidden'], 403);
            }

            $brands = array_values(array_filter((array) $request->input('brand', []), function ($v) {
                return $v !== '' && $v !== null && $v !== 'all';
            }));
            if (empty($brands)) {
                return response()->json([]);
            }

            $products = ProductPack::leftJoin('master_products', 'master_products_packaging.product_id', '=', 'master_products.id')
                ->leftJoin('master_packaging', 'master_products_packaging.packaging_id', '=', 'master_packaging.id')
                ->select(
                    'master_products_packaging.id as product_id',
                    'master_products_packaging.code as product_code',
                    'master_products_packaging.name as product_name',
                    'master_packaging.pack_name as product_kemasan'
                )
                ->whereIn('master_products.brand_name', $brands)
                ->get();

            return response()->json($products);
        }

        return response()->json(['error' => 'Invalid Request'], 400);
    }

    public function print_report(Request $request)
    {
        // Query + render PDF; limit memori ditangani di renderLocalPdf.
        @ini_set('memory_limit', '512M');

        $validator = Validator::make($request->all(), [
            'start' => 'required|date',
            'end' => 'required|date|after_or_equal:start',
            'customer' => 'nullable',
            'product' => 'nullable',
            'brand' => 'nullable',
            'non_bulan' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 400);
        }

        $start = $request->input('start');
        $end = $request->input('end');
        $customers = $this->normalizeFilter($request->input('customer'));
        $products = $this->normalizeFilter($request->input('product'));
        $brands = $this->normalizeFilter($request->input('brand'));
        $withMonth = (string) $request->input('non_bulan', '0') !== '1';

        $query = DB::table('penjualan_so')
            ->join('penjualan_so_item', 'penjualan_so.id', '=', 'penjualan_so_item.so_id')
            ->leftJoin('master_customer_other_addresses', 'penjualan_so.customer_other_address_id', '=', 'master_customer_other_addresses.id')
            ->leftJoin('master_products_packaging', 'penjualan_so_item.product_packaging_id', '=', 'master_products_packaging.id')
            ->leftJoin('master_products', 'master_products_packaging.product_id', '=', 'master_products.id')
            ->where('penjualan_so.status', 4)
            ->whereBetween('penjualan_so.so_date', [$start . ' 00:00:00', $end . ' 23:59:59']);

        if (!empty($customers)) {
            $query->whereIn('penjualan_so.customer_other_address_id', $customers);
        }
        if (!empty($brands)) {
            $query->whereIn('master_products.brand_name', $brands);
        }
        if (!empty($products)) {
            $query->whereIn('master_products_packaging.id', $products);
        }

        $monthSelect = $withMonth
            ? DB::raw('MONTH(penjualan_so.so_date) AS bulan')
            : DB::raw('0 AS bulan');

        $rows = $query
            ->select(
                'master_customer_other_addresses.name AS customer_name',
                'master_customer_other_addresses.text_kota AS customer_kota',
                'master_products.brand_name AS brand_name',
                'master_products_packaging.code AS product_code',
                'master_products_packaging.name AS product_name',
                $monthSelect,
                DB::raw('SUM(penjualan_so_item.qty_worked) AS qty'),
                DB::raw('SUM(penjualan_so_item.price * penjualan_so_item.qty_worked) AS omset')
            )
            ->groupBy(
                'master_customer_other_addresses.name',
                'master_customer_other_addresses.text_kota',
                'master_products.brand_name',
                'master_products_packaging.code',
                'master_products_packaging.name'
            );

        if ($withMonth) {
            $rows->groupBy(DB::raw('MONTH(penjualan_so.so_date)'));
        }

        $rows = $rows->orderBy('master_customer_other_addresses.name')
            ->orderBy('master_products.brand_name')
            ->orderBy('master_products_packaging.name')
            ->get();

        $grouped = $rows->groupBy('customer_name')->map(function ($items) {
            return [
                'customer_kota' => $items->first()->customer_kota,
                'items' => $items,
                'total_qty' => $items->sum('qty'),
                'total_omset' => $items->sum('omset'),
            ];
        });

        $data = [
            'reportTitle' => 'SUMMARY CUSTOMER - PRODUK',
            'periodLabel' => date('d-m-Y', strtotime($start)) . ' s/d ' . date('d-m-Y', strtotime($end)),
            'withMonth' => $withMonth,
            'grouped' => $grouped,
            'grandQty' => $rows->sum('qty'),
            'grandOmset' => $rows->sum('omset'),
        ];

        return $this->renderLocalPdf($data, $request->boolean('download'));
    }

    /**
     * Render Summary Customer - Produk dengan TCPDF.
     *
     * Dompdf kehabisan memori untuk laporan ini saat periode panjang
     * (ribuan baris), sedangkan TCPDF mampu menulis tabel besar dengan
     * memori jauh lebih rendah.
     */
    private function renderLocalPdf(array $data, $download = false)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $esc = function ($value) {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };
        $months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $columns = $data['withMonth'] ? 7 : 6;

        $html = '<h2 style="text-align:center;font-size:14pt;font-weight:bold;">'
            . $esc($data['reportTitle']) . '</h2>'
            . '<p style="text-align:center;font-size:9pt;">Periode: '
            . $esc($data['periodLabel']) . '</p>';

        if ($data['grouped']->isEmpty()) {
            $html .= '<p style="text-align:center;font-size:9pt;">Tidak ada data pada periode ini.</p>';
        } else {
            $html .= '<table border="1" cellpadding="3" cellspacing="0" style="font-size:8pt;border-color:#6b7280;">';
            $html .= '<thead><tr bgcolor="#e5edf8" style="font-weight:bold;text-align:center;">'
                . '<th width="5%">No</th><th width="20%">Customer</th><th width="12%">Brand</th>'
                . '<th width="27%">Produk</th>'
                . ($data['withMonth'] ? '<th width="7%">Bulan</th>' : '')
                . '<th width="10%">Qty</th><th width="14%">Omset</th></tr></thead><tbody>';

            $no = 0;
            foreach ($data['grouped'] as $customerName => $group) {
                $customerLabel = $customerName
                    . ($group['customer_kota'] ? ' (' . $group['customer_kota'] . ')' : '');
                $html .= '<tr bgcolor="#eef4ff" style="font-weight:bold;">'
                    . '<td colspan="' . $columns . '">' . $esc($customerLabel) . '</td></tr>';

                foreach ($group['items'] as $row) {
                    $html .= '<tr>'
                        . '<td align="center">' . (++$no) . '</td>'
                        . '<td>' . $esc($customerName) . '</td>'
                        . '<td>' . $esc($row->brand_name) . '</td>'
                        . '<td>' . $esc($row->product_code . ' - ' . $row->product_name) . '</td>'
                        . ($data['withMonth']
                            ? '<td align="center">' . $esc($row->bulan ? $months[(int) $row->bulan] : '-') . '</td>'
                            : '')
                        . '<td align="right">' . number_format($row->qty, 0, ',', '.') . '</td>'
                        . '<td align="right">' . number_format($row->omset, 2, ',', '.') . '</td>'
                        . '</tr>';
                }

                $html .= '<tr bgcolor="#f8fbff" style="font-weight:bold;">'
                    . '<td colspan="' . ($columns - 2) . '" align="right">Subtotal ' . $esc($customerName) . '</td>'
                    . '<td align="right">' . number_format($group['total_qty'], 0, ',', '.') . '</td>'
                    . '<td align="right">' . number_format($group['total_omset'], 2, ',', '.') . '</td>'
                    . '</tr>';
            }

            $html .= '<tr bgcolor="#dbeafe" style="font-weight:bold;">'
                . '<td colspan="' . ($columns - 2) . '" align="right">Total Keseluruhan</td>'
                . '<td align="right">' . number_format($data['grandQty'], 0, ',', '.') . '</td>'
                . '<td align="right">' . number_format($data['grandOmset'], 2, ',', '.') . '</td>'
                . '</tr></tbody></table>';
        }

        $pdf = new \TCPDF('L', 'mm', 'A3', true, 'UTF-8', false);
        $pdf->SetCreator('PPI');
        $pdf->SetTitle($data['reportTitle']);
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(true, 10);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetFont('dejavusans', '', 8);
        $pdf->AddPage();
        $pdf->writeHTML($html, true, false, true, false, '');

        $fileName = 'summary-customer-produk-' . date('Ymd-His') . '.pdf';
        $bytes = $pdf->Output($fileName, 'S');

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline') . '; filename="' . $fileName . '"',
        ]);
    }

    /**
     * Filter dapat datang sebagai array (form lama) atau string koma
     * (ReportHub). Normalkan menjadi array id/nama.
     */
    private function normalizeFilter($value)
    {
        if (is_array($value)) {
            $values = $value;
        } elseif ($value === null || $value === '') {
            $values = [];
        } else {
            $values = explode(',', (string) $value);
        }

        return array_values(array_filter(array_map(function ($item) {
            return trim((string) $item);
        }, $values), function ($item) {
            return $item !== '' && strtolower($item) !== 'all';
        }));
    }

}
