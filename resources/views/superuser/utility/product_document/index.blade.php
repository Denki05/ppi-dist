@extends('superuser.app')

@section('content')
<!-- <nav class="breadcrumb bg-white push">
  <span class="breadcrumb-item">Utilitas</span>
  <span class="breadcrumb-item active">Dokumen PL / PD</span>
</nav> -->

<div id="pd-app" class="pd-page"
     data-url-base="{{ rtrim(route('superuser.utility.product_document.index'), '/') }}"
     data-url-status="{{ route('superuser.utility.product_document.status') }}"
     data-csrf="{{ csrf_token() }}">
    <div class="pd-dialog">
        <div class="pd-modal">

            <div class="pd-header">
                <div class="pd-head-left">
                    <span class="pd-head-icon"><i class="fa fa-file-text-o"></i></span>
                    <div>
                        <h2 class="pd-title" id="pd-title">Dokumen PL / PD</h2>
                        <div class="pd-subtitle">Pilih brand, lalu unggah atau ganti file. File lama tetap tersimpan sebagai versi sebelumnya.</div>
                    </div>
                </div>
            </div>

            <div class="pd-body">

                <div id="pd-alert" role="alert" aria-live="polite"></div>

                <div id="pd-tabs"></div>

                <div id="pd-tab-content"></div>

            </div>

            <div class="pd-footer">
                <span class="pd-footer-hint"><i class="fa fa-lock"></i> Folder tujuan ditentukan otomatis &middot; setiap unggah/ganti tercatat di audit log</span>
            </div>

        </div>
    </div>
</div>

<style>
#pd-app {
    --pd-navy: #0f172a; --pd-accent: #2563eb; --pd-accent-hover: #1d4ed8; --pd-accent-soft: #eff6ff;
    --pd-green: #15803d; --pd-green-soft: #ecfdf3; --pd-purple: #7c3aed; --pd-purple-soft: #f5f3ff;
    --pd-red: #dc2626; --pd-red-soft: #fef2f2; --pd-amber: #b45309; --pd-amber-soft: #fffbeb;
    --pd-line: #e7ecf3; --pd-muted: #64748b; --pd-text: #0f172a; --pd-bg: #f6f8fb;
}
/* Halaman penuh (bukan modal) */
#pd-app .pd-dialog {
    max-width: 1000px; width: calc(100% - 24px);
    margin: 0 auto;
}
#pd-app .pd-modal {
    border: 0; border-radius: 18px; overflow: hidden; background: #fff;
    box-shadow: 0 10px 30px rgba(15, 23, 42, .08); font-family: inherit; color: var(--pd-text);
}

/* Header */
#pd-app .pd-header {
    background: #fff; border: 0; border-bottom: 1px solid var(--pd-line);
    padding: 18px 24px; display: flex; align-items: center; justify-content: space-between;
}
#pd-app .pd-head-left { display: flex; align-items: center; gap: 13px; }
#pd-app .pd-head-icon {
    width: 42px; height: 42px; border-radius: 12px; display: inline-flex; align-items: center;
    justify-content: center; font-size: 17px; color: #fff;
    background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%);
    box-shadow: 0 6px 14px rgba(37, 99, 235, .28);
}
#pd-app .pd-title { color: var(--pd-navy); font-size: 18px; font-weight: 700; margin: 0; }
#pd-app .pd-subtitle { color: var(--pd-muted); font-size: 12px; margin-top: 3px; line-height: 1.45; }
#pd-app .pd-close {
    width: 34px; height: 34px; border-radius: 9px; border: 0; background: transparent;
    color: #64748b; font-size: 22px; line-height: 1; cursor: pointer; padding: 0;
    display: inline-flex; align-items: center; justify-content: center; opacity: 1; text-shadow: none;
}
#pd-app .pd-close:hover { background: #f1f5f9; color: #0f172a; }
#pd-app .pd-body { padding: 18px 24px 20px; background: var(--pd-bg); }

/* Toolbar: brand selector */
#pd-app .pd-toolbar {
    display: flex; align-items: center; gap: 12px;
    flex-wrap: wrap; margin-bottom: 18px;
}

