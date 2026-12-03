<?php

namespace App\Http\Controllers\Superuser\Gudang;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Entities\Master\ProductMinStock;
use App\Entities\Master\Product;
use App\Entities\Master\ProductPack;
use App\Entities\Master\Warehouse;
use App\Entities\Penjualan\PackingOrder;
use App\Entities\Penjualan\PackingOrderItem;
use App\Entities\Penjualan\DeliveryOrderMutationItem;
use App\Entities\Penjualan\SalesOrderItem;
use App\Entities\Gudang\PurchaseOrder;
use App\Entities\Gudang\Receiving;
use App\Entities\Gudang\ReceivingDetail;
use App\Entities\Gudang\StockMove;
use App\Entities\Gudang\StockAdjustment;
use App\Entities\Gudang\MonthEndBalance;
use App\Entities\Penjualan\SalesOrder;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\Gudang\StockTransactionExport;
use App\Exports\Gudang\StockExport;
use App\Exports\Gudang\StockValuationExport;
use App\Exports\Gudang\StockImportTemplate;
use App\Exports\Gudang\StockOutImportTemplate;
use App\Imports\Gudang\StockImport;
use App\Imports\Gudang\StockOutImport;
use App\Services\StockRebuildService;
use App\Services\StockService;
use Illuminate\Support\Facades\Artisan;
use App\Entities\Setting\UserMenu;
use App\Entities\Gudang\StockAuditLog;
use Validator;
use Carbon\Carbon;
use DB;
use Auth;
use PDF;

class StockController extends Controller
{
    protected $stockRebuildService;

    public function __construct(StockRebuildService $stockRebuildService, StockService $stockService)
    {
        $this->view = "superuser.gudang.stock.";
        $this->route = "superuser.gudang.stock";
        $this->user_menu = new UserMenu;
        $this->access = null;
        $this->stockRebuildService = $stockRebuildService;
        $this->stockService = $stockService;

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
    
    public function json(Request $request)
    {
        $warehouse = $request->warehouse_id;
        if (!$warehouse) return ['data' => []];

        $brand       = $request->brand;
        $packaging   = $request->packaging;
        $productName = $request->product_name;

        $rows = ProductMinStock::with([
                'product_pack.product',
                'product_pack.packaging',
                'product_pack.type_product_pack'
            ])
            ->where('warehouse_id', $warehouse)
            ->when($brand, function ($q) use ($brand) {
                $q->whereHas('product_pack.product', function ($q2) use ($brand) {
                    $q2->where('brand_name', $brand);
                });
            })
            ->when($packaging, function ($q) use ($packaging) {
                $q->whereHas('product_pack', function ($q2) use ($packaging) {
                    $q2->where('packaging_id', $packaging);
                });
            })
            ->when($productName, function ($q) use ($productName) {
                $q->whereHas('product_pack.product', function ($q2) use ($productName) {
                    $q2->where('name', 'like', "%{$productName}%");
                });
            })
            ->get();

        $data = [];
        $no   = 1;

        foreach ($rows as $row) {

            $pack = $row->product_pack;
            if (!$pack || !$pack->product) continue;

            $product = $pack->product;

            // STOCK → dari ProductMinStock.quantity
            $stock = (float) ($row->quantity ?? 0);

            // KS → dari StockMove terakhir
            $lastMove = StockMove::where('warehouse_id', $warehouse)
                ->where('product_packaging_id', $pack->id)
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->first();

            $ks = $lastMove ? (float) $lastMove->stock_balance : 0;

            $stockFormatted = number_format($stock, 2);
            if ($stock < 0) {
                $stockFormatted = '<span class="text-danger-strong">'.$stockFormatted.'</span>';
            }

            $ksFormatted = number_format($ks, 2);
            if ($ks < 0) {
                $ksFormatted = '<span class="text-danger-strong">'.$ksFormatted.'</span>';
            }

            $data[] = [
                'no'              => $no++,
                'product_pack_id' => $pack->id,
                'encoded_id'      => base64_encode($pack->id),
                'product_name'    => $pack->code.' - '.$product->name,
                'brand_name'      => $product->brand_name ?? '-',
                'pack_name'       => $pack->packaging->pack_name ?? '-',
                'type_name'       => $pack->type_product_pack->name ?? '-',
                'price'           => number_format((float) $pack->price, 2),
                'stock'           => $stockFormatted,
                'ks'              => $ksFormatted,
            ];
        }

        return ['data' => $data];
    }

    public function index()
    {
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_read == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $data['warehouses'] = Warehouse::whereIn('name', [
            'Gudang Araya',
            'Gudang QC'
        ])->get();
        $data['brands'] = DB::table('master_brand_lokal')->orderBy('brand_name')->get();
        $data['packaging'] = DB::table('master_packaging')->orderBy('pack_name')->get();

        return view($this->view."index",$data);
    }

    public function date_compare($element1, $element2)
    {
        $datetime1 = strtotime($element1['created_at']);
        $datetime2 = strtotime($element2['created_at']);
        return $datetime1 - $datetime2;
    }

    public function detail(Request $request, $warehouseId, $encoded)
    {
        try {
            $productId = base64_decode($encoded);
            $month     = $request->month ?? now()->format('Y-m');

            // Validasi format bulan
            if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
                $month = now()->format('Y-m');
            }

            $warehouse = Warehouse::findOrFail($warehouseId);
            $pack      = ProductPack::with(['product', 'packaging'])->findOrFail($productId);

            $date      = \Carbon\Carbon::parse($month . '-01');
            $startDate = $date->copy()->startOfMonth();
            $endDate   = $date->copy()->endOfMonth();

            $collect = [];
            $balance = 0;

            /*
            |--------------------------------------------------------------------------
            | CEK OPENING INJECT (hanya tampilkan sekali jika bulan sama)
            |--------------------------------------------------------------------------
            */
            $openingInject = StockMove::where('warehouse_id', $warehouse->id)
                                ->where('product_packaging_id', $productId)
                                ->whereNull('deleted_at')
                                ->where('code_transaction', 'like', 'OPENING-%')
                                ->orderBy('created_at', 'asc')
                                ->orderBy('id', 'asc')
                                ->first();

            if ($openingInject && $openingInject->created_at->format('Y-m') === $month) {
                // Tambahkan opening inject ke collect
                $balance += ($openingInject->stock_in - $openingInject->stock_out);
                $collect[] = [
                    'created_at'  => $openingInject->created_at->format('d/m/Y H:i'),
                    'transaction' => $openingInject->code_transaction,
                    'in'          => $openingInject->stock_in,
                    'out'         => 0,
                    'balance'     => number_format($balance, 2),
                    'description' => $openingInject->note,
                ];
                $openingBalance = $balance; // untuk tampilan row pertama
            } else {
                /*
                |--------------------------------------------------------------------------
                | AMBIL OPENING BALANCE BULAN LALU
                |--------------------------------------------------------------------------
                */
                // Saldo awal = stock_balance baris terakhir sebelum awal bulan (sama dengan
                // yang dipakai index/KS). SUM(in-out) hanya fallback bila belum ada baris.
                $lastPrevMove = StockMove::where('warehouse_id', $warehouse->id)
                                            ->where('product_packaging_id', $productId)
                                            ->whereNull('deleted_at')
                                            ->where('created_at', '<', $startDate)
                                            ->orderBy('created_at', 'desc')
                                            ->orderBy('id', 'desc')
                                            ->first();

                if ($lastPrevMove) {
                    $openingBalancePrevMonth = (float) $lastPrevMove->stock_balance;
                } else {
                    $openingBalancePrevMonth = (float) (StockMove::where('warehouse_id', $warehouse->id)
                                            ->where('product_packaging_id', $productId)
                                            ->whereNull('deleted_at')
                                            ->where('created_at', '<', $startDate)
                                            ->selectRaw('SUM(stock_in - stock_out) as saldo')
                                            ->value('saldo') ?? 0);
                }

                if ($lastPrevMove || abs($openingBalancePrevMonth) > 0.001) {
                    $balance += $openingBalancePrevMonth;
                    $collect[] = [
                        'created_at'  => '-', 
                        'transaction' => 'Saldo Bulan Lalu',
                        'in'          => '-',
                        'out'         => '-',
                        'balance'     => number_format($balance, 2),
                        'description' => 'Saldo berjalan dari bulan sebelumnya',
                    ];
                }

                $openingBalance = $balance;
            }

            /*
            |--------------------------------------------------------------------------
            | TRANSAKSI BULAN INI
            |--------------------------------------------------------------------------
            */
            $moves = StockMove::where('warehouse_id', $warehouse->id)
                        ->where('product_packaging_id', $productId)
                        ->whereNull('deleted_at')
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->orderBy('created_at', 'asc')
                        ->orderBy('id', 'asc')
                        ->get();

            foreach ($moves as $m) {
                // skip jika ini row opening inject agar tidak double
                if ($openingInject && $m->id === $openingInject->id) {
                    continue;
                }

                $balance += ($m->stock_in - $m->stock_out);
                $collect[] = [
                    'created_at'  => $m->created_at->format('d/m/Y H:i'),
                    'transaction' => $m->code_transaction,
                    'in'          => $m->stock_in ?: '-',
                    'out'         => $m->stock_out ?: '-',
                    'balance'     => number_format($balance, 2),
                    'description' => $m->note,
                ];
            }

            $currentStock = ProductMinStock::where([
                                    ['warehouse_id', $warehouse->id],
                                    ['product_packaging_id', $productId]
                                ])->first();

            $realBalance = $currentStock ? $currentStock->quantity : 0;

            return view('superuser.gudang.stock.detail_modal', [
                'product'        => $pack,
                'warehouse'      => $warehouse,
                'collects'       => $collect,
                'openingBalance' => number_format($openingBalance, 2),
                'real_balance'   => number_format($realBalance, 2),
                'month'          => $month,
            ]);

        } catch (\Exception $e) {
            return view('superuser.gudang.stock.detail_modal', [
                'product'        => $pack ?? null,
                'warehouse'      => $warehouse ?? null,
                'collects'       => [],
                'openingBalance' => 0,
                'real_balance'   => 0,
                'month'          => $month ?? now()->format('Y-m'),
                'error_msg'      => 'Tidak ada data untuk bulan ini atau terjadi kesalahan'
            ]);
        }
    }

