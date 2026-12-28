@extends('superuser.app')

@section('content')
<!-- <nav class="breadcrumb bg-white push">
  <span class="breadcrumb-item">Utilitas</span>
  <span class="breadcrumb-item active">Dokumen COA/MSDS</span>
</nav> -->

<div id="cm-app" class="cm-page"
     data-url-base="{{ rtrim(route('superuser.utility.product_coa_msds.index'), '/') }}"
     data-url-status="{{ route('superuser.utility.product_coa_msds.status') }}"
     data-url-brands="{{ route('superuser.utility.product_coa_msds.brands') }}"
     data-csrf="{{ csrf_token() }}">
    <div class="cm-dialog">
        <div class="cm-modal">

            <div class="cm-header">
                <div class="cm-head-left">
                    <span class="cm-head-icon"><i class="fa fa-flask"></i></span>
                    <div>
                        <h2 class="cm-title">Dokumen COA/MSDS</h2>
                        <div class="cm-subtitle">Kelola dokumen per produk dan per batch. Hanya versi terbaru yang dapat diunduh.</div>
                    </div>
                </div>
            </div>

            <div class="cm-body">

                <div id="cm-alert" role="alert" aria-live="polite"></div>

                {{-- Pemilih brand lalu produk --}}
                <div class="cm-selector-card">
                    <div class="cm-selector-grid">
                        <div class="cm-field">
                            <label class="cm-field-label" for="cm-filter-brand">Brand</label>
                            <select id="cm-filter-brand" class="cm-select2" aria-label="Pilih brand"></select>
                        </div>
                        <div class="cm-field">
                            <label class="cm-field-label" for="cm-filter-product">Produk</label>
                            <select id="cm-filter-product" class="cm-select2" aria-label="Pilih produk"></select>
                            <div class="cm-field-hint">Pilih brand terlebih dahulu, lalu ketik kode, nama, atau alias produk untuk mencari.</div>
                        </div>
                    </div>
                </div>

                {{-- Detail produk --}}
                <div id="cm-detail" hidden>
                    <div class="cm-detail-head">
                        <div>
                            <div class="cm-product-code" id="cm-p-code"></div>
                            <div class="cm-product-name" id="cm-p-name"></div>
                            <div class="cm-product-brand" id="cm-p-brand"></div>
                        </div>
                        <div class="cm-detail-actions" id="cm-detail-actions"></div>
                    </div>

                    <div class="cm-table-bar">
                        <div class="cm-filter-checks">
                            <label class="cm-check"><input type="checkbox" id="cm-show-inactive"> Tampilkan batch nonaktif</label>
                            <label class="cm-check"><input type="checkbox" id="cm-show-outofstock"> Tampilkan estimasi habis</label>
                        </div>
                        <span class="cm-table-count" id="cm-batch-count"></span>
                    </div>

                    <div id="cm-batch-list" class="cm-batch-grid"></div>
                    <div id="cm-batch-empty" class="cm-empty" hidden>
                        Belum ada batch untuk produk ini. Klik <b>Sync dari receiving</b> atau <b>Tambah batch</b>.
                    </div>

                    <div class="cm-pager" id="cm-batch-pager" hidden>
                        <button type="button" class="cm-btn" id="cm-page-prev"><i class="fa fa-chevron-left"></i> Prev</button>
                        <span id="cm-page-info"></span>
                        <button type="button" class="cm-btn" id="cm-page-next">Next <i class="fa fa-chevron-right"></i></button>
                    </div>
                </div>

                <div id="cm-placeholder" class="cm-empty cm-placeholder">
                    <i class="fa fa-filter"></i><br>
                    <span id="cm-placeholder-text">Pilih brand lalu pilih produk untuk mengelola dokumen COA/MSDS-nya.</span>
                </div>

            </div>

            <div class="cm-footer">
                <span class="cm-footer-hint"><i class="fa fa-lock"></i> File disimpan aman di server &middot; hanya versi aktif yang dapat diunduh &middot; setiap unggah/ganti tercatat di audit log</span>
            </div>

        </div>
    </div>
