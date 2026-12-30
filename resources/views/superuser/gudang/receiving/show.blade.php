@extends('superuser.app')

@section('content')

<nav class="breadcrumb bg-white push">
  <span class="breadcrumb-item">Purchasing</span>
  <span class="breadcrumb-item">Receiving</span>
  <span class="breadcrumb-item">{{ $receiving->code }}</span>
</nav>

<div class="block">
  <div class="block-header block-header-default">
    <h3 class="block-title">Receiving</h3>
  </div>
  <div class="block-content">
    <div class="row">
      <label class="col-md-3 col-form-label text-right">Code</label>
      <div class="col-md-7">
        <div class="form-control-plaintext">{{ $receiving->code }}</div>
      </div>
    </div>
    <div class="row">
      <label class="col-md-3 col-form-label text-right">Warehouse</label>
      <div class="col-md-7">
        <div class="form-control-plaintext">{{ $receiving->warehouse->name }}</div>
      </div>
    </div>
    <div class="row">
      <label class="col-md-3 col-form-label text-right">PBM Date</label>
      <div class="col-md-7">
        <div class="form-control-plaintext">{{ $receiving->pbm_date ? date('d/m/Y', strtotime($receiving->pbm_date)) : '' }}</div>
      </div>
    </div>
    <div class="row">
      <label class="col-md-3 col-form-label text-right">Note</label>
      <div class="col-md-7">
        <div class="form-control-plaintext">{{ $receiving->description ?? '-' }}</div>
      </div>
    </div>
    <div class="row">
      <label class="col-md-3 col-form-label text-right">Status</label>
      <div class="col-md-7">
        <div class="form-control-plaintext">{{ $receiving->status() }}</div>
      </div>
    </div>

    <div class="form-group row pt-30">
      <div class="col-md-6">
        <a href="{{ route('superuser.gudang.receiving.index') }}">
          <button type="button" class="btn bg-gd-cherry border-0 text-white">
            <i class="fa fa-arrow-left mr-10"></i> Back
          </button>
        </a>
      </div>

      <div class="col-md-6 text-right">
        @php
            use App\Entities\Gudang\Receiving as RI;
            $role = $superuser->division;           // singkat
            $canReviseQty = $receiving->status == RI::STATUS['ACC'] && in_array($role, ['Admin', 'Developer', 'Management']);
        @endphp

        {{-- 1. Draft (ACTIVE) – tombol Edit/Publish/Delete hanya utk Admin & Developer --}}
        @if($receiving->status == \App\Entities\Gudang\Receiving::STATUS['ACTIVE']
            && in_array($role, ['Admin','Developer']))
            <a href="{{ route('superuser.gudang.receiving.edit', $receiving->id) }}">
                <button type="button" class="btn bg-gd-sea border-0 text-white">
                    Edit <i class="fa fa-pencil ml-10"></i>
                </button>
            </a>

            <a href="{{ route('superuser.gudang.receiving.publish', $receiving->id) }}">
              <button type="button" class="btn bg-gd-leaf border-0 text-white">
                Publish to QC <i class="fa fa-check ml-10"></i>
              </button>
            </a>

            <a href="javascript:deleteConfirmation('{{ route('superuser.gudang.receiving.destroy', $receiving->id) }}', true)">
                <button type="button" class="btn bg-gd-pulse border-0 text-white">
                    Delete <i class="fa fa-trash ml-10"></i>
                </button>
            </a>

        {{-- 2. Tahap QC – tombol Finish QC hanya utk Warehouse --}}
        @elseif($receiving->status == \App\Entities\Gudang\Receiving::STATUS['QC'] && in_array($role, ['Warehouse','Developer']))
            <a href="{{ route('superuser.gudang.receiving.publish', $receiving->id) }}">
              <button type="button" class="btn bg-gd-leaf border-0 text-white">
                Publish to Ready <i class="fa fa-check ml-10"></i>
              </button>
            </a>

        {{-- 3. Tahap ACC --}}
        @elseif($receiving->status == \App\Entities\Gudang\Receiving::STATUS['READY'] && in_array($role, ['Admin','Developer']))
            <a href="javascript:saveConfirmation2('{{ route('superuser.gudang.receiving.acc_ri', $receiving->id) }}')">
                <button type="button" class="btn bg-gd-leaf border-0 text-white" title="ACC">
                  ACC <i class="fa fa-check"></i>
                </button>
            </a>
        @endif

        @if($canReviseQty)
          <button type="button" class="btn btn-sm btn-warning" id="btnOpenQtyRevision" title="Revisi qty produk yang sudah ACC">
            <i class="fa fa-edit"></i> Revisi Qty
          </button>
        @endif
      </div>
    </div>
  </div>
