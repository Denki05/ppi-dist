<?php

namespace App\Http\Controllers\Superuser\Finance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Entities\Master\Customer;
use App\Entities\Master\CustomerOtherAddress;
use App\Entities\Master\Company;
use App\Entities\Finance\Invoicing;
use App\Entities\Finance\Payable;
use App\Entities\Finance\PayableDetail;
use App\Entities\Finance\PayableHistory;
use App\DataTables\Finance\PayableTable;
use App\DataTables\Report\PaymentReportTable;
use App\Entities\Penjualan\SalesOrder;
use App\Entities\Setting\UserMenu;
use App\Repositories\CodeRepo;
use App\Entities\Penjualan\PackingOrder;
use App\Helper\LogActivity;
use App\Notifications\PayableNotification;
use App\Entities\Account\User;
use App\Services\Finance\InvoiceDiscountAuditService;
use Illuminate\Support\Facades\Log;
use DB;
use Auth;
use PDF;
use Carbon\Carbon;
use Validator;

class PayableController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function __construct(){
        $this->view = "superuser.finance.payable.";
        $this->route = "superuser.finance.payable";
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

    /**
     * ID user yang sedang login pada guard aplikasi.
     *
     * Login superuser memakai guard 'superuser', sedangkan Auth::id() membaca
     * guard default 'web' (provider-nya tidak dipakai aplikasi ini) sehingga
     * bisa NULL. Nilai NULL pada kolom NOT NULL seperti payable_history.acc_by
     * membuat seluruh transaksi payable gagal dan ter-rollback.
     */
    private function currentUserId()
    {
        return Auth::guard('superuser')->id() ?: Auth::id();
    }

    /**
     * Catat aktivitas per langkah pada form pembayaran (FAT > Payable).
     *
     * Form pembayaran menyimpan invoice ke draft di browser dulu ("Proses"),
     * baru benar-benar masuk database saat tombol "Settel" ditekan. Kalau user
     * lupa menekan Settel, sebelumnya tidak ada jejak sama sekali. Endpoint ini
     * mencatat langkah mulai input, draft per invoice, dan reset, sehingga di
     * Log Activity kelihatan sampai langkah mana user berhenti.
     */
    public function logDraft(Request $request)
    {
        $data = $request->validate([
            'event' => 'required|in:start,draft,reset',
            'member_id' => 'nullable|exists:master_customer_other_addresses,id',
            'invoice_id' => 'nullable|exists:finance_invoicing,id',
            'payable' => 'nullable|numeric',
        ]);

        $member = !empty($data['member_id'])
            ? CustomerOtherAddress::find($data['member_id'])
            : null;

        $memberLabel = $member
            ? $member->name . ($member->text_kota ? ' (' . $member->text_kota . ')' : '')
            : '-';

        if ($data['event'] === 'start') {
            $subject = 'Payable INPUT: mulai input member ' . $memberLabel;
        } elseif ($data['event'] === 'reset') {
            $subject = 'Payable INPUT dibatalkan/direset: member ' . $memberLabel;
        } else {
            $invoice = Invoicing::find($data['invoice_id']);

            if (!$invoice) {
                return response()->json(['success' => false, 'message' => 'Invoice tidak ditemukan.'], 404);
            }

            $subject = 'Payable DRAFT (belum settle): Invoice ' . $invoice->code
                . ' | ' . $memberLabel
                . ' | Rp ' . number_format((float) ($data['payable'] ?? 0), 0, ',', '.');
        }

        LogActivity::addToLog(\Illuminate\Support\Str::limit($subject, 180));

        return response()->json(['success' => true]);
    }

    public function json(Request $request, PayableTable $datatable)
    {
        return $datatable->build($request);
    }

    public function json2(Request $request, PaymentReportTable $datatable)
    {
        return $datatable->build($request);
    }

