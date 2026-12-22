<div id="modal-product-documents" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="pd-modal-title"
     data-url-index="{{ rtrim(route('superuser.master.product.document.index'), '/') }}"
     data-csrf="{{ csrf_token() }}">
    <div class="modal-dialog pd-dialog" role="document">
        <div class="modal-content pd-modal">

            <div class="modal-header pd-header">
                <div class="pd-head-left">
                    <span class="pd-head-icon"><i class="fa fa-file-text-o"></i></span>
                    <div>
                        <h2 class="modal-title pd-title" id="pd-modal-title">Dokumen PL / PD</h2>
                        <div class="pd-subtitle">Pilih brand, lalu unggah atau ganti file. File lama tetap tersimpan sebagai versi sebelumnya.</div>
                    </div>
                </div>
                <button type="button" class="close pd-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body pd-body">

                <div id="pd-alert" role="alert" aria-live="polite"></div>

                <div id="pd-tabs"></div>

                <div id="pd-tab-content"></div>

            </div>

            <div class="modal-footer pd-footer">
                <span class="pd-footer-hint"><i class="fa fa-lock"></i> Folder tujuan ditentukan otomatis &middot; setiap unggah/ganti tercatat di audit log</span>
                <button type="button" class="btn btn-light pd-btn-close" data-dismiss="modal" data-bs-dismiss="modal">Tutup</button>
            </div>

        </div>
    </div>
</div>

<style>
#modal-product-documents {
    --pd-navy: #0f172a; --pd-accent: #2563eb; --pd-accent-hover: #1d4ed8; --pd-accent-soft: #eff6ff;
    --pd-green: #15803d; --pd-green-soft: #ecfdf3; --pd-purple: #7c3aed; --pd-purple-soft: #f5f3ff;
    --pd-red: #dc2626; --pd-red-soft: #fef2f2; --pd-amber: #b45309; --pd-amber-soft: #fffbeb;
    --pd-line: #e7ecf3; --pd-muted: #64748b; --pd-text: #0f172a; --pd-bg: #f6f8fb;
}
/* Pusatkan modal di semua versi Bootstrap (halaman memakai BS3 JS + CSS 4/5) */
#modal-product-documents.modal {
    text-align: center; padding: 0 !important; overflow-y: auto !important;
    position: fixed; top: 0; right: 0; bottom: 0; left: 0;
}
#modal-product-documents.modal::before { content: ''; display: inline-block; height: 100%; vertical-align: middle; }
#modal-product-documents .pd-dialog {
    display: inline-block !important; text-align: left; vertical-align: middle;
    max-width: 1000px; width: calc(100% - 24px);
    margin: 24px auto !important; min-height: 0 !important; transform: none !important; pointer-events: auto;
}
#modal-product-documents .pd-modal {
    border: 0; border-radius: 18px; overflow: hidden; background: #fff;
    box-shadow: 0 30px 90px rgba(15, 23, 42, .35); font-family: inherit; color: var(--pd-text);
}

/* Header */
#modal-product-documents .pd-header {
    background: #fff; border: 0; border-bottom: 1px solid var(--pd-line);
    padding: 18px 24px; display: flex; align-items: center; justify-content: space-between;
}
#modal-product-documents .pd-head-left { display: flex; align-items: center; gap: 13px; }
#modal-product-documents .pd-head-icon {
    width: 42px; height: 42px; border-radius: 12px; display: inline-flex; align-items: center;
    justify-content: center; font-size: 17px; color: #fff;
    background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%);
    box-shadow: 0 6px 14px rgba(37, 99, 235, .28);
}
#modal-product-documents .pd-title { color: var(--pd-navy); font-size: 18px; font-weight: 700; margin: 0; }
#modal-product-documents .pd-subtitle { color: var(--pd-muted); font-size: 12px; margin-top: 3px; line-height: 1.45; }
#modal-product-documents .pd-close {
    width: 34px; height: 34px; border-radius: 9px; border: 0; background: transparent;
    color: #64748b; font-size: 22px; line-height: 1; cursor: pointer; padding: 0;
    display: inline-flex; align-items: center; justify-content: center; opacity: 1; text-shadow: none;
}
#modal-product-documents .pd-close:hover { background: #f1f5f9; color: #0f172a; }
#modal-product-documents .pd-body { padding: 18px 24px 20px; background: var(--pd-bg); }