</div>

{{-- Modal batch --}}
<div class="modal fade" id="cmBatchModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered cm-modal-dialog">
    <div class="modal-content cm-modal-shell">
      <div class="modal-header cm-modal-head">
        <div class="cm-modal-title-group">
          <span class="cm-modal-icon"><i class="fa fa-cubes"></i></span>
          <div>
            <h5 class="modal-title" id="cmBatchTitle">Tambah Batch</h5>
            <div class="cm-modal-sub" id="cmBatchSub">Catat nomor batch untuk produk terpilih.</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body cm-modal-body">
        <input type="hidden" id="cm-batch-id">
        <div class="mb-3">
          <label class="cm-field-label" for="cm-batch-no">Nomor Batch <span class="cm-required">*</span></label>
          <input type="text" id="cm-batch-no" class="form-control cm-input" placeholder="mis. 37196 atau EA-0401316">
        </div>
        <div>
          <label class="cm-field-label" for="cm-batch-expired">Tanggal Expired</label>
          <input type="date" id="cm-batch-expired" class="form-control cm-input">
          <small class="cm-field-hint">Penanda expired batch — idealnya diisi sebelum upload dokumen.</small>
        </div>
      </div>
      <div class="modal-footer cm-modal-foot">
        <button type="button" class="cm-secondary-btn" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="cm-submit-btn" id="cm-batch-save"><i class="fa fa-save"></i> Simpan</button>
      </div>
    </div>
  </div>
</div>

{{-- Modal upload --}}
<div class="modal fade" id="cmUploadModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered cm-modal-dialog">
    <div class="modal-content cm-modal-shell">
      <div class="modal-header cm-modal-head">
        <div class="cm-modal-title-group">
          <span class="cm-modal-icon"><i class="fa fa-cloud-upload"></i></span>
          <div>
            <h5 class="modal-title" id="cmUploadTitle">Unggah Dokumen</h5>
            <div class="cm-modal-sub">Pastikan produk, batch, dan jenis dokumen sudah sesuai.</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body cm-modal-body">
        <input type="hidden" id="cm-up-batch-id">
        <input type="hidden" id="cm-up-doc-type">

        <div class="cm-up-summary">
          <div class="cm-up-summary-row">
            <span>Produk</span>
            <strong id="cm-up-product"></strong>
          </div>
          <div class="cm-up-summary-row">
            <span>Batch</span>
            <strong id="cm-up-batch"></strong>
          </div>
          <div class="cm-up-summary-row">
            <span>Jenis Dokumen</span>
            <strong id="cm-up-type"></strong>
          </div>
        </div>

        <div id="cm-up-warn" class="cm-alert cm-alert-warn" hidden>
          <i class="fa fa-exclamation-triangle"></i>
          <div>Dokumen sudah ada. Mengunggah akan mengganti versi aktif — <b>file lama tidak akan bisa diunduh lagi</b> (tetap tercatat di riwayat).</div>
        </div>

        <div id="cm-up-error" class="cm-alert cm-alert-err" hidden></div>

        <label class="cm-dropzone" id="cm-up-dropzone" for="cm-up-file">
          <input type="file" id="cm-up-file" hidden>
          <i class="fa fa-cloud-upload"></i>
          <span class="cm-dropzone-title">Klik untuk pilih file atau tarik file ke sini</span>
          <span class="cm-dropzone-hint" id="cm-up-formats"></span>
        </label>

        <div class="cm-file-selected" id="cm-up-file-info" hidden>
          <i class="fa fa-file-o"></i>
          <div class="cm-file-selected-meta">
            <strong id="cm-up-file-name"></strong>
            <span id="cm-up-file-size"></span>
          </div>
          <button type="button" class="cm-file-clear" id="cm-up-file-clear" title="Hapus file terpilih" aria-label="Hapus file terpilih">
            <i class="fa fa-times"></i>
          </button>
        </div>

        <div class="mb-0">
          <label class="cm-field-label" for="cm-up-notes">Catatan <span class="cm-optional">(opsional)</span></label>
          <textarea id="cm-up-notes" class="form-control cm-input cm-textarea" rows="2" maxlength="500" placeholder="Contoh: revisi hasil uji batch..."></textarea>
        </div>
      </div>
      <div class="modal-footer cm-modal-foot">
        <button type="button" class="cm-secondary-btn" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="cm-submit-btn" id="cm-up-save">
          <i class="fa fa-cloud-upload"></i>
          <span id="cm-up-save-label">Unggah Dokumen</span>
        </button>
      </div>
    </div>
  </div>