    public function json_done(Request $request)
    {
        // Pastikan pengguna memiliki akses
        if (Auth::user()->is_superuser == 0 && (empty($this->access) || empty($this->access->user) || $this->access->can_read == 0)) {
            return response()->json(['error' => 'Anda tidak punya akses untuk melihat data ini.'], 403);
        }

        $model = Payable::select(
            'finance_payable.id AS id',
            'finance_payable.code AS code',
            'master_customers.name AS customer_name',
            'master_customers.text_kota AS customer_kota',
            'finance_payable.total AS total_pay',
            'finance_payable.pay_date AS tanggal_buat', // Alias kolom
            'finance_payable.status AS status',
            DB::raw('GROUP_CONCAT(DISTINCT finance_invoicing.code) AS invoice_code') // Menggunakan GROUP_CONCAT untuk invoice_code
        )
        ->leftJoin('master_customers', 'master_customers.id', '=', 'finance_payable.customer_id')
        ->leftJoin('finance_payable_detail', 'finance_payable.id', '=', 'finance_payable_detail.payable_id')
        ->leftJoin('finance_invoicing', 'finance_payable_detail.invoice_id', '=', 'finance_invoicing.id')
        ->where('finance_payable.status', Payable::STATUS['ACC'])
        ->groupBy('finance_payable.id') // Penting untuk menghindari duplikasi jika ada beberapa payable_detail
        ->orderBy('finance_payable.pay_date', 'desc'); // Perbaikan: Urutkan berdasarkan alias 'tanggal_buat'

        return Table::of($model)
            ->addIndexColumn()
            ->addColumn('customer_display_name', function($row){
                return $row->customer_name . ' ' . $row->customer_kota . ' ';
            })
            ->addColumn('status_label', function($row){
                // Sesuaikan label status sesuai dengan kebutuhan Anda
                switch ($row->status) {
                    case Payable::STATUS['ACC']:
                        return '<span class="badge badge-success">ACC</span>';
                    case Payable::STATUS['REVISI']:
                        return '<span class="badge badge-warning">Revisi</span>';
                    case Payable::STATUS['DELETED']:
                        return '<span class="badge badge-danger">Dihapus</span>';
                    case Payable::STATUS['ACTIVE']: // Asumsi 'ACTIVE' adalah status default/pending
                        return '<span class="badge badge-info">Pending</span>';
                    default:
                        return '<span class="badge badge-secondary">Unknown</span>';
                }
            })
            ->addColumn('action', function($row){
                $buttons = '<a href="'.route('superuser.finance.payable.detail', $row->id).'" class="btn btn-primary btn-sm btn-square" title="Detail"><i class="si si-eye"></i></a> ';
                // Anda bisa menambahkan tombol lain di sini (edit, print, dll.)
                // if (Auth::user()->is_superuser == 1 || (Auth::user()->is_superuser == 0 && !empty($this->access) && $this->access->can_update == 1)) {
                //     $buttons .= '<a href="'.route('superuser.finance.payable.edit', $row->id).'" class="btn btn-warning btn-sm btn-square" title="Edit"><i class="si si-pencil"></i></a> ';
                // }
                // if (Auth::user()->is_superuser == 1 || (Auth::user()->is_superuser == 0 && !empty($this->access) && $this->access->can_print == 1)) {
                //     $buttons .= '<a href="'.route('superuser.finance.payable.print', $row->id).'" class="btn btn-info btn-sm btn-square" title="Print" target="_blank"><i class="si si-printer"></i></a> ';
                // }
                // if (Auth::user()->is_superuser == 1 || (Auth::user()->is_superuser == 0 && !empty($this->access) && $this->access->can_delete == 1)) {
                //     $buttons .= '<a href="#" data-id="'.$row->id.'" class="btn btn-danger btn-sm btn-square btn-delete" title="Delete"><i class="si si-trash"></i></a>';
                // }
                return $buttons;
            })
            ->rawColumns(['status_label', 'action'])
            ->make(true);
    }

