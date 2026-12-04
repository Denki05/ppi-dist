@extends('superuser.app')

@push('styles')
<style>
    .pf-page {
        max-width: 1200px;
        margin: 0 auto;
    }
    .pf-page > .breadcrumb { margin-bottom: 10px; }
    .pf-card {
        background: #fff;
        border: 1px solid #e6edf5;
        border-radius: 14px;
        box-shadow: 0 2px 14px rgba(17, 38, 60, .07);
        margin-bottom: 18px;
    }
    .pf-filter { padding: 18px 20px 14px; }
    .pf-filter-grid {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 14px;
    }
    .pf-field { flex: 0 0 auto; }
    .pf-field-date { width: 160px; }
    .pf-field-customer { width: 280px; }
    .pf-field-user { width: 200px; }
    .pf-field label {
        display: block;
        margin-bottom: 6px;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .04em;
        text-transform: uppercase;
        text-align: left;
        white-space: nowrap;
        color: #7b8a9b;
    }
    .pf-field .form-control { height: 38px; }
    .pf-field .select2-container { width: 100% !important; }
    .pf-field .select2-selection--multiple { min-height: 38px; border-color: #dbe4ee; }
    .pf-action { min-width: 132px; }
    .pf-action .btn { height: 38px; border-radius: 8px; font-weight: 600; }
    .pf-hint {
        margin: 14px 0 0;
        font-size: 12px;
        color: #8a99a9;
    }
    .pf-hint i { color: #20a8d8; margin-right: 6px; }

    .pf-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 14px 20px;
        border-bottom: 1px solid #eef3f9;
    }
    .pf-selection-text { font-size: 12.5px; color: #6b7c8d; }
    .pf-selection-text strong { color: #1f6feb; }
    .pf-export-slot { display: flex; gap: 8px; }
    .pf-export-btn {
        width: 42px;
        height: 38px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
    }
    .pf-export-btn.pf-export-excel { background: #1d6f42; border-color: #1d6f42; color: #fff; }
    .pf-export-btn.pf-export-excel:hover { background: #175a35; border-color: #175a35; color: #fff; }
    .pf-export-btn.pf-export-pdf { background: #c0392b; border-color: #c0392b; color: #fff; }
    .pf-export-btn.pf-export-pdf:hover { background: #a33124; border-color: #a33124; color: #fff; }
    .pf-clear {
        margin-left: 10px;
        font-size: 12.5px;
        font-weight: 600;
        color: #e55353;
    }
    .pf-table-wrap { padding: 4px 20px 18px; overflow-x: auto; }
    .pf-tbl-head { padding: 12px 20px 4px; margin-bottom: 0; }
    .pf-tbl-head .dataTables_length { font-size: 12.5px; color: #6b7c8d; font-weight: 400; }
    .pf-tbl-head .dataTables_length label { margin-bottom: 0; }
    .pf-tbl-head .dataTables_length select {
        display: inline-block;
        width: auto;
        height: 32px;
        padding: 2px 26px 2px 8px;
        margin: 0 4px;
        border: 1px solid #dbe4ee;
        border-radius: 6px;
        font-size: 12.5px;
        color: #2f3e4d;
    }
    .pf-tbl-head .dataTables_filter input {
        height: 32px;
        width: 220px;
        margin-left: 6px;
        padding: 2px 10px;
        border: 1px solid #dbe4ee;
        border-radius: 6px;
        font-size: 12.5px;
    }
    .pf-pager {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 20px 14px;
        border-top: 1px solid #f1f5fa;
    }
    .pf-pager-ctrl { display: flex; align-items: center; gap: 4px; }
    .pf-pager-position {
        font-size: 12.5px;
        font-weight: 600;
        color: #33475b;
        min-width: 52px;
        text-align: center;
        font-variant-numeric: tabular-nums;
    }
    .pf-page-btn {
        width: 30px;
        height: 30px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #dbe4ee;
        border-radius: 6px;
        background: #fff;
        color: #2b5f8f;
        font-size: 13px;
        font-weight: 700;
        line-height: 1;
    }
    .pf-page-btn:hover:not(:disabled) { background: #eef4fb; border-color: #c3d6ea; }
    .pf-page-btn:disabled { opacity: .45; cursor: not-allowed; }

    .pf-table { margin-bottom: 0; }
    .pf-table thead th {
        border-top: 0;
        border-bottom: 1px solid #e6edf5;
        background: #f7fafd;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: #64748b;
        white-space: nowrap;
        padding: 12px 10px;
    }
    .pf-table tbody td {
        padding: 11px 10px;
        font-size: 13px;
        color: #2f3e4d;
        vertical-align: middle;
        border-top: 1px solid #f1f5fa;
    }
    .pf-table tbody tr:hover td { background: #f8fbff; }
    .pf-table .pf-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .pf-table .pf-center { text-align: center; }
    .pf-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .03em;
    }
    .pf-badge-unpaid { background: #fdecec; color: #d64545; }
    .pf-badge-paid { background: #e8f7ee; color: #1f9254; }
    .pf-officer {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 6px;
        background: #eef4fb;
        color: #2b5f8f;
        font-size: 12px;
        font-weight: 600;
    }
    .pf-table tbody tr.pf-group-row td {
        background: #eef3f9 !important;
        font-weight: 700;
        color: #33475b;
        border-top: 1px solid #dde7f1;
    }
    .pf-table tbody tr.pf-group-row td.pf-group-name {
        text-align: left;
        white-space: nowrap;
    }
    .pf-table tbody tr.pf-group-row td.pf-group-label {
        text-align: right;
        white-space: nowrap;
    }
    .pf-table tbody tr.pf-group-row.pf-subtotal-row td { color: #1f6feb; }
    .pf-table tfoot td.pf-foot-label { text-align: right; white-space: nowrap; }
    .pf-table tfoot tr.pf-total-row td { color: #d64545; }
    .pf-table tbody tr.pf-group-row td.pf-num { text-align: right; }
    .pf-table tbody tr.pf-group-row:hover td { background: #eef3f9 !important; }
    .pf-table tfoot td {
        padding: 11px 10px;
        font-size: 12.5px;
        font-weight: 700;
        color: #33475b;
        background: #f7fafd;
        border-top: 2px solid #dde7f1;
        vertical-align: middle;
    }
    .pf-table tfoot td.pf-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }

    @media (max-width: 575px) {
        .pf-field-date, .pf-field-customer, .pf-field-user, .pf-action { width: 100%; }
    }
</style>
@endpush

@section('content')
<div class="pf-page">
<nav class="breadcrumb bg-white push">
  <span class="breadcrumb-item">Report</span>
  <span class="breadcrumb-item active">Piutang Faktur</span>
</nav>
@if(session('error') || session('success'))
<div class="alert alert-{{ session('error') ? 'danger' : 'success' }} alert-dismissible fade show" role="alert">
    @if (session('error'))
    <strong>Error!</strong> {!! session('error') !!}
    @elseif (session('success'))
    <strong>Berhasil!</strong> {!! session('success') !!}
    @endif
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
@endif
    <div class="pf-card pf-filter">
      <div class="pf-filter-grid">
        <div class="pf-field pf-field-date">
          <label for="periode_from">Periode From</label>
          <input type="date" class="form-control" name="periode_from" id="periode_from" value="{{ $periode_from }}">
        </div>
        <div class="pf-field pf-field-date">
          <label for="periode_to">Periode To</label>
          <input type="date" class="form-control" name="periode_to" id="periode_to" value="{{ $periode_to }}">
        </div>
        <div class="pf-field pf-field-customer">
          <label for="customer">Customer</label>
          <select class="js-select2 form-control" id="customer" name="customer" data-placeholder="Semua Customer" multiple="multiple">
            <option value="all">All</option>
            @foreach ($customer as $value)
              <option value="{{ $value->id }}">{{ $value->name }} {{ $value->text_kota }}</option>
            @endforeach
          </select>
        </div>
        <div class="pf-field pf-field-user">
          <label for="user">Officer</label>
          <select class="js-select2 form-control" id="user" name="user" data-placeholder="Semua officer" multiple="multiple">
            <option value="all">All</option>
            @foreach ($userOptions as $name)
              <option value="{{ $name }}">{{ $name }}</option>
            @endforeach
          </select>
        </div>
        <div class="pf-action">
          <a href="#" id="btn-filter" class="btn btn-block bg-gd-corporate border-0 text-white">
            Filter <i class="fa fa-search ml-5"></i>
          </a>
        </div>
      </div>
    </div>

    <div class="pf-card">
      <div class="pf-toolbar">
        <div>
          <span id="selection-info" class="pf-selection-text"></span>
          <a href="#" id="btn-clear-selection" class="pf-clear" style="display: none;">Hapus pilihan</a>
        </div>
        <div id="pf-export-slot" class="pf-export-slot">
          <button type="button" class="btn btn-secondary pf-export-btn pf-export-excel" id="btn-export-excel" title="Export Excel"><i class="fa fa-file-excel-o"></i></button>
          <button type="button" class="btn btn-secondary pf-export-btn pf-export-pdf" id="btn-export-pdf" title="Export PDF"><i class="fa fa-file-pdf-o"></i></button>
        </div>
      </div>
      <div class="pf-table-wrap">
        <table class="table pf-table" id="datatables">
          <thead>
            <tr>
              <th class="pf-center" style="width: 36px;">
                <input type="checkbox" id="check-all" title="Centang semua baris di halaman ini">
              </th>
              <th>Customer</th>
              <th>No. Faktur</th>
              <th>Tanggal Faktur</th>
              <th>Jatuh Tempo</th>
              <th class="pf-num">Nilai Faktur</th>
              <th class="pf-num">Hutang (Asing)</th>
              <th class="pf-center">Tempo</th>
              <th class="pf-center">Status Faktur</th>
              <th>Officer</th>
            </tr>
          </thead>
          <tbody>
          </tbody>
          <tfoot>
            <tr class="pf-total-row">
              <td></td>
              <td style="display: none;"></td>
              <td class="pf-foot-label" colspan="3">Total Keseluruhan</td>
              <td class="pf-num" id="grand-nilai">-</td>
              <td class="pf-num" id="grand-hutang">-</td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>
      <div class="pf-pager">
        <span id="pager-info" class="pf-selection-text"></span>
        <div class="pf-pager-ctrl">
          <button type="button" class="pf-page-btn" id="btn-first-page" title="Halaman pertama">&lt;&lt;</button>
          <button type="button" class="pf-page-btn" id="btn-prev-page" title="Sebelumnya">&lt;</button>
          <span id="pager-position" class="pf-pager-position">1/1</span>
          <button type="button" class="pf-page-btn" id="btn-next-page" title="Berikutnya">&gt;</button>
          <button type="button" class="pf-page-btn" id="btn-last-page" title="Halaman terakhir">&gt;&gt;</button>
        </div>
      </div>
    </div>
</div>
@endsection

@include('superuser.asset.plugin.select2')
@include('superuser.asset.plugin.swal2')
@include('superuser.asset.plugin.datatables')
@include('superuser.asset.plugin.daterangepicker')

@push('scripts')
<script type="text/javascript">
    $(document).ready(function() {
        $('.js-select2').select2();
        $('#customer').val(['all']).trigger('change');
        ['#user'].forEach(function(selector) {
            $(selector).val(['all']).trigger('change');
        });

        let startDate = $('#periode_from').val();
        let endDate = $('#periode_to').val();

        let datatableUrl = '{{ route('superuser.finance.invoicing.json2') }}';
        let pdfExportUrl = '{{ route('superuser.finance.invoicing.exportPiutangFakturPdf') }}';
        let excelExportUrl = '{{ route('superuser.finance.invoicing.exportPiutangFakturExcel') }}';

        // Faktur yang dicentang (format: no_faktur|member_id). Kosong = semua baris.
        var selectedRows = {};

        // Ambil nilai select multi; 'all' menang bila ikut terpilih.
        function selectedValues(selector) {
            var values = $(selector).val();
            if (!values || !values.length) {
                return 'all';
            }
            return values.indexOf('all') !== -1 ? 'all' : values.join(',');
        }

        function buildQueryString() {
            var customers = $('#customer').val();
            var selectedCustomers = customers && customers.length ? customers.join(',') : 'all';
            var selectedKeys = Object.keys(selectedRows);

            return 'startDate=' + encodeURIComponent($('#periode_from').val()) +
                '&endDate=' + encodeURIComponent($('#periode_to').val()) +
                '&customer=' + encodeURIComponent(selectedCustomers) +
                '&user=' + encodeURIComponent(selectedValues('#user')) +
                (selectedKeys.length ? '&selected=' + encodeURIComponent(selectedKeys.join(',')) : '');
        }

        function buildDatatableUrl() {
            return datatableUrl + '?' + buildQueryString();
        }

        function exportUrl(url) {
            return url + '?' + buildQueryString();
        }

        function updateSelectionInfo() {
            var count = Object.keys(selectedRows).length;
            $('#selection-info').text(count
                ? count + ' faktur dipilih — Export hanya memuat faktur yang dicentang.'
                : 'Belum ada faktur dicentang — Export memuat semua faktur sesuai filter.');
            $('#btn-clear-selection').toggle(count > 0);
            $('#check-all').prop('checked', false);
        }

        // Panggil setelah semua function dideklarasikan (hoisting function
        // tidak berlaku untuk variabel let di atasnya).
        let firstDatatableUrl = buildDatatableUrl();

        function formatRupiah(value) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            }).format(Number(value) || 0);
        }

        // Halaman aktif untuk paging per grup customer (server-side).
        var currentPage = 0;
        var totalPages = 1;

        var datatable = $('#datatables').DataTable({
            processing: true,
            serverSide: true,
            // Paging internal DataTables tidak dipakai (pager kustom di bawah
            // tabel), tapi harus aktif agar "Show entries" bisa mengubah
            // ukuran target halaman. Elemen pager bawaan dimatikan via dom.
            paging: true,
            ajax: {
                "url": firstDatatableUrl,
                "dataType": "json",
                "type": "GET",
                "data": function(d) {
                    d._token = "{{ csrf_token() }}";
                    d.page = currentPage;
                }
            },
            columns: [
                {
                    data: 'row_key',
                    orderable: false,
                    searchable: false,
                    className: 'pf-center',
                    render: function(data, type, row) {
                        var checked = selectedRows[data] ? ' checked' : '';
                        return '<input type="checkbox" class="row-check" data-key="' + data + '"' + checked + '>';
                    }
                },
                { data: 'account_customer' },
                { data: 'no_faktur' },
                { data: 'tanggal_faktur' },
                { data: 'jatuh_tempo' },
                {
                    data: 'nilai_faktur',
                    className: 'pf-num',
                    render: function(data, type) {
                        return type === 'display' ? formatRupiah(data) : data;
                    }
                },
                {
                    data: 'hutang_asing',
                    className: 'pf-num',
                    render: function(data, type) {
                        return type === 'display' ? formatRupiah(data) : data;
                    }
                },
                { data: 'diff_days', className: 'pf-center' },
                {
                    data: 'status_faktur',
                    className: 'pf-center',
                    render: function(data) {
                        var cls = data === 'UNPAID' ? 'pf-badge pf-badge-unpaid' : 'pf-badge pf-badge-paid';
                        return '<span class="' + cls + '">' + data + '</span>';
                    }
                },
                {
                    data: 'officer',
                    defaultContent: '-',
                    render: function(data) {
                        return data && data !== '-' ? '<span class="pf-officer">' + data + '</span>' : '-';
                    }
                },
            ],
            order: [[1, 'asc'], [2, 'asc']],
            lengthMenu: [10, 25, 50, 100],
            pageLength: 10,
            dom: "<'row pf-tbl-head'<'col-sm-6'l><'col-sm-6 text-right'f>>" +
                "<'row'<'col-sm-12'tr>>",
            rowGroup: {
                dataSrc: 'account_customer',
                startRender: function(rows, group) {
                    // Header grup: nama customer saja. Nominal sengaja tidak
                    // ditampilkan di sini, subtotal ditaruh di akhir grup.
                    // Kolom customer (indeks 1) tersembunyi lewat columnDefs,
                    // jadi selnya dibuat display:none dan TIDAK boleh dilintasi
                    // colspan — jika dilintasi, lebar kolom bergeser.
                    return $('<tr class="pf-group-row"/>')
                        .append('<td></td>')
                        .append('<td style="display:none;"></td>')
                        .append('<td class="pf-group-name" colspan="2">' + group + '</td>')
                        .append('<td></td>')
                        .append('<td></td>')
                        .append('<td></td>')
                        .append('<td></td>')
                        .append('<td></td>')
                        .append('<td></td>');
                },
                endRender: function(rows, group) {
                    var totalNilaiFaktur = rows
                        .data()
                        .pluck('nilai_faktur')
                        .reduce(function(a, b) {
                            return a + (parseFloat(b) || 0);
                        }, 0);

                    var totalHutangAsing = rows
                        .data()
                        .pluck('hutang_asing')
                        .reduce(function(a, b) {
                            return a + (parseFloat(b) || 0);
                        }, 0);

                    // Baris subtotal di akhir grup: label menempel di kiri
                    // nominal, tepat di bawah header Nilai Faktur & Hutang.
                    return $('<tr class="pf-group-row pf-subtotal-row"/>')
                        .append('<td></td>')
                        .append('<td style="display:none;"></td>')
                        .append('<td class="pf-group-label" colspan="3">Subtotal</td>')
                        .append('<td class="pf-num">' + formatRupiah(totalNilaiFaktur) + '</td>')
                        .append('<td class="pf-num">' + formatRupiah(totalHutangAsing) + '</td>')
                        .append('<td></td>')
                        .append('<td></td>')
                        .append('<td></td>');
                }
            },
            columnDefs: [
                {
                    targets: 1, // Kolom account_customer hanya dipakai untuk grouping
                    visible: false
                }
            ],
            drawCallback: function(settings) {
                // Total keseluruhan dari server (semua baris terfilter).
                var summary = settings.json && settings.json.summary;
                $('#grand-nilai').text(summary ? formatRupiah(summary.nilai_faktur) : '-');
                $('#grand-hutang').text(summary ? formatRupiah(summary.hutang_asing) : '-');

                var paging = settings.json && settings.json.paging;
                if (paging) {
                    currentPage = paging.page;
                    totalPages = paging.pages;
                    $('#pager-info').text(paging.total + ' faktur');
                    $('#pager-position').text((paging.page + 1) + '/' + paging.pages);
                    $('#btn-first-page').prop('disabled', paging.page <= 0);
                    $('#btn-prev-page').prop('disabled', paging.page <= 0);
                    $('#btn-next-page').prop('disabled', paging.page >= paging.pages - 1);
                    $('#btn-last-page').prop('disabled', paging.page >= paging.pages - 1);
                }
            }
        });

        // Tombol export di toolbar (bukan lewat plugin DataTables).
        $('#btn-export-excel').on('click', function() {
            window.location.href = exportUrl(excelExportUrl);
        });
        $('#btn-export-pdf').on('click', function() {
            window.location.href = exportUrl(pdfExportUrl);
        });

        // Pager per grup customer (halaman tidak berukuran tetap).
        $('#btn-first-page').on('click', function() {
            if (currentPage > 0) {
                currentPage = 0;
                datatable.ajax.reload();
            }
        });
        $('#btn-prev-page').on('click', function() {
            if (currentPage > 0) {
                currentPage--;
                datatable.ajax.reload();
            }
        });
        $('#btn-next-page').on('click', function() {
            if (currentPage < totalPages - 1) {
                currentPage++;
                datatable.ajax.reload();
            }
        });
        $('#btn-last-page').on('click', function() {
            if (currentPage < totalPages - 1) {
                currentPage = totalPages - 1;
                datatable.ajax.reload();
            }
        });

        // Ganti "Show entries" = ukuran target per halaman; mulai dari halaman 1.
        $('#datatables').on('length.dt', function() {
            currentPage = 0;
        });

        // Pencarian baru juga selalu mulai dari halaman pertama. Listener
        // capture dipakai agar reset berjalan SEBELUM handler DataTables
        // mengirim request (handler biasa kalah urutan, request sudah jalan).
        document.addEventListener('input', function(e) {
            if (e.target && e.target.matches && e.target.matches('.pf-tbl-head .dataTables_filter input')) {
                currentPage = 0;
            }
        }, true);

        // Checklist baris: centang per faktur, atau semua baris di halaman ini.
        $('#datatables tbody').on('change', '.row-check', function() {
            var key = $(this).data('key');
            if (this.checked) {
                selectedRows[key] = true;
            } else {
                delete selectedRows[key];
            }
            updateSelectionInfo();
        });

        $('#check-all').on('change', function() {
            var checked = this.checked;
            $('#datatables tbody .row-check').each(function() {
                var key = $(this).data('key');
                $(this).prop('checked', checked);
                if (checked) {
                    selectedRows[key] = true;
                } else {
                    delete selectedRows[key];
                }
            });
            updateSelectionInfo();
        });

        $('#btn-clear-selection').on('click', function(e) {
            e.preventDefault();
            selectedRows = {};
            $('#datatables tbody .row-check').prop('checked', false);
            updateSelectionInfo();
        });

        updateSelectionInfo();

        $('#btn-filter').on('click', function(e) {
          e.preventDefault();

          // Update startDate and endDate values
          startDate = $('#periode_from').val();
          endDate = $('#periode_to').val();

          // Filter baru selalu mulai dari halaman pertama.
          currentPage = 0;

          // Reload the DataTable with the new filter values
          datatable.ajax.url(buildDatatableUrl()).load();
        });
    })
</script>
@endpush