</div>

{{-- Modal history --}}
<div class="modal fade" id="cmHistoryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered cm-modal-dialog">
    <div class="modal-content cm-modal-shell">
      <div class="modal-header cm-modal-head">
        <div class="cm-modal-title-group">
          <span class="cm-modal-icon"><i class="fa fa-history"></i></span>
          <div>
            <h5 class="modal-title" id="cmHistoryTitle">Riwayat Versi</h5>
            <div class="cm-modal-sub">Hanya versi aktif yang dapat diunduh. Versi lama tetap tercatat untuk audit.</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body cm-modal-body p-0">
        <div class="table-responsive">
          <table class="table align-middle mb-0 cm-history-table">
            <thead>
              <tr><th>Versi</th><th>File</th><th>Ukuran</th><th>Oleh</th><th>Waktu</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody id="cm-history-rows"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

@include('superuser.asset.plugin.select2')

<style>
#cm-app {
    --cm-navy:#0f172a; --cm-accent:#2563eb; --cm-accent-hover:#1d4ed8; --cm-accent-soft:#eff6ff;
    --cm-green:#15803d; --cm-green-soft:#ecfdf3; --cm-red:#dc2626; --cm-red-soft:#fef2f2;
    --cm-amber:#b45309; --cm-amber-soft:#fffbeb; --cm-line:#e7ecf3; --cm-muted:#64748b;
    --cm-text:#0f172a; --cm-bg:#f6f8fb;
}
#cm-app .cm-dialog { max-width: 1120px; width: calc(100% - 24px); margin: 0 auto; }
#cm-app [hidden], .cm-modal-shell [hidden] { display: none !important; }
#cm-app .cm-modal {
    border: 0; border-radius: 18px; overflow: hidden; background: #fff;
    box-shadow: 0 10px 30px rgba(15,23,42,.08); font-family: inherit; color: var(--cm-text);
}
#cm-app .cm-header { padding: 20px 24px 14px; border-bottom: 1px solid var(--cm-line); display:flex; align-items:center; }
#cm-app .cm-head-left { display:flex; align-items:center; gap:14px; }
#cm-app .cm-head-icon {
    width:46px; height:46px; border-radius:14px; background:var(--cm-accent-soft); color:var(--cm-accent);
    display:flex; align-items:center; justify-content:center; font-size:20px; flex:0 0 auto;
}
#cm-app .cm-title { margin:0; font-size:19px; font-weight:700; }
#cm-app .cm-subtitle { font-size:12.5px; color:var(--cm-muted); margin-top:2px; }
#cm-app .cm-body { padding: 18px 24px 22px; }
#cm-app .cm-footer { padding: 10px 24px; border-top: 1px solid var(--cm-line); background:#fbfcfe; }
#cm-app .cm-footer-hint { font-size:11.5px; color:var(--cm-muted); }

