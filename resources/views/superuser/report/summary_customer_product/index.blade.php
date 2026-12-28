@extends('superuser.app')

@section('content')
@include('superuser.report.partials.style')
<div class="rpt-page">
@include('superuser.report.partials.header', ['title' => 'Summary Customer - Produk', 'group' => 'Operasional', 'groupKey' => 'operasional', 'report' => 'Customer'])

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

<form action="{{ route('superuser.report.summary_customer_product.print_report') }}" method="POST" target="_blank">
  @csrf
  @php
    $selectedCustomer = array_filter(explode(',', (string) request('customer', '')));
    $selectedBrand = array_filter(explode(',', (string) request('brand', '')));
    $selectedProduct = array_filter(explode(',', (string) request('product', '')));
  @endphp

  @component('superuser.report.partials.filter', ['period' => 'range', 'periods' => ['month', 'year', 'range']])
    <div class="rpt-field rpt-field-4">
      <label for="customer">Customer</label>
      <select class="js-select2 form-control" id="customer" name="customer[]" data-placeholder="Pilih customer" multiple required>
        <option value="all" {{ empty($selectedCustomer) ? 'selected' : '' }}>All</option>
        @foreach($customers as $row)
          <option value="{{ $row->id }}" {{ in_array((string) $row->id, $selectedCustomer, true) ? 'selected' : '' }}>{{ $row->name }} {{ $row->text_kota }}</option>
        @endforeach
      </select>
    </div>
    <div class="rpt-field rpt-field-4">
      <label for="brand">Brand</label>
      <select class="js-select2 form-control" id="brand" name="brand[]" data-placeholder="Pilih brand" multiple>
        <option value="all" {{ empty($selectedBrand) ? 'selected' : '' }}>All</option>
        @foreach($brand as $row)
          <option value="{{ $row->brand_name }}" {{ in_array((string) $row->brand_name, $selectedBrand, true) ? 'selected' : '' }}>{{ $row->brand_name }}</option>
        @endforeach
      </select>
    </div>
    <div class="rpt-field rpt-field-4">
      <label for="product">Produk</label>
      <select class="js-select2 form-control" id="product" name="product[]" data-placeholder="Pilih produk" multiple>
        <option value="all" {{ empty($selectedProduct) ? 'selected' : '' }}>All</option>
      </select>
    </div>
    <div class="rpt-field rpt-field-2" id="range-from">
      <label for="start_date">Dari Tanggal</label>
      <input type="date" class="form-control" id="start_date" name="start" required value="{{ request('periode_from', date('Y-m-01')) }}">
    </div>
    <div class="rpt-field rpt-field-2" id="range-to">
      <label for="end_date">Sampai Tanggal</label>
      <input type="date" class="form-control" id="end_date" name="end" required value="{{ request('periode_to', date('Y-m-d')) }}">
    </div>
    <div class="rpt-field rpt-field-4">
      <label class="rpt-field-label">Opsi</label>
      <label class="rpt-switch">
        <input type="checkbox" name="non_bulan" value="1" id="nominal_show" {{ request('non_bulan') == '1' ? 'checked' : '' }}>
        Non Bulan
      </label>
    </div>
    @slot('actions')
      <button type="submit" class="btn btn-soft" id="rpt-export-btn"><i class="fa fa-download"></i> Export PDF</button>
    @endslot
  @endcomponent
</form>

</div>
@include('superuser.report.partials.export-modal')
@endsection

@include('superuser.asset.plugin.select2')
@include('superuser.asset.plugin.swal2')
@include('superuser.asset.plugin.datatables')
@include('superuser.asset.plugin.daterangepicker')
@include('superuser.asset.plugin.datatables-button')

@push('scripts')
<script type="text/javascript">
    $(document).ready(function() {
        $('.js-select2').select2();

        var initialBrands = @json($selectedBrand);
        var initialProducts = @json($selectedProduct);

        function loadProducts(brands, preselect) {
          if (!brands || brands.length === 0 || brands.indexOf('all') !== -1) {
            $('#product').html('<option value="all" selected>All</option>').trigger('change');
            return;
          }
          $.ajax({
            url: "{{ route('superuser.report.summary_customer_product.getProductsByBrand') }}",
            type: "GET",
            data: { brand: brands },
            success: function (data) {
              var opts = '<option value="all">All</option>';
              data.forEach(function (product) {
                var sel = preselect && preselect.indexOf(String(product.product_id)) !== -1 ? ' selected' : '';
                opts += '<option value="' + product.product_id + '"' + sel + '>' + product.product_code + ' - ' + product.product_name + ' (' + product.product_kemasan + ')</option>';
              });
              $('#product').html(opts).trigger('change');
            }
          });
        }

        if (initialBrands && initialBrands.length) {
          loadProducts(initialBrands, initialProducts);
        }

        $('#brand').on('change', function () {
          loadProducts($(this).val(), []);
        });
    });
</script>
@endpush