/* Toolbar: brand selector + aksi print */
#modal-product-documents .pd-toolbar {
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    flex-wrap: wrap; margin-bottom: 18px;
}
#modal-product-documents .pd-print-btn {
    display: inline-flex; align-items: center; gap: 6px; font-family: inherit;
    font-size: 12px; font-weight: 600; color: var(--pd-accent); background: #fff;
    border: 1px solid var(--pd-line); border-radius: 10px; padding: 8px 13px;
    white-space: nowrap; cursor: pointer; transition: all .15s ease;
}
#modal-product-documents .pd-print-btn:hover {
    background: var(--pd-accent-soft); border-color: #bfdbfe; color: var(--pd-accent-hover);
}

/* Brand selector — segmented control custom, tanpa Bootstrap tabs */
#modal-product-documents .pd-brandbar {
    display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 0;
    background: #eef2f7; padding: 5px; border-radius: 14px; width: fit-content; max-width: 100%;
}
#modal-product-documents .pd-brand-btn {
    border: 0; background: transparent; cursor: pointer; font-family: inherit;
    display: inline-flex; align-items: center; gap: 8px;
    padding: 8px 15px; border-radius: 10px;
    font-size: 12.5px; font-weight: 600; color: #53627a; white-space: nowrap;
    transition: all .15s ease;
}
#modal-product-documents .pd-brand-btn:hover { color: var(--pd-navy); }
#modal-product-documents .pd-brand-btn:focus-visible { outline: 2px solid var(--pd-accent); outline-offset: 1px; }
#modal-product-documents .pd-brand-btn.active {
    background: #fff; color: var(--pd-navy);
    box-shadow: 0 2px 8px rgba(15, 23, 42, .14);
}
#modal-product-documents .pd-brand-dot {
    width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0;
}
#modal-product-documents .pd-brand-count {
    font-size: 10px; font-weight: 700; border-radius: 99px; padding: 2px 8px;
    background: #e2e8f0; color: #475569;
}
#modal-product-documents .pd-brand-btn.active .pd-brand-count {
    background: var(--pd-accent-soft); color: var(--pd-accent);
}
#modal-product-documents .pd-pane { display: none; animation: pdFadeIn .18s ease; }
#modal-product-documents .pd-pane.active { display: block; }
@keyframes pdFadeIn { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: none; } }

/* Cards */
#modal-product-documents .pd-card {
    background: #fff; border: 1px solid var(--pd-line); border-top: 3px solid transparent;
    border-radius: 14px; height: 100%; display: flex; flex-direction: column; overflow: hidden;
    transition: box-shadow .18s ease, border-color .18s ease, transform .18s ease;
}
#modal-product-documents .pd-card.doc-pl { border-top-color: var(--pd-accent); }
#modal-product-documents .pd-card.doc-pd { border-top-color: var(--pd-purple); }
#modal-product-documents .pd-card:hover { box-shadow: 0 10px 28px rgba(15, 23, 42, .09); transform: translateY(-1px); }
#modal-product-documents .pd-card.is-empty { border-style: dashed; background: #fff; }
#modal-product-documents .pd-card.is-success { border-color: #86efac; box-shadow: 0 0 0 3px rgba(34, 197, 94, .16); }
#modal-product-documents .pd-card.is-dragover { border-color: var(--pd-accent) !important; border-style: solid; box-shadow: 0 0 0 3px rgba(37, 99, 235, .14); background: #f8fbff; }

#modal-product-documents .pd-card-head { display: flex; align-items: center; gap: 10px; padding: 14px 16px 10px; }
#modal-product-documents .pd-doc-icon {
    width: 32px; height: 32px; border-radius: 9px; display: inline-flex; align-items: center;
    justify-content: center; font-size: 13px; background: var(--pd-accent-soft); color: var(--pd-accent); flex-shrink: 0;
}
#modal-product-documents .pd-card.doc-pd .pd-doc-icon { background: var(--pd-purple-soft); color: var(--pd-purple); }
#modal-product-documents .pd-card-title-wrap { flex: 1; min-width: 0; }
#modal-product-documents .pd-card-title { display: block; font-weight: 700; color: var(--pd-navy); font-size: 13.5px; }
#modal-product-documents .pd-card-sub { display: block; font-size: 10.5px; color: #94a3b8; margin-top: 1px; }
#modal-product-documents .pd-badge {
    font-size: 10px; font-weight: 700; padding: 3px 9px; border-radius: 99px; white-space: nowrap;
    display: inline-flex; align-items: center; gap: 3px;
}
#modal-product-documents .pd-badge.on { background: var(--pd-green-soft); color: var(--pd-green); }
#modal-product-documents .pd-badge.off { background: #f1f5f9; color: #94a3b8; }
#modal-product-documents .pd-folder {
    margin: 0 16px 11px; padding-bottom: 10px; border-bottom: 1px solid #f4f7fb;
    font-family: Consolas, Monaco, monospace; font-size: 10.5px;
    color: #94a3b8; word-break: break-all; display: flex; align-items: center; gap: 5px;
}