/* ===== Selector brand + produk ===== */
#cm-app label:before,
.cm-modal-shell label:before { content: none !important; display: none !important; }
#cm-app .cm-selector-card {
    border: 1px solid var(--cm-line); border-radius: 14px; background: #fbfcfe;
    padding: 14px 16px; margin-bottom: 16px;
}
#cm-app .cm-selector-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: start; }
#cm-app .cm-field { min-width: 0; }
#cm-app .cm-field-label,
.cm-modal-shell .cm-field-label {
    display: block; width: auto; text-align: left; cursor: default;
    border: 0; margin: 0 0 6px; padding: 0;
    font-size: 12.5px; font-weight: 700; line-height: 1.3; color: #0f172a;
}
#cm-app .cm-field-label:hover,
.cm-modal-shell .cm-field-label:hover { color: #0f172a; cursor: default; }
#cm-app .cm-field-hint { font-size: 11.5px; line-height: 1.4; color: var(--cm-muted); margin-top: 6px; }
#cm-app .cm-select2 { width: 100%; }

/* Select2 — dropdown dirender di dalam #cm-app */
#cm-app .select2-container { width: 100% !important; font-family: inherit; }
#cm-app .select2-dropdown { font-family: inherit; }
#cm-app .select2-container--default .select2-selection--single {
    height: 42px; padding: 0; line-height: normal; border: 1px solid #dbe3ee; border-radius: 10px; background: #fff;
    transition: border-color .15s, box-shadow .15s;
}
#cm-app .select2-container--default .select2-selection--single:hover { border-color: #b9c6d8; }
#cm-app .select2-container--default.select2-container--focus .select2-selection--single,
#cm-app .select2-container--default.select2-container--open .select2-selection--single {
    border-color: var(--cm-accent); box-shadow: 0 0 0 3px rgba(37,99,235,.12);
}
#cm-app .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 40px; padding-left: 12px; padding-right: 34px; font-size: 13px; color: var(--cm-text);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
#cm-app .select2-container--default .select2-selection--single .select2-selection__placeholder { color: #94a3b8; font-weight: 400; }
#cm-app .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px; right: 8px; }
#cm-app .select2-container--default .select2-selection--single .select2-selection__clear {
    position: absolute; right: 22px; top: 50%; transform: translateY(-50%); height: 18px; width: 18px;
    line-height: 16px; text-align: center; border-radius: 50%; font-size: 14px; color: #94a3b8; z-index: 2;
}
#cm-app .select2-container--default .select2-selection--single .select2-selection__clear:hover { color: var(--cm-red); }
#cm-app .select2-container--default.select2-container--disabled .select2-selection--single { background: #f1f5f9; border-color: var(--cm-line); cursor: not-allowed; }
#cm-app .select2-container--default.select2-container--disabled .select2-selection--single .select2-selection__rendered { color: #94a3b8; }
#cm-app .select2-dropdown {
    border: 1px solid var(--cm-line); border-radius: 12px; box-shadow: 0 12px 32px rgba(15,23,42,.14);
    overflow: hidden; z-index: 9999;
}
#cm-app .select2-search--dropdown { padding: 8px; }
#cm-app .select2-container--default .select2-search--dropdown .select2-search__field {
    border: 1px solid var(--cm-line); border-radius: 8px; padding: 7px 10px; font-size: 13px; outline: none;
}
#cm-app .select2-container--default .select2-search--dropdown .select2-search__field:focus {
    border-color: var(--cm-accent); box-shadow: 0 0 0 2px rgba(37,99,235,.10);
}
#cm-app .select2-results > .select2-results__options { max-height: 260px; }
#cm-app .select2-container--default .select2-results__option { padding: 8px 12px; font-size: 13px; }
#cm-app .select2-container--default .select2-results__option--highlighted[aria-selected] { background: var(--cm-accent); color: #fff; }
#cm-app .select2-container--default .select2-results__option[aria-selected=true] { background: var(--cm-accent-soft); color: var(--cm-accent); }
#cm-app .cm-opt-title { font-weight: 700; font-size: 12.5px; color: inherit; }
#cm-app .cm-opt-meta { font-size: 11px; color: var(--cm-muted); margin-top: 2px; }
#cm-app .select2-results__option--highlighted .cm-opt-meta { color: rgba(255,255,255,.82); }

