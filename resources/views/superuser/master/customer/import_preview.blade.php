@extends('superuser.app')

@section('content')

<style>
  .cc-wrap { max-width: 1400px; margin: 0 auto; padding: 16px 12px 28px; }

  /* Beri ruang di bawah navbar fixed agar hero tidak tertutup */
  .content { padding-top: 8px; }
  @media (max-width: 991.98px) {
    .cc-wrap { padding-top: 62px; }
  }

  .cc-hero {
    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 55%, #3a7bd5 100%);
    border-radius: 16px;
    padding: 26px 28px;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    box-shadow: 0 8px 24px rgba(30, 60, 114, .22);
    margin-bottom: 20px;
  }
  .cc-hero .cc-hero-left h1,
  .cc-hero h1 { font-size: 20px; font-weight: 600; margin: 0 0 4px; letter-spacing: .2px; color: #ffffff !important; }
  .cc-hero p { margin: 0; font-size: 13px; opacity: .9; max-width: 640px; line-height: 1.5; color: #ffffff !important; }
  .cc-hero .cc-hero-icon {
    width: 46px; height: 46px; border-radius: 12px;
    background: rgba(255,255,255,.16);
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; flex-shrink: 0; margin-right: 16px;
  }
  .cc-hero-left { display: flex; align-items: center; }
  .cc-btn-back {
    background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.3);
    color: #fff; border-radius: 10px; padding: 9px 16px; font-size: 13px;
    font-weight: 500; text-decoration: none; white-space: nowrap;
    transition: background .18s ease;
  }
  .cc-btn-back:hover { background: rgba(255,255,255,.26); color: #fff; text-decoration: none; }

  .cc-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 14px;
    margin-bottom: 20px;
  }
  .cc-stat {
    background: #fff; border-radius: 14px; padding: 16px 18px;
    border: 1px solid #eef1f6;
    box-shadow: 0 2px 10px rgba(16, 24, 40, .05);
    position: relative; overflow: hidden;
  }
  .cc-stat::before {
    content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
    background: var(--accent, #6c757d);
  }
  .cc-stat .cc-stat-val { font-size: 26px; font-weight: 700; line-height: 1.1; color: #1a2233; }
  .cc-stat .cc-stat-lbl { font-size: 12px; color: #7b8698; margin-top: 4px; font-weight: 500; }
  .cc-stat .cc-stat-ico { position: absolute; right: 14px; top: 14px; font-size: 17px; opacity: .16; }

  .cc-toolbar {
    background: #fff; border-radius: 14px; padding: 14px 16px;
    border: 1px solid #eef1f6; box-shadow: 0 2px 10px rgba(16,24,40,.05);
    display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
    margin-bottom: 16px;
  }
  .cc-toolbar .cc-toolbar-label { font-size: 13px; font-weight: 600; color: #4a5568; }
  .cc-filters { display: flex; gap: 8px; flex-wrap: wrap; }
  .cc-filter {
    border: 1px solid #e2e8f0; background: #fff; color: #4a5568;
    border-radius: 999px; padding: 7px 15px; font-size: 12.5px; font-weight: 600;
    cursor: pointer; transition: all .16s ease; line-height: 1.2;
  }
  .cc-filter:hover { border-color: #b9c6d8; background: #f8fafc; }
  .cc-filter.active { background: #2a5298; border-color: #2a5298; color: #fff; box-shadow: 0 3px 10px rgba(42,82,152,.28); }
  .cc-filter .cc-filter-count { opacity: .72; margin-left: 5px; font-weight: 500; }

  .cc-search {
    margin-left: auto; position: relative; min-width: 220px; flex: 1 1 220px; max-width: 320px;
  }
  .cc-search input {
    width: 100%; border: 1px solid #e2e8f0; border-radius: 10px;
    padding: 9px 14px 9px 36px; font-size: 13px; outline: none; transition: border .16s ease;
  }
  .cc-search input:focus { border-color: #2a5298; box-shadow: 0 0 0 3px rgba(42,82,152,.1); }
  .cc-search i { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: #9aa5b5; font-size: 13px; }

  .cc-table-card {
    background: #fff; border-radius: 14px; border: 1px solid #eef1f6;
    box-shadow: 0 2px 10px rgba(16,24,40,.05); overflow: hidden;
  }
  .cc-table-scroll { max-height: 68vh; overflow: auto; }
  .cc-table { width: 100%; border-collapse: separate; border-spacing: 0; margin: 0; }
  .cc-table thead th {
    position: sticky; top: 0; z-index: 3;
    background: #f7f9fc; color: #5a6779; font-size: 11.5px; font-weight: 700;
    text-transform: uppercase; letter-spacing: .5px;
    padding: 12px 14px; border-bottom: 1px solid #e8edf4; white-space: nowrap;
  }
  .cc-table tbody td {
    padding: 12px 14px; border-bottom: 1px solid #f1f4f9;
    font-size: 13px; color: #2d3748; vertical-align: top;
  }
  .cc-table tbody tr:last-child td { border-bottom: 0; }
  .cc-table tbody tr { transition: background .14s ease; }
  .cc-table tbody tr:hover { background: #fafbfe; }
  .cc-table tbody tr.cc-row-changed { background: #f2fbf5; }
  .cc-table tbody tr.cc-row-changed:hover { background: #e9f8ee; }
  .cc-table tbody tr.cc-row-error { background: #fff6f6; }
  .cc-table tbody tr.cc-row-error:hover { background: #ffecec; }

  .cc-id { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px;
          background: #f1f4f9; color: #4a5568; padding: 3px 8px; border-radius: 6px; white-space: nowrap; }
  .cc-cust { font-weight: 600; color: #1a2233; }
  .cc-kota { color: #8a94a6; font-size: 12.5px; }

  .cc-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 600; white-space: nowrap; }
  .cc-badge-ok { background: #e6f7ec; color: #1e7e42; }
  .cc-badge-warn { background: #fff4e0; color: #a76b00; }
  .cc-badge-na { background: #eef1f6; color: #6b7686; }

  .cc-diff { display: flex; flex-direction: column; gap: 6px; }
  .cc-diff-row {
    display: grid; grid-template-columns: 150px 1fr 22px 1fr;
    align-items: center; gap: 8px; font-size: 12.5px;
  }
  .cc-diff-field { color: #8a94a6; font-weight: 500; }
  .cc-diff-arrow { text-align: center; color: #b6c0cf; font-size: 12px; }
  .cc-val-old {
    background: #fdecec; color: #b02a2a; border-radius: 7px;
    padding: 3px 9px; font-weight: 600; display: inline-block; word-break: break-word;
  }
  .cc-val-new {
    background: #e6f7ec; color: #1e7e42; border-radius: 7px;
    padding: 3px 9px; font-weight: 700; display: inline-block; word-break: break-word;
  }
  .cc-val-empty { color: #a8b2c1; font-style: italic; font-weight: 400; }

  .cc-err {
    background: #fdecec; color: #b02a2a; border-radius: 8px;
    padding: 7px 11px; font-size: 12.5px; font-weight: 500; margin-bottom: 6px;
  }
  .cc-nochange { color: #a8b2c1; font-style: italic; font-size: 12.5px; }

  .cc-empty { text-align: center; padding: 60px 20px; color: #9aa5b5; }
  .cc-empty i { font-size: 34px; display: block; margin-bottom: 12px; opacity: .5; }

  .cc-footer { margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap; }
  .cc-btn {
    border-radius: 10px; padding: 10px 20px; font-size: 13px; font-weight: 600;
    text-decoration: none; display: inline-flex; align-items: center; gap: 7px;
    transition: all .16s ease; border: 1px solid transparent;
  }
  .cc-btn-secondary { background: #fff; border-color: #dde4ee; color: #4a5568; }
  .cc-btn-secondary:hover { background: #f7f9fc; color: #2d3748; text-decoration: none; }

  /* ===== Responsive ===== */
  @media (max-width: 991.98px) {
    .cc-hero { padding: 20px; }
    .cc-hero h1 { font-size: 18px; }
    .cc-search { margin-left: 0; max-width: 100%; flex: 1 1 100%; }
  }

  @media (max-width: 767.98px) {
    .cc-hero { flex-direction: column; align-items: flex-start; }
    .cc-hero .cc-btn-back { width: 100%; text-align: center; }
    .cc-stats { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .cc-stat { padding: 13px 14px; }
    .cc-stat .cc-stat-val { font-size: 22px; }
    .cc-table-scroll { max-height: none; overflow-x: auto; }
    .cc-table thead { display: none; }
    .cc-table, .cc-table tbody, .cc-table tr, .cc-table td { display: block; width: 100%; }
    .cc-table tbody tr {
      border: 1px solid #eef1f6; border-radius: 12px;
      margin-bottom: 12px; padding: 12px 14px; background: #fff;
      box-shadow: 0 1px 6px rgba(16,24,40,.04);
    }
    .cc-table tbody tr.cc-row-changed { background: #f2fbf5; border-color: #cdebd8; }
    .cc-table tbody tr.cc-row-error { background: #fff6f6; border-color: #f7d4d4; }
    .cc-table tbody td { border: 0; padding: 4px 0; }
    .cc-table tbody td::before {
      content: attr(data-label);
      display: block; font-size: 10.5px; font-weight: 700;
      text-transform: uppercase; letter-spacing: .5px;
      color: #9aa5b5; margin-bottom: 3px;
    }
    .cc-table tbody td.cc-td-baristop::before,
    .cc-table tbody td.cc-td-id::before { display: none; }
    .cc-table tbody td.cc-td-baristop { display: none; }
    .cc-table tbody td.cc-td-id { margin-bottom: 6px; }
    .cc-diff-row { grid-template-columns: 1fr; gap: 4px; }
    .cc-diff-arrow { display: none; }
    .cc-diff-field { font-size: 11px; text-transform: uppercase; letter-spacing: .4px; }
  }

  @media (max-width: 479.98px) {
    .cc-stats { grid-template-columns: 1fr; }
    .cc-filter { padding: 6px 12px; font-size: 12px; }
  }
</style>

<div class="cc-wrap">

  <div class="cc-hero">
    <div class="cc-hero-left">
      <div class="cc-hero-icon"><i class="fa fa-columns"></i></div>
      <div>
        <h1>Cross Check Import Employee</h1>
        <p>Perbandingan data database saat ini dengan isi file Excel. Tidak ada data yang diubah &mdash; hanya customer dengan status aktif yang akan diproses saat import.</p>
      </div>
    </div>
    <a href="{{ route('superuser.master.customer.index') }}" class="cc-btn-back">
      <i class="fa fa-arrow-left mr-5"></i> Kembali
    </a>
  </div>

  <div class="cc-stats">
    <div class="cc-stat" style="--accent: #2a5298;">
      <i class="fa fa-list cc-stat-ico"></i>
      <div class="cc-stat-val">{{ $summary['total'] }}</div>
      <div class="cc-stat-lbl">Total baris</div>
    </div>
    <div class="cc-stat" style="--accent: #28a745;">
      <i class="fa fa-pen cc-stat-ico"></i>
      <div class="cc-stat-val" style="color:#1e7e42;">{{ $summary['changed'] }}</div>
      <div class="cc-stat-lbl">Akan berubah</div>
    </div>
    <div class="cc-stat" style="--accent: #8a94a6;">
      <i class="fa fa-equals cc-stat-ico"></i>
      <div class="cc-stat-val" style="color:#6b7686;">{{ $summary['unchanged'] }}</div>
      <div class="cc-stat-lbl">Tidak berubah</div>
    </div>
    <div class="cc-stat" style="--accent: #dc3545;">
      <i class="fa fa-unlink cc-stat-ico"></i>
      <div class="cc-stat-val" style="color:#b02a2a;">{{ $summary['missing'] }}</div>
      <div class="cc-stat-lbl">ID tidak ditemukan</div>
    </div>
    <div class="cc-stat" style="--accent: #ffc107;">
      <i class="fa fa-exclamation-triangle cc-stat-ico"></i>
      <div class="cc-stat-val" style="color:#a76b00;">{{ $summary['errors'] }}</div>
      <div class="cc-stat-lbl">Baris bermasalah</div>
    </div>
  </div>

  <div class="cc-toolbar">
    <span class="cc-toolbar-label">Tampilkan</span>
    <div class="cc-filters">
      <button type="button" class="cc-filter active" data-filter="all">Semua<span class="cc-filter-count">{{ $summary['total'] }}</span></button>
      <button type="button" class="cc-filter" data-filter="changed">Berubah<span class="cc-filter-count">{{ $summary['changed'] }}</span></button>
      <button type="button" class="cc-filter" data-filter="unchanged">Tidak berubah<span class="cc-filter-count">{{ $summary['unchanged'] }}</span></button>
      <button type="button" class="cc-filter" data-filter="error">Bermasalah<span class="cc-filter-count">{{ $summary['errors'] }}</span></button>
    </div>
    <div class="cc-search">
      <i class="fa fa-search"></i>
      <input type="text" id="cc-search-input" placeholder="Cari customer, ID, atau kota...">
    </div>
  </div>

  <div class="cc-table-card">
    <div class="cc-table-scroll">
      <table class="cc-table" id="cc-table">
        <thead>
          <tr>
            <th style="width: 60px;">Baris</th>
            <th style="width: 90px;">ID</th>
            <th>Customer</th>
            <th style="width: 150px;">Kota</th>
            <th style="width: 90px;">Status</th>
            <th style="min-width: 320px;">Perubahan</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($preview as $item)
            @php
              $hasError = count($item['errors']) > 0;
              $hasChange = count($item['changes']) > 0;
              $rowClass = $hasError ? 'cc-row-error' : ($hasChange ? 'cc-row-changed' : '');
              $filterKey = $hasError ? 'error' : ($hasChange ? 'changed' : 'unchanged');
              $searchText = strtolower($item['id'] . ' ' . $item['customer'] . ' ' . $item['kota']);
            @endphp
            <tr class="{{ $rowClass }}" data-filter="{{ $filterKey }}" data-search="{{ $searchText }}">
              <td class="cc-td-baristop" style="color:#a8b2c1; font-size:12px;">{{ $item['row'] }}</td>
              <td class="cc-td-id"><span class="cc-id">{{ $item['id'] }}</span></td>
              <td data-label="Customer"><span class="cc-cust">{{ $item['customer'] }}</span></td>
              <td data-label="Kota"><span class="cc-kota">{{ $item['kota'] }}</span></td>
              <td data-label="Status">
                @if ($item['status'] === null)
                  <span class="cc-badge cc-badge-na">-</span>
                @elseif ($item['status'] === 1)
                  <span class="cc-badge cc-badge-ok">aktif</span>
                @else
                  <span class="cc-badge cc-badge-warn">status {{ $item['status'] }}</span>
                @endif
              </td>
              <td data-label="Perubahan">
                @if ($hasError)
                  @foreach ($item['errors'] as $err)
                    <div class="cc-err"><i class="fa fa-exclamation-triangle mr-5"></i>{{ $err }}</div>
                  @endforeach
                @endif

                @if ($hasChange)
                  <div class="cc-diff">
                    @foreach ($item['changes'] as $ch)
                      <div class="cc-diff-row">
                        <div class="cc-diff-field">{{ $ch['label'] }}</div>
                        <div>
                          @if ($ch['old'] === null || $ch['old'] === '')
                            <span class="cc-val-empty">(kosong)</span>
                          @else
                            <span class="cc-val-old">{{ $ch['old'] }}</span>
                          @endif
                        </div>
                        <div class="cc-diff-arrow"><i class="fa fa-arrow-right"></i></div>
                        <div>
                          @if ($ch['new'] === null || $ch['new'] === '')
                            <span class="cc-val-empty">(kosong)</span>
                          @else
                            <span class="cc-val-new">{{ $ch['new'] }}</span>
                          @endif
                        </div>
                      </div>
                    @endforeach
                  </div>
                @elseif (!$hasError)
                  <span class="cc-nochange">Tidak ada perubahan</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6">
                <div class="cc-empty">
                  <i class="fa fa-inbox"></i>
                  Tidak ada baris data pada file yang diunggah.
                </div>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="cc-footer">
    <a href="{{ route('superuser.master.customer.index') }}" class="cc-btn cc-btn-secondary">
      <i class="fa fa-arrow-left"></i> Kembali ke Customer
    </a>
  </div>

</div>

@endsection

@push('scripts')
<script>
  $(function () {
    var activeFilter = 'all';

    function applyFilters() {
      var q = ($('#cc-search-input').val() || '').toLowerCase().trim();

      $('#cc-table tbody tr[data-filter]').each(function () {
        var $tr = $(this);
        var matchFilter = (activeFilter === 'all') || ($tr.data('filter') === activeFilter);
        var matchSearch = !q || ($tr.attr('data-search') || '').indexOf(q) !== -1;
        $tr.toggle(matchFilter && matchSearch);
      });
    }

    $('.cc-filter').on('click', function () {
      $('.cc-filter').removeClass('active');
      $(this).addClass('active');
      activeFilter = $(this).data('filter');
      applyFilters();
    });

    $('#cc-search-input').on('input', applyFilters);
  });
</script>
@endpush
