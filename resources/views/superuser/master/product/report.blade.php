@extends('superuser.app')

@section('content')
@include('superuser.report.partials.style')
<div class="rpt-page">
@include('superuser.report.partials.header', ['title' => 'Produk - Material', 'group' => 'Operasional', 'groupKey' => 'operasional', 'report' => 'Produk'])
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
  @php($selectedVendor = array_filter(explode(',', (string) request('vendor', ''))))
  @component('superuser.report.partials.filter', ['noPreset' => true])
    <div class="rpt-field rpt-field-6">
      <label for="vendor">Vendor</label>
      <select class="js-select2 form-control" id="vendor" name="vendor" data-placeholder="Semua vendor" multiple="multiple">
        <option value="all">All</option>
        @foreach($vendor AS $item)
          <option value="{{ $item->id }}" {{ in_array((string) $item->id, $selectedVendor, true) ? 'selected' : '' }}>{{ $item->name }}</option>
        @endforeach
      </select>
    </div>
    @slot('actions')
      <a href="{{ route('superuser.master.product.print_product_material') }}" class="btn btn-soft" id="rpt-print-material"><i class="fa fa-print"></i> Cetak PDF</a>
      <button type="button" class="btn btn-soft" id="rpt-export-btn"><i class="fa fa-download"></i> Export</button>
    @endslot
  @endcomponent

      <div class="rpt-card">
        <div class="rpt-card-body">
            <div class="row mb-30">
              <div class="col-12">
                <table class="table" id="datatables">
                  <thead>
                    <tr>
                      <th>Vendor</th>
                      <th>Material</th>
                      <th>Searah</th>
                      <th>Brand</th>
                      <th>Produk</th>
                      <th>Harga</th>
                    </tr>
                  </thead>
                  <tbody>
                  </tbody>
                </table>
              </div>
            </div>
        </div>
      </div>
</div>
@include('superuser.report.partials.auto')
@include('superuser.report.partials.export-modal')
@endsection

@include('superuser.asset.plugin.select2')
@include('superuser.asset.plugin.swal2')
@include('superuser.asset.plugin.datatables')
@include('superuser.asset.plugin.daterangepicker')
@include('superuser.asset.plugin.datatables-button')

@push('scripts')
<script type="text/javascript">
  $(function () {
    $('#rpt-print-material').on('click', function (e) {
      e.preventDefault();
      var vendor = $('#vendor').val() || [];
      var url = $(this).attr('href');
      if (vendor.length) { url += '?vendor=' + encodeURIComponent(vendor.join(',')); }
      window.open(url, '_blank');
    });

    $('#rpt-export-btn').on('click', function () {
      window.RptExport.open({ formats: ['excel', 'pdf'], desc: 'Export Produk - Material sesuai filter aktif.' });
    });
    $('#rpt-export-confirm').on('click', function () {
      var idx = window.RptExport.format === 'excel' ? 0 : 1;
      var $table = $('table.datatable, table#datatable, table#datatables').first();
      var dt = $table.DataTable();
      var buttons = dt.buttons();
      if (buttons.length > idx) { buttons.eq(idx).trigger(); } else { dt.button(idx).trigger(); }
      $('#rptExportModal').modal('hide');
    });
  });

    $(document).ready(function() {
        $('.js-select2').select2();

        let datatableUrl = '{{ route('superuser.master.product.json2') }}';
        let initialVendor = $('#vendor').val();
        let firstDatatableUrl = datatableUrl + '?vendor=' + (initialVendor && initialVendor.length ? initialVendor : 'all');

        var datatable = $('#datatables').DataTable({
          "language": {
              "processing": "<span class='fa-stack fa-lg'>\n\
                                <i class='fa fa-spinner fa-spin fa-stack-2x fa-fw'></i>\n\
                            </span>",
          },
          processing: true,
          serverSide: false,
          ajax: {
              "url": firstDatatableUrl,
              "dataType": "json",
              "type": "GET",
              "data": {
                  _token: "{{ csrf_token() }}"
              }
          },
          columns: [
            { data: 'vendor_name' },
            { data: 'material' },
            { data: 'searah_name' },
            { data: 'brand' },
            { data: 'produk' },
            { data: 'harga' },
          ],
          order: [
            [0, 'asc']
          ],
          pageLength: 10,
          lengthMenu: [
            [10, 25, 50, 100],
            [10, 25, 50, 100]
          ],
          dom: "<'row'<'col-sm-2'l><'col-sm-7 text-left'B><'col-sm-3'f>>" +
            "<'row'<'col-sm-12'tr>>" +
            "<'row'<'col-sm-5'i><'col-sm-7'p>>",
          buttons: [
            {
              extend: 'excel',
              text: '<i class="fa fa-file-excel-o"></i>',
              title: 'Report Produk - Material',
              exportOptions: {
                modifier: {
                  page: 'all'
                }
              }
            },
            {
              extend: 'pdf',
              text: '<i class="fa fa-file-pdf-o"></i>',
              title: 'Report Produk - Material',
              orientation: 'landscape',
              pageSize: 'A4',
              exportOptions: {
                columns: ':visible'
              }
            }
          ]
        });

        $('#btn-filter').on('click', function(e) {
            e.preventDefault();
            let vendor = $('#vendor').val();
            let newDatatableUrl = datatableUrl + '?vendor=' + (vendor && vendor.length ? vendor : 'all');
            datatable.ajax.url(newDatatableUrl).load();
        });
    });
</script>
@endpush
