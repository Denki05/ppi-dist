@extends('superuser.app')

@section('content')
@if($errors->any())
<div class="alert alert-danger alert-dismissable" role="alert">
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">×</span>
    </button>
    <h3 class="alert-heading font-size-h4 font-w400">Error</h3>
    @foreach ($errors->all() as $error)
    <p class="mb-0">{{ $error }}</p>
    @endforeach
</div>
@endif

@if(session()->has('success'))
<div class="alert alert-success alert-dismissable" role="alert">
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">×</span>
    </button>
    <h3 class="alert-heading font-size-h4 font-w400">Success</h3>
    <p class="mb-0">{{ session()->get('success') }}</p>
</div>
@endif

<div class="block finance-tabs">
    <div class="block-content block-content-full">
        <main class="tab-header">
            <input type="radio" id="tab1" name="tabs" checked hidden>
            <label for="tab1" class="tab-label tab-payment" data-tab="content1">Payment</label>

            <input type="radio" id="tab2" name="tabs" hidden>
            <label for="tab2" class="tab-label tab-list" data-tab="content2">Done</label>
        </main>

        <div class="tab-content active" id="content1">
            @role('Developer', 'superuser')
            <div class="d-flex justify-content-end mb-10">
                <button type="button" class="btn btn-warning btn-sm" id="btn-discount-audit">
                    <i class="fa fa-search-plus mr-5"></i> Cek Diskon Nota
                </button>
            </div>
            @endrole
            <form id="payableForm" method="POST" action="{{ route('superuser.finance.payable.store') }}">
            @csrf
                <div class="row">
                    <div class="col-6">
                        <div class="card">
                            <div class="card-body">
                                <div id="invoice_section">
                                    <table class="table table-bordered" id="invoice_table">
                                        <thead>
                                            <tr>
                                                <th style="width: 5%;">#</th>
                                                <th style="width: 10%;">Tanggal</th>
                                                <th style="width: 10%;">Nota</th>
                                                <th style="width: 15%;">Brand</th>
                                                <th style="width: 15%;">Tagihan</th>
                                                <th style="width: 15%;">Sisa</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-6">
                        {{-- CARD BARU UNTUK INPUT --}}
                        <div class="card mb-3">
                            <div class="card-body">
                                {{-- PENCARIAN CUSTOMER DIPINDAHKAN KESINI --}}
                                <div class="row align-items-end mb-3">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <div class="input-group d-flex align-items-center">
                                                <select name="customer_id" id="selectCustomer" class="form-control" style="width: 85%;"></select>
                                                <button class="btn btn-danger" type="button" id="resetCustomer">
                                                    <i class="fa fa-times"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="saldo_transfer">Tanggal Bayar</label>
                                            <input type="date" name="pay_date" id="pay_date" class="form-control" required value="{{ old('pay_date', date('Y-m-d')) }}">
                                        </div>
                                    </div>
                                </div>

                                {{-- END PENCARIAN CUSTOMER --}}

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="pay_date">Transfer</label>
                                            <input type="text" name="saldo_transfer text-center" id="saldo_transfer" class="form-control" autocomplete="off">
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="pay_date">Sisa Transfer</label>
                                            <div class="input-group">
                                                <input type="text" name="saldo_sisa" id="saldo_sisa" class="form-control" autocomplete="off" readonly>
                                                <button type="button" id="lockSaldoBtn" class="btn btn-outline-secondary">
                                                    <i class="fa fa-lock"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="invoice_detail">
                                    <input type="hidden" name="invoice_id" id="detail_invoice_id">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="info_tagihan">Kode - Tipe</label>
                                                <input type="text" id="info_tagihan" name="info_tagihan" class="form-control text-center border-0" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="detail_invoice_total">Sisa Tagihan</label>
                                                <input type="text" id="detail_invoice_total" class="form-control text-center border-0" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="form-group">
                                                <label for="payment_amount">Jumlah Bayar</label>
                                                <div class="input-group">
                                                    <input type="text" name="payment_amount" id="payment_amount" class="form-control text-center" autocomplete="off" required>
                                                    <div class="input-group-text">
                                                        <input type="checkbox" id="balance_checkbox" disabled>
                                                        <label for="balance_checkbox" class="mb-0 ms-2">Adjusment</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="note">Catatan</label>
                                                <textarea name="note" id="note" class="form-control" rows="1"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-2 d-flex justify-content-between">
                                        <!-- Tombol kiri -->
                                        <button type="button" id="prosesBtn" class="btn btn-warning">
                                            <i class="fa fa-cogs"></i> Proses
                                        </button>

                                        <!-- Tombol kanan -->
                                        <button type="button" id="settelBtn" class="btn btn-success" disabled>
                                            <i class="fa fa-check"></i> Settle
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="tab-content" id="content2">
            <div class="card">
                <div class="card-body">
                    <table class="table table-bordered table-striped" id="paid_invoices_table" style="width: 100%;">
                        <thead>
                            <tr>
                                <th style="width: 5%;">#</th>
                                <th style="width: 15%;">Payment Code</th>
                                <th style="width: 15%;">Payment Date</th>
                                <th style="width: 15%;">Invoice</th>
                                <th style="width: 20%;">Store</th>
                                <th style="width: 10%;">Total</th>
                                <th style="width: 10%;">Status</th>
                                <th style="width: 10%;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payable as $p)
                            @php
                                $code = DB::table('finance_invoicing')
                                    ->leftJoin('finance_payable_detail', 'finance_invoicing.id', '=', 'finance_payable_detail.invoice_id')
                                    ->leftJoin('finance_payable', 'finance_payable_detail.payable_id', '=', 'finance_payable.id')
                                    ->where('finance_payable.id', $p->id)
                                    ->select('finance_invoicing.code')
                                    ->first();
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $p->code }}</td>
                                <td>{{ $p->pay_date }}</td>
                                <td>
                                    {{ $code->code ?? '-' }}
                                </td>
                                <td>{{ $p->customer->name }} {{ $p->customer->text_kota }}</td>
                                <td>{{ number_format($p->total, 0, ',', '.') }}</td>
                                <td>{{ $p->status() }}</td>
                                <td>
                                    @if($p->status() == "ACC")
                                        <a href="{{ route('superuser.finance.payable.detail', $p->id) }}">
                                            <button type="button" class="btn btn-sm btn-circle btn-alt-secondary" title="View">
                                                <i class="fa fa-eye"></i>
                                            </button>
                                        </a>

                                        <form action="{{ route('superuser.finance.payable.destroy', $p->id) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini? Aksi ini tidak bisa dibatalkan.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-circle btn-alt-secondary" title="Destroy">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@role('Developer', 'superuser')