/* Brand selector — segmented control custom, tanpa Bootstrap tabs */
#pd-app .pd-brandbar {
    display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 0;
    background: #eef2f7; padding: 5px; border-radius: 14px; width: fit-content; max-width: 100%;
}
#pd-app .pd-brand-btn {
    border: 0; background: transparent; cursor: pointer; font-family: inherit;
    display: inline-flex; align-items: center; gap: 8px;
    padding: 8px 15px; border-radius: 10px;
    font-size: 12.5px; font-weight: 600; color: #53627a; white-space: nowrap;
    transition: all .15s ease;
}
#pd-app .pd-brand-btn:hover { color: var(--pd-navy); }
#pd-app .pd-brand-btn:focus-visible { outline: 2px solid var(--pd-accent); outline-offset: 1px; }
#pd-app .pd-brand-btn.active {
    background: #fff; color: var(--pd-navy);
    box-shadow: 0 2px 8px rgba(15, 23, 42, .14);
}
#pd-app .pd-brand-dot {
    width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0;
}
#pd-app .pd-brand-count {
    font-size: 10px; font-weight: 700; border-radius: 99px; padding: 2px 8px;
    background: #e2e8f0; color: #475569;
}
#pd-app .pd-brand-btn.active .pd-brand-count {
    background: var(--pd-accent-soft); color: var(--pd-accent);
}
#pd-app .pd-pane { display: none; animation: pdFadeIn .18s ease; }
#pd-app .pd-pane.active { display: block; }
@keyframes pdFadeIn { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: none; } }

/* Cards */
#pd-app .pd-card {
    background: #fff; border: 1px solid var(--pd-line); border-top: 3px solid transparent;
    border-radius: 14px; height: 100%; display: flex; flex-direction: column; overflow: hidden;
    transition: box-shadow .18s ease, border-color .18s ease, transform .18s ease;
}
#pd-app .pd-card.doc-pl { border-top-color: var(--pd-accent); }
#pd-app .pd-card.doc-pd { border-top-color: var(--pd-purple); }
#pd-app .pd-card:hover { box-shadow: 0 10px 28px rgba(15, 23, 42, .09); transform: translateY(-1px); }
#pd-app .pd-card.is-empty { border-style: dashed; background: #fff; }
#pd-app .pd-card.is-success { border-color: #86efac; box-shadow: 0 0 0 3px rgba(34, 197, 94, .16); }
#pd-app .pd-card.is-dragover { border-color: var(--pd-accent) !important; border-style: solid; box-shadow: 0 0 0 3px rgba(37, 99, 235, .14); background: #f8fbff; }

#pd-app .pd-card-head { display: flex; align-items: center; gap: 10px; padding: 14px 16px 10px; }
#pd-app .pd-doc-icon {
    width: 32px; height: 32px; border-radius: 9px; display: inline-flex; align-items: center;
    justify-content: center; font-size: 13px; background: var(--pd-accent-soft); color: var(--pd-accent); flex-shrink: 0;
}
#pd-app .pd-card.doc-pd .pd-doc-icon { background: var(--pd-purple-soft); color: var(--pd-purple); }
#pd-app .pd-card-title-wrap { flex: 1; min-width: 0; }
#pd-app .pd-card-title { display: block; font-weight: 700; color: var(--pd-navy); font-size: 13.5px; }
#pd-app .pd-card-sub { display: block; font-size: 10.5px; color: #94a3b8; margin-top: 1px; }
#pd-app .pd-badge {
    font-size: 10px; font-weight: 700; padding: 3px 9px; border-radius: 99px; white-space: nowrap;
    display: inline-flex; align-items: center; gap: 3px;
}
#pd-app .pd-badge.on { background: var(--pd-green-soft); color: var(--pd-green); }
#pd-app .pd-badge.off { background: #f1f5f9; color: #94a3b8; }
#pd-app .pd-folder {
    margin: 0 16px 11px; padding-bottom: 10px; border-bottom: 1px solid #f4f7fb;
    font-family: Consolas, Monaco, monospace; font-size: 10.5px;
    color: #94a3b8; word-break: break-all; display: flex; align-items: center; gap: 5px;
}