/* Active file */
#modal-product-documents .pd-file-box {
    margin: 0 12px 10px; padding: 12px 13px; border-radius: 11px;
    background: #f8fafc; border: 1px solid #e8edf4;
}
#modal-product-documents .pd-active-label {
    display: flex; align-items: center; gap: 6px; font-size: 9.5px; font-weight: 700;
    text-transform: uppercase; letter-spacing: .6px; color: var(--pd-green); margin-bottom: 8px;
}
#modal-product-documents .pd-dot {
    width: 6px; height: 6px; border-radius: 50%; background: #22c55e;
    box-shadow: 0 0 0 3px rgba(34, 197, 94, .16);
}
#modal-product-documents .pd-file-row-top { display: flex; align-items: flex-start; gap: 10px; }
#modal-product-documents .pd-file-pdf {
    width: 36px; height: 36px; border-radius: 9px; flex-shrink: 0; display: inline-flex;
    align-items: center; justify-content: center; font-size: 10px; font-weight: 800;
    background: var(--pd-red-soft); color: var(--pd-red); letter-spacing: .3px;
}
#modal-product-documents .pd-file-info { min-width: 0; flex: 1; }
#modal-product-documents .pd-view-active {
    flex-shrink: 0; align-self: center; display: inline-flex; align-items: center; gap: 5px;
    font-size: 11px; font-weight: 600; color: var(--pd-accent); text-decoration: none;
    background: #fff; border: 1px solid #dbe2ec; border-radius: 8px; padding: 5px 10px;
    transition: all .15s ease; white-space: nowrap;
}
#modal-product-documents .pd-view-active:hover {
    background: var(--pd-accent-soft); border-color: #bfdbfe; color: var(--pd-accent-hover);
}
#modal-product-documents .pd-file {
    font-weight: 600; color: var(--pd-navy); font-size: 13px; word-break: break-all; line-height: 1.4;
}
#modal-product-documents .pd-meta-line {
    margin-top: 4px; font-size: 11px; color: var(--pd-muted); display: flex; flex-wrap: wrap;
    align-items: center; gap: 4px 8px;
}
#modal-product-documents .pd-meta-line .pd-sep { color: #cbd5e1; }
#modal-product-documents .pd-ver-chip {
    display: inline-flex; align-items: center; font-size: 10px; font-weight: 700;
    color: var(--pd-accent); background: var(--pd-accent-soft); border-radius: 6px; padding: 1px 7px;
}
#modal-product-documents .pd-synced-tag {
    display: inline-flex; align-items: center; gap: 5px; margin-top: 7px; font-size: 10.5px;
    color: #0f766e; background: #ecfdfa; border-radius: 6px; padding: 2px 7px;
}

/* Dropzone (kosong & ganti versi) */
#modal-product-documents .pd-dropzone {
    margin: 0 12px 12px; padding: 24px 16px; border-radius: 12px; cursor: pointer;
    border: 1px dashed #cfd9e8; background: #fbfcfe; text-align: center; transition: all .15s ease; outline: none;
}
#modal-product-documents .pd-dropzone:hover,
#modal-product-documents .pd-dropzone:focus { border-color: var(--pd-accent); background: #f5f9ff; }
#modal-product-documents .pd-empty-icon {
    width: 42px; height: 42px; margin: 0 auto 9px; border-radius: 11px; display: flex;
    align-items: center; justify-content: center; font-size: 17px;
    background: var(--pd-accent-soft); color: var(--pd-accent);
}
#modal-product-documents .pd-empty-title { font-size: 13px; font-weight: 700; color: #334155; margin-bottom: 2px; }
#modal-product-documents .pd-empty-text { color: #8492a6; font-size: 11.5px; margin: 0 0 12px; line-height: 1.55; }
#modal-product-documents .pd-dropzone .btn {
    border-radius: 8px; font-size: 12px; font-weight: 600; padding: 7px 15px;
    background: var(--pd-accent); border: 1px solid var(--pd-accent); color: #fff;
}
#modal-product-documents .pd-dropzone .btn:hover { background: var(--pd-accent-hover); border-color: var(--pd-accent-hover); }
#modal-product-documents .pd-dropzone-sub { font-size: 10.5px; color: #94a3b8; margin-top: 8px; }

