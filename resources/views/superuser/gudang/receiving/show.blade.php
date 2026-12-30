@extends('superuser.app')

@push('styles')
<style>
  @include('superuser.gudang.shared._doc_styles')
</style>
@endpush

@section('content')
@php
  use App\Entities\Gudang\Receiving as RI;
  $role = $superuser->division;
  $isDraft = $receiving->status == RI::STATUS['ACTIVE'];
  $canReviseQty = $receiving->status == RI::STATUS['ACC'] && in_array($role, ['Admin', 'Developer', 'Management']);
@endphp

<nav class="breadcrumb bg-white py-10" style="margin-bottom:8px;">
  <span class="breadcrumb-item">Gudang</span>
  <span class="breadcrumb-item">Receiving</span>
  <span class="breadcrumb-item active">{{ $receiving->code }}</span>
</nav>

<div class="po-wrap">
  {{-- ===== KIRI: info receiving ===== --}}
  <div class="po-col-left">
    <div class="po-info-card">
      <p class="po-info-code">{{ $receiving->code }}</p>
      <span class="po-status-pill {{ $isDraft ? 'is-draft' : 'is-live' }}"><span class="dot"></span>{{ $receiving->status() }}</span>

      <ul class="po-info-list">
        <li>
          <span class="po-info-icon"><i class="fa fa-warehouse"></i></span>
          <span class="po-info-body"><span class="po-info-label">Warehouse</span><span class="po-info-val" title="{{ optional($receiving->warehouse)->name ?? '-' }}">{{ optional($receiving->warehouse)->name ?? '-' }}</span></span>
        </li>
        <li>
          <span class="po-info-icon"><i class="fa fa-exchange"></i></span>
          <span class="po-info-body"><span class="po-info-label">Tipe</span><span class="po-info-val">{{ $receiving->type() }}</span></span>
        </li>
        <li>
          <span class="po-info-icon"><i class="fa fa-calendar"></i></span>
          <span class="po-info-body"><span class="po-info-label">PBM Date</span><span class="po-info-val">{{ $receiving->pbm_date ? date('d-m-Y', strtotime($receiving->pbm_date)) : '-' }}</span></span>
        </li>
        <li>
          <span class="po-info-icon"><i class="fa fa-sticky-note"></i></span>
          <span class="po-info-body"><span class="po-info-label">Note</span><span class="po-info-val" title="{{ $receiving->note ?: '-' }}">{{ $receiving->note ?: '-' }}</span></span>
        </li>
      </ul>

      <div class="po-info-actions">
        <a href="{{ route('superuser.gudang.receiving.index') }}" class="btn btn-sm btn-back"><i class="fa fa-arrow-left"></i>Kembali ke daftar</a>

        @if($receiving->status == RI::STATUS['ACTIVE'] && in_array($role, ['Admin','Developer']))
          <a href="{{ route('superuser.gudang.receiving.edit', $receiving->id) }}" class="btn btn-sm btn-edit"><i class="fa fa-pencil"></i>Edit</a>
          <a href="{{ route('superuser.gudang.receiving.publish', $receiving->id) }}" class="btn btn-sm btn-publish"><i class="fa fa-check"></i>Publish to QC</a>
          <a href="javascript:deleteConfirmation('{{ route('superuser.gudang.receiving.destroy', $receiving->id) }}', true)" class="btn btn-sm btn-danger-ghost"><i class="fa fa-trash"></i>Delete</a>
        @elseif($receiving->status == RI::STATUS['QC'] && in_array($role, ['Warehouse','Developer']))
          <a href="{{ route('superuser.gudang.receiving.publish', $receiving->id) }}" class="btn btn-sm btn-publish"><i class="fa fa-check"></i>Publish to Ready</a>
        @elseif($receiving->status == RI::STATUS['READY'] && in_array($role, ['Admin','Developer']))
          <a href="javascript:saveConfirmation2('{{ route('superuser.gudang.receiving.acc_ri', $receiving->id) }}')" class="btn btn-sm btn-publish" title="ACC"><i class="fa fa-check"></i>ACC</a>
        @endif

        @if($canReviseQty)
          <button type="button" class="btn btn-sm btn-warning" id="btnOpenQtyRevision" title="Revisi qty produk yang sudah ACC">
            <i class="fa fa-edit"></i> Revisi Qty
          </button>
        @endif
      </div>
    </div>
  </div>

  {{-- ===== KANAN: daftar produk (read-only) ===== --}}
  <div class="po-col-right">
    <div class="po-main-card">
      <div class="po-main-inner">
        <div class="po-panel">
          <div class="po-section-label" style="margin:10px 0 0 12px;">Daftar produk ({{ $receiving->details->count() }})</div>
          <div class="table-responsive po-table-scroll mt-5">
            <table id="datatable" class="table table-sm table-bordered table-striped mb-0">
              <thead class="thead-light">
                <tr>
                  <th class="text-center" style="width:45px;">#</th>
                  <th class="text-center">Produk</th>
                  <th class="text-center" style="width:90px;">Qty PO</th>
                  <th class="text-center" style="width:90px;">Qty RI</th>
                  <th class="text-center" style="width:90px;">Kurang</th>
                  <th class="text-center">No Batch</th>
                  <th class="text-center">Note</th>
                </tr>
              </thead>
              <tbody>
                @forelse($receiving->details as $detail)
                <tr>
                  <td class="text-center">{{ $loop->iteration }}</td>
                  <td>{{ optional($detail->product_pack)->code ?? '-' }} - <b>{{ optional($detail->product_pack)->name ?? '-' }}</b>{{ $detail->product_pack && $detail->product_pack->packaging ? ' - ' . $detail->product_pack->packaging->pack_name : '' }}</td>
                  <td class="text-center">{{ $detail->quantity_po }}</td>
                  <td class="text-center">{{ $detail->quantity_ri ?? '-' }}</td>
                  <td class="text-center">{{ $detail->selisih ?? '-' }}</td>
                  <td class="text-center">{{ $detail->no_batch ?? '-' }}</td>
                  <td class="text-center">{{ $detail->note ?: '-' }}</td>
                </tr>
                @empty
                <tr class="empty-state"><td colspan="7" class="text-center">
                  <i class="fa fa-inbox"></i>
                  <div class="empty-title">Belum ada produk di receiving ini</div>
                </td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

@endsection

@section('modal')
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
@include('superuser.asset.plugin.select2')

@push('scripts')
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

  $('#datatable').DataTable({});
});
</script>
@endpush