<div class="modal fade" id="modalDiscountAudit" tabindex="-1" role="dialog" aria-labelledby="modalDiscountAuditLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalDiscountAuditLabel">Nota dengan Diskon Belum Terpotong</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row mb-10">
                    <div class="col-md-2">
                        <select id="discount-audit-year" class="form-control">
                            @for($y = now()->year; $y >= now()->year - 2; $y--)
                            <option value="{{ $y }}">{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="text" class="form-control" id="discount-audit-search" placeholder="Cari nota / customer...">
                    </div>
                    <div class="col-md-3">
                        <button type="button" class="btn btn-primary" id="btn-discount-audit-scan">
                            <i class="fa fa-search mr-5"></i> Scan
                        </button>
                    </div>
                    <div class="col-md-3 text-right">
                        <span class="text-muted" id="discount-audit-count">0 nota bermasalah</span>
                    </div>
                </div>
                <div style="max-height: 55vh; overflow-y: auto;">
                    <table class="table table-sm table-striped table-bordered mb-0">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 36px;">
                                    <input type="checkbox" id="discount-audit-check-all">
                                </th>
                                <th>Nota</th>
                                <th>Customer</th>
                                <th class="text-right">Tagihan DB</th>
                                <th class="text-right">Sudah Dibayar</th>
                                <th class="text-right">Seharusnya</th>
                                <th class="text-right">Selisih</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody id="discount-audit-tbody">
                            <tr><td colspan="8" class="text-center text-muted">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>
                <small class="text-muted d-block mt-10">
                    Hanya nota yang bisa diperbaiki otomatis (FIX) yang dapat dicentang. Baris "Perlu manual" tidak diikutkan.
                    Perbaikan menyelaraskan tagihan nota dan grand total DO ke nilai netto setelah diskon.
                </small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-danger" id="btn-discount-audit-fix" disabled>
                    <i class="fa fa-wrench mr-5"></i> Perbaiki Terpilih
                </button>
            </div>
        </div>
    </div>
</div>
@endrole
@endsection

@include('superuser.asset.plugin.select2')
@include('superuser.asset.plugin.datatables')
@include('superuser.asset.plugin.swal2')

@push('scripts')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

<style>
/* CSS Anda sebelumnya */
.finance-tabs .tab-label::before {
    font-family: "Font Awesome 6 Free","Font Awesome 5 Free";
    font-weight: 900;
    margin-right: 6px;
}
.finance-tabs .tab-payment::before { content: "\f571"; }
.finance-tabs .tab-list::before { content: "\f03a"; }
.finance-tabs .tab-label {
    background-color: #f0f0f0;
    border: 1px solid #ddd;
    border-bottom: none;
    padding: 10px 20px;
    cursor: pointer;
    display: inline-block;
    border-radius: 5px 5px 0 0;
    margin-right: 5px;
    transition: background-color 0.3s ease;
    font-weight: bold;
    color: #555;
}
.finance-tabs .tab-label:hover { background-color: #e0e0e0; }
.finance-tabs .tab-label.active-tab-label {
    background-color: #fff;
    border-color: #ccc;
    border-bottom: 1px solid #fff;
    color: #000;
}
.finance-tabs .tab-content {
    display: none;
    border: 0px solid #ccc;
    padding: 20px;
    border-radius: 0 5px 5px 5px;
    background-color: #fff;
}
.finance-tabs .tab-content.active { display: block; }

#invoice_table {
    table-layout: fixed;
    width: 100% !important;
}
#invoice_table th, 
#invoice_table td {
    text-align: center;
    vertical-align: middle;
    white-space: nowrap;
}

