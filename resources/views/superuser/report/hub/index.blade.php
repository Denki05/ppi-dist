@extends('superuser.app')

@section('content')
@include('superuser.report.partials.style')
@php
  $periodLabels = ['day' => 'Hari', 'month' => 'Bulan', 'year' => 'Tahun', 'range' => 'Rentang'];
  $groupIcons = ['accounting' => 'fa-calculator', 'finance' => 'fa-coins', 'operasional' => 'fa-shopping-cart', 'management' => 'fa-line-chart'];
  $sub = null;
  if ($current) {
      foreach ($current['subs'] as $item) {
          if ($item['key'] === $selectedSub) { $sub = $item; break; }
      }
  }
  $periods = $sub && !empty($sub['periods']) ? $sub['periods'] : ($current ? $current['periods'] : ['month', 'year']);
  $preferredPeriod = $sub && !empty($sub['period']) ? $sub['period'] : ($current ? $current['period'] : null);
  $period = $preferredPeriod && in_array($preferredPeriod, $periods, true) ? $preferredPeriod : ($periods[0] ?? 'month');
  $activeTypes = $sub && !empty($sub['type']) ? $sub['type'] : [];
  $subSupportsTable = in_array('Tabel', $activeTypes, true);
@endphp
<div class="rpt-page hub-page">
  <div class="rpt-head hub-head">
    <div>
      <div class="rpt-crumb"><i class="fa fa-th-large"></i> <span>Laporan</span></div>
      <h1 class="rpt-title">Pusat Laporan</h1>
      <p class="rpt-sub">Pilih kategori, laporan, dan periode, lalu tampilkan hasilnya.</p>
    </div>
    <div class="rpt-head-actions">
      <span class="rpt-badge-division"><i class="fa fa-shield"></i> Akses: {{ $division }}</span>
    </div>
  </div>

  @if(count($groups) === 0)
    <div class="rpt-card"><div class="rpt-empty"><i class="fa fa-folder-open-o"></i>Tidak ada laporan yang tersedia untuk akun Anda.</div></div>
  @else
  <form method="GET" action="{{ route('superuser.report.hub') }}" id="hub-form">
    <input type="hidden" name="group" id="hub-group" value="{{ $selectedGroup }}">
    <input type="hidden" name="report" id="hub-report" value="{{ $current ? $current['key'] : '' }}">
    <input type="hidden" name="sub" id="hub-sub" value="{{ $selectedSub }}">
    <input type="hidden" id="hub-target" value="{{ $sub ? $sub['url'] : '' }}">

    <div class="rpt-card hub-card">
      <div class="hub-sec">
        <div class="hub-sec-head"><span class="hub-step">1</span> Pilih Laporan</div>
        <div class="hub-grid">
          <div class="hub-field">
            <label for="hub-group-select">Kategori</label>
            <div class="hub-select">
              <select class="form-control" id="hub-group-select">
                @foreach($groups as $key => $group)
                  <option value="{{ $key }}" {{ $key === $selectedGroup ? 'selected' : '' }}>{{ $group['label'] }}</option>
                @endforeach
              </select>
              <i class="fa fa-angle-down"></i>
            </div>
          </div>
          <div class="hub-field">
            <label for="hub-report-select">Laporan</label>
            <div class="hub-select">
              <select class="form-control" id="hub-report-select">
                @foreach($reports as $report)
                  <option value="{{ $report['key'] }}" {{ $current && $report['key'] === $current['key'] ? 'selected' : '' }}>{{ $report['title'] }}</option>
                @endforeach
              </select>
              <i class="fa fa-angle-down"></i>
            </div>
          </div>
          <div class="hub-field" id="hub-sub-field" @if(!($current && count($current['subs']) > 1)) style="display:none" @endif>
            <label for="hub-sub-select">Jenis</label>
            <div class="hub-select">
              <select class="form-control" id="hub-sub-select">
                @if($current)
                  @foreach($current['subs'] as $item)
                    <option value="{{ $item['key'] }}" data-url="{{ $item['url'] }}" {{ $item['key'] === $selectedSub ? 'selected' : '' }}>{{ $item['title'] }}</option>
                  @endforeach
                @endif
              </select>
              <i class="fa fa-angle-down"></i>
            </div>
          </div>
        </div>
        @if($current)
          <p class="hub-desc" id="hub-desc">
            <i class="fa hub-desc-icon {{ $groupIcons[$selectedGroup] ?? 'fa-file-text-o' }}"></i>
            <span class="hub-desc-text">{{ $current['desc'] }}</span>
            <span class="hub-types">
              @foreach($activeTypes as $type)
                <span class="hub-type">{{ $type }}</span>
              @endforeach
            </span>
          </p>
        @endif
      </div>

      <div class="hub-sec">
        <div class="hub-sec-head">
          <span class="hub-step">2</span> Periode &amp; Filter
          <button type="button" class="hub-filter-reset" id="hub-reset-filters" style="display:none">
            <i class="fa fa-undo"></i> Reset filter
          </button>
        </div>
        <div class="hub-period">
          <div class="rpt-period-modes" id="hub-modes" role="group" aria-label="Mode periode">
            @foreach($periods as $mode)
              <button type="button" class="rpt-mode {{ $mode === $period ? 'is-active' : '' }}" data-mode="{{ $mode }}">{{ $periodLabels[$mode] }}</button>
            @endforeach
          </div>
          <div class="rpt-period-input" data-mode="month">
            <select class="form-control" id="hub-month" aria-label="Bulan">
              @foreach(['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $i => $namaBulan)
                <option value="{{ sprintf('%02d', $i + 1) }}" {{ (int) date('n') === $i + 1 ? 'selected' : '' }}>{{ $namaBulan }}</option>
              @endforeach
            </select>
            <select class="form-control" id="hub-month-year" aria-label="Tahun">
              @foreach(range(date('Y') - 5, date('Y')) as $year)
                <option value="{{ $year }}" {{ $year == date('Y') ? 'selected' : '' }}>{{ $year }}</option>
              @endforeach
            </select>
          </div>
          <div class="rpt-period-input" data-mode="year">
            <select class="form-control" id="hub-year" aria-label="Tahun">
              @foreach(range(date('Y') - 5, date('Y')) as $year)
                <option value="{{ $year }}" {{ $year == date('Y') ? 'selected' : '' }}>{{ $year }}</option>
              @endforeach
            </select>
          </div>
          <div class="rpt-period-input" data-mode="day">
            <input type="date" class="form-control" id="hub-day" value="{{ date('Y-m-d') }}" aria-label="Tanggal">
          </div>
          <div class="rpt-period-input rpt-period-range" data-mode="range">
            <input type="date" class="form-control" id="hub-from" value="{{ date('Y-m-01') }}" aria-label="Dari tanggal">
            <span class="rpt-period-sep">s/d</span>
            <input type="date" class="form-control" id="hub-to" value="{{ date('Y-m-d') }}" aria-label="Sampai tanggal">
          </div>
          <div class="hub-preset">
            <label for="hub-preset" class="sr-only">Pintasan periode</label>
            <select class="form-control" id="hub-preset" aria-label="Pintasan periode">
              <option value="">Pintasan periode…</option>
              @if(in_array('day', $periods, true))
                <option value="tdy">Hari ini</option>
              @endif
              @if(in_array('range', $periods, true))
                <option value="wtd">7 hari terakhir</option>
              @endif
              @if(in_array('month', $periods, true))
                <option value="mtd">Bulan ini</option>
              @endif
              @if(in_array('year', $periods, true))
                <option value="ytd">Tahun berjalan</option>
              @endif
              @if(in_array('range', $periods, true))
                <option value="q1">Triwulan I</option>
                <option value="q2">Triwulan II</option>
                <option value="q3">Triwulan III</option>
                <option value="q4">Triwulan IV</option>
                <option value="3m">3 bulan terakhir</option>
              @endif
            </select>
          </div>
        </div>

        <div class="hub-filters" id="hub-filters" style="display:none"></div>
      </div>

      <div class="hub-footer">
        <p class="hub-note" id="hub-note">
          @if($subSupportsTable)
            Hasil tampil di popup tanpa pindah halaman.
          @else
            Laporan terbuka di halaman laporannya.
          @endif
        </p>
        <button type="submit" class="hub-submit" id="hub-submit">
          @if($subSupportsTable)
            <i class="fa fa-play"></i> Tampilkan Laporan
          @else
            <i class="fa fa-external-link"></i> Buka Laporan
          @endif
        </button>
      </div>
    </div>
  </form>
  @endif
</div>

<div class="modal fade" id="hub-result-modal" tabindex="-1" role="dialog" aria-labelledby="hub-result-title" aria-hidden="true">
  <div class="modal-dialog hub-result-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header hub-result-head">
        <div class="hub-result-titlewrap">
          <h5 class="modal-title" id="hub-result-title">Hasil Laporan</h5>
          <div class="hub-result-meta" id="hub-result-meta"></div>
        </div>
        <button type="button" class="close hub-result-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body hub-result-body">
        <div class="hub-result-loading" id="hub-result-loading">
          <img src="{{ asset('superuser_assets/media/loading.gif') }}" alt="Memuat">
          <span>Memuat laporan...</span>
        </div>
        <iframe id="hub-result-frame" title="Hasil laporan"></iframe>
      </div>
      <div class="hub-result-foot">
        <button type="button" class="btn btn-sm btn-outline-secondary hub-result-close" data-dismiss="modal" data-bs-dismiss="modal">
          <i class="fa fa-times"></i> Tutup
        </button>
      </div>
    </div>
  </div>
</div>
@endsection

@include('superuser.asset.plugin.select2')

@push('styles')
<style>
  .rpt-badge-division { display: inline-flex; align-items: center; gap: 8px; background: #fff; border: 1px solid var(--rpt-line); border-radius: 999px; padding: 6px 12px; font-size: 12px; font-weight: 600; color: var(--rpt-muted); }
  .rpt-badge-division i { color: var(--rpt-brand); }

  .hub-page .rpt-head { margin-bottom: 12px; }
  .hub-page .rpt-title { font-size: 20px; }
  .hub-page .rpt-sub { margin: 2px 0 0; font-size: 12.5px; }
  .hub-page .rpt-crumb { margin-bottom: 2px; }

  .hub-card { padding: 0; }
  .hub-sec { padding: 16px 20px; }
  .hub-sec + .hub-sec { border-top: 1px dashed var(--rpt-line); }
  .hub-sec-head { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 700; color: var(--rpt-text); margin-bottom: 12px; }
  .hub-step { width: 20px; height: 20px; border-radius: 50%; background: var(--rpt-brand); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; }
  .hub-filter-reset { margin-left: auto; border: 1px solid var(--rpt-line); background: #fff; border-radius: 999px; padding: 4px 12px; font-size: 11.5px; font-weight: 600; color: var(--rpt-muted); cursor: pointer; transition: color .15s ease, border-color .15s ease; }
  .hub-filter-reset:hover { color: var(--rpt-brand); border-color: #bfd3ff; }

  .hub-grid { display: grid; grid-template-columns: 220px 300px 220px; gap: 12px; align-items: end; }
  .hub-field { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
  .hub-field > label { margin: 0; border: 0; text-align: left; font-size: 10.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--rpt-muted); }
  .hub-select { position: relative; }
  .hub-select i { position: absolute; right: 13px; top: 50%; transform: translateY(-50%); color: var(--rpt-faint); pointer-events: none; }
  .hub-select .form-control { height: 38px; font-size: 13.5px; font-weight: 600; padding-right: 32px; appearance: none; -webkit-appearance: none; }
  .hub-desc { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; margin: 10px 0 0; font-size: 12px; color: var(--rpt-muted); }
  .hub-desc > i { color: var(--rpt-brand); }
  .hub-types { display: inline-flex; gap: 4px; }
  .hub-type { background: #eef2ff; color: #4338ca; border-radius: 999px; font-size: 10.5px; font-weight: 700; padding: 1px 8px; }

  .hub-period { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
  .hub-period .rpt-period-input .form-control { height: 38px; min-width: 140px; }
  .hub-period select.form-control {
    appearance: none; -webkit-appearance: none; padding-right: 30px;
    background-image: url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M1 1l4 4 4-4' fill='none' stroke='%2394a3b8' stroke-width='1.5'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 10px center;
  }
  .hub-period .rpt-mode { padding: 6px 12px; }
  .hub-preset { margin-left: auto; }
  .hub-preset .form-control { height: 38px; min-width: 180px; font-size: 12.5px; font-weight: 600; }

  .hub-filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-top: 14px; padding: 14px; background: #f8fafc; border: 1px solid var(--rpt-line-soft); border-radius: 12px; }
  .hub-filters .hub-field > label { font-size: 10px; letter-spacing: .08em; }
  .hub-filters .hub-field { position: relative; max-width: 340px; }
  .hub-filters .hub-field.is-loading { opacity: .55; pointer-events: none; }
  .hub-filters .select2-container { width: 100% !important; }
  .hub-filters .select2-container--default .select2-selection--single,
  .hub-filters .select2-container--default .select2-selection--multiple { min-height: 38px; border-color: var(--rpt-line); border-radius: 8px; background: #fff; }
  .hub-filters .select2-container--default.select2-container--focus .select2-selection--single,
  .hub-filters .select2-container--default.select2-container--focus .select2-selection--multiple,
  .hub-filters .select2-container--default.select2-container--open .select2-selection--single,
  .hub-filters .select2-container--default.select2-container--open .select2-selection--multiple { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, .12); }
  .hub-filters .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 36px; }
  .hub-filters .select2-container--default .select2-selection--single .select2-selection__placeholder { color: #94a3b8; }
  .hub-filters .select2-container--default .select2-selection--multiple { padding: 2px 6px; }
  .hub-filters .select2-container--default .select2-selection--multiple .select2-search__field { margin: 2px; }
  .hub-filters .select2-container--default .select2-selection--multiple .select2-selection__choice { background: var(--rpt-brand-soft); border-color: #bfd3ff; color: var(--rpt-text); border-radius: 6px; }
  .hub-filters .hub-field.is-invalid .select2-selection--single,
  .hub-filters .hub-field.is-invalid .select2-selection--multiple { border-color: #ef4444; box-shadow: 0 0 0 3px rgba(239, 68, 68, .10); }
  .hub-req { color: #ef4444; margin-left: 2px; }
  .select2-dropdown { border-color: #dbe3ee; border-radius: 8px; box-shadow: 0 16px 30px -18px rgba(15, 23, 42, .35); }
  .select2-container--default .select2-results__option--highlighted[aria-selected] { background: var(--rpt-brand); }

  .hub-footer { display: flex; align-items: center; gap: 14px; padding: 12px 18px; border-top: 1px solid var(--rpt-line-soft); background: #fbfcfe; }
  .hub-note { margin: 0; margin-right: auto; font-size: 11.5px; color: var(--rpt-faint); }
  .hub-note.is-error { color: #dc2626; font-weight: 600; }
  .hub-submit { border: 0; border-radius: 10px; background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%); color: #fff; font-size: 13.5px; font-weight: 700; padding: 10px 20px; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; box-shadow: 0 10px 20px -12px rgba(37, 99, 235, .95); transition: transform .15s ease, box-shadow .15s ease; }
  .hub-submit:hover { transform: translateY(-1px); box-shadow: 0 14px 24px -12px rgba(37, 99, 235, 1); }
  .hub-submit.is-loading { pointer-events: none; opacity: .8; }
  .hub-submit.is-loading i { display: none; }
  .hub-submit.is-loading::before { content: ''; width: 14px; height: 14px; border: 2px solid rgba(255, 255, 255, .45); border-top-color: #fff; border-radius: 50%; animation: hub-spin .7s linear infinite; }
  @keyframes hub-spin { to { transform: rotate(360deg); } }

  .hub-result-dialog { max-width: 94vw; width: 94vw; margin: 1.6rem auto; }
  .hub-result-dialog .modal-content { height: calc(100vh - 3.2rem); overflow: hidden; display: flex; flex-direction: column; }
  .hub-result-head { padding: 12px 18px; flex: 0 0 auto; display: flex; align-items: center; justify-content: space-between; }
  .hub-result-titlewrap { min-width: 0; }
  .hub-result-head .modal-title { font-size: 15px; font-weight: 700; margin: 0; }
  .hub-result-meta { margin-top: 2px; font-size: 11.5px; color: var(--rpt-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .hub-result-body { padding: 0; position: relative; flex: 1 1 auto; min-height: 0; height: auto; display: flex; }
  .hub-result-body iframe { width: 100%; height: 100%; border: 0; display: block; }
  .hub-result-foot { flex: 0 0 auto; display: flex; justify-content: flex-end; padding: 8px 14px; border-top: 1px solid #e6eaf2; background: #fbfcfe; }
  .hub-result-loading { position: absolute; inset: 0; z-index: 2; background: rgba(255, 255, 255, .86); display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; font-size: 13px; font-weight: 600; color: var(--rpt-muted); }
  .hub-result-loading img { width: 42px; height: 42px; }
  .hub-result-loading.is-hidden { display: none; }

  @media (max-width: 991px) {
    .hub-grid { grid-template-columns: 1fr; }
    .hub-filters { grid-template-columns: 1fr; }
    .hub-preset { margin-left: 0; width: 100%; }
    .hub-preset .form-control { width: 100%; }
    .hub-footer { flex-direction: column; align-items: stretch; }
    .hub-submit { justify-content: center; }
    .hub-result-dialog { width: 96vw; max-width: 96vw; }
  }
</style>
@endpush

@push('scripts')
<script>
  $(function () {
    var $form = $('#hub-form');
    if (!$form.length) { return; }

    var hubUrl = '{{ route('superuser.report.hub') }}';
    var hubCatalog = @json($groups);
    var hubFilterDefs = @json($hubFilters);
    var hubSources = @json($hubSources);
    var periodLabels = { day: 'Hari', month: 'Bulan', year: 'Tahun', range: 'Rentang' };

    // ---- Katalog & render ulang tanpa reload ----
    function groupOf(key) { return hubCatalog[key] || null; }

    function reportOf(groupKey, reportKey) {
      var g = groupOf(groupKey);
      if (!g) { return null; }
      for (var i = 0; i < g.reports.length; i++) {
        if (g.reports[i].key === reportKey) { return g.reports[i]; }
      }
      return null;
    }

    function subOf(report, subKey) {
      if (!report || !report.subs) { return null; }
      for (var i = 0; i < report.subs.length; i++) {
        if (report.subs[i].key === subKey) { return report.subs[i]; }
      }
      return null;
    }

    function subIsTable(sub) {
      return !!(sub && sub.type && sub.type.indexOf('Tabel') !== -1);
    }

    function renderReportSelect(groupKey, reportKey) {
      var g = groupOf(groupKey);
      var $sel = $('#hub-report-select').empty();
      if (!g) { return; }
      g.reports.forEach(function (r) { $sel.append(new Option(r.title, r.key)); });
      if (reportKey) { $sel.val(reportKey); }
    }

    function renderSubField(report, subKey) {
      var $field = $('#hub-sub-field');
      var $sel = $('#hub-sub-select');
      if (!report || report.subs.length < 2) {
        $field.hide();
        $sel.empty();
        return;
      }
      $sel.empty();
      report.subs.forEach(function (s) {
        $('<option>').val(s.key).text(s.title).attr('data-url', s.url).appendTo($sel);
      });
      $sel.val(subKey || report.subs[0].key);
      $field.show();
    }

    function renderDescription(groupKey, report, sub) {
      var $d = $('#hub-desc');
      if (!report) { $d.hide(); return; }
      var g = groupOf(groupKey);
      $d.show();
      $d.find('.hub-desc-icon').attr('class', 'fa hub-desc-icon ' + (g && g.icon ? g.icon : 'fa-file-text-o'));
      $d.find('.hub-desc-text').text(report.desc || '');
      var $types = $d.find('.hub-types').empty();
      (sub && sub.type ? sub.type : []).forEach(function (t) {
        $('<span class="hub-type">').text(t).appendTo($types);
      });
    }

    function renderPresets(periods) {
      var $p = $('#hub-preset').empty();
      $p.append(new Option('Pintasan periode…', ''));
      var items = [];
      if (periods.indexOf('day') !== -1) { items.push(['tdy', 'Hari ini']); }
      if (periods.indexOf('range') !== -1) { items.push(['wtd', '7 hari terakhir']); }
      if (periods.indexOf('month') !== -1) { items.push(['mtd', 'Bulan ini']); }
      if (periods.indexOf('year') !== -1) { items.push(['ytd', 'Tahun berjalan']); }
      if (periods.indexOf('range') !== -1) {
        items.push(['q1', 'Triwulan I'], ['q2', 'Triwulan II'], ['q3', 'Triwulan III'], ['q4', 'Triwulan IV'], ['3m', '3 bulan terakhir']);
      }
      items.forEach(function (it) { $p.append(new Option(it[1], it[0])); });
    }

    function renderPeriodModes(report, sub) {
      var periods = (sub && sub.periods && sub.periods.length) ? sub.periods
        : ((report && report.periods && report.periods.length) ? report.periods : ['month', 'year']);
      var $modes = $('#hub-modes').empty();
      periods.forEach(function (m) {
        $('<button>').attr({ type: 'button', 'class': 'rpt-mode', 'data-mode': m }).text(periodLabels[m] || m).appendTo($modes);
      });
      renderPresets(periods);
      var preferred = sub && sub.period ? sub.period : (report ? report.period : null);
      var def = preferred && periods.indexOf(preferred) !== -1 ? preferred : periods[0];
      showMode(def);
    }

    function setSubmitMode(sub) {
      var popup = subIsTable(sub);
      $('#hub-note').text(popup ? 'Hasil tampil di popup tanpa pindah halaman.' : 'Laporan terbuka di halaman laporannya.');
      $('#hub-submit').html(popup ? '<i class="fa fa-play"></i> Tampilkan Laporan' : '<i class="fa fa-external-link"></i> Buka Laporan');
    }

    function applySelection(groupKey, reportKey, subKey, resetPeriod) {
      var report = reportOf(groupKey, reportKey);
      if (!report) { return; }
      var sub = subOf(report, subKey) || report.subs[0] || null;

      $('#hub-group').val(groupKey);
      $('#hub-report').val(report.key);
      $('#hub-sub').val(sub ? sub.key : '');
      $('#hub-target').val(sub ? sub.url : '');

      renderSubField(report, sub ? sub.key : null);
      renderDescription(groupKey, report, sub);
      if (resetPeriod) { renderPeriodModes(report, sub); }
      setSubmitMode(sub);
      renderFilters(report.key, sub ? sub.key : null);

      if (window.history && history.replaceState) {
        var url = hubUrl + '?group=' + encodeURIComponent(groupKey) + '&report=' + encodeURIComponent(report.key);
        if (report.subs.length > 1 && sub) { url += '&sub=' + encodeURIComponent(sub.key); }
        history.replaceState(null, '', url);
      }
    }

    // Ganti kategori / laporan / jenis cukup merender ulang di tempat;
    // halaman hub tidak dimuat ulang.
    $('#hub-group-select').on('change', function () {
      var groupKey = $(this).val();
      var g = groupOf(groupKey);
      var first = g && g.reports.length ? g.reports[0] : null;
      renderReportSelect(groupKey, first ? first.key : null);
      applySelection(groupKey, first ? first.key : null, null, true);
    });

    $('#hub-report-select').on('change', function () {
      applySelection($('#hub-group-select').val(), $(this).val(), null, true);
    });

    $('#hub-sub-select').on('change', function () {
      applySelection($('#hub-group-select').val(), $('#hub-report-select').val(), $(this).val(), true);
    });

    var mode = $('.rpt-mode.is-active').data('mode') || 'month';
    function showMode(m) {
      mode = m;
      $('.rpt-mode').removeClass('is-active').filter('[data-mode="' + m + '"]').addClass('is-active');
      $('.rpt-period-input').removeClass('is-active').filter('[data-mode="' + m + '"]').addClass('is-active');
    }
    showMode(mode);
    $(document).on('click', '#hub-modes .rpt-mode', function () { showMode($(this).data('mode')); });

    function pad(n) { return ('0' + n).slice(-2); }
    function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function setMonth(d) {
      $('#hub-month').val(pad(d.getMonth() + 1));
      $('#hub-month-year').val(d.getFullYear());
    }

    function periodRange() {
      if (mode === 'month') {
        var mv = ($('#hub-month-year').val() || new Date().getFullYear()) + '-' + ($('#hub-month').val() || pad(new Date().getMonth() + 1));
        var my = parseInt(mv.substr(0, 4), 10), mm = parseInt(mv.substr(5, 2), 10);
        return { from: mv + '-01', to: iso(new Date(my, mm, 0)) };
      }
      if (mode === 'year') {
        var yv = $('#hub-year').val();
        return { from: yv + '-01-01', to: yv + '-12-31' };
      }
      if (mode === 'day') {
        var dv = $('#hub-day').val();
        return { from: dv, to: dv };
      }
      return { from: $('#hub-from').val(), to: $('#hub-to').val() };
    }

    // ---- Pintasan periode (opsi mengikuti mode yang tersedia) ----
    $('#hub-preset').on('change', function () {
      var q = $(this).val(), now = new Date();
      if (!q) { return; }
      if (q === 'tdy') { showMode('day'); $('#hub-day').val(iso(now)); }
      else if (q === 'wtd') {
        showMode('range');
        $('#hub-from').val(iso(new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6)));
        $('#hub-to').val(iso(now));
      }
      else if (q === 'mtd') { showMode('month'); setMonth(now); }
      else if (q === 'ytd') { showMode('year'); $('#hub-year').val(now.getFullYear()); }
      else if (q === '3m') {
        showMode('range');
        $('#hub-from').val(iso(new Date(now.getFullYear(), now.getMonth() - 2, 1)));
        $('#hub-to').val(iso(now));
      }
      else if (q.charAt(0) === 'q') {
        var qi = parseInt(q.charAt(1), 10) - 1;
        showMode('range');
        $('#hub-from').val(iso(new Date(now.getFullYear(), qi * 3, 1)));
        $('#hub-to').val(iso(new Date(now.getFullYear(), qi * 3 + 3, 0)));
      }
      $(this).val('');
      if (defById('name')) { fetchPiutangNames(); }
    });

    // ---- Filter tambahan per laporan/jenis (dirender di hub) ----
    var filterOptionsUrl = '{{ route('superuser.finance.invoicing.filterOptions') }}';
    var packagingUrl = '{{ route('superuser.report.customer_order_variant.getPackaging') }}';
    var productsHistoryUrl = '{{ route('superuser.report.customer_order_variant.getProductsByBrand') }}';
    var productsPerformanceUrl = '{{ route('superuser.report.product_performance.getProductsByBrand') }}';
    var currentFilterDefs = [];
    var piutangRoleNames = { sm: [], asm: [], ao: [] };
    var namesRequestSeq = 0;
    var suppressFilterChange = false;

    function filtersFor(reportKey, subKey) {
      var map = hubFilterDefs[reportKey] || {};
      return map[subKey] || [];
    }

    function defById(key) {
      for (var i = 0; i < currentFilterDefs.length; i++) {
        if (currentFilterDefs[i].key === key) { return currentFilterDefs[i]; }
      }
      return null;
    }

    function selectedValues(def) {
      if (!def) { return []; }
      var vals = $('#hub-f-' + def.key).val() || [];
      if (!Array.isArray(vals)) { vals = vals ? [vals] : []; }
      return vals.filter(function (v) { return v !== 'all' && v !== ''; });
    }

    function fillSelect($el, def, pairs) {
      $el.empty();
      if (def.multiple) {
        pairs.forEach(function (p) { $el.append(new Option(p.text, p.value)); });
        $el.val([]).trigger('change.select2', [true]);
        return;
      }
      $el.append(new Option(def.placeholder || 'Semua', ''));
      pairs.forEach(function (p) { $el.append(new Option(p.text, p.value)); });
      $el.val('').trigger('change.select2', [true]);
    }

    function sourcePairs(def) {
      if (def.source === 'static') { return def.options || []; }
      return hubSources[def.source] || [];
    }

    function loadDependent(def) {
      var $el = $('#hub-f-' + def.key);
      if (!$el.length) { return; }
      var $field = $el.closest('.hub-field').addClass('is-loading');

      function done(rows) {
        fillSelect($el, def, rows.map(function (r) {
          var text = r.product_code + ' - ' + r.product_name;
          if (r.product_kemasan) { text += ' (' + r.product_kemasan + ')'; }
          return { value: String(r.product_id), text: text };
        }));
        $field.removeClass('is-loading');
      }

      if (def.source === 'packaging') {
        $.getJSON(packagingUrl).done(function (rows) {
          fillSelect($el, def, rows.map(function (r) {
            return { value: String(r.id), text: r.pack_name };
          }));
        }).always(function () { $field.removeClass('is-loading'); });
        return;
      }

      var params = {}, hasParent = false;
      (def.dependsOn || []).forEach(function (key) {
        var parent = defById(key);
        if (!parent) { return; }
        var vals = selectedValues(parent);
        if (vals.length) { hasParent = true; }
        if (def.source === 'products_product_performance') {
          params['brand_id[]'] = vals;
        } else {
          params[parent.param] = vals;
        }
      });

      if (!hasParent) {
        fillSelect($el, def, []);
        $field.removeClass('is-loading');
        return;
      }

      var url = def.source === 'products_product_performance' ? productsPerformanceUrl : productsHistoryUrl;
      $.getJSON(url, params).done(done).always(function () { $field.removeClass('is-loading'); });
    }

    function fetchPiutangNames() {
      if (!defById('name')) { return; }
      var range = periodRange();
      if (!range.from || !range.to) { return; }

      var seq = ++namesRequestSeq;
      var customers = selectedValues(defById('customer'));

      $.getJSON(filterOptionsUrl, {
        startDate: range.from,
        endDate: range.to,
        customer: customers.length ? customers.join(',') : 'all'
      }).done(function (res) {
        if (seq !== namesRequestSeq) { return; }
        piutangRoleNames = (res && res.roles) || { sm: [], asm: [], ao: [] };
        rebuildPiutangNames();
      });
    }

    function rebuildPiutangNames() {
      var roleDef = defById('role'), nameDef = defById('name');
      if (!roleDef || !nameDef) { return; }
      var role = $('#hub-f-role').val() || 'sm';
      var list = piutangRoleNames[role] || [];
      var current = selectedValues(nameDef);
      var valid = current.filter(function (value) { return list.indexOf(value) !== -1; });

      var $el = $('#hub-f-name');
      suppressFilterChange = true;
      $el.empty();
      list.forEach(function (value) { $el.append(new Option(value, value)); });
      $el.val(valid.length ? valid : []);
      suppressFilterChange = false;
      $el.trigger('change.select2', [true]);
    }

    function onFilterChange(def) {
      if (suppressFilterChange) { return; }
      currentFilterDefs.forEach(function (other) {
        if (other !== def && other.dependsOn && other.dependsOn.indexOf(def.key) !== -1) {
          loadDependent(other);
        }
      });
      if (def.key === 'role') { rebuildPiutangNames(); }
      if (def.key === 'customer') { fetchPiutangNames(); }
    }

    function renderFilters(reportKey, subKey) {
      var defs = filtersFor(reportKey, subKey);
      currentFilterDefs = defs;
      var $wrap = $('#hub-filters').empty();
      $('#hub-reset-filters').toggle(!!defs.length);
      if (!defs.length) { $wrap.hide(); return; }

      defs.forEach(function (def) {
        var $field = $('<div class="hub-field">');
        var $label = $('<label>').attr('for', 'hub-f-' + def.key).text(def.label);
        if (def.required) { $('<span class="hub-req">*</span>').appendTo($label); }
        $label.appendTo($field);
        var $select = $('<select class="form-control">').attr('id', 'hub-f-' + def.key);
        if (def.multiple) { $select.attr('multiple', 'multiple'); }
        $field.append($select);
        $wrap.append($field);
      });

      $wrap.show();
      defs.forEach(function (def) {
        var $select = $('#hub-f-' + def.key);
        if (def.source === 'static') {
          (def.options || []).forEach(function (o) { $select.append(new Option(o.text, o.value)); });
          if (def.key === 'role') { $select.val('sm'); }
        } else if (def.source === 'customers' || def.source === 'brands' ||
                   def.source === 'vendors' || def.source === 'users') {
          fillSelect($select, def, sourcePairs(def));
        }
        $select.select2({ width: '100%', placeholder: def.placeholder, minimumResultsForSearch: def.multiple ? 0 : Infinity });
        $select.trigger('change.select2', [true]);
        $select.on('change', function () {
          $select.closest('.hub-field').removeClass('is-invalid');
          if ($('#hub-note').hasClass('is-error')) {
            $('#hub-note').removeClass('is-error');
            setSubmitMode(currentSub());
          }
          onFilterChange(def);
        });
      });

      defs.forEach(function (def) {
        if (def.source === 'piutang_names') { fetchPiutangNames(); }
        if (def.dependsOn && def.dependsOn.length) { loadDependent(def); }
      });
    }

    function collectFilterParams() {
      var out = {};
      currentFilterDefs.forEach(function (def) {
        var vals = selectedValues(def);
        if (!vals.length) { return; }
        out[def.param] = def.multiple ? vals.join(',') : vals[0];
      });
      return out;
    }

    function currentSub() {
      var report = reportOf($('#hub-group-select').val(), $('#hub-report').val());
      return report ? (subOf(report, $('#hub-sub').val()) || report.subs[0] || null) : null;
    }

    function resetFilters() {
      if (!currentFilterDefs.length) { return; }
      $('#hub-note').removeClass('is-error');
      setSubmitMode(currentSub());
      renderFilters($('#hub-report').val(), $('#hub-sub').val());
    }

    $('#hub-reset-filters').on('click', resetFilters);

    function validateFilters() {
      var missing = [];
      currentFilterDefs.forEach(function (def) {
        var $field = $('#hub-f-' + def.key).closest('.hub-field');
        if (!def.required) { $field.removeClass('is-invalid'); return; }
        var valid = selectedValues(def).length > 0;
        $field.toggleClass('is-invalid', !valid);
        if (!valid) { missing.push(def.label); }
      });
      var $note = $('#hub-note');
      if (missing.length) {
        $note.addClass('is-error').text('Lengkapi filter wajib: ' + missing.join(', ') + '.');
        return false;
      }
      if ($note.hasClass('is-error')) {
        $note.removeClass('is-error');
        setSubmitMode(currentSub());
      }
      return true;
    }

    // Render awal sesuai laporan/jenis yang dibuka dari URL.
    renderFilters($('#hub-report').val(), $('#hub-sub').val());

    $('#hub-month, #hub-month-year, #hub-year, #hub-day, #hub-from, #hub-to').on('change', function () {
      if (defById('name')) { fetchPiutangNames(); }
    });

    // ---- Hasil laporan dalam popup ----
    var $modal = $('#hub-result-modal');
    var $frame = $('#hub-result-frame');
    var $loading = $('#hub-result-loading');
    var $submit = $('#hub-submit');

    $frame.on('load', function () {
      if (!$frame.attr('src') || $frame.attr('src') === 'about:blank') { return; }
      $loading.addClass('is-hidden');
      $submit.removeClass('is-loading');
    });

    $modal.on('hidden.bs.modal', function () {
      $frame.attr('src', 'about:blank');
      $loading.removeClass('is-hidden');
      $submit.removeClass('is-loading');
    });

    // Tema memuat beberapa versi Bootstrap sekaligus, sehingga atribut
    // data-dismiss tidak selalu ditangani. Tutup lewat API yang tersedia.
    function hideResult() {
      var el = document.getElementById('hub-result-modal');
      if (!el) { return; }
      try { if ($.fn.modal) { $(el).modal('hide'); } } catch (err) {}
      setTimeout(function () {
        var shown = el.classList.contains('show') || el.classList.contains('in');
        if (!shown) { return; }
        try {
          if (window.bootstrap && bootstrap.Modal) {
            var inst = bootstrap.Modal.getInstance(el) || bootstrap.Modal.getOrCreateInstance(el);
            inst.hide();
            return;
          }
        } catch (err) {}
        $(el).removeClass('show in').hide();
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open');
      }, 400);
    }

    $modal.on('click', '.hub-result-close', function (e) {
      e.preventDefault();
      hideResult();
    });

    function resultTitle() {
      var title = $('#hub-report-select option:selected').text();
      var $sub = $('#hub-sub-select');
      if ($sub.length) {
        var jenis = $sub.find('option:selected').text();
        if (jenis) { title += ' — ' + jenis; }
      }
      return title ? 'Hasil ' + title : 'Hasil Laporan';
    }

    var monthShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    function formatDate(value) {
      if (!value) { return ''; }
      var p = String(value).split('-');
      if (p.length !== 3) { return value; }
      return parseInt(p[2], 10) + ' ' + monthShort[parseInt(p[1], 10) - 1] + ' ' + p[0];
    }

    function resultMeta(range) {
      var label;
      if (range.from && range.to && range.from === range.to) {
        label = formatDate(range.from);
      } else if (range.from && range.to) {
        label = formatDate(range.from) + ' – ' + formatDate(range.to);
      } else {
        label = 'Periode belum dipilih';
      }
      var count = 0;
      currentFilterDefs.forEach(function (def) { if (selectedValues(def).length) { count++; } });
      return label + ' · ' + (count ? count + ' filter aktif' : 'tanpa filter tambahan');
    }

    function showResult(url, range) {
      $('#hub-result-title').text(resultTitle());
      $('#hub-result-meta').text(resultMeta(range));
      $loading.removeClass('is-hidden');
      $submit.addClass('is-loading');
      var el = document.getElementById('hub-result-modal');
      try {
        if ($.fn.modal) { $(el).modal('show'); }
        else if (window.bootstrap && bootstrap.Modal) { bootstrap.Modal.getOrCreateInstance(el).show(); }
      } catch (err) {
        if (window.bootstrap && bootstrap.Modal) { bootstrap.Modal.getOrCreateInstance(el).show(); }
      }
      $frame.attr('src', url);
    }

    $form.on('submit', function (e) {
      e.preventDefault();
      var target = $('#hub-target').val();
      if (!target) { return; }

      var range = periodRange();
      if (!range.from || !range.to) { return; }
      if (!validateFilters()) { return; }

      // Halaman laporan membaca periode_from/periode_to; halaman berbasis
      // bulan (invoice pajak, cashback) memakai month (2 digit) dan year.
      var params = {
        periode_from: range.from,
        periode_to: range.to,
        month: range.from.substr(5, 2),
        year: range.from.substr(0, 4),
        bulan: range.from.substr(5, 2),
        tahun: range.from.substr(0, 4),
        local_date: range.from
      };

      // Filter tambahan dirender di hub; teruskan dengan nama parameter
      // yang dibaca tiap halaman laporan.
      var filterParams = collectFilterParams();
      Object.keys(filterParams).forEach(function (key) { params[key] = filterParams[key]; });

      var reportKey = $('#hub-report').val();
      var report = reportOf($('#hub-group-select').val(), reportKey);
      var sub = report ? (subOf(report, $('#hub-sub').val()) || report.subs[0] || null) : null;

      // Laporan PDF/Crystal tetap membuka halamannya (hasil berupa file);
      // laporan tabel ditampilkan dalam popup.
      if (!subIsTable(sub)) {
        window.location.href = target + '?' + $.param(params);
        return;
      }

      params.embed = 1;
      if (reportKey === 'piutang') {
        params.startDate = range.from;
        params.endDate = range.to;
      }

      showResult(target + '?' + $.param(params), range);
    });
  });
</script>
@endpush