</div>

<div class="block">
  <div class="block-header block-header-default">
    <h3 class="block-title">Detail ({{ $receiving->details->count() }})</h3>
  </div>
  <div class="block-content">
    <table id="datatable" class="table table-striped">
      <thead>
        <tr>
          <th class="text-center">#</th>
          <th class="text-center">Product</th>
          <th class="text-center">Quantity SJ</th>
          <th class="text-center">Quantity QC</th>
          <th class="text-center">Kurang Kirim</th>
          <th class="text-center">NO BATCH</th>
          <th class="text-center">Note</th>
        </tr>
      </thead>
      <tbody>
        @foreach($receiving->details as $detail)
        <tr>
          <td class="text-center">{{ $loop->iteration }}</td>
          <td class="text-center">{{ $detail->product_pack->code }} - <b>{{ $detail->product_pack->name }}</b> - {{$detail->product_pack->packaging->pack_name}}</td>
          <td class="text-center">{{ $detail->quantity_po }}</td>
          <td class="text-center">{{ $detail->quantity_ri ?? '-' }}</td>
          <td class="text-center">{{ $detail->selisih ?? '-' }}</td>
          <td class="text-center">{{ $detail->no_batch ?? '-'}}</td>
          <td class="text-center">{{ $detail->note ?? '-' }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@if($canReviseQty)
<div class="modal fade" id="riQtyRevisionModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Revisi Qty Receiving setelah ACC</h5>
        <button type="button" class="close js-ri-rev-close" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label class="font-weight-bold">Pilih produk yang akan direvisi</label>
          <select class="form-control js-select2-ri-rev" id="riRevDetailSelect" style="width:100%;">
            <option value="">— Pilih produk —</option>
            @foreach($receiving->details as $detail)
              <option value="{{ $detail->id }}"
                data-qty="{{ $detail->quantity_ri }}"
                data-product="{{ optional($detail->product_pack)->code ?? '-' }} - {{ optional($detail->product_pack)->name ?? '-' }}{{ $detail->product_pack && $detail->product_pack->packaging ? ' - ' . $detail->product_pack->packaging->pack_name : '' }}">
                {{ optional($detail->product_pack)->code ?? '-' }} - {{ optional($detail->product_pack)->name ?? '-' }}{{ $detail->product_pack && $detail->product_pack->packaging ? ' - ' . $detail->product_pack->packaging->pack_name : '' }} (Qty RI: {{ $detail->quantity_ri }})
              </option>
            @endforeach
          </select>
          <small class="text-muted">Pilih produk yang qty diterimanya salah. Data penjualan tetap; pergerakan RI dan saldo kartu stok dihitung ulang otomatis.</small>
        </div>

        <div id="riRevForm" style="display:none;">
          <div class="form-row">
            <div class="form-group col-md-4">
              <label>Qty diterima saat ini</label>
              <input type="text" class="form-control" id="riRevOldQty" readonly>
            </div>
            <div class="form-group col-md-4">
              <label>Qty baru</label>
              <input type="number" class="form-control" id="riRevNewQty" step="0.01" min="0.01">
            </div>
            <div class="form-group col-md-4">
              <label>&nbsp;</label>
              <button type="button" class="btn btn-primary btn-block" id="riRevSimulateBtn">Simulasi</button>
            </div>
          </div>
          <div class="form-group">
            <label>Alasan revisi</label>
            <textarea class="form-control" id="riRevReason" rows="2" maxlength="1000" placeholder="Contoh: salah input qty, seharusnya 75.5 kg"></textarea>
          </div>
          <div id="riRevResult" style="display:none;">
            <div id="riRevWarnings"></div>
            <div class="table-responsive">
              <table class="table table-sm table-bordered">
                <thead><tr><th>Transaksi</th><th>Tanggal</th><th>Masuk (lama → baru)</th><th>Keluar</th><th>Saldo (lama → baru)</th></tr></thead>
                <tbody id="riRevTimeline"></tbody>
              </table>
            </div>
            <p class="mb-1" id="riRevStock"></p>
            <p class="mb-1" id="riRevSelisih"></p>
          </div>
          <div id="riRevHistory" class="mt-2"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary js-ri-rev-close">Tutup</button>
        <button type="button" class="btn btn-danger" id="riRevApplyBtn" disabled>Terapkan Revisi</button>
      </div>
    </div>
  </div>
</div>
@endif
@endsection

@include('superuser.asset.plugin.datatables')
@include('superuser.asset.plugin.magnific-popup')
@include('superuser.asset.plugin.swal2')
@include('superuser.asset.plugin.select2')

@push('scripts')
<script src="{{ asset('utility/superuser/js/form.js') }}"></script>
<script type="text/javascript">
$(document).ready(function () {
  var CSRF = '{{ csrf_token() }}';
  var RI_REV = { detailId: null, plan: null };
  var QTY_REVISION_SIMULATE_TPL = '{{ route("superuser.gudang.receiving.detail.qty_revision.simulate", [$receiving->id, ":detail"]) }}';
  var QTY_REVISION_APPLY_TPL = '{{ route("superuser.gudang.receiving.detail.qty_revision.apply", [$receiving->id, ":detail"]) }}';
  var QTY_REVISION_HISTORY_TPL = '{{ route("superuser.gudang.receiving.detail.qty_revision.history", [$receiving->id, ":detail"]) }}';

  function esc(s) {
    return String(s === null || s === undefined ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function fmtQty(v) {
    var n = parseFloat(v);
    if (isNaN(n)) return '-';
    return n.toFixed(2).replace(/\.00$/, '').replace(/(\.\d*?)0+$/, '$1');
  }

  function loadRevisionHistory() {
    if (!RI_REV.detailId) return;
    var url = QTY_REVISION_HISTORY_TPL.replace(':detail', RI_REV.detailId);
    $.getJSON(url).done(function(resp) {
      var rows = (resp && resp.data) || [];
      if (!rows.length) { $('#riRevHistory').html(''); return; }
      var html = '<h6>Riwayat revisi</h6><ul class="small mb-0">';
      rows.forEach(function(r) {
        html += '<li>#' + esc(r.id) + ' ' + esc(fmtQty(r.old_quantity_ri)) + ' → ' + esc(fmtQty(r.new_quantity_ri))
          + ' (stok ' + esc(fmtQty(r.old_stock)) + ' → ' + esc(fmtQty(r.new_stock)) + ')'
          + ' · ' + esc(r.approved_at || '-') + ' · ' + esc(r.reason) + '</li>';
      });
      $('#riRevHistory').html(html + '</ul>');
    });
  }

  function resetRevisionForm() {
    RI_REV.detailId = null;
    RI_REV.plan = null;
    $('#riRevDetailSelect').val('');
    $('#riRevForm').hide();
    $('#riRevOldQty').val('');
    $('#riRevNewQty').val('');
    $('#riRevReason').val('');
    $('#riRevResult').hide();
    $('#riRevWarnings').html('');
    $('#riRevTimeline').html('');
    $('#riRevHistory').html('');
    $('#riRevApplyBtn').prop('disabled', true);
  }

  $('#btnOpenQtyRevision').on('click', function() {
    resetRevisionForm();
    $('#riQtyRevisionModal').modal('show');
  });

  $(document).on('click', '.js-ri-rev-close', function(e) {
    e.preventDefault();
    $('#riQtyRevisionModal').modal('hide');
  });

  $('#riQtyRevisionModal').on('hidden.bs.modal', function() {
    resetRevisionForm();
  });

  if ($('.js-select2-ri-rev').length) {
    $('.js-select2-ri-rev').select2({
      width: '100%',
      dropdownParent: $('#riQtyRevisionModal'),
      placeholder: 'Cari produk...'
    });
  }

  $('#riRevDetailSelect').on('change', function() {
    var opt = $(this).find('option:selected');
    var id = $(this).val();
    RI_REV.detailId = id || null;
    RI_REV.plan = null;
    if (!id) {
      $('#riRevForm').hide();
      $('#riRevHistory').html('');
      $('#riRevApplyBtn').prop('disabled', true);
      return;
    }
    $('#riRevOldQty').val(opt.data('qty'));
    $('#riRevNewQty').val(opt.data('qty'));
    $('#riRevReason').val('');
    $('#riRevResult').hide();
    $('#riRevWarnings').html('');
    $('#riRevTimeline').html('');
    $('#riRevApplyBtn').prop('disabled', true);
    $('#riRevForm').show();
    loadRevisionHistory();
  });

  $('#riRevSimulateBtn').on('click', function() {
    if (!RI_REV.detailId) return;
    var qty = $('#riRevNewQty').val();
    RI_REV.plan = null;
    $('#riRevApplyBtn').prop('disabled', true);
    if (!qty || parseFloat(qty) <= 0) {
      showToast('danger', 'Qty baru harus lebih dari 0.');
      return;
    }
    var url = QTY_REVISION_SIMULATE_TPL.replace(':detail', RI_REV.detailId);
    $.ajax({
      url: url, method: 'POST', dataType: 'JSON',
      data: { _token: CSRF, new_quantity_ri: qty },
      success: function(resp) {
        var d = (resp && resp.data) || {};
        RI_REV.plan = d;
        var warn = '';
        (d.warnings || []).forEach(function(w) { warn += '<div class="alert alert-warning py-2 mb-1 small">' + esc(w) + '</div>'; });
        (d.blockers || []).forEach(function(b) { warn += '<div class="alert alert-danger py-2 mb-1 small">' + esc(b) + '</div>'; });
        $('#riRevWarnings').html(warn);
        var rows = '';
        (d.timeline || []).forEach(function(t) {
          rows += '<tr><td>' + esc(t.code) + '</td><td>' + esc(t.date) + '</td>'
            + '<td>' + esc(fmtQty(t.in_before)) + ' → ' + esc(fmtQty(t.in_after)) + '</td>'
            + '<td>' + esc(fmtQty(t.out)) + '</td>'
            + '<td>' + esc(fmtQty(t.balance_before)) + ' → ' + esc(fmtQty(t.balance_after)) + '</td></tr>';
        });
        $('#riRevTimeline').html(rows || '<tr><td colspan="5" class="text-center text-muted">Tidak ada pergerakan.</td></tr>');
        $('#riRevStock').text('Stok fisik: ' + fmtQty(d.old_stock) + ' → ' + fmtQty(d.new_stock));
        $('#riRevSelisih').text('Selisih penerimaan: ' + fmtQty(d.old_selisih) + ' → ' + fmtQty(d.new_selisih));
        $('#riRevResult').show();
        $('#riRevApplyBtn').prop('disabled', !d.can_apply);
      },
      error: function(xhr) {
        var r = xhr.responseJSON || {};
        var msg = ((r.status || {}).message) || ((r.notification || {}).content) || 'Simulasi gagal.';
        showToast('danger', msg);
        $('#riRevApplyBtn').prop('disabled', true);
      }
    });
  });

  $('#riRevApplyBtn').on('click', function() {
    if (!RI_REV.detailId || !RI_REV.plan || !RI_REV.plan.can_apply) return;
    var reason = $.trim($('#riRevReason').val());
    if (reason.length < 5) {
      showToast('danger', 'Alasan revisi wajib diisi (minimal 5 karakter).');
      return;
    }
    var url = QTY_REVISION_APPLY_TPL.replace(':detail', RI_REV.detailId);
    $.ajax({
      url: url, method: 'POST', dataType: 'JSON',
      data: { _token: CSRF, new_quantity_ri: $('#riRevNewQty').val(), reason: reason },
      success: function(resp) {
        showToast('success', ((resp.notification || {}).content) || 'Revisi berhasil diterapkan.');
        $('#riQtyRevisionModal').modal('hide');
        window.location.reload();
      },
      error: function(xhr) {
        var r = xhr.responseJSON || {};
        var msg = ((r.status || {}).message) || ((r.notification || {}).content) || 'Revisi gagal.';
        showToast('danger', msg);
      }
    });
  });
});
</script>
@endpush