#invoice_table tbody tr {
    cursor: pointer;
}
#invoice_table tbody tr.selected-row {
    background-color: #d1ecf1; /* biru muda */
}

.invoice-unpaid {
    background-color: #fff3cd; /* Warna kuning muda */
}

.invoice-paid {
    background-color: #d4edda; /* Warna hijau muda */
}

/* pastikan select2 dan span rata tengah */
.input-group {
    display: flex;
    align-items: center; /* bikin semua anak sejajar vertikal */
}

/* style span */
.status-text {
    font-size: 1rem;
    font-weight: bold;
    white-space: nowrap;
}

/* warna tulisan (tanpa background block penuh) */
.status-success {
    color: #28a745; /* hijau */
}

.status-danger {
    color: #dc3545; /* merah */
}


</style>

<script>
    $(document).ready(function () {
        $('#lockSaldoBtn').removeClass("btn-success").addClass("btn-danger");
        $('#lockSaldoBtn').find('i').removeClass("fa-lock").addClass("fa-lock-open");

        // Helper function untuk format angka ke Rupiah
        function formatRupiah(angka, prefix) {
            let number_string = angka.toString().replace(/[^,\d]/g, '').toString(),
                split = number_string.split(','),
                sisa = split[0].length % 3,
                rupiah = split[0].substr(0, sisa),
                ribuan = split[0].substr(sisa).match(/\d{3}/gi);

            if (ribuan) {
                let separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }

            rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
            return prefix == undefined ? rupiah : (rupiah ? 'Rp. ' + rupiah : '');
        }

        // Helper function untuk membersihkan format Rupiah
        function cleanRupiah(rupiah) {
            let cleaned = rupiah.toString().replace(/[^0-9,]/g, '').replace(',', '.');
            return parseFloat(cleaned) || 0;
        }

        let saldoTransfer = 0;

        $('#saldo_transfer').on('blur', function() {
            let cleanValue = cleanRupiah($(this).val());
            $(this).val(formatRupiah(cleanValue, 'Rp. '));
            $('#saldo_sisa').val(formatRupiah(cleanValue, 'Rp. '));

            if (cleanValue > 0) {
                $(this).prop("readonly", true);
                $('#lockSaldoBtn').removeClass("btn-danger").addClass("btn-success");
                $('#lockSaldoBtn').find('i').removeClass("fa-lock-open").addClass("fa-lock");
            }
        });

        $("#lockSaldoBtn").on("click", function () {
            const saldoInput   = $("#saldo_transfer");
            const saldoSisa    = cleanRupiah($("#saldo_sisa").val());
            const icon         = $(this).find("i");
            const isReadonly   = saldoInput.prop("readonly");

            // Jika sedang terkunci → coba buka
            if (isReadonly) {
                if (saldoSisa === 0) {
                    saldoInput.prop("readonly", false);
                    $(this).toggleClass("btn-success btn-danger");
                    icon.toggleClass("fa-lock fa-lock-open");
                } else {
                    alert("Saldo belum 0, tidak bisa release!");
                }
                return;
            }

            // Jika sedang terbuka → coba kunci
            const saldoSekarang = cleanRupiah(saldoInput.val());
            if (saldoSekarang > 0) {
                saldoInput.prop("readonly", true);
                $(this).toggleClass("btn-danger btn-success");
                icon.toggleClass("fa-lock-open fa-lock");
            } else {
                alert("Masukkan nominal transfer terlebih dahulu!");
            }
        });


        $('#payment_amount').on('input', function() {
            let cleanValue = cleanRupiah($(this).val());
            $(this).val(formatRupiah(cleanValue, 'Rp. '));
        });

        $('#selectCustomer').select2({
            placeholder: 'Ketik nama customer...',
            allowClear: true,
            ajax: {
                url: "{{ route('superuser.finance.payable.customerSearch') }}",
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        query: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data.map(function(customer) {
                            return {
                                id: customer.id,
                                text: `${customer.name} ${customer.text_kota}`
                            };
                        })
                    };
                },
                cache: true
            }
        });

        $('#selectCustomer').on('change', function(){

            // reset draft data saat ganti customer
            draftData = {
                _token: $('meta[name="csrf-token"]').attr("content"),
                customer_id: null,
                pay_date: null,
                note: null,
                repeater: []
            };

            $("#settelBtn").prop("disabled", true);

            let customerId = $(this).val();

            $('#detail_invoice_id').val('');
            $('#info_tagihan').val('');
            $('#detail_invoice_total').val('');
            $('#payment_amount').val('');
            $('#balance_checkbox').prop('disabled', true).prop('checked', false);
            
            if (customerId) {
                // catat langkah mulai input
                logPayableStep('start', { customer_id: customerId });

                $.get("{{ route('superuser.finance.payable.unpaidInvoices') }}",{customer_id: customerId},function(res){
                    let rows = '';
                    if(res.length > 0){
                        res.forEach(item=>{
                            // Tambahkan class .invoice-unpaid pada setiap baris
                            rows += `
                                <tr class="invoice-row invoice-unpaid" 
                                    data-id="${item.id}" 
                                    data-code="${item.code}" 
                                    data-total-raw="${item.sisa_tagihan.replace(/\./g, '').replace(/,/g, '.')}"
                                    data-total="${item.sisa_tagihan}"
                                    data-type-nota="${item.type_name}">
                                    <td>${item.type_name}</td>
                                    <td>${item.date}</td>
                                    <td>${item.code}</td>
                                    <td>${item.brand}</td>
                                    <td>${item.tagihan}</td>
                                    <td>${item.sisa_tagihan}</td>
                                </tr>`;
                        });
                        $('#invoice_table tbody').html(rows);
                    }else{
                        $('#invoice_table tbody').html('<tr><td colspan="5" class="text-center">Tidak ada invoice yang belum dibayar.</td></tr>');
                    }
                });
            } else {
                $('#invoice_table tbody').html('<tr><td colspan="5" class="text-center">Silahkan cari customer terlebih dahulu.</td></tr>');
            }
        });

        $('#resetCustomer').on('click', function(){
            let previousCustomerId = $('#selectCustomer').val();

            $('#selectCustomer').val(null).trigger('change');
            
            $('#detail_invoice_id').val('');
            $('#detail_invoice_total').val('');
            $('#payment_amount').val('');
            $('#pay_date').val('');
            $('#note').val('');
            
            saldoTransfer = 0;
            $('#saldo_transfer').val('');
            $('#saldo_transfer').prop("readonly", false); // Add this line
            $('#saldo_sisa').val(0);

            // Reset the button's state to unlocked
           
            
            $('#balance_checkbox').prop('checked', false).prop('disabled', true);

            $('#status_span').addClass('d-none');

            if (previousCustomerId) {
                logPayableStep('reset', { customer_id: previousCustomerId });
            }
        });

        var table = $('#invoice_table').DataTable({
            scrollY: "320px",
            scrollX: false,
            scrollCollapse: false,
            paging: false,
            searching: false,
            info: false,
            ordering: false,
            autoWidth: false,
            columnDefs: [
                    // Lebar kolom yang dioptimalkan
                    { "width": "5%", "targets": 0 },
                    { "width": "10%", "targets": 1 },
                    { "width": "10%", "targets": 2 },
                    { "width": "15%", "targets": 3 },
                    { "width": "15%", "targets": 4 },
                    { "width": "15%", "targets": 5 }
            ],
        });

        $(document).on('click', '.invoice-row', function(){
            let invoiceId = $(this).data('id');
            let totalTagihan = cleanRupiah($(this).data('total-raw').toString());
            let invoiceCode = $(this).data('code');
            let typeNota = $(this).data('type-nota');
            
            $('#detail_invoice_id').val(invoiceId);
            $('#detail_invoice_total').val(formatRupiah(totalTagihan, 'Rp. '));
            $('#payment_amount').val(formatRupiah(totalTagihan, 'Rp. '));
            $('#info_tagihan').val(`${invoiceCode} - ${typeNota}`);

            $('#balance_checkbox').prop('disabled', false).prop('checked', false);

            $('#invoice_table tbody tr').removeClass('selected-row');
            $(this).addClass('selected-row');
        });

        $('input[name="tabs"]').on('change', function() {
            let tabId = $(this).attr('id');

            // Cegah pindah ke tab Done kalau masih ada draft yang belum Settel.
            if (tabId === 'tab2' && draftData && draftData.repeater.length > 0) {
                if (!confirm('Masih ada pembayaran yang belum di-Settel. Settel dulu sebelum meninggalkan halaman Payable.\n\nLanjut pindah tab tanpa menyimpan?')) {
                    $('#tab1').prop('checked', true);
                    return;
                }
            }

            $('.tab-content').removeClass('active');
            $(`#content${tabId.replace('tab', '')}`).addClass('active');
        });

        var paidInvoicesTable = $('#paid_invoices_table').DataTable({
            scrollCollapse: true,
            paging: true,
            searching: true,
            info: true,
            ordering: true,
            autoWidth: false,
            columnDefs: [
                { width: "5%", targets: 0 },
                { width: "15%", targets: 1 },
                { width: "15%", targets: 2 },
                { width: "15%", targets: 3 },
                { width: "20%", targets: 4 },
                { width: "10%", targets: 5 },
                { width: "10%", targets: 6 },
                { width: "10%", targets: 7, orderable: false, searchable: false }
            ],
            order: [
                [2, 'desc']
            ],
            dom: "<'row'<'col-sm-2'l><'col-sm-7 text-left'B><'col-sm-3'f>>" +
                "<'row'<'col-sm-12'tr>>" +
                "<'row'<'col-sm-5'i><'col-sm-7'p>>",
        });

        // penampung data sementara
        let draftData = {
            _token: $('meta[name="csrf-token"]').attr("content"),
            customer_id: null,
            pay_date: null,
            note: null,
            repeater: [] // menampung banyak invoice
        };

        // Catat langkah user ke Log Activity. "Proses" hanya menyimpan draft di
        // browser dan belum masuk database, jadi kalau user lupa klik Settel
        // sebelumnya tidak ada jejak sama sekali.
        function logPayableStep(event, payload) {
            $.ajax({
                url: "{{ route('superuser.finance.payable.log_draft') }}",
                method: "POST",
                data: $.extend({
                    _token: $('meta[name="csrf-token"]').attr("content"),
                    event: event
                }, payload || {})
            });
        }

        // Peringatan saat user sudah Proses tetapi belum Settel lalu menutup
        // tab / pindah menu. Browser menampilkan dialog konfirmasi bawaan.
        window.addEventListener('beforeunload', function (e) {
            if (draftData && draftData.repeater.length > 0) {
                e.preventDefault();
                e.returnValue = 'Masih ada pembayaran yang belum di-Settel. Settel dulu sebelum meninggalkan halaman Payable.';
                return e.returnValue;
            }
        });

        $("#prosesBtn").on("click", function () {
            let customerId = $('#selectCustomer').val();
            let payDate = $('#pay_date').val();
            let invoiceId = $('#detail_invoice_id').val();
            let note = $('#note').val();
            let paymentAmount = cleanRupiah($('#payment_amount').val());

            // VALIDASI TAMBAHAN
            if (draftData.customer_id && draftData.customer_id != customerId) {
                alert("Customer tidak boleh berubah sebelum Settle.");
                return;
            }

            let isBalanced = $('#balance_checkbox').is(':checked');
            let totalTagihan = cleanRupiah($('#detail_invoice_total').val());
            let saldoSisa = cleanRupiah($('#saldo_sisa').val());

            if (!customerId || !payDate || !invoiceId || (paymentAmount <= 0 && !isBalanced)) {
                alert('Mohon lengkapi data pembayaran dengan benar!');
                return;
            }

            let amountToPay = paymentAmount;

            // Kalau centang balance, override jadi lunas
            if (isBalanced) {
                amountToPay = totalTagihan;
            }

            // Validasi saldo transfer vs cicilan
            if (amountToPay > saldoSisa) {
                let selisih = amountToPay - saldoSisa;
                if (!(isBalanced && selisih <= 100)) { // toleransi Rp 100 jika Adjustment dicentang
                    alert('Saldo transfer tidak mencukupi untuk pembayaran ini');
                    return;
                }
            }

            // kalau data baru, set header
            if (!draftData.customer_id) {
                draftData.customer_id = customerId;
                draftData.pay_date = payDate;
                draftData.note = note;
            }

            // cek apakah invoice sudah pernah diproses
            let existing = draftData.repeater.find(item => item.invoice_id === invoiceId);
            if (existing) {
                alert("Invoice ini sudah diproses!");
                return;
            }

            // simpan invoice ke draft array
            draftData.repeater.push({
                invoice_id: invoiceId,
                is_balanced: isBalanced ? 1 : 0,
                payable: amountToPay
            });

            // update saldo_sisa di frontend
            let newSaldoSisa = saldoSisa - amountToPay;
            $('#saldo_sisa').val(formatRupiah(newSaldoSisa, 'Rp. '));

            // update tabel invoice
            let row = $(`tr[data-id="${invoiceId}"]`);
            let sisaTagihan = totalTagihan - amountToPay;
            row.find('td:last').text(formatRupiah(sisaTagihan, 'Rp. '));
            if (sisaTagihan <= 0) {
                row.removeClass('invoice-unpaid').addClass('invoice-paid');
                row.off('click').addClass('disabled-row');
            }

            // aktifkan tombol settel
            $("#settelBtn").prop("disabled", false);

            // catat langkah draft (belum settle) ke Log Activity
            logPayableStep('draft', {
                customer_id: customerId,
                invoice_id: invoiceId,
                payable: amountToPay
            });

            alert("Invoice berhasil diproses sementara. Klik Settel untuk simpan ke database.");
        });

        $("#settelBtn").on("click", function () {
            if (!draftData || draftData.repeater.length === 0) {
                alert("Belum ada data invoice yang diproses!");
                return;
            }

            $.ajax({
                url: "{{ route('superuser.finance.payable.store') }}",
                method: "POST",
                data: draftData,
                success: function (res) {
                    if (res.success) {
                        alert("Data berhasil disimpan!");
                        // reset draft
                        draftData = {
                            _token: $('meta[name="csrf-token"]').attr("content"),
                            customer_id: null,
                            pay_date: null,
                            note: null,
                            repeater: []
                        };
                        $("#settelBtn").prop("disabled", true);

                        // reset form detail
                        $('#detail_invoice_id').val('');
                        $('#info_tagihan').val('');
                        $('#detail_invoice_total').val('');
                        $('#payment_amount').val('');
                        $('#note').val('');
                        $('#invoice_table tbody tr').removeClass('selected-row');
                        $('#balance_checkbox').prop('checked', false).prop('disabled', true);
                    } else {
                        // Backend gagal validasi -> TIDAK ADA data yang tersimpan (semua batal).
                        // Beri tahu user dengan jelas invoice mana yang bermasalah,
                        // supaya dia bisa perbaiki draft sebelum coba Settle lagi.
                        alert(
                            'Penyimpanan DIBATALKAN, tidak ada data yang tersimpan.\n\n' +
                            'Alasan: ' + res.message + '\n\n' +
                            'Silakan periksa invoice yang bermasalah, lalu klik Settle lagi.'
                        );
                        // draftData SENGAJA tidak direset di sini, supaya user
                        // masih bisa lihat/koreksi antrian yang sudah diproses,
                        // TAPI ingatkan bahwa belum ada yang tersimpan di server.
                    }
                },
                error: function (xhr) {
                    let msg = 'Terjadi kesalahan saat menyimpan!';
                    try {
                        let json = JSON.parse(xhr.responseText);
                        if (json.message) msg += '\n\nDetail: ' + json.message;
                    } catch (e) {}
                    alert(msg + '\n\nData BELUM tersimpan, silakan coba Settle lagi.');
                    console.error(xhr.responseText);
                }
            });
        });
    });
