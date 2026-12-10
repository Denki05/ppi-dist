@push('styles')
<style>
  :root {
    --rpt-bg: #f4f6fb;
    --rpt-surface: #ffffff;
    --rpt-line: #e6eaf2;
    --rpt-line-soft: #f0f3f8;
    --rpt-text: #1e293b;
    --rpt-muted: #64748b;
    --rpt-faint: #94a3b8;
    --rpt-brand: #2563eb;
    --rpt-brand-soft: #eff4ff;
    --rpt-radius: 14px;
    --rpt-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 8px 24px -12px rgba(15, 23, 42, .12);
  }

  .rpt-page {
    max-width: 1200px;
    margin: 0 auto;
    padding: 4px 0 32px;
    color: var(--rpt-text);
    font-family: 'Muli', 'Poppins', -apple-system, 'Segoe UI', sans-serif;
    font-size: 14px;
    line-height: 1.5;
  }
  .rpt-page *, .rpt-page *::before, .rpt-page *::after { box-sizing: border-box; }

  /* ---------- Header ---------- */
  .rpt-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
  .rpt-crumb { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--rpt-faint); margin-bottom: 6px; }
  .rpt-crumb a { color: var(--rpt-muted); text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
  .rpt-crumb a:hover { color: var(--rpt-brand); }
  .rpt-crumb i.fa-angle-right { font-size: 10px; }
  .rpt-title { font-size: 22px; font-weight: 700; letter-spacing: -.01em; margin: 0; color: var(--rpt-text); }
  .rpt-sub { font-size: 13px; color: var(--rpt-muted); margin: 4px 0 0; max-width: 640px; }
  .rpt-head-actions { display: flex; gap: 8px; flex-wrap: wrap; }

  /* ---------- Buttons ---------- */
  .rpt-page .btn { border-radius: 10px; font-weight: 600; font-size: 13px; padding: 8px 14px; display: inline-flex; align-items: center; gap: 8px; line-height: 1.2; transition: all .15s ease; box-shadow: none; }
  .rpt-page .btn i { font-size: 13px; }
  .rpt-page .btn-primary { background: var(--rpt-brand); border-color: var(--rpt-brand); color: #fff; }
  .rpt-page .btn-primary:hover { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
  .rpt-page .btn-soft { background: var(--rpt-brand-soft); border: 1px solid #dbe6ff; color: var(--rpt-brand); }
  .rpt-page .btn-soft:hover { background: #e3ecff; color: #1d4ed8; }
  .rpt-page .btn-ghost { background: #fff; border: 1px solid var(--rpt-line); color: var(--rpt-muted); }
  .rpt-page .btn-ghost:hover { border-color: #cbd5e1; color: var(--rpt-text); background: #f8fafc; }
  .rpt-page .btn-danger-soft { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; }
  .rpt-page .btn-danger-soft:hover { background: #fee2e2; color: #b91c1c; }
  .rpt-page .btn-sm { padding: 6px 10px; font-size: 12px; border-radius: 8px; }
  .rpt-page .btn:disabled, .rpt-page .btn.disabled { opacity: .55; pointer-events: none; }

  /* ---------- Cards ---------- */
  .rpt-card { background: var(--rpt-surface); border: 1px solid var(--rpt-line); border-radius: var(--rpt-radius); box-shadow: var(--rpt-shadow); margin-bottom: 18px; overflow: hidden; }
  .rpt-card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 16px 20px; border-bottom: 1px solid var(--rpt-line-soft); }
  .rpt-card-title { font-size: 14px; font-weight: 700; margin: 0; display: flex; align-items: center; gap: 8px; color: var(--rpt-text); }
  .rpt-card-title i { color: var(--rpt-brand); }
  .rpt-card-body { padding: 20px; }

  /* ---------- Filter ---------- */
  .rpt-filter-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 14px 16px; align-items: end; }
  .rpt-field { grid-column: span 3; min-width: 0; }
  .rpt-field-2 { grid-column: span 2; }
  .rpt-field-3 { grid-column: span 3; }
  .rpt-field-4 { grid-column: span 4; }
  .rpt-field-6 { grid-column: span 6; }
  .rpt-field-full { grid-column: 1 / -1; }
  .rpt-field > label, .rpt-field-label { display: block; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--rpt-muted); margin-bottom: 6px; }
  .rpt-page .form-control { height: 40px; border: 1px solid var(--rpt-line); border-radius: 10px; font-size: 13.5px; color: var(--rpt-text); background: #fff; padding: 8px 12px; box-shadow: none; }
  .rpt-page .form-control:focus { border-color: var(--rpt-brand); box-shadow: 0 0 0 3px rgba(37, 99, 235, .12); }
  .rpt-page .form-control::placeholder { color: var(--rpt-faint); }
  .rpt-page .select2-container { width: 100% !important; }
  .rpt-page .select2-container--default .select2-selection--multiple { min-height: 40px; border: 1px solid var(--rpt-line); border-radius: 10px; padding: 2px 4px; }
  .rpt-page .select2-container--default.select2-container--focus .select2-selection--multiple { border-color: var(--rpt-brand); box-shadow: 0 0 0 3px rgba(37, 99, 235, .12); }
  .rpt-page .select2-container--default .select2-selection--multiple .select2-selection__choice { background: var(--rpt-brand-soft); border: 1px solid #dbe6ff; color: #1d4ed8; border-radius: 6px; font-size: 12px; padding: 2px 8px; margin: 3px 4px 0 0; }
  .rpt-page .select2-container--default .select2-selection--multiple .select2-selection__choice__remove { color: #1d4ed8; margin-right: 4px; }
  .rpt-page .select2-container--default .select2-selection--single { height: 40px; border: 1px solid var(--rpt-line); border-radius: 10px; padding: 0; }
  .rpt-page .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 38px; padding-left: 12px; padding-right: 30px; font-size: 13.5px; }
  .rpt-page .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px; right: 8px; }
  .rpt-page .select2-dropdown { border: 1px solid var(--rpt-line); border-radius: 10px; box-shadow: 0 12px 32px -12px rgba(15, 23, 42, .25); font-size: 13.5px; }
  .rpt-page .select2-container--default .select2-results__option--highlighted[aria-selected] { background: var(--rpt-brand); }

  .rpt-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; padding-top: 16px; margin-top: 16px; border-top: 1px dashed var(--rpt-line); }
  .rpt-actions .rpt-actions-right { margin-left: auto; display: flex; gap: 8px; flex-wrap: wrap; }

  .rpt-presets { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-top: 14px; }
  .rpt-presets small { font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--rpt-faint); margin-right: 4px; }
  .rpt-chip { border: 1px solid var(--rpt-line); background: #fff; color: var(--rpt-muted); border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all .15s ease; }
  .rpt-chip:hover { border-color: #bfd3ff; color: var(--rpt-brand); background: var(--rpt-brand-soft); }
  .rpt-chip.is-active { background: var(--rpt-brand); border-color: var(--rpt-brand); color: #fff; }

  .rpt-seg { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; gap: 2px; }
  .rpt-seg label { margin: 0; cursor: pointer; }
  .rpt-seg input { position: absolute; opacity: 0; pointer-events: none; }
  .rpt-seg span { display: inline-block; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; color: var(--rpt-muted); transition: all .15s ease; }
  .rpt-seg input:checked + span { background: #fff; color: var(--rpt-brand); box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
  .rpt-switch { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: var(--rpt-text); font-weight: 500; cursor: pointer; margin: 0; }
  .rpt-switch input { width: 16px; height: 16px; margin: 0; accent-color: var(--rpt-brand); }

  /* ---------- Table ---------- */
  .rpt-table-wrap { padding: 0 20px 16px; }
  .rpt-table-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 14px 20px; border-bottom: 1px solid var(--rpt-line-soft); }
  .rpt-table-head .dataTables_length { font-size: 12.5px; color: var(--rpt-muted); margin: 0; }
  .rpt-table-head .dataTables_length label { margin: 0; font-weight: 500; }
  .rpt-table-head .dataTables_length select { display: inline-block; width: auto; height: 32px; padding: 2px 26px 2px 8px; margin: 0 4px; border: 1px solid var(--rpt-line); border-radius: 8px; font-size: 12.5px; color: var(--rpt-text); }
  .rpt-table-head .dataTables_filter { margin: 0; }
  .rpt-table-head .dataTables_filter label { margin: 0; font-size: 0; }
  .rpt-table-head .dataTables_filter input { height: 34px; width: 220px; margin: 0; padding: 2px 12px; border: 1px solid var(--rpt-line); border-radius: 8px; font-size: 13px; }
  .rpt-table-head .dataTables_filter input:focus { outline: none; border-color: var(--rpt-brand); box-shadow: 0 0 0 3px rgba(37, 99, 235, .12); }
  .rpt-table-head .dt-buttons { display: flex; gap: 6px; }
  .rpt-table-head .dt-buttons .btn { padding: 6px 10px; }

  .rpt-page table.dataTable { width: 100% !important; border-collapse: separate; border-spacing: 0; margin: 0 !important; }
  .rpt-page table.dataTable thead th { border: 0; border-bottom: 1px solid var(--rpt-line); background: #f8fafc; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--rpt-muted); padding: 11px 12px; white-space: nowrap; }
  .rpt-page table.dataTable tbody td { border: 0; border-bottom: 1px solid var(--rpt-line-soft); padding: 11px 12px; font-size: 13px; color: var(--rpt-text); vertical-align: middle; }
  .rpt-page table.dataTable tbody tr:hover td { background: #f8fbff; }
  .rpt-page table.dataTable tbody tr:last-child td { border-bottom: 0; }
  .rpt-page table.dataTable tfoot th, .rpt-page table.dataTable tfoot td { border: 0; border-top: 2px solid var(--rpt-line); background: #f8fafc; font-size: 12.5px; font-weight: 700; color: #334155; padding: 11px 12px; }
  .rpt-page table.dataTable tbody tr.group-row-level-0 td { background: #eef2f7 !important; font-weight: 700; color: #1e293b; }
  .rpt-page table.dataTable tbody tr.group-row-level-1 td { background: #f5f7fa !important; font-weight: 600; color: #334155; }
  .rpt-page table.dataTable tbody tr.group-row-level-2 td { background: #fafbfc !important; font-weight: 600; color: #475569; }
  .rpt-page .dataTables_wrapper .dataTables_info { font-size: 12.5px; color: var(--rpt-muted); padding: 14px 20px 0; }
  .rpt-page .dataTables_wrapper .dataTables_paginate { padding: 10px 20px 0; }
  .rpt-page .dataTables_wrapper .dataTables_paginate .paginate_button { border-radius: 8px !important; border: 1px solid transparent !important; font-size: 12.5px; font-weight: 600; padding: 4px 10px !important; margin: 0 2px; color: var(--rpt-muted) !important; }
  .rpt-page .dataTables_wrapper .dataTables_paginate .paginate_button:hover { background: var(--rpt-brand-soft) !important; border-color: #dbe6ff !important; color: var(--rpt-brand) !important; }
  .rpt-page .dataTables_wrapper .dataTables_paginate .paginate_button.current, .rpt-page .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover { background: var(--rpt-brand) !important; border-color: var(--rpt-brand) !important; color: #fff !important; }
  .rpt-page .dataTables_wrapper .dataTables_paginate .paginate_button.disabled, .rpt-page .dataTables_wrapper .dataTables_paginate .paginate_button.disabled:hover { color: #cbd5e1 !important; background: transparent !important; }
  .rpt-page div.dataTables_wrapper div.dataTables_processing { position: absolute; top: 45%; left: 50%; transform: translate(-50%, -50%); width: auto; margin: 0; padding: 14px 22px; background: rgba(255,255,255,.96); border: 1px solid var(--rpt-line); border-radius: 12px; box-shadow: 0 12px 32px -12px rgba(15,23,42,.25); font-size: 12.5px; font-weight: 600; color: var(--rpt-muted); z-index: 10; }
  .rpt-page .dataTables_scrollBody { border: 0 !important; }

  /* ---------- Hub ---------- */
  .rpt-hub-hero { background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 55%, #3b82f6 100%); border-radius: 18px; padding: 26px 28px; color: #fff; margin-bottom: 24px; box-shadow: 0 18px 40px -24px rgba(37, 99, 235, .8); position: relative; overflow: hidden; }
  .rpt-hub-hero::after { content: ''; position: absolute; right: -60px; top: -60px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); }
  .rpt-hub-hero::before { content: ''; position: absolute; right: 60px; bottom: -80px; width: 160px; height: 160px; border-radius: 50%; background: rgba(255,255,255,.06); }
  .rpt-hub-hero h1 { font-size: 24px; font-weight: 700; margin: 0 0 6px; color: #fff; letter-spacing: -.01em; }
  .rpt-hub-hero p { margin: 0 0 18px; font-size: 13.5px; color: rgba(255,255,255,.82); }
  .rpt-hub-search { position: relative; max-width: 460px; }
  .rpt-hub-search i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--rpt-faint); font-size: 13px; }
  .rpt-hub-search input { width: 100%; height: 44px; border: 0; border-radius: 12px; padding: 0 14px 0 38px; font-size: 14px; color: var(--rpt-text); box-shadow: 0 8px 24px -12px rgba(15,23,42,.4); }
  .rpt-hub-search input:focus { outline: none; box-shadow: 0 0 0 3px rgba(255,255,255,.35), 0 8px 24px -12px rgba(15,23,42,.4); }
  .rpt-hub-stats { display: flex; gap: 22px; flex-wrap: wrap; margin-top: 18px; position: relative; z-index: 1; }
  .rpt-hub-stat strong { display: block; font-size: 20px; font-weight: 700; line-height: 1.1; }
  .rpt-hub-stat span { font-size: 11.5px; text-transform: uppercase; letter-spacing: .06em; color: rgba(255,255,255,.7); }

  .rpt-group { margin-bottom: 8px; }
  .rpt-group-title { display: flex; align-items: center; gap: 10px; font-size: 13px; font-weight: 700; color: var(--rpt-text); margin: 22px 0 12px; }
  .rpt-group-title .rpt-group-icon { width: 30px; height: 30px; border-radius: 9px; display: inline-flex; align-items: center; justify-content: center; font-size: 13px; }
  .rpt-group-title .rpt-group-count { margin-left: auto; font-size: 11.5px; font-weight: 600; color: var(--rpt-faint); background: #eef2f7; border-radius: 999px; padding: 2px 10px; }
  .rpt-tile { display: flex; flex-direction: column; height: 100%; background: #fff; border: 1px solid var(--rpt-line); border-radius: 14px; padding: 16px 18px; color: inherit; text-decoration: none; transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease; position: relative; }
  .rpt-tile:hover { border-color: #bfd3ff; box-shadow: 0 16px 32px -20px rgba(37, 99, 235, .55); transform: translateY(-2px); color: inherit; text-decoration: none; }
  .rpt-tile-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
  .rpt-tile-icon { width: 36px; height: 36px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: 15px; }
  .rpt-tile-arrow { color: #cbd5e1; font-size: 12px; transition: all .18s ease; }
  .rpt-tile:hover .rpt-tile-arrow { color: var(--rpt-brand); transform: translateX(2px); }
  .rpt-tile h3 { font-size: 14.5px; font-weight: 700; margin: 0 0 4px; color: var(--rpt-text); }
  .rpt-tile p { font-size: 12.5px; color: var(--rpt-muted); margin: 0 0 12px; line-height: 1.45; flex: 1; }
  .rpt-tile-tags { display: flex; gap: 4px; flex-wrap: wrap; }
  .rpt-tag { font-size: 10.5px; font-weight: 700; letter-spacing: .03em; text-transform: uppercase; padding: 3px 8px; border-radius: 6px; background: #f1f5f9; color: #64748b; }
  .rpt-tag-tabel { background: #eff6ff; color: #2563eb; }
  .rpt-tag-excel { background: #ecfdf5; color: #059669; }
  .rpt-tag-pdf { background: #fef2f2; color: #dc2626; }
  .rpt-empty { text-align: center; padding: 48px 20px; color: var(--rpt-muted); }
  .rpt-empty i { font-size: 28px; color: #cbd5e1; display: block; margin-bottom: 10px; }

  /* ---------- Period bar ---------- */
  .rpt-period-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
  .rpt-period-modes { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; gap: 2px; }
  .rpt-mode { border: 0; background: transparent; color: var(--rpt-muted); font-size: 12.5px; font-weight: 700; padding: 7px 14px; border-radius: 8px; cursor: pointer; transition: all .15s ease; }
  .rpt-mode.is-active { background: #fff; color: var(--rpt-brand); box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
  .rpt-period-input { display: none; align-items: center; gap: 8px; }
  .rpt-period-input.is-active { display: inline-flex; }
  .rpt-period-range.is-active { display: flex; }
  .rpt-period-input .form-control { height: 40px; min-width: 150px; }
  .rpt-period-sep { font-size: 12px; color: var(--rpt-faint); font-weight: 600; }
  .rpt-quick { display: flex; gap: 6px; flex-wrap: wrap; margin-left: auto; }
  .rpt-quick-btn { border: 1px solid var(--rpt-line); background: #fff; color: var(--rpt-muted); border-radius: 8px; font-size: 11.5px; font-weight: 700; padding: 6px 10px; cursor: pointer; transition: all .15s ease; }
  .rpt-quick-btn:hover { border-color: #bfd3ff; color: var(--rpt-brand); background: var(--rpt-brand-soft); }
  .rpt-quick-btn.is-active { background: #f59e0b; border-color: #f59e0b; color: #fff; }

  /* ---------- Responsive ---------- */
  @media (max-width: 1199px) { .rpt-page { padding-left: 8px; padding-right: 8px; } }
  @media (max-width: 991px) {
    .rpt-field { grid-column: span 6; }
    .rpt-field-2, .rpt-field-4 { grid-column: span 6; }
    .rpt-title { font-size: 20px; }
  }
  @media (max-width: 767px) {
    .rpt-field, .rpt-field-2, .rpt-field-3, .rpt-field-4, .rpt-field-6 { grid-column: 1 / -1; }
    .rpt-card-body, .rpt-card-head { padding: 14px 16px; }
    .rpt-table-wrap { padding: 0 12px 12px; }
    .rpt-table-head .dataTables_filter input { width: 100%; }
    .rpt-table-head .dataTables_filter { width: 100%; }
    .rpt-actions .rpt-actions-right { margin-left: 0; width: 100%; }
    .rpt-actions .btn { flex: 1 1 auto; justify-content: center; }
    .rpt-hub-hero { padding: 20px; }
    .rpt-hub-hero h1 { font-size: 20px; }
    .rpt-page .dataTables_wrapper .dataTables_paginate { text-align: center; }
  }
</style>
@endpush

@if(request()->boolean('embed'))
@push('styles')
<style>
  /* Mode embed dari hub: header & kontrol filter laporan disembunyikan
     karena semua filter (termasuk periode) diatur dari hub. Tombol Export
     tetap tampil di baris aksi. */
  .rpt-page .rpt-head { display: none !important; }
  .rpt-page .rpt-filter .rpt-card-head { display: none !important; }
  .rpt-page .rpt-filter .rpt-period-bar { display: none !important; }
  .rpt-page .rpt-filter .rpt-filter-grid { display: none !important; }
  .rpt-page .rpt-filter .rpt-auto-note { display: none !important; }
  .rpt-page .rpt-filter #btn-filter,
  .rpt-page .rpt-filter #btn-reset { display: none !important; }
  .rpt-page .rpt-filter .rpt-actions { border-top: 0; padding-top: 0; }
  .rpt-page .rpt-card:first-of-type { margin-top: 0; }
  /* Modal export di dalam iframe: jangkar dari atas agar tidak terlipat
     di tepi bawah ketika iframe lebih pendek dari viewport luar. */
  .rpt-modal .modal-dialog { display: block; min-height: 0; margin: 3rem auto 1rem !important; }
  .rpt-modal .modal-dialog::before { display: none; }
</style>
@endpush
@endif