    public function index(Request $request)
    {
        // Pemeriksaan akses
        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access) || empty($this->access->user)) {
                return redirect()->route('superuser.index')->with('error', 'Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        // Menggunakan eager loading untuk memuat relasi yang diperlukan (customer, payable_details, dan invoice)
        // dalam jumlah query yang minimal. Ini akan sangat meningkatkan performa.
        $data['payable'] = Payable::with(['customer', 'payable_detail.invoice.customer_other_address'])
                                    ->orderBy('created_at', 'DESC')
                                    ->get();

        $data['customers'] = CustomerOtherAddress::get();

        // Mengembalikan view dengan data yang sudah dimuat
        return view($this->view . "index", $data);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_create == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }
        $member = null;

        if ($request->filled('member_id')) {
            $member = CustomerOtherAddress::with('store')
                ->where('status', CustomerOtherAddress::STATUS['ACTIVE'])
                ->find($request->input('member_id'));
        } elseif ($request->filled('customer_id')) {
            // kompatibilitas tautan lama: pakai member default store
            $member = CustomerOtherAddress::with('store')
                ->where('status', CustomerOtherAddress::STATUS['ACTIVE'])
                ->where('customer_id', $request->input('customer_id'))
                ->orderByDesc('member_default')
                ->first();
        } else {
            return redirect()->route('superuser.finance.payable.index')->with('error','Tidak ada member yang dipilih');
        }

        if (empty($member)) {
            return redirect()->route('superuser.finance.payable.index')->with('error','Member tidak ditemukan');
        }

        $data = [
            'member' => $member,
            'customer' => $member->store,
        ];
        return view($this->view."create", $data);
    }

    public function store(Request $request)
    {
        $post = $request->all();

        $validator = Validator::make($post, [
            'member_id' => 'required|exists:master_customer_other_addresses,id',
            'pay_date' => 'required|date',
            'repeater' => 'required|array',
            'repeater.*.invoice_id' => 'required|exists:finance_invoicing,id',
            'repeater.*.payable' => 'required|numeric',
            'repeater.*.is_balanced' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses pembayaran. Periksa kembali data yang diinput.',
                'errors' => $validator->errors()
            ], 422);
        }

        $member = CustomerOtherAddress::where('status', CustomerOtherAddress::STATUS['ACTIVE'])
            ->find($post['member_id']);

        if (!$member) {
            return response()->json([
                'success' => false,
                'message' => 'Member tidak ditemukan atau tidak aktif.'
            ], 400);
        }

        // Header payable tetap menyimpan store; store diturunkan dari member
        $post['customer_id'] = $member->customer_id;

        // Guard login aplikasi adalah 'superuser'. Auth::id() membaca guard
        // default 'web' sehingga bisa NULL dan membuat insert payable_history
        // (kolom acc_by NOT NULL) gagal lalu seluruh transaksi di-rollback.
        $auth_id = $this->currentUserId();

        DB::beginTransaction();
        try {
            // =========================================================
            // FASE 1: VALIDASI SEMUA INVOICE DULU, TANPA INSERT APAPUN
            // Kalau ada 1 saja yang gagal, batalkan SEMUA sebelum ada
            // data yang tersimpan / dihitung.
            // =========================================================
            $validated_items = [];

            foreach ($post["repeater"] as $value) {
                if (!isset($value["payable"])) {
                    continue;
                }

                // Lock baris invoice supaya tidak ada race condition antar
                // user yang settle invoice yang sama secara bersamaan.
                $get_invoice = Invoicing::where('id', $value["invoice_id"])
                    ->lockForUpdate()
                    ->first();

                if (!$get_invoice) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Invoice ID {$value['invoice_id']} tidak ditemukan"
                    ], 404);
                }

                if ($get_invoice->customer_other_address_id != $member->id
                    || $get_invoice->customer_id != $member->customer_id) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Invoice {$get_invoice->code} tidak sesuai member"
                    ], 400);
                }

                $input_payable = floatval(str_replace(".", "", $value["payable"]));
                $is_balanced = filter_var($value["is_balanced"], FILTER_VALIDATE_BOOLEAN);

                $payable_detail_sum = $get_invoice->payable_detail->sum('total');
                $sisa = $get_invoice->grand_total_idr - $payable_detail_sum;

                if ($sisa <= 0) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Invoice {$get_invoice->code} sudah lunas, tidak bisa diproses lagi"
                    ], 400);
                }

                if ($is_balanced) {
                    $input_payable = $sisa;
                }

                $validated_items[] = [
                    'invoice'       => $get_invoice,
                    'input_payable' => $input_payable,
                    'is_balanced'   => $is_balanced,
                    'sisa'          => $sisa,
                ];
            }

            if (empty($validated_items)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => "Tidak bisa melakukan payable. Tidak ada payable yang diinput."
                ], 400);
            }

            // =========================================================
            // FASE 2: SEMUA VALID -> BARU INSERT SATU-SATU
            // =========================================================
            $totalPayable = 0;
            $created_payables = [];

            foreach ($validated_items as $item) {
                $get_invoice   = $item['invoice'];
                $input_payable = $item['input_payable'];
                $is_balanced   = $item['is_balanced'];
                $sisa          = $item['sisa'];

                $payable = Payable::create([
                    'code' => CodeRepo::generatePayable(),
                    'customer_id' => $post['customer_id'],
                    'pay_date' => Carbon::parse($post['pay_date']),
                    'note' => $post['note'] ?? null,
                    'status' => 2,
                    'created_by' => $auth_id,
                    'total' => $input_payable,
                ]);

                PayableDetail::create([
                    'payable_id' => $payable->id,
                    'invoice_id' => $get_invoice->id,
                    'total' => $input_payable,
                    'prev_account_receivable' => $sisa,
                    'remaining_account_receivable' => $is_balanced ? 0 : ($sisa - $input_payable),
                    'created_by' => $auth_id,
                ]);

                $totalPayable += $input_payable;

                $total_bayar = $get_invoice->payable_detail->sum('total') + $input_payable;
                $sisa_update = $get_invoice->grand_total_idr - $total_bayar;
                $payment_status = $sisa_update <= 0 ? 1 : 0;

                if ($get_invoice->do && $get_invoice->do->so_id) {
                    SalesOrder::where('id', $get_invoice->do->so_id)
                        ->update(['payment_status' => $payment_status]);
                }

                PayableHistory::create([
                    'payable_id' => $payable->id,
                    'do_id' => $get_invoice->do_id,
                    'invoice_id' => $get_invoice->id,
                    'invoice_code' => $get_invoice->code,
                    'payable_code' => $payable->code,
                    'customer_other_address_id' => $get_invoice->customer_other_address_id,
                    'acc_by' => $auth_id,
                    'created_by' => $payable->created_by,
                ]);

                $created_payables[] = [
                    'payable_code' => $payable->code,
                    'invoice_code' => $get_invoice->code,
                    'total' => $input_payable,
                ];

                // Catatan: TIDAK ADA lagi $payable->update(['total' => $totalPayable])
                // di luar loop. Tiap payable header sudah benar dari create() di atas.
            }

            DB::commit();

            // Catat aktivitas input pembayaran. Sebelumnya store() tidak pernah
            // menulis log; hanya approve() yang menulis, padahal store() langsung
            // menyimpan status ACC sehingga approve() tidak dijalankan.
            foreach ($created_payables as $created) {
                LogActivity::addToLog(\Illuminate\Support\Str::limit(
                    'Payable SETTLE: ' . $created['payable_code']
                    . ' | Invoice ' . $created['invoice_code']
                    . ' | Member ' . $member->name
                    . ' | Rp ' . number_format((float) $created['total'], 0, ',', '.'),
                    180
                ));
            }

            return response()->json([
                'success' => true,
                'message' => "Payable berhasil dibuat per invoice"
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Payable creation failed: ' . $e->getMessage());

            if ($member) {
                LogActivity::addToLog(\Illuminate\Support\Str::limit(
                    'Payable SETTLE GAGAL: Member ' . $member->name
                    . ' | ' . $e->getMessage(),
                    180
                ));
            }

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat membuat Payable. Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function detail($id)
    {
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_read == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $result = Payable::where('id',$id)->first();
        if(empty($result)){
            abort(404);
        }
        $data = [
            'result' => $result
        ];
        return view($this->view."detail",$data);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        
    }

    public function edit($id)
    {
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_update == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $data['result'] = Payable::with('payable_detail.invoice', 'customer')->findOrFail($id);

        return view('superuser.finance.payable.edit', $data);
    }

    public function update(Request $request, $id)
    {
        if ($request->ajax()) {
            $payment = Payable::with('payable_detail.invoice')->find($id);

            if ($payment == null) {
                abort(404);
            }

            $validator = Validator::make($request->all(), [
                'code' => 'required|string',
                'payable_detail' => 'required|array',
                'payable_detail.*' => 'required|integer|exists:finance_payable_detail,id',
                'invoice_id' => 'required|array',
                'invoice_id.*' => 'required|integer|exists:finance_invoicing,id',
                'payable' => 'required|array',
                'payable.*' => 'required|numeric|min:0',
            ]);

            if ($validator->fails()) {
                $response['notification'] = [
                    'alert' => 'block',
                    'type' => 'alert-danger',
                    'header' => 'Error',
                    'content' => $validator->errors()->all(),
                ];
  
                return $this->response(400, $response);
            }

            if ($validator->passes()) {
                DB::beginTransaction();

                try {

                    $payment->code = $request->code;
                    $payment->pay_date = $request->pay_date;
                    $payment->note = $request->note;

                    // Prepare payable details update
                    $payableDetails = PayableDetail::whereIn('id', $request->payable_detail)->get();
                    $invoices = Invoicing::whereIn('id', $request->invoice_id)->get()->keyBy('id');

                    $totalPayable = 0;

                    foreach ($payableDetails as $key => $detail) {
                        $invoiceId = $request->invoice_id[$key];
                        $payableAmount = $request->payable[$key];
        
                        if (!isset($invoices[$invoiceId])) {
                            // throw new \Exception("Invoice ID $invoiceId not found.");
                            $response['notification'] = [
                                'alert' => 'block',
                                'type' => 'alert-danger',
                                'header' => 'Error',
                                'content' => "Invoice ID not found.",
                            ];
                        }
        
                        $invoice = $invoices[$invoiceId];
        
                        $detail->total = $payableAmount;
                        $detail->prev_account_receivable = $invoice->grand_total_idr - $payableAmount;
                        $detail->updated_by = $this->currentUserId();
                        $detail->save();
        
                        $totalPayable += $payableAmount;
                    }

                    $payment->total = $totalPayable;
                    $payment->updated_by = $this->currentUserId();
                    if ($payment->save()) {
                        DB::commit();
    
                        $response['notification'] = [
                            'alert' => 'notify',
                            'type' => 'success',
                            'content' => 'Success',
                        ];
    
                        $response['redirect_to'] = route('superuser.finance.payable.index');
    
                        return $this->response(200, $response);
                    }   
                } catch (\Exception $e) {
                    DD($e);
                    DB::rollback();
                    $response['notification'] = [
                        'alert' => 'block',
                        'type' => 'alert-danger',
                        'header' => 'Error',
                        'content' => "Internal Server Error",
                    ];

                    return $this->response(400, $response);
                }
            }
        }
    }

    public function approve($id)
    {
        // Validasi Hak Akses
        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access) || empty($this->access->user) || $this->access->can_approve == 0) {
                return redirect()->route('superuser.index')->with('error', 'Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        // Cari Payable dengan lock untuk menghindari race condition
        $payable = Payable::lockForUpdate()->find($id);

        if (!$payable) {
            return abort(404, 'Payable tidak ditemukan');
        }

        DB::beginTransaction();
        try {
            // Update status payable
            $payable->status = Payable::STATUS['ACC'];
            $payable->updated_by = $this->currentUserId();

            if (!$payable->save()) {
                throw new \Exception("Gagal menyimpan perubahan pada Payable.");
            }

            // Ambil detail payable
            $details = PayableDetail::where('payable_id', $payable->id)->get();

            foreach ($details as $detail) {
                $invoice = Invoicing::where('id', $detail->invoice_id)->first();
                $total_tagihan = $invoice->grand_total_idr;
                $payment = $invoice->payable_detail->sum('total'); // Total pembayaran hingga saat ini
                $sisa = $total_tagihan - $payment;
            
                // Tentukan status pembayaran
                if ($sisa == 0) {
                    $payment_status = 1; // Lunas
                } elseif ($sisa > 0) {
                    $payment_status = 2; // Belum lunas
                } else {
                    throw new \Exception("Pembayaran melampaui total tagihan untuk Invoice {$invoice->code}");
                }
            
                // Update status pembayaran di SalesOrder
                SalesOrder::where('id', $invoice->do->so_id)->update(['payment_status' => $payment_status]);
            }

            // Insert history
            $get_invoice = Invoicing::where('id', $payable->payable_detail[0]->invoice_id)->first();

            $history_pay = new PayableHistory([
                'payable_id' => $payable->id,
                'do_id' => $get_invoice->do_id,
                'invoice_id' => $get_invoice->id,
                'invoice_code' => $get_invoice->code,
                'payable_code' => $payable->code,
                'customer_other_address_id' => $get_invoice->customer_other_address_id,
                'acc_by' => $this->currentUserId(),
                'created_by' => $payable->created_by,
            ]);

            if (!$history_pay->save()) {
                throw new \Exception("Gagal menyimpan riwayat pembayaran.");
            }

            // Commit transaksi
            DB::commit();

            // log acctivity
            LogActivity::addToLog('Approved Payable: ' . $payable->code . '| Invoice: '. $get_invoice->code);

            // Logging
            Log::info("Payable {$payable->code} approved by user " . $this->currentUserId());

            // add notif
            $userIds = [32, 33];
            $users = User::whereIn('id', $userIds)->get();

            foreach ($users as $user) {
                $user->notify(new PayableNotification($payable));
            }

            // Response sukses
            $response['notification'] = [
                'alert' => 'notify',
                'type' => 'success',
                'content' => 'Success',
            ];
            $response['redirect_to'] = route('superuser.finance.payable.index');

            return $this->response(200, $response);
        } catch (\Exception $e) {
            dd($e);
            // Rollback jika terjadi error
            DB::rollback();

            // Logging error
            Log::error('Error approving payable: ' . $e->getMessage());

            // Response error
            $response['notification'] = [
                'alert' => 'block',
                'type' => 'alert-danger',
                'header' => 'Error',
                'content' => "Internal Server Error: " . $e->getMessage(),
            ];

            return $this->response(400, $response);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request, $id)
    {
        // Access
        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access) || empty($this->access->user) || $this->access->can_delete == 0) {
                abort(405);
            }
        }

        $payable = Payable::with(['customer', 'payable_detail.invoice.do.so'])->findOrFail($id);

        // Simpan ringkasan SEBELUM data dihapus. Payable & detail di-hard-delete,
        // jadi tanpa ini tidak ada jejak sama sekali saat nota kembali muncul di
        // Laporan Piutang (piutang menghitung ulang SUM(finance_payable_detail)).
        $payable_code = $payable->code;
        $payable_total = (float) $payable->total;
        $payable_status = $payable->status();
        $customer_label = $payable->customer
            ? trim($payable->customer->name . ' ' . $payable->customer->text_kota)
            : '-';

        $invoice_rows = [];
        foreach ($payable->payable_detail as $detail) {
            $invoice = $detail->invoice;
            if (!$invoice) {
                continue;
            }

            $salesOrder = $invoice->do ? $invoice->do->so : null;

            $invoice_rows[] = [
                'code' => $invoice->code,
                'total' => (float) $detail->total,
                'so_id' => $salesOrder->id ?? null,
                'payment_status' => $salesOrder ? (int) $salesOrder->payment_status : null,
            ];
        }

        DB::beginTransaction();

        try {
            // Pengecekan dan pembaruan status SalesOrder yang terkait
            foreach ($payable->payable_detail as $detail) { 
                $invoice = $detail->invoice;
                if ($invoice) {
                    $salesOrder = $invoice->sales_order;
                    if ($salesOrder) {
                        // Ubah status SalesOrder
                        $salesOrder->status = SalesOrder::STATUS['COPY']; // Atau status lain yang sesuai
                        $salesOrder->save();
                    }
                }
                
                // Hapus detail setelah status SalesOrder diperbarui
                $detail->delete();
            }
            
            // Selanjutnya, hapus Payable itu sendiri secara permanen
            if ($payable->delete()) {
                DB::commit();

                // Log ringkasan penghapusan (pola sama dengan "Payable SETTLE").
                LogActivity::addToLog(\Illuminate\Support\Str::limit(
                    'Payable HAPUS: ' . $payable_code
                    . ' | ' . $customer_label
                    . ' | Rp ' . number_format($payable_total, 0, ',', '.')
                    . ' | Status ' . $payable_status,
                    180
                ));

                // Log per nota: nominal yang dihapus + status SO sebelum dihapus,
                // supaya selisih "sudah bayar tapi masih piutang" bisa ditelusuri.
                foreach ($invoice_rows as $row) {
                    LogActivity::addToLog(\Illuminate\Support\Str::limit(
                        'Payable HAPUS detail: ' . $payable_code
                        . ' | Invoice ' . $row['code']
                        . ' | Rp ' . number_format($row['total'], 0, ',', '.')
                        . ' | SO ' . ($row['so_id'] ?? '-')
                        . ' | payment_status ' . ($row['payment_status'] === null ? '-' : $row['payment_status']),
                        180
                    ));
                }

                Log::info('Payable hard-deleted: ' . $payable_code . ' by user ' . $this->currentUserId());

                return redirect()->route('superuser.finance.payable.index')->with('success', 'Data berhasil dihapus permanen.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to hard-delete payable: " . $e->getMessage());

            LogActivity::addToLog(\Illuminate\Support\Str::limit(
                'Payable HAPUS GAGAL: ' . $payable_code
                . ' | ' . $e->getMessage(),
                180
            ));

            return redirect()->back()->with('error', 'Gagal menghapus data. Silakan coba lagi.');
        }
    }

    public function print($id){
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_print == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $result = Payable::where('id',$id)->first();
        $company = Company::first();
        if(empty($result)){
            abort(404);
        }

        $data = [
            'result' => $result,
            'company' => $company
        ];

        $pdf = PDF::loadview($this->view."print",$data)->setPaper('a4','potrait');
        return $pdf->stream($result->code ?? '');
    }

    public function cancel_approve(Request $request, $id)
    {
        if ($request->ajax()){
            $failed = "";
            DB::beginTransaction();

            try{
                $payable = Payable::find($id);

                if($payable){
                    if($payable->count_cancel){
                        $failed = 'Limit sudah mencapai batas!';
                    }
                }

                $payable->status = Payable::STATUS['REVISI'];
                $payable->count_cancel = 1;

                if ($failed) {
                    $response['failed'] = $failed;

                    return $this->response(200, $response);
                }

                if($payable->save()){
                    DB::commit();
                    LogActivity::addToLog('Cancel Aprroved Payable:' . $payable->code);
                    $response['redirect_to'] = route('superuser.finance.payable.index');
                    return $this->response(200, $response);
                }

            }catch (\Exception $e) {
                DD($e);
                DB::rollback();
                $response['notification'] = [
                    'alert' => 'block',
                    'type' => 'alert-danger',
                    'header' => 'Error',
                    'content' => "Internal Server Error",
                ];

                return $this->response(400, $response);
            }
        }
    }

    public function cancel_edit(Request $request, $id)
    {
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_read == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $data['result'] = Payable::findOrFail($id);

        return view('superuser.finance.payable.cancel_edit', $data);
    }

    public function update_cancel(Request $request, $id)
    {
        $data_json = [];
        $post = $request->all();
        if($request->method() == "POST"){
            DB::beginTransaction();
            try{
                if(empty($post["payable_header"])){
                    $data_json["IsError"] = TRUE;
                    $data_json["Message"] = "ID Payable tidak boleh kosong";
                    goto ResultData;
                }

                $get_payable = Payable::where('id', $post["payable_header"])->first();

                // update Note payable
                $update_payable = Payable::where('id', $post["payable_header"])->update([
                    'note' => $post["note"], 
                    'status' => Payable::STATUS['ACC']]);

                // update detail Payable
                $total_payment = 0;
                foreach($post["repeater"] as $index => $key){
                    if(!empty($key["payable"])){
                        $input_payment = floatval(str_replace(".", "", $key["payable"]));
                        $get_detail = PayableDetail::where('id', $key["payable_detail_id"])->first();
                        
                        $sisa = $get_detail->prev_account_receivable - $input_payment;

                        $data = [
                            'total' => $input_payment,
                            'prev_account_receivable' => $get_detail->prev_account_receivable,
                            'remaining_account_receivable' => $sisa,
                            'updated_by' => $this->currentUserId(),
                        ];

                        $update_detail = PayableDetail::where('id', $key["payable_detail_id"])->update($data);
                        $total_payment += $input_payment;
                    }
                }

                if($total_payment == 0){
                    $data_json["IsError"] = TRUE;
                    $data_json["Message"] = "Tidak bisa melakukan payable.Tidak ada payable yang diinput";
                    goto ResultData;
                }

                $update = Payable::where('id', $post["payable_header"])->update([
                    'total' => $total_payment
                ]);

                DB::commit();

                LogActivity::addToLog('Update Cancel Payable:' . $get_payable->code);

                $data_json["IsError"] = FALSE;
                $data_json["Message"] = "Payable berhasil dibuat";
                goto ResultData;

            }catch(\Throwable $e){
                dd($e);
                DB::rollback();
                $data_json["IsError"] = TRUE;
                $data_json["Message"] = $e->getMessage();
                goto ResultData;
            }
        }
        else{
            $data_json["IsError"] = TRUE;
            $data_json["Message"] = "Invalid Method";
            goto ResultData;
        }
        ResultData:
        return response()->json($data_json,200);
    }

    public function pageReport(Request $request)
    {
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_read == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        return view($this->view."report");
    }

    public function getDetailInvoice($id)
    {
        $invoice = Invoicing::find($id);

        if (!$invoice) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }

        // Example of returned HTML content
        return view('superuser.finance.payable.invoice_details', compact('invoice'))->render();
    }

    // public function unpaidInvoices(Request $request)
    // {
    //     $customer = Customer::with(['do.invoicing.payable_detail'])
    //         ->find($request->customer_id);

    //     if (!$customer) {
    //         return response()->json([]);
    //     }

    //     $rows = [];
    //     foreach ($customer->do as $index => $row) {
    //         $invoice = $row->invoicing;
    //         if (!$invoice) continue;

    //         $year = $invoice->created_at->format('Y');

    //         // hitung sisa tagihan
    //         $paid = $invoice->payable_detail->sum('total');
    //         $remaining = $invoice->grand_total_idr - $paid;

    //         if (!in_array($year, ['2022','2023']) && $remaining > 0 && $invoice->status != Invoicing::STATUS['PENDING']) {
    //             $rows[] = [
    //                 'id'            => $invoice->id,
    //                 'date'          => $invoice->created_at->format('d-m-Y'),
    //                 'code'          => $invoice->code,
    //                 'brand'         => $invoice->do->so->brand_name,
    //                 'tagihan'       => number_format($invoice->grand_total_idr,0,',','.'),
    //                 'sisa_tagihan'  => number_format($remaining,0,',','.'),
    //                 'type_value'    => $invoice->type,
    //                 'type_name'     => $invoice->type(),
    //             ];
    //         }
    //     }

    //     // Urutkan array $rows: 'TT' (1) di atas 'N' (0)
    //     usort($rows, function($a, $b) {
    //         return $b['type_value'] <=> $a['type_value'];
    //     });

    //     return response()->json($rows);
    // }

    public function unpaidInvoices(Request $request)
    {
        $member = CustomerOtherAddress::where('status', CustomerOtherAddress::STATUS['ACTIVE'])
            ->find($request->member_id);

        if (!$member) {
            return response()->json([]);
        }

        $invoices = Invoicing::with(['do.so', 'payable_detail'])
            ->where('customer_other_address_id', $member->id)
            ->get();

        $rows = [];

        foreach ($invoices as $invoice) {
            $year = $invoice->created_at->format('Y');
            $paid = $invoice->payable_detail->sum('total');
            $remaining = $invoice->grand_total_idr - $paid;

            if (!in_array($year, ['2022','2023']) && $remaining > 0 && $invoice->status != Invoicing::STATUS['PENDING']) {
                
                // kalau type 0 → normal pakai brand dari DO
                // kalau type 1 → TT, tidak perlu DO (brand bisa -)
                $brand = $invoice->type == 0 
                    ? ($invoice->do->so->brand_name ?? '-') 
                    : '-';

                $rows[] = [
                    'id'            => $invoice->id,
                    'date'          => $invoice->created_at->format('d-m-Y'),
                    'code'          => $invoice->code,
                    'brand'         => $brand,
                    'tagihan'       => number_format($invoice->grand_total_idr, 0, ',', '.'),
                    'sisa_tagihan'  => number_format($remaining, 0, ',', '.'),
                    'type_value'    => $invoice->type,
                    'type_name'     => $invoice->type(), // method type() di model
                ];
            }
        }

        // Urutkan: TT (1) di atas normal (0)
        usort($rows, function($a, $b) {
            // Jika beda type → type 1 lebih tinggi
            if ($a['type_value'] !== $b['type_value']) {
                return $b['type_value'] <=> $a['type_value'];
            }

            // Kalau sama-sama type 0 → urut tanggal ASC
            if ($a['type_value'] == 0) {
                $dateA = \Carbon\Carbon::createFromFormat('d-m-Y', $a['date']);
                $dateB = \Carbon\Carbon::createFromFormat('d-m-Y', $b['date']);
                return $dateA <=> $dateB;
            }

            // Kalau sama-sama type 1 → biarkan urut default
            return 0;
        });

        return response()->json($rows);
    }


    private function isDeveloper()
    {
        $user = Auth::guard('superuser')->user();

        return $user && method_exists($user, 'hasRole') && $user->hasRole('Developer');
    }

    public function discountAudit(Request $request, InvoiceDiscountAuditService $audit)
    {
        if (!$this->isDeveloper()) {
            return response()->json(['message' => 'Fitur ini hanya untuk user Developer.'], 403);
        }

        $request->validate([
            'year' => 'nullable|integer|min:2000|max:' . (now()->year + 1),
            'customer' => 'nullable|string|max:100',
        ]);

        $rows = $audit->scan(
            [],
            $request->filled('year') ? (int) $request->year : null,
            $request->filled('customer') ? $request->customer : null,
            true
        );

        $problems = [];
        $ok = 0;

        foreach ($rows as $row) {
            if ($row['action'] === 'OK') {
                $ok++;
                continue;
            }

            $problems[] = [
                'invoice_id' => $row['invoice_id'],
                'code' => $row['code'],
                'customer' => $row['addr'],
                'tagihan' => (float) $row['inv_grand'],
                'seharusnya' => $row['expected'] !== null ? (float) $row['expected'] : null,
                'selisih' => $row['selisih'] !== null ? (float) $row['selisih'] : null,
                'dibayar' => (float) $row['paid'],
                'action' => $row['action'],
                'note' => $row['note'],
            ];
        }

        return response()->json([
            'data' => $problems,
            'total_scanned' => count($rows),
            'total_ok' => $ok,
        ]);
    }

    public function discountAuditFix(Request $request, InvoiceDiscountAuditService $audit)
    {
        if (!$this->isDeveloper()) {
            return response()->json(['message' => 'Fitur ini hanya untuk user Developer.'], 403);
        }

        $request->validate([
            'codes' => 'required|array|min:1',
            'codes.*' => 'string|max:50',
        ]);

        $codes = collect($request->codes)
            ->map(function ($code) {
                return trim($code);
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        $rows = collect($audit->scan($codes, null, null, true))->keyBy('code');

        $fixed = [];
        $skipped = [];
        $failed = [];

        foreach ($codes as $code) {
            $row = $rows->get($code);

            if (!$row) {
                $skipped[] = ['code' => $code, 'reason' => 'Invoice tidak ditemukan / tidak aktif.'];
                continue;
            }

            if ($row['action'] !== 'FIX') {
                $skipped[] = ['code' => $code, 'reason' => $row['note'] ?: 'Tidak memenuhi syarat perbaikan.'];
                continue;
            }

            try {
                $audit->applyFix($row);

                $fixed[] = [
                    'code' => $code,
                    'dari' => (float) $row['inv_grand'],
                    'menjadi' => (float) $row['expected'],
                ];

                LogActivity::addToLog('Fix diskon nota ' . $code . ': '
                    . number_format((float) $row['inv_grand'], 2, ',', '.') . ' => '
                    . number_format((float) $row['expected'], 2, ',', '.'));
            } catch (\Throwable $e) {
                Log::error('Fix discount nota ' . $code . ' gagal: ' . $e->getMessage());
                $failed[] = ['code' => $code, 'reason' => $e->getMessage()];
            }
        }

        return response()->json([
            'message' => count($fixed) . ' nota diperbaiki, ' . count($skipped) . ' dilewati, ' . count($failed) . ' gagal.',
            'fixed' => $fixed,
            'skipped' => $skipped,
            'failed' => $failed,
        ]);
    }

    public function customerSearch(Request $request)
    {
        $query = $request->get('query');

        $members = CustomerOtherAddress::with('store:id,name')
            ->where('status', CustomerOtherAddress::STATUS['ACTIVE'])
            ->where(function($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                ->orWhere('text_kota', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get(['id','customer_id','name','text_kota'])
            ->map(function($item){
                // tampilkan nama member + store agar member bernama sama di store berbeda tidak tertukar
                return [
                    'id'           => $item->id,
                    'customer_id'  => $item->customer_id,
                    'name'         => $item->name,
                    'text_kota'    => $item->text_kota,
                    'store_name'   => $item->store->name ?? '-',
                    'display_name' => $item->name . ' - ' . ($item->store->name ?? '-') . ' (' . $item->text_kota . ')',
                ];
            });

        return response()->json($members);
    }
}