</script>

@role('Developer', 'superuser')
<script>
    $(function () {
        var auditListUrl = '{{ route('superuser.finance.payable.discount_audit') }}';
        var auditFixUrl = '{{ route('superuser.finance.payable.discount_audit_fix') }}';
        var auditCsrf = '{{ csrf_token() }}';
        var auditData = [];
        var auditSelected = {};

        function auditEscape(value) {
            return $('<div>').text(value === null || value === undefined ? '' : value).html();
        }

        function auditMoney(value) {
            if (value === null || value === undefined) {
                return '-';
            }

            return 'Rp. ' + Number(value).toLocaleString('id-ID', {maximumFractionDigits: 2});
        }

        function auditFilteredRows() {
            var keyword = ($('#discount-audit-search').val() || '').toLowerCase().trim();

            if (!keyword) {
                return auditData;
            }

            return auditData.filter(function (row) {
                return [row.code, row.customer, row.note].join(' ').toLowerCase().indexOf(keyword) !== -1;
            });
        }

        function auditUpdateSelection() {
            var rows = auditFilteredRows();
            var fixable = rows.filter(function (row) {
                return row.action === 'FIX';
            });
            var checkedVisible = fixable.filter(function (row) {
                return auditSelected[row.code];
            }).length;
            var checkedTotal = Object.keys(auditSelected).length;

            $('#discount-audit-check-all')
                .prop('checked', fixable.length > 0 && checkedVisible === fixable.length)
                .prop('indeterminate', checkedVisible > 0 && checkedVisible < fixable.length)
                .prop('disabled', fixable.length === 0);

            $('#btn-discount-audit-fix')
                .prop('disabled', checkedTotal === 0)
                .html('<i class="fa fa-wrench mr-5"></i> Perbaiki Terpilih' + (checkedTotal ? ' (' + checkedTotal + ')' : ''));

            $('#discount-audit-count').text(rows.length + ' nota bermasalah');
        }

        function auditRender() {
            var rows = auditFilteredRows();
            var html = '';

            rows.forEach(function (row) {
                var fixable = row.action === 'FIX';
                var badge = fixable
                    ? '<span class="badge badge-success">Bisa diperbaiki</span>'
                    : '<span class="badge badge-warning">Perlu manual</span>';

                html += '<tr>'
                    + '<td class="text-center"><input type="checkbox" class="discount-audit-check" value="' + auditEscape(row.code) + '"'
                    + (fixable ? '' : ' disabled')
                    + (auditSelected[row.code] ? ' checked' : '') + '></td>'
                    + '<td>' + auditEscape(row.code) + '</td>'
                    + '<td>' + auditEscape(row.customer || '-') + '</td>'
                    + '<td class="text-right">' + auditMoney(row.tagihan) + '</td>'
                    + '<td class="text-right">' + auditMoney(row.dibayar) + '</td>'
                    + '<td class="text-right">' + auditMoney(row.seharusnya) + '</td>'
                    + '<td class="text-right">' + auditMoney(row.selisih) + '</td>'
                    + '<td>' + badge + ' <small class="text-muted">' + auditEscape(row.note) + '</small></td>'
                    + '</tr>';
            });

            if (!rows.length) {
                html = '<tr><td colspan="8" class="text-center text-muted">'
                    + (auditData.length ? 'Tidak ada data yang cocok.' : 'Tidak ada nota bermasalah.')
                    + '</td></tr>';
            }

            $('#discount-audit-tbody').html(html);
            auditUpdateSelection();
        }

        function auditLoad() {
            auditData = [];
            auditSelected = {};
            $('#discount-audit-tbody').html('<tr><td colspan="8" class="text-center text-muted">Memuat data...</td></tr>');
            $('#discount-audit-count').text('Memuat...');
            $('#btn-discount-audit-fix').prop('disabled', true);

            $.ajax({
                url: auditListUrl,
                type: 'GET',
                dataType: 'json',
                data: {year: $('#discount-audit-year').val()}
            }).done(function (response) {
                auditData = response.data || [];
                auditRender();
            }).fail(function (xhr) {
                var message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Gagal memuat data.';

                auditData = [];
                $('#discount-audit-tbody').html('<tr><td colspan="8" class="text-center text-danger">' + auditEscape(message) + '</td></tr>');
                $('#discount-audit-count').text('0 nota bermasalah');
            });
        }

        $('#btn-discount-audit').on('click', function (e) {
            e.preventDefault();
            $('#discount-audit-search').val('');
            $('#modalDiscountAudit').modal('show');
            auditLoad();
        });

        $('#btn-discount-audit-scan').on('click', auditLoad);
        $('#discount-audit-search').on('input', auditRender);

        $(document).on('change', '#discount-audit-check-all', function () {
            var checked = this.checked;

            auditFilteredRows().forEach(function (row) {
                if (row.action !== 'FIX') {
                    return;
                }

                if (checked) {
                    auditSelected[row.code] = true;
                } else {
                    delete auditSelected[row.code];
                }
            });

            auditRender();
        });

        $(document).on('change', '.discount-audit-check', function () {
            if (this.checked) {
                auditSelected[this.value] = true;
            } else {
                delete auditSelected[this.value];
            }

            auditUpdateSelection();
        });

        $('#btn-discount-audit-fix').on('click', function () {
            var codes = Object.keys(auditSelected);

            if (!codes.length) {
                return;
            }

            Swal.fire({
                title: 'Perbaiki ' + codes.length + ' nota?',
                text: 'Tagihan nota dan grand total DO akan disesuaikan ke nilai netto setelah diskon. Tindakan ini mengubah data.',
                type: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, perbaiki',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (!result.value) {
                    return;
                }

                Swal.fire({
                    title: 'Memproses...',
                    allowOutsideClick: false,
                    onOpen: function () {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: auditFixUrl,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        _token: auditCsrf,
                        codes: codes
                    }
                }).done(function (response) {
                    var html = auditEscape(response.message);

                    if (response.fixed && response.fixed.length) {
                        html += '<br><br>' + response.fixed.map(function (row) {
                            return auditEscape(row.code) + ': ' + auditMoney(row.dari) + ' &rarr; ' + auditMoney(row.menjadi);
                        }).join('<br>');
                    }

                    if (response.skipped && response.skipped.length) {
                        html += '<br><br><small>Dilewati: ' + response.skipped.map(function (row) {
                            return auditEscape(row.code);
                        }).join(', ') + '</small>';
                    }

                    Swal.fire({
                        type: response.failed && response.failed.length ? 'warning' : 'success',
                        title: 'Selesai',
                        html: html
                    }).then(function () {
                        auditLoad();
                    });
                }).fail(function (xhr) {
                    var message = xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'Gagal memproses perbaikan.';

                    Swal.fire('Error', message, 'error');
                });
            });
        });
    });
</script>
@endrole
@endpush