    public function exportTransactions($warehouse, $startDate, $endDate)
    {
        $warehouse = Warehouse::findOrFail($warehouse);

        // Validate date range
        if ($startDate && $endDate && $startDate > $endDate) {
            return back()->withErrors(['error' => 'Start Date tidak boleh lebih besar dari End Date']);
        }

        // Fetch all products associated with the warehouse
        $products = ProductPack::with(['receiving_detail.collys', 'so_detail', 'stock_adjustments'])
            ->orderBy('name', 'asc')
            ->get();

        $collects = [];

        foreach ($products as $product) {
            // Filter Receivings
            $receivings = Receiving::where('warehouse_id', $warehouse->id)
                ->where('status', Receiving::STATUS['ACC'])
                ->whereHas('details', function ($query) use ($product) {
                    $query->where('product_packaging_id', $product->id);
                });

            if ($startDate && $endDate) {
                $receivings->whereBetween('created_at', [$startDate, $endDate]);
            }

            $receivings = $receivings->get();

            foreach ($receivings as $receiving) {
                foreach ($receiving->details as $detail) {
                    if ($detail->product_packaging_id == $product->id) {
                        foreach ($detail->collys as $colly) {
                            if ($colly->is_reject == 0) {
                                $collects[] = [
                                    'product_id' => $product->id,
                                    'product_code' => $product->code,
                                    'product_name' => $product->name,
                                    'product_pack' => $product->packaging->pack_name,
                                    'brand' => $product->product->brand_name,
                                    'created_at' => $receiving->created_at,
                                    'second_date' => 0,
                                    'transaction' => 'Receiving- ' . $receiving->code,
                                    'in' => $colly->quantity_ri,
                                    'out' => 0,
                                    'description' => $receiving->note,
                                ];
                            }
                        }
                    }
                }
            }

            // Filter Sales Orders
            $sales_orders = SalesOrder::where('origin_warehouse_id', $warehouse->id)
                ->where('status', 4)
                ->whereHas('so_detail', function ($query) use ($product) {
                    $query->where('product_packaging_id', $product->id);
                });

            if ($startDate && $endDate) {
                $sales_orders->whereBetween('created_at', [$startDate, $endDate]);
            }

            $sales_orders = $sales_orders->get();

            foreach ($sales_orders as $sales_order) {
                foreach ($sales_order->so_detail as $detail) {
                    if ($detail->product_packaging_id == $product->id) {
                        $collects[] = [
                            'product_id' => $product->id,
                            'product_code' => $product->code,
                            'product_name' => $product->name,
                            'product_pack' => $product->packaging->pack_name,
                            'brand' => $product->product->brand_name,
                            'created_at' => $detail->created_at,
                            'second_date' => 0,
                            'transaction' => 'Sales Order- ' . $sales_order->code,
                            'in' => 0,
                            'out' => $detail->qty_worked,
                            'description' => $detail->description ?? '',
                        ];
                    }
                }
            }

            // Filter Stock Adjustments
            $stock_adjustments = StockAdjustment::where('warehouse_id', $warehouse->id)
                ->where('product_packaging_id', $product->id);

            if ($startDate && $endDate) {
                $stock_adjustments->whereBetween('created_at', [$startDate, $endDate]);
            }

            $stock_adjustments = $stock_adjustments->get();

            foreach ($stock_adjustments as $stock_adjustment) {
                $collects[] = [
                    'product_id' => $product->id,
                    'product_code' => $product->code,
                    'product_name' => $product->name,
                    'product_pack' => $product->packaging->pack_name,
                    'brand' => $product->product->brand_name,
                    'created_at' => $stock_adjustment->created_at,
                    'second_date' => 0,
                    'transaction' => 'Stock Adjustment- ' . $stock_adjustment->code,
                    'in' => $stock_adjustment->plus,
                    'out' => $stock_adjustment->min,
                    'description' => $stock_adjustment->note ?? '',
                ];
            }
        }

        if ($collects) {
            // Fetch Initial Balances (Cutoff at the end of the previous month)
            $initialBalances = MonthEndBalance::where('warehouse_id', $warehouse->id)
                ->whereIn('product_packaging_id', $products->pluck('id'))
                ->where('month', '<=', Carbon::parse($startDate)->subMonth()->endOfMonth())
                ->get()
                ->keyBy('product_packaging_id');

            $grouped = collect($collects)
                ->groupBy('product_id')
                ->map(function ($transactions) {
                    return $transactions->sortBy('created_at');
                });

            $newCollect = [];

            foreach ($grouped as $productId => $productGroup) {
                $balance = 0;

                // Set initial balance if available
                if ($initialBalances->has($productId)) {
                    $balance = $initialBalances->get($productId)->balance;

                    $newCollect[] = [
                        'product_id' => $productId,
                        'product_code' => $products->firstWhere('id', $productId)->code,
                        'product_name' => $products->firstWhere('id', $productId)->name,
                        'product_pack' => $products->firstWhere('id', $productId)->packaging->pack_name,
                        'brand' => $products->firstWhere('id', $productId)->product->brand_name,
                        'created_at' => Carbon::parse($startDate)->startOfDay(),
                        'transaction' => 'Saldo Awal',
                        'in' => 0,
                        'out' => 0,
                        'balance' => $balance,
                        'description' => 'Saldo Awal Bulan',
                    ];
                }

                // Process transactions for the product
                foreach ($productGroup as $transaction) {
                    $transaction['in'] = $transaction['in'] ?? 0;
                    $transaction['out'] = $transaction['out'] ?? 0;

                    $balance += $transaction['in'];
                    $balance -= $transaction['out'];

                    $newCollect[] = array_merge($transaction, ['balance' => $balance]);
                }
            }

            $data['collects'] = $newCollect;
        }

        return Excel::download(new StockTransactionExport($data), $warehouse->name . '-transactions-' . now()->format('YmdHis') . '.xlsx');
    }