/* Active file */
#pd-app .pd-file-box {
    margin: 0 12px 10px; padding: 12px 13px; border-radius: 11px;
    background: #f8fafc; border: 1px solid #e8edf4;
}
#pd-app .pd-active-label {
    display: flex; align-items: center; gap: 6px; font-size: 9.5px; font-weight: 700;
    text-transform: uppercase; letter-spacing: .6px; color: var(--pd-green); margin-bottom: 8px;
}
#pd-app .pd-dot {
    width: 6px; height: 6px; border-radius: 50%; background: #22c55e;
    box-shadow: 0 0 0 3px rgba(34, 197, 94, .16);
}
#pd-app .pd-file-row-top { display: flex; align-items: flex-start; gap: 10px; }
#pd-app .pd-file-pdf {
    width: 36px; height: 36px; border-radius: 9px; flex-shrink: 0; display: inline-flex;
    align-items: center; justify-content: center; font-size: 10px; font-weight: 800;
    background: var(--pd-red-soft); color: var(--pd-red); letter-spacing: .3px;
}
#pd-app .pd-file-info { min-width: 0; flex: 1; }
#pd-app .pd-view-active {
    flex-shrink: 0; align-self: center; display: inline-flex; align-items: center; gap: 5px;
    font-size: 11px; font-weight: 600; color: var(--pd-accent); text-decoration: none;
    background: #fff; border: 1px solid #dbe2ec; border-radius: 8px; padding: 5px 10px;
    transition: all .15s ease; white-space: nowrap;
}
#pd-app .pd-view-active:hover {
    background: var(--pd-accent-soft); border-color: #bfdbfe; color: var(--pd-accent-hover);
}
#pd-app .pd-file {
    font-weight: 600; color: var(--pd-navy); font-size: 13px; word-break: break-all; line-height: 1.4;
}
#pd-app .pd-meta-line {
    margin-top: 4px; font-size: 11px; color: var(--pd-muted); display: flex; flex-wrap: wrap;
    align-items: center; gap: 4px 8px;
}
#pd-app .pd-meta-line .pd-sep { color: #cbd5e1; }
#pd-app .pd-ver-chip {
    display: inline-flex; align-items: center; font-size: 10px; font-weight: 700;
    color: var(--pd-accent); background: var(--pd-accent-soft); border-radius: 6px; padding: 1px 7px;
}
#pd-app .pd-synced-tag {
    display: inline-flex; align-items: center; gap: 5px; margin-top: 7px; font-size: 10.5px;
    color: #0f766e; background: #ecfdfa; border-radius: 6px; padding: 2px 7px;
}

/* Dropzone (kosong & ganti versi) */
#pd-app .pd-dropzone {
    margin: 0 12px 12px; padding: 24px 16px; border-radius: 12px; cursor: pointer;
    border: 1px dashed #cfd9e8; background: #fbfcfe; text-align: center; transition: all .15s ease; outline: none;
}
#pd-app .pd-dropzone:hover,
#pd-app .pd-dropzone:focus { border-color: var(--pd-accent); background: #f5f9ff; }
#pd-app .pd-empty-icon {
    width: 42px; height: 42px; margin: 0 auto 9px; border-radius: 11px; display: flex;
    align-items: center; justify-content: center; font-size: 17px;
    background: var(--pd-accent-soft); color: var(--pd-accent);
}
#pd-app .pd-empty-title { font-size: 13px; font-weight: 700; color: #334155; margin-bottom: 2px; }
#pd-app .pd-empty-text { color: #8492a6; font-size: 11.5px; margin: 0 0 12px; line-height: 1.55; }
#pd-app .pd-dropzone .btn {
    border-radius: 8px; font-size: 12px; font-weight: 600; padding: 7px 15px;
    background: var(--pd-accent); border: 1px solid var(--pd-accent); color: #fff;
}
#pd-app .pd-dropzone .btn:hover { background: var(--pd-accent-hover); border-color: var(--pd-accent-hover); }
#pd-app .pd-dropzone-sub { font-size: 10.5px; color: #94a3b8; margin-top: 8px; }

/* Varian dropzone untuk kartu yang sudah berisi file (lebih ringkas) */
#pd-app .pd-dropzone-replace { padding: 15px 16px; margin-bottom: 12px; }
#pd-app .pd-dropzone-replace .pd-empty-icon { width: 32px; height: 32px; margin-bottom: 6px; border-radius: 9px; font-size: 13px; }
#pd-app .pd-dropzone-replace .pd-empty-title { font-size: 12.5px; }
#pd-app .pd-dropzone-replace .pd-empty-text { font-size: 11px; margin-bottom: 0; }

/* Catatan upload nonaktif / view-only */
#pd-app .pd-note {
    margin: 0 12px 12px; padding: 8px 12px; border-radius: 9px; font-size: 11px;
    background: #f8fafc; border: 1px solid var(--pd-line); color: var(--pd-muted); text-align: center;
}