/* ===== Detail produk ===== */
#cm-app .cm-detail-head {
    display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;
    padding:14px 16px; background:#fbfcfe; border:1px solid var(--cm-line); border-radius:14px; margin-bottom:12px;
}
#cm-app .cm-product-code { font-weight:800; font-size:15px; }
#cm-app .cm-product-name { font-size:13.5px; color:var(--cm-text); }
#cm-app .cm-product-brand { font-size:11.5px; color:var(--cm-muted); text-transform:uppercase; letter-spacing:.04em; }
#cm-app .cm-detail-actions { display:flex; gap:8px; flex:0 0 auto; flex-wrap:wrap; }
#cm-app .cm-table-bar {
    display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;
    margin:0 0 12px; font-size:12px; color:var(--cm-muted);
}
#cm-app .cm-filter-checks { display:flex; align-items:center; gap:16px; flex-wrap:wrap; }
#cm-app .cm-check {
    display:inline-flex; align-items:center; gap:6px; cursor:pointer; margin:0; padding:0;
    border:0; text-align:left; font-size:12px; font-weight:600; color:#475569;
}
#cm-app .cm-check:hover { color:#0f172a; }
#cm-app .cm-check input { margin:0; }
#cm-app .cm-table-count { font-size:11.5px; }

/* ===== Batch cards ===== */
#cm-app .cm-batch-grid { display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:14px; }
#cm-app .cm-batch-card {
    border:1px solid var(--cm-line); border-radius:14px; background:#fff; padding:14px 14px 12px;
    box-shadow: 0 1px 2px rgba(15,23,42,.03); transition: box-shadow .15s, border-color .15s;
}
#cm-app .cm-batch-card:hover { border-color:#d6e0ee; box-shadow: 0 6px 18px rgba(15,23,42,.06); }
#cm-app .cm-batch-card.is-inactive { opacity:.62; background:#fbfcfe; }
#cm-app .cm-batch-head { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; }
#cm-app .cm-batch-ident { min-width:0; }
#cm-app .cm-batch-caption { font-size:10px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--cm-muted); }
#cm-app .cm-batch-no { font-size:15px; font-weight:800; color:var(--cm-text); word-break:break-word; margin-top:1px; }
#cm-app .cm-batch-raw { font-size:11px; color:var(--cm-muted); margin-top:2px; word-break:break-word; }
#cm-app .cm-batch-tags { display:flex; flex-wrap:wrap; gap:5px; margin-top:5px; }
#cm-app .cm-tag {
    display:inline-flex; align-items:center; font-size:10px; font-weight:700; text-transform:uppercase;
    letter-spacing:.02em; padding:2px 7px; border-radius:999px;
}
#cm-app .cm-tag-muted { background:#f1f5f9; color:var(--cm-muted); }
#cm-app .cm-tag-amber { background:var(--cm-amber-soft); color:var(--cm-amber); }
#cm-app .cm-tag-red { background:var(--cm-red-soft); color:var(--cm-red); }
#cm-app .cm-batch-actions { display:flex; gap:6px; flex:0 0 auto; flex-wrap:wrap; justify-content:flex-end; }
#cm-app .cm-card-action {
    display:inline-flex; align-items:center; gap:5px; border:1px solid var(--cm-line); background:#fff;
    color:var(--cm-text); border-radius:8px; padding:5px 8px; font-size:11px; font-weight:600; cursor:pointer;
    transition: all .14s; white-space:nowrap;
}
#cm-app .cm-card-action:hover { border-color:var(--cm-accent); color:var(--cm-accent); background:var(--cm-accent-soft); }
#cm-app .cm-batch-meta {
    display:flex; gap:14px; flex-wrap:wrap; margin:10px 0 12px; padding:8px 10px;
    background:#f8fafc; border:1px solid #eef2f7; border-radius:10px;
}
#cm-app .cm-meta-item { display:flex; flex-direction:column; gap:1px; min-width:78px; }
#cm-app .cm-meta-label { font-size:10px; color:var(--cm-muted); display:flex; align-items:center; gap:4px; }
#cm-app .cm-meta-value { font-size:12px; font-weight:600; color:var(--cm-text); }
#cm-app .cm-meta-item.is-expired .cm-meta-value { color: var(--cm-red); }
#cm-app .cm-muted { color:#94a3b8; font-weight:400; }