    public function backfillMonthEndBalances()
    {
        Artisan::call('stock:calculate-month-end-balances');

        return response()->json([
            'success' => true,
            'message' => 'Month-end balances calculation initiated.',
        ]);
    }

    public function export_stock_db(Request $request)
    {
        $filename = 'Stock-Quantity-' . date('d-m-Y_H-i-s') . '.xlsx';
        return Excel::download(new StockExport, $filename);
    }

    public function exportValuation(Request $request)
    {
        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access) || empty($this->access->user) || $this->access->can_read == 0) {
                return redirect()->route('superuser.index')->with('error', 'Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $warehouseId = $request->warehouse_id;
        if (!$warehouseId) {
            return redirect()->route('superuser.gudang.stock.index')->with('error', 'Pilih gudang dulu');
        }

        $warehouse = Warehouse::find($warehouseId);
        if (!$warehouse) {
            return redirect()->route('superuser.gudang.stock.index')->with('error', 'Gudang tidak ditemukan');
        }

        $rate = 18500;
        $filename = 'Stock-Valuation-' . preg_replace('/[^A-Za-z0-9]+/', '-', $warehouse->name) . '-' . date('d-m-Y') . '.xlsx';

        try {
            return Excel::download(new StockValuationExport($warehouse->id, $warehouse->name, $rate), $filename);
        } catch (\Throwable $e) {
            \Log::error('Stock valuation export gagal: ' . $e->getMessage(), [
                'warehouse_id' => $warehouse->id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return redirect()->route('superuser.gudang.stock.index')
                ->with('error', 'Export gagal: ' . $e->getMessage());
        }
    }

    public function import_template()
    {
        return Excel::download(
            new StockImportTemplate,
            'stock-opening-template.xlsx'
        );
    }

    public function import(Request $request)
    {
        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access) || $this->access->can_create == 0) {
                return redirect()->route('superuser.index')
                    ->with('error', 'Anda tidak punya akses');
            }
        }

        $request->validate([
            'import_file' => 'required|file|mimes:xls,xlsx|max:2048',
        ]);

        // Tetapkan tanggal opening 31 Desember 2025
        $openingDate = '2025-12-31';

        $import = new StockImport($openingDate); // warehouse = 2 tetap hardcode
        Excel::import($import, $request->file('import_file'));

        return redirect()->back()->with([
            'collect_success' => $import->success,
            'collect_error'   => $import->error,
        ]);
    }
    
    public function printPdf(Request $request, $warehouse, $encoded)
    {
        $productId = base64_decode($encoded);
    
        $warehouse = Warehouse::findOrFail($warehouse);
        $pack      = ProductPack::with(['product','packaging'])->findOrFail($productId);
    
        /*
        |--------------------------------------------------------------------------
        | HANDLE FILTER BULAN (PRIORITAS)
        |--------------------------------------------------------------------------
        */
        if ($request->month) {
            $startDate = Carbon::createFromFormat('Y-m', $request->month)->startOfMonth();
            $endDate   = Carbon::createFromFormat('Y-m', $request->month)->endOfMonth();
        } else {
            $startDate = $request->start_date
                ? Carbon::parse($request->start_date)->startOfDay()
                : null;
    
            $endDate = $request->end_date
                ? Carbon::parse($request->end_date)->endOfDay()
                : null;
        }
    
        /*
        |--------------------------------------------------------------------------
        | QUERY DASAR
        |--------------------------------------------------------------------------
        */
        $baseQuery = StockMove::where([
            ['warehouse_id', $warehouse->id],
            ['product_packaging_id', $productId]
        ]);
    
        $query = clone $baseQuery;
    
        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }
    
        $query->orderBy('created_at');
    
        /*
        |--------------------------------------------------------------------------
        | HITUNG OPENING BALANCE
        |--------------------------------------------------------------------------
        */
        $openingBalance = 0;
    
        if ($startDate) {
            $openingBalance = $baseQuery
                ->where('created_at', '<', $startDate)
                ->selectRaw('SUM(stock_in - stock_out) as saldo')
                ->value('saldo') ?? 0;
        }
    
        /*
        |--------------------------------------------------------------------------
        | AMBIL DATA TRANSAKSI
        |--------------------------------------------------------------------------
        */
        $moves = $query->get();
    
        $balance = $openingBalance;
        $collect = [];
    
        foreach ($moves as $m) {
    
            $balance += ($m->stock_in - $m->stock_out);
    
            $collect[] = [
                'date'        => $m->created_at->format('d/m/Y H:i'),
                'transaction' => $m->code_transaction,
                'in'          => $m->stock_in,
                'out'         => $m->stock_out,
                'balance'     => $balance,
                'description' => $m->note,
            ];
        }
    
        $pdf = PDF::loadView('superuser.gudang.stock.print', [
            'product'        => $pack,
            'warehouse'      => $warehouse,
            'collects'       => $collect,
            'openingBalance' => $openingBalance,
            'startDate'      => $startDate,
            'endDate'        => $endDate,
        ])->setPaper('A5', 'landscape');
    
        return $pdf->stream('Kartu-Stock-'.$pack->code.'.pdf');
    }

    public function collectStockIn(Request $request)
    {
        $startDate = Carbon::create(2026, 1, 1)->startOfDay();
        $endDate   = Carbon::create(2026, 5, 7)->endOfDay();

        DB::beginTransaction();

        try {

            $this->clearTempIn($startDate, $endDate);

            $this->collectFromReceivingInbound($startDate, $endDate);

            // Jika nanti ada model lain tinggal tambah di sini:
            // $this->collectFromReceivingReturn($startDate, $endDate);
            // $this->collectFromAdjustment($startDate, $endDate);
            // $this->collectFromTransferIn($startDate, $endDate);

            DB::commit();

            return redirect()
                ->route('superuser.gudang.stock.index')
                ->with('success', 'Collect stock in berhasil dijalankan.');

        } catch (\Exception $e) {
            // dd($e);
            DB::rollBack();

            return redirect()
                ->route('superuser.gudang.stock.index')
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    private function clearTempIn($startDate, $endDate)
    {
        DB::table('temp_in')
            ->whereBetween('doc_date', [$startDate, $endDate])
            ->delete();
    }

    private function collectFromReceivingInbound($startDate, $endDate)
    {
        Receiving::with('details')
            ->where('status', Receiving::STATUS['ACC'])
            ->where('type', Receiving::TYPE['INBOUND'])
            ->whereBetween('acc_at', [$startDate, $endDate])
            ->orderBy('acc_at', 'asc')
            ->chunk(100, function ($receivings) {

                foreach ($receivings as $receiving) {

                    foreach ($receiving->details as $detail) {

                        if ($detail->quantity_ri <= 0) {
                            continue;
                        }

                        DB::table('temp_in')->insert([
                            'doc_code'             => $receiving->code,
                            'doc_type'             => 'RECEIVING',
                            'doc_date'             => $receiving->created_at,
                            'reference_id'         => $receiving->id,
                            'product_packaging_id' => $detail->product_packaging_id,
                            'quantity'             => $detail->quantity_ri,
                            'warehouse_id'         => $receiving->warehouse_id,
                            'created_at'           => now(),
                            'updated_at'           => now(),
                        ]);
                    }
                }
            });
    }

    public function collectStockTrans(Request $request)
    {
        $startDate = Carbon::create(2026, 1, 1)->startOfDay();
        $endDate   = Carbon::create(2026, 5, 7)->endOfDay();

        DB::beginTransaction();

        try {

            $this->clearTempOut($startDate, $endDate);

            $this->collectFromPackingOrder($startDate, $endDate);

            DB::commit();

            return redirect()
                ->route('superuser.gudang.stock.index')
                ->with('success', 'Collect stock transaction berhasil dijalankan.');

        } catch (\Exception $e) {
            // dd($e);
            DB::rollBack();

            return redirect()
                ->route('superuser.gudang.stock.index')
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    private function clearTempOut($startDate, $endDate)
    {
        DB::table('temp_trans')
            ->whereBetween('doc_date', [$startDate, $endDate])
            ->delete();
    }

    private function collectFromPackingOrder($startDate, $endDate)
    {
        PackingOrder::with('do_detail')
            ->where('status', 6)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'asc')
            ->chunk(100, function ($orders) {

                foreach ($orders as $order) {

                    $warehouseId = $order->warehouse_id;

                    if (!$warehouseId) {
                        continue; // skip kalau kosong
                    }

                    foreach ($order->do_detail as $item) {

                        if ($item->qty <= 0) {
                            continue;
                        }

                        DB::table('temp_trans')->insert([
                            'doc_code'             => $order->do_code,
                            'doc_type'             => 'TRANSAKSI / NOTA',
                            'doc_date'             => $order->created_at,
                            'reference_id'         => $order->id,
                            'product_packaging_id' => $item->product_packaging_id,
                            'quantity'             => $item->qty,
                            'warehouse_id'         => $warehouseId,
                            'created_at'           => now(),
                            'updated_at'           => now(),
                        ]);
                    }
                }
            });
    }

    public function collectStockOut(Request $request)
    {
        // Sesuaikan tanggal batas Rebuild
        $startDate = \Carbon\Carbon::create(2026, 1, 1)->startOfDay();
        $endDate   = \Carbon\Carbon::create(2026, 5, 7)->endOfDay();

        DB::beginTransaction();
        try {
            // Opsional: Anda bisa menambahkan fungsi clearTempOut($startDate, $endDate) 
            // di sini jika ingin mereset keranjang temp_out sebelum diisi.

            $this->collectSPKStockOut($startDate, $endDate);
            $this->collectFromMutasiShowroom($startDate, $endDate);
            $this->collectFromMutasiOut($startDate, $endDate);

            DB::commit();
            return back()->with('success', 'Collect SPK, Mutasi Showroom, dan Mutasi Out berhasil dikumpulkan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    private function collectSPKStockOut($startDate, $endDate)
    {
        $allowedCodes = [
            'SPK26A001', 'SPK26A003', 'SPK26A005', 'SPK26A006',
            'SPK26B001', 'SPK26B004', 'SPK26B005',
        ];

        PurchaseOrder::with('purchase_order_detail')
            ->where('type', 0) // SPK
            ->where('status', 4) // ACC / SENT
            ->whereIn('code', $allowedCodes)
            ->whereBetween('created_at', [$startDate, $endDate]) // Filter Waktu
            ->orderBy('created_at', 'asc')
            ->chunk(100, function ($orders) {
                foreach ($orders as $order) {
                    if (!$order->warehouse_id) continue;

                    foreach ($order->purchase_order_detail as $item) {
                        if ($item->quantity <= 0) continue;

                        DB::table('temp_out')->insert([
                            'doc_code'             => $order->code,
                            'doc_type'             => 'SPK',
                            'doc_date'             => $order->created_at,
                            'reference_id'         => $order->id,
                            'product_packaging_id' => $item->product_packaging_id,
                            'quantity'             => $item->quantity,
                            'warehouse_id'         => 2, // hardcode ke gudang araya
                            'source_type'          => 'SYSTEM',
                            'created_at'           => now(),
                            'updated_at'           => now(),
                        ]);
                    }
                }
            });
    }

    private function collectFromMutasiShowroom($startDate, $endDate)
    {
        // Menggunakan kombinasi status: PUBLISH(2), CHECKED(1), dan DIAMBIL(2)
        \App\Entities\Gudang\MutasiShowroom::with('details')
            ->where('status', 2)           // Status: PUBLISH
            ->where('status_checked', 1)   // Status Checked: CHECKED
            ->where('status_barang', 2)    // Status Barang: DIAMBIL
            ->where('type', '!=', 5)       // Kecualikan tipe otomatis dari SO
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'asc')
            ->chunk(100, function ($mutasis) {
                foreach ($mutasis as $mutasi) {
                    // Pastikan gudang asal ada sebagai referensi pemotongan stok
                    if (!$mutasi->warehouse_from_id) continue;

                    foreach ($mutasi->details as $item) {
                        if ($item->qty <= 0) continue;

                        DB::table('temp_out')->insert([
                            'doc_code'             => $mutasi->kode,
                            'doc_type'             => 'MUTASI SHOWROOM',
                            'doc_date'             => $mutasi->tanggal ?? $mutasi->created_at,
                            'reference_id'         => $mutasi->id,
                            'product_packaging_id' => $item->product_packaging_id,
                            'quantity'             => $item->qty,
                            'warehouse_id'         => $mutasi->warehouse_from_id, // Potong stok gudang asal
                            'source_type'          => 'SYSTEM',
                            'created_at'           => now(),
                            'updated_at'           => now(),
                        ]);
                    }
                }
            });
    }

    private function collectFromMutasiOut($startDate, $endDate)
    {
        // Pastikan model MutasiOut sudah di-use di atas controller
        \App\Entities\Gudang\MutasiOut::with('mutasiOutDetails')
            ->where('status', 3) // ACC
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'asc')
            ->chunk(100, function ($mutasis) {
                foreach ($mutasis as $mutasi) {
                    // Cek gudang asal
                    if (!$mutasi->warehouse_from) continue;

                    foreach ($mutasi->mutasiOutDetails as $item) {
                        if ($item->quantity <= 0) continue;

                        DB::table('temp_out')->insert([
                            'doc_code'             => $mutasi->code,
                            'doc_type'             => 'MUTASI OUT',
                            'doc_date'             => $mutasi->date ?? $mutasi->created_at,
                            'reference_id'         => $mutasi->id,
                            'product_packaging_id' => $item->product_packaging_id,
                            'quantity'             => $item->quantity,
                            'warehouse_id'         => $mutasi->warehouse_from, // Potong stok gudang asal
                            'source_type'          => 'SYSTEM',
                            'created_at'           => now(),
                            'updated_at'           => now(),
                        ]);
                    }
                }
            });
    }

    public function import_template2()
    {
        return Excel::download(
            new StockOutImportTemplate,
            'stock-out-template.xlsx'
        );
    }

    public function import2(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xls,xlsx|max:2048',
        ]);

        $import = new StockOutImport();

        Excel::import($import, $request->file('import_file'));

        return redirect()->back()->with([
            'collect_success' => $import->success,
            'collect_error'   => $import->error,
        ]);
    }

    public function rebuildStock()
    {
        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access) || $this->access->can_update == 0) {
                return redirect()->route('superuser.index')
                    ->with('error','Anda tidak punya akses untuk proses ini');
            }
        }

        try {

            DB::beginTransaction();

            $this->stockRebuildService->process(); // transform + posting

            DB::commit();

            return redirect()
                ->route($this->route . '.index')
                ->with('success', 'Rebuild stock berhasil dijalankan.');

        } catch (\Exception $e) {

            DB::rollBack();

            return redirect()
                ->route($this->route . '.index')
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function auditProducts(Request $request)
    {
        $warehouseId = $request->warehouse_id;
        if (!$warehouseId) return response()->json(['data' => []]);
     
        // Ambil product packaging yang pernah ada di audit log warehouse ini
        $products = StockAuditLog::query()
            ->where('warehouse_id', $warehouseId)
            ->whereNull('deleted_at')
            ->select('product_packaging_id')
            ->distinct()
            ->with(['productPackaging.product', 'productPackaging.packaging'])
            ->get()
            ->map(function ($row) {
                $pack = $row->productPackaging;
                if (!$pack) return null;
     
                $productName = optional(optional($pack)->product)->name ?? 'Unknown';
                $packName    = optional(optional($pack)->packaging)->pack_name ?? '';
     
                return [
                    'id'    => $pack->id,
                    'label' => $pack->code . ' - ' . $productName . ' (' . $packName . ')',
                ];
            })
            ->filter()
            ->values();
     
        return response()->json(['data' => $products]);
    }
    
    public function auditLogJson(Request $request)
    {
        $warehouseId = $request->warehouse_id;
        if (!$warehouseId) return response()->json(['data' => [], 'totals' => []]);

        $query = StockAuditLog::query()
            ->where('warehouse_id', $warehouseId)
            ->whereNull('deleted_at')
            ->whereIn('status', [1, 3])
            ->with([
                'productPackaging.product', 
                'productPackaging.packaging',
                'penjualanDo.customer', 
                'penjualanDo.member'
            ]);

        if ($request->filled('product_id')) {
            $query->where('product_packaging_id', $request->product_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $rows = $query->orderByDesc('created_at')->orderByDesc('id')->get();

        // Setup Totals sesuai JS
        $totalQty      = 0;
        $countNonaktif = 0;
        $countAktif    = 0;
        $countDone     = 0;
        $countInfo     = 0;

        $data = $rows->map(function ($row) use (&$totalQty, &$countAktif, &$countInfo) {

            $pack        = $row->productPackaging;
            $productName = optional(optional($pack)->product)->name ?? 'Unknown';
            $packName    = optional(optional($pack)->packaging)->pack_name ?? '';
            $code        = optional($pack)->code ?? '';
        
            $qty = (float) $row->qty;
            $totalQty += $qty;
        
            if ($row->status == '1') $countAktif++;
            if ($row->status == '3') $countInfo++;

            // AMBIL DATA DO, CUSTOMER, DAN KOTA
            $do           = $row->penjualanDo;
            $do_code      = optional($do)->do_code;
            
            // Coba ambil nama dari relasi customer, kalau kosong coba dari member
            $customer_name = optional(optional($do)->customer)->name 
                             ?? optional(optional($do)->member)->name 
                             ?? 'Unknown Customer';
                            
            // 1. Coba ambil text_kota dari relasi member (CustomerOtherAddress)
            $text_kota = optional(optional($do)->member)->text_kota;

            // 2. Jika di member kosong, coba ambil dari relasi customer utama
            if (empty($text_kota)) {
                $text_kota = optional(optional($do)->customer)->text_kota 
                             ?? optional(optional($do)->customer)->kota 
                             ?? '';
            }

            // 3. DEBUGGING: Jika masih kosong juga, kita paksa isi dengan teks peringatan
            // Tujuannya agar Anda bisa melihat di UI bahwa masalahnya ada di database, bukan di kodingan.
            if (empty($text_kota)) {
                $text_kota = 'Kota Blm Diset'; 
            }

            return [
                'id'                   => $row->id,
                'do_id'                => $row->do_id,
                'warehouse_id'         => $row->warehouse_id,
                'product_packaging_id' => $row->product_packaging_id,
                'product_label'        => trim($code . ' - ' . $productName . ' / ' . $packName, ' -/'),
                'qty'                  => number_format($qty, 2, '.', ''),
                'note'                 => $row->note,
                'status'               => $row->status,
                
                // Masukkan variabel DO Code, Customer, & Kota ke dalam response array
                'do_code'              => $do_code,
                'customer_name'        => $customer_name,
                'text_kota'            => $text_kota,

                'created_at'           => $row->created_at ? $row->created_at->format('Y-m-d H:i') : null,
                'updated_at'           => $row->updated_at ? $row->updated_at->format('Y-m-d H:i') : null,
            ];
        });

        return response()->json([
            'data' => $data,
            'totals' => [
                'total_qty'   => number_format($totalQty, 2, '.', ''),
                'count_aktif' => $countAktif,
                'count_info'  => $countInfo,
            ],
        ]);
    }
    
    public function auditLogExport(Request $request)
    {
        $warehouseId = $request->warehouse_id;
        if (!$warehouseId) abort(400, 'Warehouse tidak ditemukan');

        $query = StockAuditLog::query()
            ->where('warehouse_id', $warehouseId)
            ->whereNull('deleted_at')
            ->where('status', 1)
            ->with([
                'productPackaging.product', 
                'productPackaging.packaging',
                'penjualanDo.customer', 
                'penjualanDo.member'
            ]);

        if ($request->filled('product_id'))  $query->where('product_packaging_id', $request->product_id);
        if ($request->filled('status'))      $query->where('status', $request->status);
        if ($request->filled('date_from'))   $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to'))     $query->whereDate('created_at', '<=', $request->date_to);

        $rows = $query->orderByDesc('created_at')->get();

        // Siapkan Data
        $data = [];
        $tipeExport = $request->get('type', 'invoice'); 
        
        foreach ($rows as $row) {
            $pack         = $row->productPackaging;
            $productName  = optional(optional($pack)->product)->name ?? '';
            $packName     = optional(optional($pack)->packaging)->pack_name ?? '';
            $code         = optional($pack)->code ?? '';
            $productLabel = trim($code . ' - ' . $productName . ' / ' . $packName, ' -/');

            $do            = $row->penjualanDo;
            $do_code = optional($do)->do_code ?? ('DO-' . $row->do_id);

            // paksa excel baca sebagai text
            $do_code = '="' . trim($do_code) . '"';
            $customer_name = optional(optional($do)->customer)->name ?? optional(optional($do)->member)->name ?? '-';
            $text_kota     = optional(optional($do)->member)->text_kota;
            if (empty($text_kota)) {
                $text_kota = optional(optional($do)->customer)->text_kota ?? optional(optional($do)->customer)->kota ?? '';
            }
            $customerLabel = $customer_name . ($text_kota ? ' - ' . $text_kota : '');

            $detail = [
                'time'   => $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '',
                'qty'    => number_format((float) $row->qty, 2, ',', '.'),
                'status' => $row->status,
                'note'   => $row->note ?? '',
                'cust'   => $customerLabel
            ];

            if ($tipeExport === 'invoice') {
                $data[$do_code][$productLabel][] = $detail;
            } else {
                $data[$productLabel][$do_code][] = $detail;
            }
        }

        $statusLabel = [0 => 'Nonaktif (Batal)', 1 => 'Aktif', 2 => 'DONE (Selesai)', 3 => 'INFO (Revisi)'];
        $colspan = ($tipeExport === 'product') ? 5 : 4;
        $format  = $request->get('format', 'excel');

        // Handle PDF Export
        if ($format === 'pdf') {
            $pdf = \PDF::loadView('superuser.gudang.stock.audit_logs', compact('data', 'tipeExport', 'statusLabel', 'colspan'))
                    ->setPaper('a4', 'landscape');
            return $pdf->download('Audit_Log_' . date('YmdHis') . '.pdf');
        }

        // Handle Excel Export
        if ($format === 'excel') {
            header("Content-type: application/vnd.ms-excel");
            header("Content-Disposition: attachment; filename=\"Audit_Log_" . date('YmdHis') . ".xls\"");
        }

        return view('superuser.gudang.stock.audit_logs', compact('data', 'tipeExport', 'statusLabel', 'colspan'));
    }

    public function rebuildVariants(Request $request)
    {
        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access) || $this->access->can_update == 0) {
                return redirect()->route('superuser.index')
                    ->with('error', 'Anda tidak punya akses untuk proses ini');
            }
        }

        $validator = Validator::make($request->all(), [
            'warehouse_id'   => 'required|integer',
            'product_ids'    => 'required|array|min:1',
            'product_ids.*'  => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route($this->route . '.index')
                ->with('error', $validator->errors()->first());
        }

        try {
            $summary = $this->stockRebuildService->rebuildForVariants(
                $request->product_ids,
                $request->warehouse_id
            );

            $totalTx = array_sum($summary);
            $totalProduk = count($summary);

            return redirect()
                ->route($this->route . '.index')
                ->with('success', "Rebuild per-variant berhasil: {$totalProduk} produk, {$totalTx} transaksi ditulis ulang.");

        } catch (\Exception $e) {
            return redirect()
                ->route($this->route . '.index')
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function searchProducts(Request $request)
    {
        $term = $request->term;

        $query = ProductPack::with(['product', 'packaging']);

        if ($term) {
            $query->where(function ($q) use ($term) {
                $q->where('code', 'like', "%{$term}%")
                  ->orWhereHas('product', function ($q2) use ($term) {
                      $q2->where('name', 'like', "%{$term}%");
                  });
            });
        }

        $products = $query->orderBy('code')->limit(1000)->get()
            ->map(function ($pack) {
                $productName = optional($pack->product)->name ?? 'Unknown';
                $packName    = optional($pack->packaging)->pack_name ?? '';

                return [
                    'id'   => $pack->id,
                    'text' => trim($pack->code . ' - ' . $productName . ' (' . $packName . ')', ' -()'),
                ];
            });

        return response()->json(['results' => $products]);
    }

    /**
     * Cek data tidak valid: Fisik (quantity) vs KS (stock_balance terakhir)
     * + booking (reserved vs do_stock_deduction_logs status 1).
     * Dipakai tombol "Cek Selisih" agar tidak perlu 11x command manual.
     */
    /**
     * Metrik rekonsiliasi satu baris stok.
     *
     * Siklus stok DO:
     * - DO dibuat (status <= 4): reserved naik, log aktif dibuat, fisik & KS belum berubah.
     * - DO terkirim (status 5): fisik dipotong & reserved dilepas, KS belum dipotong.
     * - DO final (status 6/7): KS dipotong & log ditutup.
     * Maka: fisik = KS - log DO status 5, dan reserved = log DO status <= 4.
     */
    /**
     * Integritas kartu stok: saldo berjalan tiap baris harus sama dengan
     * saldo baris sebelumnya + stock_in - stock_out. Juga deteksi kode
     * transaksi dobel (mis. receiving yang terposting dua kali).
     */
    private function stockChainMetrics($warehouseId, $productPackagingId)
    {
        $moves = DB::table('gudang_move_stock')
            ->where('warehouse_id', $warehouseId)
            ->where('product_packaging_id', $productPackagingId)
            ->whereNull('deleted_at')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'code_transaction', 'stock_in', 'stock_out', 'stock_balance', 'created_at']);

        $running = 0;
        $breakAt = null;
        $breakDiff = 0;
        $codes = [];

        foreach ($moves as $i => $m) {
            $running += ((float) $m->stock_in - (float) $m->stock_out);
            $diff = round((float) $m->stock_balance - $running, 2);

            if ($i > 0 && abs($diff) > 0.01 && $breakAt === null) {
                $breakAt = $m;
                $breakDiff = $diff;
            }

            $code = trim((string) $m->code_transaction);
            if ($code !== '') {
                $codes[$code] = ($codes[$code] ?? 0) + 1;
            }
        }

        $dupCodes = [];
        foreach ($codes as $code => $count) {
            if ($count > 1) $dupCodes[] = $code;
        }

        // Kode dobel hanya bermasalah bila barisnya duplikat sungguhan:
        // - receiving: jumlah baris KS melebihi jumlah batch di receiving_detail
        //   (satu receiving bisa sah punya beberapa baris dengan qty sama untuk batch berbeda)
        // - selain receiving: qty & waktu identik (indikasi terposting dua kali)
        // Kode OPENING-* dikecualikan: barisnya bernilai 0 dan tidak memengaruhi saldo.
        $dupSuspect = [];
        foreach ($dupCodes as $code) {
            if (stripos($code, 'OPENING-') === 0) continue;

            $rows = $moves->where('code_transaction', $code);

            if (stripos($code, 'RI-') === 0 || stripos($code, '11SPP') === 0) {
                $receiving = DB::table('receiving')
                    ->where('code', preg_replace('/^RI-/', '', $code))
                    ->where('warehouse_id', $warehouseId)
                    ->first();

                if ($receiving) {
                    $batchCount = DB::table('receiving_detail')
                        ->where('receiving_id', $receiving->id)
                        ->where('product_packaging_id', $productPackagingId)
                        ->whereNull('deleted_at')
                        ->count();

                    if ($rows->count() > $batchCount) {
                        $dupSuspect[] = $code;
                    }
                    continue;
                }
            }

            // DO: satu DO bisa sah punya beberapa item dengan produk sama (SO berbeda)
            $do = DB::table('penjualan_do')->where('do_code', $code)->first();
            if ($do) {
                $itemCount = DB::table('penjualan_do_item')
                    ->where('do_id', $do->id)
                    ->where('product_packaging_id', $productPackagingId)
                    ->whereNull('deleted_at')
                    ->count();

                if ($rows->count() > $itemCount) {
                    $dupSuspect[] = $code;
                }
                continue;
            }

            $signatures = [];
            foreach ($rows as $row) {
                $signatures[] = $row->created_at . '|' . (float) $row->stock_in . '|' . (float) $row->stock_out;
            }
            if (count($signatures) !== count(array_unique($signatures))) {
                $dupSuspect[] = $code;
            }
        }
        $dupCodes = $dupSuspect;

        $lastBalance = $moves->isNotEmpty() ? (float) $moves->last()->stock_balance : null;
        $sumDiff = $lastBalance === null ? 0 : round($lastBalance - $running, 2);

        $reasons = [];
        if ($breakAt !== null) {
            $reasons[] = 'saldo baris ' . $breakAt->code_transaction . ' (' . $breakAt->created_at . ') '
                . ($breakDiff > 0 ? 'lebih ' : 'kurang ') . abs($breakDiff)
                . ', saldo akhir seharusnya ' . number_format($running, 2);
        }
        if (!empty($dupCodes)) {
            $reasons[] = 'kode transaksi dobel: ' . implode(', ', array_slice($dupCodes, 0, 5))
                . (count($dupCodes) > 5 ? ' (+' . (count($dupCodes) - 5) . ')' : '');
        }

        return [
            'has_issue' => $breakAt !== null || !empty($dupCodes),
            'break_at' => $breakAt ? [
                'id' => $breakAt->id,
                'code' => $breakAt->code_transaction,
                'created_at' => $breakAt->created_at,
            ] : null,
            'break_diff' => $breakDiff,
            'sum' => round($running, 2),
            'last_balance' => $lastBalance,
            'sum_diff' => $sumDiff,
            'dup_codes' => $dupCodes,
            'reason' => implode('; ', $reasons),
        ];
    }

    /**
     * Hitung ulang stock_balance berurutan dari nol untuk satu produk+gudang.
     * Mengembalikan jumlah baris yang berubah.
     */
    private function recalculateChain($warehouseId, $productPackagingId)
    {
        $moves = DB::table('gudang_move_stock')
            ->where('warehouse_id', $warehouseId)
            ->where('product_packaging_id', $productPackagingId)
            ->whereNull('deleted_at')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'stock_in', 'stock_out', 'stock_balance']);

        $running = 0;
        $changed = 0;
        foreach ($moves as $m) {
            $running += ((float) $m->stock_in - (float) $m->stock_out);
            if (abs((float) $m->stock_balance - $running) > 0.001) {
                DB::table('gudang_move_stock')
                    ->where('id', $m->id)
                    ->update(['stock_balance' => $running, 'updated_at' => now()]);
                $changed++;
            }
        }

        return $changed;
    }

    private function reconcileMetrics($stock)
    {        $pid = $stock->product_packaging_id;
        $wid = (int) $stock->warehouse_id;

        $ks = DB::table('gudang_move_stock')
            ->where('warehouse_id', $wid)
            ->where('product_packaging_id', $pid)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        $groups = DB::table('do_stock_deduction_logs as l')
            ->leftJoin('penjualan_do as d', 'd.id', '=', 'l.do_id')
            ->where('l.warehouse_id', $wid)
            ->where('l.product_packaging_id', $pid)
            ->where('l.status', 1)
            ->selectRaw('d.status as do_status, SUM(l.qty) as qty')
            ->groupBy('d.status')
            ->get();

        $logOpen = 0;
        $logSent = 0;
        $logStale = 0;
        $logOrphan = 0;
        foreach ($groups as $g) {
            $qty = (float) $g->qty;
            if ($g->do_status === null) {
                $logOrphan += $qty;
            } elseif ((int) $g->do_status === 5) {
                $logSent += $qty;
            } elseif ((int) $g->do_status >= 6) {
                $logStale += $qty;
            } else {
                $logOpen += $qty;
            }
        }

        $quantity = (float) $stock->quantity;
        $reserved = (float) $stock->reserved_quantity;
        $ksBalance = $ks ? (float) $ks->stock_balance : null;

        $chain = $this->stockChainMetrics($wid, $pid);

        $expectedFisik = $ksBalance === null ? null : round($ksBalance - $logSent, 2);
        $selisihFisik = $expectedFisik === null ? null : round($quantity - $expectedFisik, 2);
        $expectedReserved = round($logOpen, 2);
        $selisihBooking = round($reserved - $expectedReserved, 2);

        $hasFisikIssue = $selisihFisik !== null && abs($selisihFisik) > 0.01;
        $hasBookingIssue = abs($selisihBooking) > 0.01;
        $hasStale = $logStale > 0.01;
        $hasOrphan = $logOrphan > 0.01;
        $hasChainIssue = $chain['has_issue'];

        // Adjustment yang belum masuk KS: hanya yang lebih baru dari KS terakhir
        // supaya saldo history lama tidak ikut bergeser.
        $missingAdj = [];
        $adjTotal = 0;
        if ($hasFisikIssue && $ksBalance !== null && $logSent <= 0.01) {
            $missingAdj = DB::table('gudang_stock_adjustment')
                ->where('warehouse_id', $wid)
                ->where('product_packaging_id', $pid)
                ->where('created_at', '>', $ks->created_at)
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                      ->from('gudang_move_stock')
                      ->whereColumn('gudang_move_stock.code_transaction', 'gudang_stock_adjustment.code');
                })
                ->orderBy('created_at', 'asc')
                ->get(['code', 'plus', 'min', 'note', 'created_at']);
            foreach ($missingAdj as $a) {
                $adjTotal += ((float) $a->plus - (float) $a->min);
            }
        }

        $explainedByAdj = $hasFisikIssue && $ksBalance !== null && $logSent <= 0.01
            && count($missingAdj) > 0
            && abs(((float) $ksBalance + $adjTotal) - $quantity) <= 0.01;

        $reasons = [];
        $fixMode = 'manual';
        $blocked = false;

        if ($ksBalance === null) {
            $reasons[] = 'Belum ada kartu stok (KS)';
            $blocked = true;
        } elseif ($ksBalance < -0.01) {
            $reasons[] = 'Saldo KS minus ' . $ksBalance . ' — perlu penyesuaian stok masuk';
            $blocked = true;
        }

        if ($hasOrphan) {
            $reasons[] = 'Log orphan ' . round($logOrphan, 2) . ' (dibatalkan otomatis)';
        }
        if ($hasStale) {
            $reasons[] = 'Log aktif ' . round($logStale, 2) . ' pada DO final/void (manual)';
            $blocked = true;
        }
        if ($hasChainIssue) {
            $reasons[] = 'Kartu stok patah: ' . $chain['reason'];
        }

        if ($hasFisikIssue && $ksBalance !== null && !$blocked) {
            if ($logSent > 0.01) {
                $reasons[] = 'Selisih ' . $selisihFisik . ' saat masih ada DO kirim ' . round($logSent, 2);
                $blocked = true;
            } elseif ($explainedByAdj) {
                $reasons[] = 'Backfill ' . count($missingAdj) . ' adjustment ke KS';
                $fixMode = 'backfill';
            } elseif ($ksBalance >= 0) {
                $reasons[] = 'Fisik disamakan ke KS (selisih ' . $selisihFisik . ')';
                $fixMode = 'fisik';
            }
        }

        if ($hasBookingIssue && !$hasFisikIssue && !$blocked) {
            if ($selisihBooking > 0.01) {
                $reasons[] = 'Reservasi menggantung ' . $selisihBooking . ' — dilepas';
                $fixMode = 'reserved';
            } else {
                $reasons[] = 'Reservasi kurang ' . abs($selisihBooking) . ' dari DO terbuka';
                $blocked = true;
            }
        }

        if ($hasOrphan && !$blocked && $fixMode === 'manual') {
            $fixMode = 'orphan';
        }

        if ($hasChainIssue && !$blocked && $fixMode === 'manual') {
            $fixMode = 'recalc';
        }

        if (empty($reasons)) {
            $reasons[] = 'Perlu pengecekan manual';
            $blocked = true;
        }

        return [
            'warehouse_id' => $wid,
            'product_packaging_id' => $pid,
            'quantity' => $quantity,
            'reserved' => $reserved,
            'ks_balance' => $ksBalance,
            'log_open' => $logOpen,
            'log_sent' => $logSent,
            'log_stale' => $logStale,
            'log_orphan' => $logOrphan,
            'log_total' => $logOpen + $logSent + $logStale + $logOrphan,
            'expected_fisik' => $expectedFisik,
            'selisih_fisik' => $selisihFisik,
            'expected_reserved' => $expectedReserved,
            'selisih_booking' => $selisihBooking,
            'missing_adj' => $missingAdj,
            'adj_total' => $adjTotal,
            'has_fisik_issue' => $hasFisikIssue,
            'has_booking_issue' => $hasBookingIssue,
            'has_stale' => $hasStale,
            'has_orphan' => $hasOrphan,
            'has_chain_issue' => $hasChainIssue,
            'chain_break_at' => $chain['break_at'],
            'chain_break_diff' => $chain['break_diff'],
            'chain_sum' => $chain['sum'],
            'chain_dup_codes' => $chain['dup_codes'],
            'has_issue' => $hasFisikIssue || $hasBookingIssue || $hasStale || $hasOrphan || $hasChainIssue,
            'auto_fixable' => !$blocked && $fixMode !== 'manual',
            'fix_mode' => $fixMode,
            'reason' => implode('; ', $reasons),
        ];
    }

    public function reconcileCheck(Request $request)
    {
        $warehouseId = $request->warehouse_id;
        if (!$warehouseId) {
            return response()->json(['data' => [], 'total' => 0, 'message' => 'Pilih gudang dulu']);
        }

        $stocks = DB::table('master_product_min_stocks')
            ->where('warehouse_id', $warehouseId)
            ->orderBy('product_packaging_id')
            ->get()
            ->unique('product_packaging_id')
            ->values();

        $rows = [];
        foreach ($stocks as $stock) {
            $m = $this->reconcileMetrics($stock);
            if (!$m['has_issue']) continue;

            $rows[] = [
                'warehouse_id' => $m['warehouse_id'],
                'product_packaging_id' => $m['product_packaging_id'],
                'fisik' => $m['quantity'],
                'reserved' => $m['reserved'],
                'ks' => $m['ks_balance'],
                'expected_fisik' => $m['expected_fisik'],
                'selisih_fisik' => $m['selisih_fisik'],
                'log_kirim' => $m['log_sent'],
                'log_aktif' => $m['log_total'],
                'selisih_booking' => $m['selisih_booking'],
                'auto_fixable' => $m['auto_fixable'],
                'fix_mode' => $m['fix_mode'],
                'reason' => $m['reason'],
                'adj_backfill' => $m['adj_total'],
                'has_chain_issue' => $m['has_chain_issue'],
                'chain_break_at' => $m['chain_break_at'],
                'chain_break_diff' => $m['chain_break_diff'],
                'chain_sum' => $m['chain_sum'],
                'chain_dup_codes' => $m['chain_dup_codes'],
            ];
        }

        return response()->json(['data' => $rows, 'total' => count($rows)]);
    }

    /**
     * Perbaiki otomatis yang aman + kroscek ulang.
     * - Log orphan (do_id hilang / DO terhapus) dibatalkan (status 0).
     * - Backfill KS bila selisih dijelaskan adjustment yang belum masuk KS.
     * - Fisik = KS bila tidak ada DO kirim (status 5).
     * - Reservasi berlebih dilepas (reserved = log DO belum kirim).
     * Baris dengan DO kirim terbuka, KS minus, atau log menggantung dilaporkan manual.
     */
    public function reconcileSync(Request $request)
    {
        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access) || $this->access->can_update == 0) {
                return response()->json(['success' => false, 'message' => 'Tidak punya akses update'], 403);
            }
        }

        $warehouseId = $request->warehouse_id;
        if (!$warehouseId) {
            return response()->json(['success' => false, 'message' => 'Pilih gudang dulu']);
        }

        $fixedFisik = 0;
        $fixedOrphan = 0;
        $fixedBackfill = 0;        $fixedReserved = 0;
        $fixedRecalc = 0;
        $manual = [];
        $details = [];

        $stocks = DB::table('master_product_min_stocks')
            ->where('warehouse_id', $warehouseId)
            ->orderBy('product_packaging_id')
            ->get()
            ->unique('product_packaging_id')
            ->values();

        foreach ($stocks as $stock) {
            $m = $this->reconcileMetrics($stock);
            if (!$m['has_issue']) continue;

            // 1. Log orphan selalu dibatalkan
            if ($m['has_orphan']) {
                $orphanIds = DB::table('do_stock_deduction_logs')
                    ->where('warehouse_id', $m['warehouse_id'])
                    ->where('product_packaging_id', $m['product_packaging_id'])
                    ->where('status', 1)
                    ->where(function ($q) {
                        $q->whereNull('do_id')
                          ->orWhereNotIn('do_id', function ($sub) {
                              $sub->select('id')->from('penjualan_do');
                          });
                    })
                    ->pluck('id');

                if ($orphanIds->isNotEmpty()) {
                    DB::table('do_stock_deduction_logs')
                        ->whereIn('id', $orphanIds)
                        ->update([
                            'status' => 0,
                            'note' => 'Orphan DO tidak ada - dibatalkan via tombol sinkron',
                            'updated_at' => now(),
                        ]);
                    $fixedOrphan += $orphanIds->count();
                    $m = $this->reconcileMetrics($stock);
                    if (!$m['has_issue']) continue;
                }
            }

            if ($m['ks_balance'] === null) {
                $manual[] = $m['product_packaging_id'] . ' (belum ada kartu stok)';
                continue;
            }

            // 2. Kartu stok patah (saldo berjalan tidak nyambung) → hitung ulang berantai
            if ($m['has_chain_issue']) {
                $changed = $this->recalculateChain($m['warehouse_id'], $m['product_packaging_id']);
                if ($changed > 0) {
                    $fixedRecalc++;
                    $details[] = $m['product_packaging_id'] . ': ' . $changed . ' baris kartu stok dihitung ulang ('
                        . $m['reason'] . ')';
                }
                $m = $this->reconcileMetrics($stock);
                if (!$m['has_issue']) continue;
            }

            if ($m['ks_balance'] < -0.01) {
                $manual[] = $m['product_packaging_id'] . ' (saldo KS minus ' . $m['ks_balance'] . ' — perlu penyesuaian stok masuk)';
                continue;
            }
            if ($m['has_stale']) {
                $manual[] = $m['product_packaging_id'] . ' (log aktif ' . $m['log_stale'] . ' pada DO final/void)';
                continue;
            }

            if ($m['has_fisik_issue']) {
                if ($m['log_sent'] > 0.01) {
                    $manual[] = $m['product_packaging_id'] . ' (selisih ' . $m['selisih_fisik'] . ' saat masih ada DO kirim ' . round($m['log_sent'], 2) . ')';
                    continue;
                }

                if (count($m['missing_adj']) > 0
                    && abs(((float) $m['ks_balance'] + $m['adj_total']) - $m['quantity']) <= 0.01) {
                    foreach ($m['missing_adj'] as $a) {
                        $this->stockService->recordAdjustmentMove(
                            $m['warehouse_id'],
                            $m['product_packaging_id'],
                            (float) $a->plus,
                            (float) $a->min,
                            $a->code,
                            $a->note,
                            $a->created_at
                        );
                    }
                    $fixedBackfill++;
                    $details[] = $m['product_packaging_id'] . ': KS ' . $m['ks_balance'] . ' -> ' . $m['quantity'] . ' (backfill ' . count($m['missing_adj']) . ' adjustment)';
                    continue;
                }

                DB::table('master_product_min_stocks')
                    ->where('warehouse_id', $m['warehouse_id'])
                    ->where('product_packaging_id', $m['product_packaging_id'])
                    ->update(['quantity' => $m['ks_balance'], 'updated_at' => now()]);
                $fixedFisik++;
                $details[] = $m['product_packaging_id'] . ': ' . $m['quantity'] . ' -> ' . $m['ks_balance'];
                continue;
            }

            if ($m['has_booking_issue']) {
                if ($m['selisih_booking'] > 0.01) {
                    DB::table('master_product_min_stocks')
                        ->where('warehouse_id', $m['warehouse_id'])
                        ->where('product_packaging_id', $m['product_packaging_id'])
                        ->update(['reserved_quantity' => $m['expected_reserved'], 'updated_at' => now()]);
                    $fixedReserved++;
                    $details[] = $m['product_packaging_id'] . ': reservasi ' . $m['reserved'] . ' -> ' . $m['expected_reserved'];
                } else {
                    $manual[] = $m['product_packaging_id'] . ' (reservasi kurang ' . abs($m['selisih_booking']) . ' dari DO terbuka)';
                }
            }
        }

        // Kroscek ulang = sisa yang perlu manual
        $remaining = count($manual);

        return response()->json([
            'success' => true,
            'fixed_fisik' => $fixedFisik,
            'fixed_orphan' => $fixedOrphan,
            'fixed_backfill' => $fixedBackfill,
            'fixed_reserved' => $fixedReserved,
            'fixed_recalc' => $fixedRecalc,
            'need_manual' => $manual,
            'remaining' => $remaining,
            'details' => $details,
        ]);
    }
}