@extends('superuser.app')

@section('content')
<nav class="breadcrumb bg-white push">
  <span class="breadcrumb-item">Report</span>
  <span class="breadcrumb-item">Management</span>
  <span class="breadcrumb-item">Penjualan Sales</span>
  <span class="breadcrumb-item active">Kinerja Sales</span>
</nav>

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

<div id="alert-block"></div>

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

@if(session()->has('message'))
<div class="alert alert-success alert-dismissable" role="alert">
  <button type="button" class="close" data-dismiss="alert" aria-label="Close">
      <span aria-hidden="true">×</span>
  </button>
  <h3 class="alert-heading font-size-h4 font-w400">Success</h3>
  <p class="mb-0">{{ session()->get('message') }}</p>
</div>
@endif

<div class="block">
  <hr class="my-20">
  <div class="block-content block-content-full">
          <div class="mb-3 row">
            <div class="col-3 col-form-label required"><h5>Sales :</h5></div>
              <div class="col">
                <select class="js-select2 form-control" id="sales" name="sales[]" style="width: 50%;" data-placeholder="Select Sales" multiple required>
                  <option value="">Pilih Sales</option>
                  @php($selectedSales = array_filter(explode(',', (string) request('sales', ''))))
                  @foreach($sales as $sale)
                    <option value="{{ $sale->officer }}" {{ in_array((string) $sale->officer, $selectedSales, true) ? 'selected' : '' }}>{{ $sale->officer }}</option>
                  @endforeach
                </select>
              </div>
          </div>
        <div class="row">
          <div class="col-lg-3">
            <div class="form-group">
              <label>Set Period From</label>
              <input type="date" name="period_from" id="period_from" class="form-control" value="{{ request('periode_from', request('period_from', date('Y-m-01'))) }}">
            </div>   
          </div>
          <div class="col-lg-3">
            <div class="form-group">
              <label>Set Period To</label>
              <input type="date" name="period_to" id="period_to" class="form-control" value="{{ request('periode_to', request('period_to', date('Y-m-d'))) }}">
            </div>   
          </div>
          <div class="col-lg-3">
            <div class="form-group">
              <br>
              <!-- <button class="btn btn-success" type="submit"><i class="fa fa-print"></i> print</button> -->
              <button type="submit" id="printReport" class="btn btn-success"><i class="fa fa-print"></i> Print</button>
              <!-- <button type="submit" id="printReport" class="btn btn-success">Print</button> -->
            </div>   
          </div>
        </div>
  </div>
</div>

@endsection

@include('superuser.asset.plugin.select2')
@include('superuser.asset.plugin.swal2')

@push('scripts')
  <script type="text/javascript">
    
    $(function(){
      $('.js-select2').select2();

      $('#printReport').on('click', function(e) {
        e.preventDefault();
        let start = $('#period_from').val();
        let end = $('#period_to').val();
        let sales = $('#sales').val() || [];

        let $form = $('<form>', {
          method: 'POST',
          action: "{{ route('superuser.report.employee_performance_product.print_report') }}",
          target: '_blank'
        });
        $form.append($('<input>', { type: 'hidden', name: '_token', value: "{{ csrf_token() }}" }));
        $form.append($('<input>', { type: 'hidden', name: 'start', value: start }));
        $form.append($('<input>', { type: 'hidden', name: 'end', value: end }));
        sales.forEach(function (value) {
          $form.append($('<input>', { type: 'hidden', name: 'sales[]', value: value }));
        });
        $('body').append($form);
        $form.trigger('submit');
        $form.remove();
      })
    });
  </script>
@endpush