/* ===== Panel dokumen (COA / MSDS) ===== */
#cm-app .cm-doc-grid { display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:10px; }
#cm-app .cm-doc-panel {
    border:1px solid var(--cm-line); border-radius:12px; padding:10px 11px; background:#fff;
    display:flex; flex-direction:column; gap:8px; min-width:0;
}
#cm-app .cm-doc-panel.is-empty { border-style:dashed; background:#fbfcfe; }
#cm-app .cm-doc-panel.has-file { background:#fbfdff; border-color:#dbe7f8; }
#cm-app .cm-doc-panel-head { display:flex; align-items:center; justify-content:space-between; gap:6px; }
#cm-app .cm-doc-title { display:inline-flex; align-items:center; gap:6px; font-size:11px; font-weight:800; letter-spacing:.04em; color:var(--cm-text); }
#cm-app .cm-doc-icon {
    width:22px; height:22px; border-radius:7px; background:var(--cm-accent-soft); color:var(--cm-accent);
    display:inline-flex; align-items:center; justify-content:center; font-size:11px;
}
#cm-app .cm-doc-state {
    font-size:10px; font-weight:600; color:var(--cm-muted); background:#f1f5f9;
    padding:2px 7px; border-radius:999px;
}
#cm-app .cm-doc-version {
    font-size:10px; font-weight:800; color:var(--cm-green); background:var(--cm-green-soft);
    padding:2px 7px; border-radius:999px;
}
#cm-app .cm-doc-empty-text { font-size:11px; color:var(--cm-muted); }
#cm-app .cm-doc-file {
    display:flex; align-items:center; gap:7px; padding:6px 8px; background:#fff;
    border:1px solid #e4ecf7; border-radius:8px; min-width:0;
}
#cm-app .cm-doc-file > i { color:var(--cm-accent); font-size:13px; flex:0 0 auto; }
#cm-app .cm-doc-file-meta { min-width:0; display:flex; flex-direction:column; gap:1px; }
#cm-app .cm-doc-filename { font-size:11.5px; font-weight:600; color:var(--cm-text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
#cm-app .cm-doc-size { font-size:10.5px; color:var(--cm-muted); }
#cm-app .cm-doc-panel-actions { display:flex; gap:5px; flex-wrap:wrap; margin-top:auto; }

/* ===== Buttons ===== */
#cm-app .cm-btn {
    border:1px solid var(--cm-line); background:#fff; color:var(--cm-text); border-radius:8px;
    padding:6px 10px; font-size:11.5px; font-weight:600; cursor:pointer; transition:all .14s;
    display:inline-flex; align-items:center; justify-content:center; gap:5px; white-space:nowrap;
}
#cm-app .cm-btn:hover { border-color:var(--cm-accent); color:var(--cm-accent); background:var(--cm-accent-soft); }
#cm-app .cm-btn.primary { background:var(--cm-accent); border-color:var(--cm-accent); color:#fff; }
#cm-app .cm-btn.primary:hover { background:var(--cm-accent-hover); border-color:var(--cm-accent-hover); color:#fff; }
#cm-app .cm-btn.cm-btn-block { width:100%; padding:7px 10px; }
#cm-app .cm-btn:disabled { opacity:.55; cursor:not-allowed; }