/* Varian dropzone untuk kartu yang sudah berisi file (lebih ringkas) */
#modal-product-documents .pd-dropzone-replace { padding: 15px 16px; margin-bottom: 12px; }
#modal-product-documents .pd-dropzone-replace .pd-empty-icon { width: 32px; height: 32px; margin-bottom: 6px; border-radius: 9px; font-size: 13px; }
#modal-product-documents .pd-dropzone-replace .pd-empty-title { font-size: 12.5px; }
#modal-product-documents .pd-dropzone-replace .pd-empty-text { font-size: 11px; margin-bottom: 0; }

/* Catatan upload nonaktif / view-only */
#modal-product-documents .pd-note {
    margin: 0 12px 12px; padding: 8px 12px; border-radius: 9px; font-size: 11px;
    background: #f8fafc; border: 1px solid var(--pd-line); color: var(--pd-muted); text-align: center;
}

/* Footer aksi kartu (Lihat file aktif / Riwayat versi) */
#modal-product-documents .pd-card-foot {
    display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
    margin: auto 16px 0; padding: 10px 0 12px; border-top: 1px solid #f4f7fb;
}
#modal-product-documents .pd-foot-link {
    font-size: 11.5px; font-weight: 600; color: var(--pd-accent); text-decoration: none;
    display: inline-flex; align-items: center; gap: 6px;
}
#modal-product-documents .pd-foot-link:hover { text-decoration: underline; }

/* Progress */
#modal-product-documents .pd-progress { margin: 0 12px 12px; display: none; }
#modal-product-documents .pd-progress-text { font-size: 11px; color: var(--pd-muted); margin-bottom: 4px; font-weight: 600; }
#modal-product-documents .pd-progress .progress { height: 6px; margin-bottom: 0; border-radius: 99px; background: #e8eef7; }
#modal-product-documents .pd-progress .progress-bar { font-size: 0; line-height: 6px; border-radius: 99px; background: var(--pd-accent); }

/* Footer */
#modal-product-documents .pd-footer {
    background: #fff; border-top: 1px solid var(--pd-line); padding: 12px 24px;
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
}
#modal-product-documents .pd-footer-hint { font-size: 11px; color: #94a3b8; }
#modal-product-documents .pd-footer-hint i { color: #94a3b8; margin-right: 4px; }
#modal-product-documents .pd-btn-close {
    border-radius: 9px; font-weight: 600; font-size: 12.5px; padding: 7px 18px;
    border: 1px solid #dbe2ec; background: #fff; color: #334155;
}
#modal-product-documents .pd-btn-close:hover { background: #f8fafc; }

/* Loading + alerts */
#modal-product-documents .pd-skeleton {
    background: linear-gradient(90deg, #e9eef6 25%, #f5f8fc 37%, #e9eef6 63%);
    background-size: 400% 100%; animation: pdShimmer 1.3s ease infinite; border-radius: 14px;
}
@keyframes pdShimmer { 0% { background-position: 100% 0; } 100% { background-position: 0 0; } }
#modal-product-documents .pd-skeleton-card { height: 220px; margin-bottom: 14px; }
#modal-product-documents .alert { border-radius: 10px; font-size: 12.5px; padding: 10px 13px; margin-bottom: 13px; }
#modal-product-documents .pd-retry {
    border: 0; background: transparent; color: inherit; font-weight: 700; text-decoration: underline;
    padding: 0 0 0 6px; cursor: pointer;
}

@media (max-width: 767.98px) {
    #modal-product-documents .pd-body { padding: 14px; }
    #modal-product-documents .pd-footer { flex-direction: column; align-items: stretch; text-align: center; }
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