/* Footer aksi kartu (Lihat file aktif / Riwayat versi) */
#pd-app .pd-card-foot {
    display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
    margin: auto 16px 0; padding: 10px 0 12px; border-top: 1px solid #f4f7fb;
}
#pd-app .pd-foot-link {
    font-size: 11.5px; font-weight: 600; color: var(--pd-accent); text-decoration: none;
    display: inline-flex; align-items: center; gap: 6px;
}
#pd-app .pd-foot-link:hover { text-decoration: underline; }

/* Progress */
#pd-app .pd-progress { margin: 0 12px 12px; display: none; }
#pd-app .pd-progress-text { font-size: 11px; color: var(--pd-muted); margin-bottom: 4px; font-weight: 600; }
#pd-app .pd-progress .progress { height: 6px; margin-bottom: 0; border-radius: 99px; background: #e8eef7; }
#pd-app .pd-progress .progress-bar { font-size: 0; line-height: 6px; border-radius: 99px; background: var(--pd-accent); }

/* Footer */
#pd-app .pd-footer {
    background: #fff; border-top: 1px solid var(--pd-line); padding: 12px 24px;
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
}
#pd-app .pd-footer-hint { font-size: 11px; color: #94a3b8; }
#pd-app .pd-footer-hint i { color: #94a3b8; margin-right: 4px; }
#pd-app .pd-btn-close {
    border-radius: 9px; font-weight: 600; font-size: 12.5px; padding: 7px 18px;
    border: 1px solid #dbe2ec; background: #fff; color: #334155;
}
#pd-app .pd-btn-close:hover { background: #f8fafc; }

/* Loading + alerts */
#pd-app .pd-skeleton {
    background: linear-gradient(90deg, #e9eef6 25%, #f5f8fc 37%, #e9eef6 63%);
    background-size: 400% 100%; animation: pdShimmer 1.3s ease infinite; border-radius: 14px;
}
@keyframes pdShimmer { 0% { background-position: 100% 0; } 100% { background-position: 0 0; } }
#pd-app .pd-skeleton-card { height: 220px; margin-bottom: 14px; }
#pd-app .alert { border-radius: 10px; font-size: 12.5px; padding: 10px 13px; margin-bottom: 13px; }
#pd-app .pd-retry {
    border: 0; background: transparent; color: inherit; font-weight: 700; text-decoration: underline;
    padding: 0 0 0 6px; cursor: pointer;
}

@media (max-width: 767.98px) {
    #pd-app .pd-body { padding: 14px; }
    #pd-app .pd-footer { flex-direction: column; align-items: stretch; text-align: center; }
}

/* Konfirmasi ganti dokumen (SweetAlert2 dirender di body) */
.pd-confirm { text-align: left; font-size: 12.5px; }
.pd-confirm-label {
    font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
    color: #64748b; margin-bottom: 5px;
}
.pd-confirm-box { border-radius: 10px; padding: 11px 13px; border: 1px solid #e7ecf3; background: #f8fafc; }
.pd-confirm-old { border-color: #fde3bf; background: #fffaf2; }
.pd-confirm-new { border-color: #cfe0fb; background: #f4f9ff; }
.pd-confirm-name { font-weight: 700; color: #0f172a; word-break: break-all; margin-bottom: 3px; }
.pd-confirm-meta { font-size: 11px; color: #64748b; line-height: 1.65; }
.pd-confirm-folder { font-family: Consolas, Monaco, monospace; font-size: 10px; color: #7b8794; }
.pd-confirm-preview { display: inline-block; margin-top: 7px; font-size: 11px; font-weight: 700; color: #1d4ed8; text-decoration: none; }
.pd-confirm-preview:hover { text-decoration: underline; }
.pd-confirm-arrow { text-align: center; color: #94a3b8; font-size: 12px; margin: 6px 0; }
.pd-confirm-note {
    margin-top: 10px; padding: 8px 11px; border-radius: 9px; font-size: 11px;
    background: #eff6ff; color: #1e40af; border: 1px solid #dbeafe; line-height: 1.55;
}
</style>
@endsection

@include('superuser.asset.plugin.swal2')

@push('scripts')
<script src="{{ asset('js/superuser/utility/product-documents.js') }}?v=1"></script>
@endpush