#cm-app .cm-empty { padding:36px 16px; text-align:center; color:var(--cm-muted); font-size:13px; }
#cm-app .cm-placeholder {
    padding:36px 16px; font-size:13px; margin-top:2px;
    border:1px dashed #dbe3ee; border-radius:14px; background:#fbfcfe;
}
#cm-app .cm-placeholder i { font-size:24px; display:block; margin-bottom:8px; opacity:.45; }
#cm-app .cm-pager {
    display:flex; align-items:center; justify-content:center; gap:14px;
    margin-top:14px; font-size:12.5px; color:var(--cm-muted);
}
#cm-app #cm-alert .cm-note {
    padding:10px 14px; border-radius:11px; font-size:13px; margin-bottom:12px;
}
#cm-app #cm-alert .cm-note.ok { background:var(--cm-green-soft); color:var(--cm-green); border:1px solid #bbf7d0; }
#cm-app #cm-alert .cm-note.err { background:var(--cm-red-soft); color:var(--cm-red); border:1px solid #fecaca; }
#cm-app #cm-alert .cm-note.info { background:var(--cm-accent-soft); color:var(--cm-accent); border:1px solid #c7dbfc; }

@media (max-width: 820px) {
    #cm-app .cm-batch-grid { grid-template-columns: 1fr; }
    #cm-app .cm-selector-grid { grid-template-columns: 1fr; }
    #cm-app .cm-doc-grid { grid-template-columns: 1fr; }
}

