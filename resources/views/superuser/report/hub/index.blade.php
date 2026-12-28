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
      <div class="hub-sec hub-acc is-open" id="hub-sec-1">
        <div class="hub-sec-head" role="button" tabindex="0" data-acc="1" aria-expanded="true">
          <span class="hub-step">1</span> Pilih Laporan
          <span class="hub-sec-current" id="hub-sec-1-current">{{ $current ? $current['title'] : '' }}</span>
          <i class="fa fa-angle-down hub-acc-caret"></i>
        </div>
        <div class="hub-acc-body">
        <div class="hub-grid">
          <div class="hub-field">
            <label for="hub-group-select">Kategori</label>
            <div class="hub-select">
              <select class="form-control" id="hub-group-select" data-placeholder="Pilih kategori">
                <option value=""></option>
                @foreach($groups as $key => $group)
                  <option value="{{ $key }}" {{ $key === $selectedGroup ? 'selected' : '' }}>{{ $group['label'] }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="hub-field">
            <label for="hub-report-select">Laporan</label>
            <div class="hub-select">
              <select class="form-control" id="hub-report-select" data-placeholder="{{ $selectedGroup ? 'Pilih laporan' : 'Pilih kategori dulu' }}" {{ $selectedGroup ? '' : 'disabled' }}>
                <option value=""></option>
                @foreach($reports as $report)
                  <option value="{{ $report['key'] }}" {{ $current && $report['key'] === $current['key'] ? 'selected' : '' }}>{{ $report['title'] }}</option>
                @endforeach
              </select>
            </div>
          </div>
          {{-- Pilihan jenis laporan ada di panel 2 (Sub Laporan), tidak diulang di sini. --}}
        </div>
        <div class="hub-step-hint" id="hub-step-hint" @if($current) style="display:none" @endif>
          <i class="fa fa-info-circle"></i>
          <span id="hub-step-hint-text">
            {{ $selectedGroup ? 'Langkah berikutnya: pilih laporan untuk membuka pengaturan periode & filter.' : 'Mulai dengan memilih kategori laporan di atas.' }}
          </span>
        </div>
        <p class="hub-desc" id="hub-desc" @if(!$current) style="display:none" @endif>
          <i class="fa hub-desc-icon {{ $current ? ($groupIcons[$selectedGroup] ?? 'fa-file-text-o') : 'fa-file-text-o' }}"></i>
          <span class="hub-desc-text">{{ $current['desc'] ?? '' }}</span>
          <span class="hub-types">
            @foreach($activeTypes as $type)
              <span class="hub-type">{{ $type }}</span>
            @endforeach
          </span>
        </p>
        </div>
      </div>

      <div class="hub-sec hub-acc {{ $current ? 'is-open' : '' }}" id="hub-sec-2" @if(!$current) style="display:none" @endif>
        <div class="hub-sec-head" role="button" tabindex="0" data-acc="2" aria-expanded="{{ $current ? 'true' : 'false' }}">
          <span class="hub-step">2</span> Periode &amp; Filter
          <span class="hub-sec-current" id="hub-sec-2-current"></span>
          <span class="hub-filter-count" id="hub-filter-count" style="display:none"></span>
          <button type="button" class="hub-filter-reset" id="hub-reset-filters" style="display:none">
            <i class="fa fa-undo"></i> Reset filter
          </button>
          <i class="fa fa-angle-down hub-acc-caret"></i>
        </div>
        <div class="hub-acc-body">
        <div class="hub-period" id="hub-period">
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
            <div class="hub-date-wrap">
              <i class="fa fa-calendar"></i>
              <input type="text" class="form-control hub-date-input" id="hub-day" value="{{ date('Y-m-d') }}" placeholder="Pilih tanggal" aria-label="Tanggal" readonly>
            </div>
          </div>
          <div class="rpt-period-input rpt-period-range" data-mode="range">
            <div class="hub-date-wrap">
              <i class="fa fa-calendar"></i>
              <input type="text" class="form-control hub-date-input" id="hub-from" value="{{ date('Y-m-01') }}" placeholder="Dari tanggal" aria-label="Dari tanggal" readonly>
            </div>
            <span class="rpt-period-sep">s/d</span>
            <div class="hub-date-wrap">
              <i class="fa fa-calendar"></i>
              <input type="text" class="form-control hub-date-input" id="hub-to" value="{{ date('Y-m-d') }}" placeholder="Sampai tanggal" aria-label="Sampai tanggal" readonly>
            </div>
          </div>
          <div class="hub-preset" id="hub-presets" role="group" aria-label="Pintasan periode">
            @if(in_array('day', $periods, true))
              <button type="button" class="hub-preset-btn" data-preset="tdy" title="Hari ini">TDY</button>
            @endif
            @if(in_array('range', $periods, true))
              <button type="button" class="hub-preset-btn" data-preset="wtd" title="7 hari terakhir">WTD</button>
            @endif
            @if(in_array('month', $periods, true))
              <button type="button" class="hub-preset-btn" data-preset="mtd" title="Bulan berjalan">MTD</button>
            @endif
            @if(in_array('year', $periods, true))
              <button type="button" class="hub-preset-btn" data-preset="ytd" title="Tahun berjalan">YTD</button>
            @endif
            @if(in_array('range', $periods, true))
              <button type="button" class="hub-preset-btn" data-preset="q1" title="Kuartal 1 (Jan–Mar)">Q1</button>
              <button type="button" class="hub-preset-btn" data-preset="q2" title="Kuartal 2 (Apr–Jun)">Q2</button>
              <button type="button" class="hub-preset-btn" data-preset="q3" title="Kuartal 3 (Jul–Sep)">Q3</button>
              <button type="button" class="hub-preset-btn" data-preset="q4" title="Kuartal 4 (Okt–Des)">Q4</button>
              <button type="button" class="hub-preset-btn" data-preset="3m" title="3 bulan terakhir">3M</button>
            @endif
          </div>
        </div>

        <div class="hub-sublaporan" id="hub-sublaporan" style="display:none">
          <div class="hub-sublaporan-head"><i class="fa fa-list-ul"></i> Sub Laporan</div>
          <div class="hub-sublaporan-list" id="hub-sublaporan-list"></div>
        </div>

        <div class="hub-filters" id="hub-filters" style="display:none"></div>

        <div class="hub-footer">
          <p class="hub-note" id="hub-note">
            @if($subSupportsTable)
              Hasil tampil di popup tanpa pindah halaman. Gunakan tombol Export/PDF di dalam tabel untuk mengunduh.
            @else
              Halaman laporan dibuka di tab baru. Pilih filter di sana, lalu klik tombol Export/Print untuk mengunduh.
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
      </div>
    </div>
  </form>
  @endif
</div>

<div class="modal fade hub-result-modal" id="hub-result-modal" tabindex="-1" role="dialog" aria-labelledby="hub-result-title" aria-hidden="true">
  <div class="modal-dialog hub-result-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header hub-result-head">
        <div class="hub-result-titlewrap">
          <div class="hub-result-titlerow">
            <span class="hub-result-badge" id="hub-result-badge">Tabel</span>
            <h5 class="modal-title" id="hub-result-title">Hasil Laporan</h5>
          </div>
          <div class="hub-result-meta" id="hub-result-meta"></div>
        </div>
        <button type="button" class="hub-modal-x hub-result-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Tutup">
          <i class="fa fa-times"></i>
        </button>
      </div>
      <div class="modal-body hub-result-body" id="hub-result-body">
        <div class="hub-result-loading" id="hub-result-loading">
          <div class="hub-spinner"></div>
          <span>Menyiapkan laporan...</span>
        </div>
        <iframe id="hub-result-frame" name="hub-result-frame" title="Hasil laporan"></iframe>
      </div>
      <div class="hub-result-foot">
        <span class="hub-result-hint" id="hub-result-hint">
          <i class="fa fa-check-circle"></i> <span id="hub-result-hint-text">Siap ditampilkan</span>
        </span>
        <div class="hub-result-actions">
          <button type="button" class="btn btn-sm btn-primary" id="hub-result-download" style="display:none">
            <i class="fa fa-download"></i> Download PDF
          </button>
          <button type="button" class="btn btn-sm btn-outline-primary" id="hub-result-open">
            <i class="fa fa-external-link"></i> Buka di tab baru
          </button>
          <button type="button" class="btn btn-sm btn-light hub-result-close" data-dismiss="modal" data-bs-dismiss="modal">
            Tutup
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@include('superuser.asset.plugin.select2')
@include('superuser.asset.plugin.flatpickr')

@push('styles')
<style>
  .rpt-badge-division { display: inline-flex; align-items: center; gap: 8px; background: #fff; border: 1px solid var(--rpt-line); border-radius: 999px; padding: 6px 12px; font-size: 12px; font-weight: 600; color: var(--rpt-muted); }
  .rpt-badge-division i { color: var(--rpt-brand); }

  .hub-page .rpt-head { margin-bottom: 12px; }
  .hub-page .rpt-title { font-size: 20px; }
  .hub-page .rpt-sub { margin: 2px 0 0; font-size: 12.5px; }
  .hub-page .rpt-crumb { margin-bottom: 2px; }

  .hub-card { padding: 0; background: transparent; border: 0; box-shadow: none; display: flex; flex-direction: column; gap: 12px; }
  .hub-sec { padding: 18px 20px; background: #fff; border: 1px solid var(--rpt-line); border-radius: 14px; box-shadow: 0 10px 24px -20px rgba(15, 23, 42, .45); }


  /* Select2 untuk Kategori & Laporan */
  .hub-select .select2-container { width: 100% !important; }
  .hub-select .select2-container--default .select2-selection--single { height: 40px; border: 1px solid var(--rpt-line); border-radius: 10px; background: #fbfcfe; transition: border-color .15s ease, box-shadow .15s ease, background .15s ease; }
  .hub-select .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 38px; padding-left: 12px; font-size: 13.5px; font-weight: 600; color: var(--rpt-text); }
  .hub-select .select2-container--default .select2-selection--single .select2-selection__placeholder { color: #94a3b8; font-weight: 500; }
  .hub-select .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px; right: 8px; }
  .hub-select .select2-container--default.select2-container--focus .select2-selection--single,
  .hub-select .select2-container--default.select2-container--open .select2-selection--single { border-color: #2563eb; background: #fff; box-shadow: 0 0 0 3px rgba(37, 99, 235, .12); }
  .hub-select .select2-container--default.select2-container--disabled .select2-selection--single { background: #f1f5f9; border-style: dashed; }

  /* State hint di panel 1 saat belum ada laporan dipilih */
  .hub-step-hint { display: inline-flex; align-items: center; gap: 8px; margin-top: 12px; padding: 8px 13px; border-radius: 10px; background: #f8fbff; border: 1px dashed #cbdcf7; font-size: 12px; font-weight: 500; color: var(--rpt-muted); }
  .hub-step-hint i { color: var(--rpt-brand); font-size: 13px; }
  .hub-sec.is-refreshed { animation: hub-refresh .38s ease; }
  @keyframes hub-refresh { 0% { border-color: #93c5fd; box-shadow: 0 0 0 3px rgba(37, 99, 235, .12); } 100% { border-color: var(--rpt-line); box-shadow: 0 10px 24px -20px rgba(15, 23, 42, .45); } }
  .hub-submit:disabled { opacity: .45; cursor: not-allowed; box-shadow: none; transform: none; }
  .hub-sec-head { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 700; color: var(--rpt-text); margin-bottom: 12px; }
  .hub-step { width: 20px; height: 20px; border-radius: 50%; background: var(--rpt-brand); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; }
  .hub-filter-count { background: var(--rpt-brand-soft); color: var(--rpt-brand); border: 1px solid #dbe6ff; border-radius: 999px; padding: 2px 9px; font-size: 11px; font-weight: 700; }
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
  .hub-date-wrap { position: relative; display: inline-flex; align-items: center; }
  .hub-date-wrap > i { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--rpt-brand); font-size: 13px; pointer-events: none; z-index: 2; }
  .hub-date-wrap .form-control { height: 38px; width: 152px; min-width: 152px; padding-left: 32px !important; padding-right: 10px !important; border-radius: 10px; background: #fbfcfe !important; font-size: 13px; font-weight: 600; color: var(--rpt-text); cursor: pointer; }
  .hub-date-wrap .form-control:focus,
  .hub-date-wrap .form-control.active { border-color: var(--rpt-brand); background: #fff !important; box-shadow: 0 0 0 3px rgba(37, 99, 235, .12); }
  .flatpickr-calendar { border: 1px solid var(--rpt-line) !important; border-radius: 12px !important; box-shadow: 0 18px 38px -18px rgba(15, 23, 42, .35) !important; font-family: inherit !important; }
  .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange,
  .flatpickr-day.selected:hover { background: var(--rpt-brand) !important; border-color: var(--rpt-brand) !important; }
  .hub-period select.form-control {
    appearance: none; -webkit-appearance: none; padding-right: 30px;
    background-image: url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M1 1l4 4 4-4' fill='none' stroke='%2394a3b8' stroke-width='1.5'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 10px center;
  }
  .hub-period .rpt-mode { padding: 6px 12px; }
  .hub-preset { margin-left: auto; display: inline-flex; flex-wrap: wrap; gap: 6px; }
  .hub-preset-btn { border: 1px solid var(--rpt-line); background: #fff; color: var(--rpt-muted); border-radius: 8px; padding: 6px 11px; font-size: 12px; font-weight: 700; letter-spacing: .02em; cursor: pointer; transition: all .15s ease; }
  .hub-preset-btn:hover { border-color: #bfd3ff; color: var(--rpt-brand); background: var(--rpt-brand-soft); }
  .hub-preset-btn.is-active { background: var(--rpt-brand); border-color: var(--rpt-brand); color: #fff; }

  .hub-acc .hub-sec-head { cursor: pointer; user-select: none; margin-bottom: 0; }
  .hub-acc.is-open .hub-sec-head { margin-bottom: 12px; }
  .hub-acc-caret { margin-left: 4px; color: var(--rpt-faint); transition: transform .18s ease; }
  .hub-acc.is-open .hub-acc-caret { transform: rotate(180deg); }
  .hub-acc-body { display: none; }
  .hub-acc.is-open .hub-acc-body { display: block; }
  .hub-sec-current { font-size: 12px; font-weight: 600; color: var(--rpt-muted); margin-left: 2px; }
  .hub-sec-current:not(:empty)::before { content: '·'; margin-right: 6px; color: var(--rpt-faint); }
  .hub-acc .hub-filter-reset { margin-left: auto; }
  .hub-acc .hub-filter-reset + .hub-acc-caret { margin-left: 8px; }

  .hub-sublaporan { margin-top: 14px; padding: 14px; background: #f8fafc; border: 1px solid var(--rpt-line-soft); border-radius: 12px; }
  .hub-sublaporan-head { font-size: 10.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--rpt-muted); margin-bottom: 10px; }
  .hub-sublaporan-head i { margin-right: 6px; color: var(--rpt-brand); }
  .hub-sublaporan-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; }
  .hub-sublaporan-opt { display: flex; align-items: center; gap: 9px; background: #fff; border: 1px solid var(--rpt-line); border-radius: 10px; padding: 11px 13px; font-size: 13px; font-weight: 600; color: var(--rpt-text); cursor: pointer; transition: border-color .15s ease, box-shadow .15s ease; }
  .hub-sublaporan-opt:hover { border-color: #bfd3ff; }
  .hub-sublaporan-opt input { margin: 0; accent-color: var(--rpt-brand); }
  .hub-sublaporan-opt.is-active { border-color: var(--rpt-brand); box-shadow: 0 0 0 3px rgba(37, 99, 235, .10); }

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

  .hub-footer { display: flex; flex-direction: column; gap: 8px; padding: 14px 0 0; margin-top: 14px; border-top: 1px dashed var(--rpt-line); background: transparent; }
  .hub-note { margin: 0; font-size: 11.5px; color: var(--rpt-faint); }
  .hub-note.is-error { color: #dc2626; font-weight: 600; }
  .hub-submit { width: 100%; justify-content: center; border: 0; border-radius: 10px; background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%); color: #fff; font-size: 13.5px; font-weight: 700; padding: 11px 20px; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; box-shadow: 0 10px 20px -12px rgba(37, 99, 235, .95); transition: transform .15s ease, box-shadow .15s ease; }
  .hub-submit:hover { transform: translateY(-1px); box-shadow: 0 14px 24px -12px rgba(37, 99, 235, 1); }
  .hub-submit.is-loading { pointer-events: none; opacity: .8; }
  .hub-submit.is-loading i { display: none; }
  .hub-submit.is-loading::before { content: ''; width: 14px; height: 14px; border: 2px solid rgba(255, 255, 255, .45); border-top-color: #fff; border-radius: 50%; animation: hub-spin .7s linear infinite; }
  @keyframes hub-spin { to { transform: rotate(360deg); } }

  /* Modal hasil: proporsional, adaptif terhadap konten, dan estetik.
     Override aturan .modal-dialog di codebase.custom.css & ::before Bootstrap 4.3
     agar modal selalu terpusat di tengah layar (tidak terdorong ke bawah). */
  .hub-result-dialog {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    width: min(1040px, 92vw) !important;
    max-width: 92vw !important;
    min-height: calc(100vh - 2.5rem) !important;
    height: auto !important;
    margin: 1.25rem auto !important;
    overflow: visible !important;
    transition: width .2s ease;
  }
  .hub-result-dialog::before { display: none !important; content: none !important; height: 0 !important; }
  .hub-result-modal.is-pdf-mode .hub-result-dialog { width: min(880px, 90vw) !important; max-width: 90vw !important; }
  .hub-result-dialog .modal-content { width: 100%; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, .28); display: flex; flex-direction: column; max-height: calc(100vh - 2.5rem); background: #fff; }
  .hub-result-head { padding: 14px 18px; flex: 0 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 12px; background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%); border-bottom: 1px solid #e6eaf2; }
  .hub-result-titlewrap { min-width: 0; }
  .hub-result-titlerow { display: flex; align-items: center; gap: 8px; }
  .hub-result-badge { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; padding: 2px 8px; border-radius: 999px; background: #eff6ff; color: #2563eb; border: 1px solid #dbe6ff; flex: 0 0 auto; }
  .hub-result-modal.is-pdf-mode .hub-result-badge { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
  .hub-result-head .modal-title { font-size: 15px; font-weight: 700; margin: 0; color: var(--rpt-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .hub-result-meta { margin-top: 3px; font-size: 11.5px; color: var(--rpt-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .hub-modal-x { width: 32px; height: 32px; border-radius: 9px; border: 1px solid #e2e8f0; background: #fff; color: #64748b; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; flex: 0 0 auto; transition: all .15s ease; }
  .hub-modal-x:hover { background: #f1f5f9; color: #0f172a; border-color: #cbd5e1; }
  .hub-result-body { padding: 0; position: relative; flex: 1 1 auto; min-height: 260px; height: 500px; max-height: calc(100vh - 170px); background: #f8fafc; overflow: hidden; transition: height .18s ease; }
  .hub-result-modal.is-pdf-mode .hub-result-body { height: min(76vh, 720px); background: #334155; }
  .hub-result-body iframe { width: 100%; height: 100%; border: 0; display: block; background: transparent; }
  .hub-result-foot { flex: 0 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 18px; border-top: 1px solid #e6eaf2; background: #fbfcfe; }
  .hub-result-hint { font-size: 11.5px; color: var(--rpt-muted); display: inline-flex; align-items: center; gap: 6px; }
  .hub-result-hint i { color: #10b981; }
  .hub-result-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-left: auto; }
  .hub-result-actions .btn { border-radius: 9px; font-weight: 600; padding: 6px 12px; display: inline-flex; align-items: center; gap: 6px; }
  .hub-result-loading { position: absolute; inset: 0; z-index: 2; background: rgba(255, 255, 255, .92); backdrop-filter: blur(2px); display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; font-size: 13px; font-weight: 600; color: var(--rpt-muted); }
  .hub-spinner { width: 32px; height: 32px; border: 3px solid #dbeafe; border-top-color: var(--rpt-brand); border-radius: 50%; animation: hub-spin .7s linear infinite; }
  .hub-result-loading.is-hidden { display: none; }

  @media (max-width: 991px) {
    .hub-grid { grid-template-columns: 1fr; }
    .hub-filters { grid-template-columns: 1fr; }
    .hub-preset { margin-left: 0; }
    .hub-sublaporan-list { grid-template-columns: 1fr; }
    .hub-result-dialog,
    .hub-result-modal.is-pdf-mode .hub-result-dialog { width: 96vw !important; max-width: 96vw !important; min-height: calc(100vh - 1.5rem) !important; margin: .75rem auto !important; }
    .hub-result-foot { flex-direction: column; align-items: stretch; }
    .hub-result-actions { justify-content: flex-end; }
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
    var monthShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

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

    function subIsPdf(sub) {
      return !!(sub && sub.pdf_url && !subIsTable(sub));
    }

    function renderReportSelect(groupKey, reportKey) {
      var g = groupOf(groupKey);
      var $sel = $('#hub-report-select');
      $sel.empty().append(new Option('', ''));
      if (!g) {
        $sel.prop('disabled', true).attr('data-placeholder', 'Pilih kategori dulu');
        $sel.select2({ width: '100%', placeholder: 'Pilih kategori dulu', allowClear: false });
        return;
      }
      g.reports.forEach(function (r) { $sel.append(new Option(r.title, r.key)); });
      $sel.prop('disabled', false).attr('data-placeholder', 'Pilih laporan');
      $sel.select2({ width: '100%', placeholder: 'Pilih laporan', allowClear: false });
      if (reportKey) { $sel.val(reportKey).trigger('change.select2'); }
    }

    // Select2 untuk Kategori & Laporan (dropdown filter di panel 2 sudah
    // memakai select2 sendiri).
    function initSelect2() {
      $('#hub-group-select').select2({
        width: '100%',
        placeholder: 'Pilih kategori',
        allowClear: false,
        minimumResultsForSearch: Infinity
      });
      $('#hub-report-select').select2({
        width: '100%',
        placeholder: $('#hub-report-select').prop('disabled') ? 'Pilih kategori dulu' : 'Pilih laporan',
        allowClear: false
      });
    }

    function updateStepHint(groupKey, reportKey) {
      var $hint = $('#hub-step-hint');
      if (reportKey) {
        $hint.hide();
        return;
      }
      var msg = groupKey
        ? 'Langkah berikutnya: pilih laporan untuk membuka pengaturan periode & filter.'
        : 'Mulai dengan memilih kategori laporan di atas.';
      $('#hub-step-hint-text').text(msg);
      $hint.show();
    }

    function openSection2(pulse) {
      var $sec2 = $('#hub-sec-2');
      $sec2.stop(true, true).slideDown(220).addClass('is-open');
      $sec2.find('.hub-sec-head').attr('aria-expanded', 'true');
      if (pulse) {
        $sec2.removeClass('is-refreshed');
        void $sec2[0].offsetWidth;
        $sec2.addClass('is-refreshed');
      }
    }

    function hideSection2() {
      var $sec2 = $('#hub-sec-2');
      $sec2.stop(true, true).slideUp(180).removeClass('is-open is-refreshed');
      $sec2.find('.hub-sec-head').attr('aria-expanded', 'false');
    }

    // Tampilkan state kosong selama kategori/laporan belum dipilih:
    // sembunyikan panel 2 dan tampilkan panduan langkah di panel 1.
    function setEmptyState(empty, groupKey) {
      $('#hub-submit').prop('disabled', !!empty);
      if (empty) {
        $('#hub-desc').hide();
        $('#hub-sec-1-current').text('');
        $('#hub-sec-2-current').text('');
        $('#hub-filter-count').hide().text('');
        $('#hub-reset-filters').hide();
        $('#hub-sublaporan').hide().find('#hub-sublaporan-list').empty();
        $('#hub-filters').hide().empty();
        currentFilterDefs = [];
        hideSection2();
        updateStepHint(groupKey, null);
      } else {
        updateStepHint(groupKey, true);
      }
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

    var presetTitles = {
      tdy: 'Hari ini',
      wtd: '7 hari terakhir',
      mtd: 'Bulan berjalan',
      ytd: 'Tahun berjalan',
      q1: 'Kuartal 1 (Jan–Mar)',
      q2: 'Kuartal 2 (Apr–Jun)',
      q3: 'Kuartal 3 (Jul–Sep)',
      q4: 'Kuartal 4 (Okt–Des)',
      '3m': '3 bulan terakhir'
    };

    function renderPresets(periods) {
      var $p = $('#hub-presets').empty();
      var items = [];
      if (periods.indexOf('day') !== -1) { items.push(['tdy', 'TDY']); }
      if (periods.indexOf('range') !== -1) { items.push(['wtd', 'WTD']); }
      if (periods.indexOf('month') !== -1) { items.push(['mtd', 'MTD']); }
      if (periods.indexOf('year') !== -1) { items.push(['ytd', 'YTD']); }
      if (periods.indexOf('range') !== -1) {
        items.push(['q1', 'Q1'], ['q2', 'Q2'], ['q3', 'Q3'], ['q4', 'Q4'], ['3m', '3M']);
      }
      items.forEach(function (it) {
        $('<button type="button" class="hub-preset-btn">')
          .attr({ 'data-preset': it[0], title: presetTitles[it[0]] || it[1] })
          .text(it[1])
          .appendTo($p);
      });
    }

    // Sub laporan ditampilkan sebagai pilihan radio di dalam panel periode.
    function renderSubOptions(report, subKey) {
      var $wrap = $('#hub-sublaporan');
      var $list = $('#hub-sublaporan-list').empty();
      if (!report || report.subs.length < 2) {
        $wrap.hide();
        return;
      }
      report.subs.forEach(function (s) {
        var $opt = $('<label class="hub-sublaporan-opt">');
        $('<input type="radio" name="hub-sub-radio">')
          .val(s.key)
          .prop('checked', s.key === subKey)
          .appendTo($opt);
        $('<span>').text(s.title).appendTo($opt);
        $list.append($opt);
      });
      $wrap.show();
    }

    function syncSubOptions(subKey) {
      $('#hub-sublaporan-list .hub-sublaporan-opt').each(function () {
        var $opt = $(this);
        $opt.toggleClass('is-active', $opt.find('input').val() === subKey);
      });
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
      var pdf = subIsPdf(sub);
      if (pdf) {
        $('#hub-note').text('PDF dibuat langsung dan ditampilkan di popup. Gunakan tombol Download PDF bila ingin menyimpan file.');
        $('#hub-submit').html('<i class="fa fa-file-pdf-o"></i> Tampilkan PDF');
        return;
      }
      $('#hub-note').text(popup
        ? 'Hasil tampil di popup tanpa pindah halaman. Gunakan tombol Export/PDF di dalam tabel untuk mengunduh.'
        : 'Halaman laporan dibuka di tab baru. Pilih filter di sana, lalu klik tombol Export/Print untuk mengunduh.');
      $('#hub-submit').html(popup ? '<i class="fa fa-play"></i> Tampilkan Laporan' : '<i class="fa fa-external-link"></i> Buka Laporan');
    }

    function applySelection(groupKey, reportKey, subKey, resetPeriod, animateOpen) {
      var report = reportOf(groupKey, reportKey);
      if (!report) {
        $('#hub-group').val(groupKey || '');
        $('#hub-report').val('');
        $('#hub-target').val('');
        $('#hub-sub').val('');
        resetPeriodInputs();
        setEmptyState(true, groupKey);
        if (window.history && history.replaceState) {
          var emptyUrl = groupKey ? (hubUrl + '?group=' + encodeURIComponent(groupKey)) : hubUrl;
          history.replaceState(null, '', emptyUrl);
        }
        return;
      }
      setEmptyState(false, groupKey);
      var sub = subOf(report, subKey) || report.subs[0] || null;

      $('#hub-group').val(groupKey);
      $('#hub-report').val(report.key);
      $('#hub-sub').val(sub ? sub.key : '');
      $('#hub-target').val(sub ? sub.url : '');

      if (resetPeriod) {
        resetPeriodInputs();
      }
      renderSubOptions(report, sub ? sub.key : null);
      syncSubOptions(sub ? sub.key : null);
      $('#hub-sec-1-current').text(report.title);
      renderDescription(groupKey, report, sub);
      if (resetPeriod) { renderPeriodModes(report, sub); }
      $('#hub-note').removeClass('is-error');
      setSubmitMode(sub);
      renderFilters(report.key, sub ? sub.key : null);
      openSection2(animateOpen !== false);

      if (window.history && history.replaceState) {
        var url = hubUrl + '?group=' + encodeURIComponent(groupKey) + '&report=' + encodeURIComponent(report.key);
        if (report.subs.length > 1 && sub) { url += '&sub=' + encodeURIComponent(sub.key); }
        history.replaceState(null, '', url);
      }
    }

    // Ganti kategori / laporan / jenis merender ulang dan me-reset panel 2
    // secara langsung (hot reload tanpa muat ulang halaman).
    $('#hub-group-select').on('change', function () {
      var groupKey = $(this).val();
      renderReportSelect(groupKey, null);
      applySelection(groupKey, null, null, true, false);
    });

    $('#hub-report-select').on('change', function () {
      applySelection($('#hub-group-select').val(), $(this).val(), null, true, true);
    });

    $(document).on('change', '#hub-sublaporan-list input[name="hub-sub-radio"]', function () {
      applySelection($('#hub-group-select').val(), $('#hub-report-select').val(), $(this).val(), true, true);
    });

    // Panel 1 & 2 bisa dilipat seperti accordion.
    function toggleAccordion(n) {
      var $sec = $('#hub-sec-' + n);
      var open = !$sec.hasClass('is-open');
      $sec.toggleClass('is-open', open);
      $sec.find('.hub-sec-head').attr('aria-expanded', open ? 'true' : 'false');
    }
    $(document).on('click', '.hub-sec-head[data-acc]', function (e) {
      if ($(e.target).closest('.hub-filter-reset').length) { return; }
      toggleAccordion($(this).data('acc'));
    });
    $(document).on('keydown', '.hub-sec-head[data-acc]', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        toggleAccordion($(this).data('acc'));
      }
    });

    var mode = $('.rpt-mode.is-active').data('mode') || 'month';
    function showMode(m) {
      mode = m;
      $('.rpt-mode').removeClass('is-active').filter('[data-mode="' + m + '"]').addClass('is-active');
      $('.rpt-period-input').removeClass('is-active').filter('[data-mode="' + m + '"]').addClass('is-active');
      updatePeriodSummary();
    }

    // Ringkasan periode di judul panel 2, mis. "10 Des 26 – 10 Des 26".
    function updatePeriodSummary() {
      var range = periodRange();
      var label = '';
      if (range.from && range.to) {
        label = range.from === range.to
          ? formatDate(range.from)
          : formatDate(range.from) + ' – ' + formatDate(range.to);
      }
      $('#hub-sec-2-current').text(label);
    }
    showMode(mode);
    $(document).on('click', '#hub-modes .rpt-mode', function () { showMode($(this).data('mode')); });

    function pad(n) { return ('0' + n).slice(-2); }
    function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function setMonth(d) {
      $('#hub-month').val(pad(d.getMonth() + 1));
      $('#hub-month-year').val(d.getFullYear());
    }

    // ---- Flatpickr untuk pemilihan tanggal manual & sinkronisasi rentang ----
    var fpDay = null, fpFrom = null, fpTo = null;
    function setDateValue(id, isoVal) {
      var fp = id === '#hub-day' ? fpDay : (id === '#hub-from' ? fpFrom : fpTo);
      if (fp) {
        fp.setDate(isoVal, false);
      } else {
        $(id).val(isoVal);
      }
    }

    function clearDateBounds() {
      if (fpFrom) { fpFrom.set('maxDate', null); }
      if (fpTo) { fpTo.set('minDate', null); }
    }

    function resetPeriodInputs() {
      var now = new Date();
      var firstOfMonth = new Date(now.getFullYear(), now.getMonth(), 1);
      $('.hub-preset-btn').removeClass('is-active');
      setMonth(now);
      $('#hub-year').val(now.getFullYear());
      clearDateBounds();
      setDateValue('#hub-day', iso(now));
      setDateValue('#hub-from', iso(firstOfMonth));
      setDateValue('#hub-to', iso(now));
      if (fpTo) { fpTo.set('minDate', iso(firstOfMonth)); }
      if (fpFrom) { fpFrom.set('maxDate', iso(now)); }
    }

    function onManualDateChange() {
      $('.hub-preset-btn').removeClass('is-active');
      updatePeriodSummary();
      if (defById('name')) { fetchPiutangNames(); }
    }

    function initDatePickers() {
      if (typeof flatpickr !== 'function') { return; }
      var baseCfg = {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd M Y',
        disableMobile: true,
        allowInput: false
      };
      fpDay = flatpickr('#hub-day', $.extend({}, baseCfg, {
        defaultDate: $('#hub-day').val(),
        onChange: function () { onManualDateChange(); }
      }));
      fpFrom = flatpickr('#hub-from', $.extend({}, baseCfg, {
        defaultDate: $('#hub-from').val(),
        maxDate: $('#hub-to').val() || null,
        onChange: function (selectedDates, dateStr) {
          if (fpTo && dateStr) {
            fpTo.set('minDate', dateStr);
            var toVal = $('#hub-to').val();
            if (toVal && toVal < dateStr) {
              fpTo.setDate(dateStr, false);
            }
          }
          onManualDateChange();
        }
      }));
      fpTo = flatpickr('#hub-to', $.extend({}, baseCfg, {
        defaultDate: $('#hub-to').val(),
        minDate: $('#hub-from').val() || null,
        onChange: function (selectedDates, dateStr) {
          if (fpFrom && dateStr) {
            fpFrom.set('maxDate', dateStr);
            var fromVal = $('#hub-from').val();
            if (fromVal && fromVal > dateStr) {
              fpFrom.setDate(dateStr, false);
            }
          }
          onManualDateChange();
        }
      }));
    }
    initDatePickers();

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

    // ---- Pintasan periode (tombol mengikuti mode yang tersedia) ----
    $(document).on('click', '.hub-preset-btn', function () {
      var q = $(this).data('preset'), now = new Date();
      $('.hub-preset-btn').removeClass('is-active');
      $(this).addClass('is-active');
      clearDateBounds();
      if (q === 'tdy') { showMode('day'); setDateValue('#hub-day', iso(now)); }
      else if (q === 'wtd') {
        showMode('range');
        setDateValue('#hub-from', iso(new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6)));
        setDateValue('#hub-to', iso(now));
      }
      else if (q === 'mtd') { showMode('month'); setMonth(now); }
      else if (q === 'ytd') { showMode('year'); $('#hub-year').val(now.getFullYear()); }
      else if (q === '3m') {
        showMode('range');
        setDateValue('#hub-from', iso(new Date(now.getFullYear(), now.getMonth() - 2, 1)));
        setDateValue('#hub-to', iso(now));
      }
      else if (q.charAt(0) === 'q') {
        var qi = parseInt(q.charAt(1), 10) - 1;
        showMode('range');
        setDateValue('#hub-from', iso(new Date(now.getFullYear(), qi * 3, 1)));
        setDateValue('#hub-to', iso(new Date(now.getFullYear(), qi * 3 + 3, 0)));
      }
      updatePeriodSummary();
      if (defById('name')) { fetchPiutangNames(); }
    });

    // ---- Filter tambahan per laporan/jenis (dirender di hub) ----
    var filterOptionsUrl = '{{ route('superuser.finance.invoicing.filterOptions') }}';
    var packagingUrl = '{{ route('superuser.report.customer_order_variant.getPackaging') }}';
    var productsHistoryUrl = '{{ route('superuser.report.customer_order_variant.getProductsByBrand') }}';
    var productsPerformanceUrl = '{{ route('superuser.report.product_performance.getProductsByBrand') }}';
    var productsSummaryUrl = '{{ route('superuser.report.summary_customer_product.getProductsByBrand') }}';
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
            return { value: String(r.pack_name), text: r.pack_name };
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
        } else if (def.source === 'products_summary') {
          params['brand'] = vals;
        } else {
          params[parent.param] = vals;
        }
      });

      if (!hasParent) {
        fillSelect($el, def, []);
        $field.removeClass('is-loading');
        return;
      }

      var url = productsHistoryUrl;
      if (def.source === 'products_product_performance') { url = productsPerformanceUrl; }
      if (def.source === 'products_summary') { url = productsSummaryUrl; }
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
        customer: customers.length ? customers.join(',') : 'all',
        fromHub: 1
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

    function updateFilterCount() {
      var count = 0;
      currentFilterDefs.forEach(function (def) {
        if (selectedValues(def).length) { count++; }
      });
      var $badge = $('#hub-filter-count');
      if (count > 0) {
        $badge.text(count + ' filter aktif').show();
      } else {
        $badge.hide().text('');
      }
    }

    function onFilterChange(def) {
      if (suppressFilterChange) { return; }
      updateFilterCount();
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
      if (!defs.length) {
        $wrap.hide();
        updateFilterCount();
        return;
      }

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
          if (def.key !== 'role') {
            $select.append(new Option(def.placeholder || 'Semua', ''));
          }
          (def.options || []).forEach(function (o) { $select.append(new Option(o.text, o.value)); });
          $select.val(def.default !== undefined ? def.default : (def.key === 'role' ? 'sm' : ''));
        } else if (def.source === 'customers' || def.source === 'brands' ||
                   def.source === 'vendors' || def.source === 'vendor_names' ||
                   def.source === 'sales_names' || def.source === 'users') {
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
      updateFilterCount();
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

    // Render awal: select2 untuk Kategori & Laporan, lalu isi panel 2 hanya
    // bila URL memang membawa laporan yang valid.
    initSelect2();
    (function initSelection() {
      var groupKey = $('#hub-group-select').val();
      var report = reportOf(groupKey, $('#hub-report').val());
      if (!report) {
        setEmptyState(true, groupKey);
        return;
      }
      setEmptyState(false, groupKey);
      var sub = subOf(report, $('#hub-sub').val()) || report.subs[0] || null;
      renderSubOptions(report, sub ? sub.key : null);
      syncSubOptions(sub ? sub.key : null);
      setSubmitMode(sub);
      renderFilters($('#hub-report').val(), sub ? sub.key : null);
      openSection2(false);
    })();

    $('#hub-month, #hub-month-year, #hub-year, #hub-day, #hub-from, #hub-to').on('change', function () {
      onManualDateChange();
    });

    updatePeriodSummary();

    // ---- Hasil laporan dalam popup (adaptif terhadap konten) ----
    var $modal = $('#hub-result-modal');
    var $modalBody = $('#hub-result-body');
    var $frame = $('#hub-result-frame');
    var $loading = $('#hub-result-loading');
    var $submit = $('#hub-submit');
    var lastPdfRequest = null;
    var pdfFormLoading = false;
    var fitObserver = null;

    function fitModalToContent() {
      if (!$modal.hasClass('is-table-mode')) { return; }
      try {
        var doc = $frame[0].contentDocument || ($frame[0].contentWindow && $frame[0].contentWindow.document);
        if (!doc || !doc.body) { return; }
        var pageEl = doc.querySelector('.rpt-page') || doc.body;
        var contentH = Math.max(pageEl.scrollHeight || 0, doc.body.scrollHeight || 0);
        var maxH = Math.max(320, window.innerHeight - 170);
        if (contentH > 0) {
          var targetH = Math.min(Math.max(contentH + 16, 280), maxH);
          $modalBody.css('height', targetH + 'px');
        }
      } catch (err) {}
    }

    function detachFitObserver() {
      if (fitObserver) {
        fitObserver.disconnect();
        fitObserver = null;
      }
    }

    $frame.on('load', function () {
      if (pdfFormLoading) {
        pdfFormLoading = false;
        $loading.addClass('is-hidden');
        $submit.removeClass('is-loading');
        return;
      }
      if (!$frame.attr('src') || $frame.attr('src') === 'about:blank') { return; }
      $loading.addClass('is-hidden');
      $submit.removeClass('is-loading');
      fitModalToContent();
      setTimeout(fitModalToContent, 350);
      setTimeout(fitModalToContent, 900);
      try {
        var doc = $frame[0].contentDocument || ($frame[0].contentWindow && $frame[0].contentWindow.document);
        if (doc && doc.body && window.ResizeObserver) {
          detachFitObserver();
          fitObserver = new ResizeObserver(function () { fitModalToContent(); });
          fitObserver.observe(doc.body);
        }
      } catch (err) {}
    });

    $modal.on('hidden.bs.modal', function () {
      detachFitObserver();
      lastPdfRequest = null;
      pdfFormLoading = false;
      $frame.attr('src', 'about:blank');
      $modal.removeClass('is-table-mode is-pdf-mode');
      $modalBody.css('height', '');
      $loading.removeClass('is-hidden');
      $submit.removeClass('is-loading');
      $('#hub-result-download').hide();
      $('#hub-result-open').show();
    });

    // Tema memuat beberapa versi Bootstrap sekaligus, sehingga atribut
    // data-dismiss tidak selalu ditangani. Tutup lewat API yang tersedia.
    function hideResult() {
      var el = document.getElementById('hub-result-modal');
      if (!el) { return; }
      try { if ($.fn.modal) { $(el).modal('hide'); } } catch (err) {}
      try {
        if (window.bootstrap && bootstrap.Modal) {
          var inst = bootstrap.Modal.getInstance(el) || bootstrap.Modal.getOrCreateInstance(el);
          inst.hide();
        }
      } catch (err) {}
      // Bersihkan sisa state modal tanpa menunggu animasi.
      var onHidden = function () {
        el.removeEventListener('hidden.bs.modal', onHidden);
        el.removeEventListener('hidden', onHidden);
        $(el).removeClass('show in').hide();
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open');
      };
      el.addEventListener('hidden.bs.modal', onHidden);
      el.addEventListener('hidden', onHidden);
      if (!el.classList.contains('show') && !el.classList.contains('in')) {
        onHidden();
      }
    }

    $modal.on('click', '.hub-result-close', function (e) {
      e.preventDefault();
      hideResult();
    });

    $('#hub-result-open').on('click', function () {
      if (lastPdfRequest) {
        submitPostForm(lastPdfRequest.url, lastPdfRequest.params, '_blank');
        return;
      }
      var src = $frame.attr('src');
      if (src && src !== 'about:blank') {
        window.open(src, '_blank');
      }
    });

    $('#hub-result-download').on('click', function () {
      if (!lastPdfRequest) { return; }
      var params = $.extend({}, lastPdfRequest.params, { download: 1 });
      submitPostForm(lastPdfRequest.url, params, '_blank');
    });

    function submitPostForm(url, params, target) {
      var $formPdf = $('<form>', {
        method: 'POST',
        action: url,
        target: target || 'hub-result-frame',
        style: 'display:none'
      });
      $formPdf.append($('<input>', { type: 'hidden', name: '_token', value: "{{ csrf_token() }}" }));
      Object.keys(params).forEach(function (key) {
        $formPdf.append($('<input>', { type: 'hidden', name: key, value: params[key] }));
      });
      $('body').append($formPdf);
      $formPdf.trigger('submit');
      setTimeout(function () { $formPdf.remove(); }, 1500);
    }

    function resultTitle() {
      var title = $('#hub-report-select option:selected').text();
      var report = reportOf($('#hub-group-select').val(), $('#hub-report').val());
      var sub = report ? (subOf(report, $('#hub-sub').val()) || report.subs[0] || null) : null;
      // Judul sub hanya ditambahkan bila laporannya memang punya beberapa jenis.
      if (sub && report.subs.length > 1 && sub.title) {
        title += ' — ' + sub.title;
      }
      return title ? 'Hasil ' + title : 'Hasil Laporan';
    }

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

    function openResultModal() {
      var el = document.getElementById('hub-result-modal');
      try {
        if ($.fn.modal) { $(el).modal('show'); }
        else if (window.bootstrap && bootstrap.Modal) { bootstrap.Modal.getOrCreateInstance(el).show(); }
      } catch (err) {
        if (window.bootstrap && bootstrap.Modal) { bootstrap.Modal.getOrCreateInstance(el).show(); }
      }
    }

    function showResult(url, range) {
      detachFitObserver();
      lastPdfRequest = null;
      $modal.removeClass('is-pdf-mode').addClass('is-table-mode');
      $modalBody.css('height', '460px');
      $('#hub-result-badge').text('Tabel');
      $('#hub-result-hint-text').text('Preview tabel — gunakan tombol Export di tabel atau Buka di tab baru');
      $('#hub-result-download').hide();
      $('#hub-result-open').show();
      $('#hub-result-title').text(resultTitle());
      $('#hub-result-meta').text(resultMeta(range));
      $loading.removeClass('is-hidden');
      $submit.addClass('is-loading');
      openResultModal();
      $frame.attr('src', url);
    }

    function showPdfResult(url, params, range) {
      detachFitObserver();
      lastPdfRequest = { url: url, params: $.extend({}, params) };
      $modal.removeClass('is-table-mode').addClass('is-pdf-mode');
      $modalBody.css('height', '');
      $('#hub-result-badge').text('PDF');
      $('#hub-result-hint-text').text('Preview PDF — klik Download PDF untuk mengunduh atau Buka di tab baru');
      $('#hub-result-download').show();
      $('#hub-result-open').show();
      $('#hub-result-title').text(resultTitle());
      $('#hub-result-meta').text(resultMeta(range));
      $loading.removeClass('is-hidden');
      $submit.addClass('is-loading');
      openResultModal();
      $frame.attr('src', 'about:blank');
      pdfFormLoading = true;
      submitPostForm(url, params, 'hub-result-frame');
      // Jaga-jaga bila browser tidak memicu load event untuk PDF di iframe.
      setTimeout(function () {
        if (pdfFormLoading) {
          pdfFormLoading = false;
          $loading.addClass('is-hidden');
          $submit.removeClass('is-loading');
        }
      }, 4000);
    }

    $form.on('submit', function (e) {
      e.preventDefault();
      var target = $('#hub-target').val();
      if (!target) { return; }

      var range = periodRange();
      if (!range.from || !range.to) { return; }
      if (range.from > range.to) {
        $('#hub-note').addClass('is-error').text('Tanggal mulai tidak boleh lebih besar dari tanggal akhir.');
        return;
      }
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

      // Laporan PDF ditampilkan langsung di popup modal (dengan opsi download
      // dan buka di tab baru); non-tabel tanpa pdf_url dibuka di tab baru.
      if (subIsPdf(sub)) {
        var pdfParams = $.extend({ start: range.from, end: range.to }, filterParams);
        if (reportKey === 'forecast' && pdfParams.vendor_name && !pdfParams.vendor) {
          pdfParams.vendor = pdfParams.vendor_name;
        }
        if (reportKey === 'register' || reportKey === 'uv') {
          if (!pdfParams.type) { pdfParams.type = '1'; }
          if (!pdfParams.nominal) { pdfParams.nominal = '1'; }
        }
        if (reportKey === 'employee' && sub && sub.key === 'omset') {
          pdfParams.type = pdfParams['radios-inline'] || pdfParams.type || '1';
          pdfParams.nominal = pdfParams['radios-inline-nominal'] || pdfParams.nominal || '1';
        }
        showPdfResult(sub.pdf_url, pdfParams, range);
        return;
      }

      if (!subIsTable(sub)) {
        window.open(target + '?' + $.param(params), '_blank');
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