/* ===== Modals (di luar #cm-app) ===== */
/* Netralkan pseudo-element centering Bootstrap lama (codebase) yang mendorong modal ke bawah */
.modal-dialog.cm-modal-dialog {
    display: flex;
    flex-direction: column;
    justify-content: center;
    min-height: calc(100vh - 2rem);
    margin: 1rem auto !important;
    overflow: visible;
}
.modal-dialog.cm-modal-dialog::before {
    content: none !important;
    display: none !important;
}
.cm-modal-shell { border:0 !important; border-radius:16px !important; overflow:hidden; box-shadow:0 18px 50px rgba(15,23,42,.18) !important; font-family:inherit; color:#0f172a; }
.cm-modal-head { padding:16px 20px !important; border-bottom:1px solid #e7ecf3 !important; display:flex; align-items:center; justify-content:space-between; gap:12px; }
.cm-modal-title-group { display:flex; align-items:center; gap:11px; min-width:0; }
.cm-modal-icon { width:38px; height:38px; border-radius:11px; background:#eff6ff; color:#2563eb; display:inline-flex; align-items:center; justify-content:center; font-size:16px; flex:0 0 auto; }
.cm-modal-head .modal-title { font-size:15px; font-weight:700; margin:0; }
.cm-modal-sub { font-size:11.5px; color:#64748b; margin-top:2px; }
.cm-modal-body { padding: 18px 20px !important; }
.cm-modal-foot { padding: 12px 20px !important; border-top: 1px solid #e7ecf3 !important; background:#fbfcfe; gap:8px; }
.cm-modal-shell .cm-field-label {
    display: block; width: auto; text-align: left; cursor: default;
    border: 0; margin: 0 0 6px; padding: 0;
    font-size: 12.5px; font-weight: 700; line-height: 1.3; color: #0f172a;
}
.cm-modal-shell .cm-field-hint { font-size: 11px; color: #64748b; margin-top: 5px; display: block; text-align: left; }
.cm-modal-shell .cm-check { color: #475569; text-align: left; margin: 0; }
.cm-required { color:#dc2626; }
.cm-optional { font-weight:400; color:#94a3b8; }
.cm-input { border:1px solid #dbe3ee !important; border-radius:9px !important; font-size:13px !important; padding:8px 11px !important; box-shadow:none !important; }
.cm-input:focus { border-color:#2563eb !important; box-shadow:0 0 0 3px rgba(37,99,235,.12) !important; }
.cm-textarea { resize:vertical; min-height:64px; }
.cm-secondary-btn { border:1px solid #e7ecf3; background:#fff; color:#0f172a; border-radius:9px; padding:8px 14px; font-size:12.5px; font-weight:600; cursor:pointer; }
.cm-secondary-btn:hover { border-color:#cbd5e1; background:#f8fafc; }
.cm-submit-btn {
    border:1px solid #2563eb; background:#2563eb; color:#fff; border-radius:9px; padding:8px 15px;
    font-size:12.5px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px;
}
.cm-submit-btn:hover { background:#1d4ed8; border-color:#1d4ed8; }
.cm-submit-btn:disabled { opacity:.65; cursor:not-allowed; }

#cmUploadModal .cm-up-summary {
    background:#f8fafc; border:1px solid #eef2f7; border-radius:11px; padding:10px 12px; margin-bottom:12px;
    display:flex; flex-direction:column; gap:6px;
}
#cmUploadModal .cm-up-summary-row { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; font-size:12px; }
#cmUploadModal .cm-up-summary-row > span { color:#64748b; flex:0 0 auto; }
#cmUploadModal .cm-up-summary-row > strong { color:#0f172a; font-weight:700; text-align:right; word-break:break-word; }
.cm-alert { display:flex; gap:8px; align-items:flex-start; padding:9px 11px; border-radius:10px; font-size:12px; margin-bottom:12px; line-height:1.45; }
.cm-alert-warn { background:#fffbeb; border:1px solid #fde68a; color:#92400e; }
.cm-alert-err { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; }
#cmUploadModal .cm-dropzone {
    display:flex; flex-direction:column; align-items:center; justify-content:center; gap:5px; text-align:center;
    padding:22px 14px; margin-bottom:12px; border:1.5px dashed #cbd5e1; border-radius:12px;
    background:#fbfcfe; cursor:pointer; transition:all .14s; color:#64748b;
}
#cmUploadModal .cm-dropzone:hover,
#cmUploadModal .cm-dropzone.is-dragover { border-color:#2563eb; background:#eff6ff; color:#2563eb; }
#cmUploadModal .cm-dropzone > i { font-size:24px; }
#cmUploadModal .cm-dropzone-title { font-size:12.5px; font-weight:600; color:inherit; }
#cmUploadModal .cm-dropzone-hint { font-size:11px; color:#94a3b8; }
.cm-file-selected {
    display:flex; align-items:center; gap:9px; padding:10px 11px; margin-bottom:12px;
    border:1px solid #cfe0f8; border-radius:11px; background:#f8fbff;
}
.cm-file-selected > i { font-size:19px; color:#2563eb; flex:0 0 auto; }
.cm-file-selected-meta { min-width:0; flex:1; display:flex; flex-direction:column; gap:1px; }
.cm-file-selected-meta strong { font-size:12.5px; font-weight:600; color:#0f172a; word-break:break-word; }
.cm-file-selected-meta span { font-size:11px; color:#64748b; }
.cm-file-clear {
    width:26px; height:26px; border-radius:8px; border:1px solid #e7ecf3; background:#fff;
    color:#64748b; cursor:pointer; flex:0 0 auto;
}
.cm-file-clear:hover { color:#dc2626; border-color:#fecaca; background:#fef2f2; }

/* History modal table */
.cm-history-table { font-size:12px; }
.cm-history-table thead th {
    background:#fbfcfe; color:#64748b; font-size:10.5px; text-transform:uppercase; letter-spacing:.04em;
    font-weight:700; padding:10px 12px; border-bottom:1px solid #e7ecf3 !important; white-space:nowrap;
}
.cm-history-table tbody td { padding:10px 12px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
.cm-history-table tbody tr:last-child td { border-bottom:0; }
.cm-hist-badge { display:inline-block; font-size:10px; font-weight:700; padding:3px 7px; border-radius:999px; }
.cm-hist-badge.active { background:#ecfdf3; color:#15803d; }
.cm-hist-badge.inactive { background:#f1f5f9; color:#64748b; }
.cm-hist-dl {
    border:1px solid #e7ecf3; background:#fff; color:#0f172a; border-radius:8px; padding:5px 9px;
    font-size:11px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:5px;
}
.cm-hist-dl:hover { border-color:#2563eb; color:#2563eb; background:#eff6ff; }
.cm-hist-locked { color:#94a3b8; font-size:11px; white-space:nowrap; }
</style>

@push('scripts')
<script src="{{ asset('js/superuser/utility/product-coa-msds.js') }}?v=5"></script>
@endpush
@endsection
