(function () {
    'use strict';

    var app = document.getElementById('cm-app');
    if (!app) return;

    var base = app.dataset.urlBase;
    var statusUrl = app.dataset.urlStatus;
    var brandsUrl = app.dataset.urlBrands || (base + '/brands');
    var csrf = app.dataset.csrf;
    var jq = window.jQuery;

    var state = {
        enabled: true,
        canUpload: false,
        maxSizeKb: 20480,
        allowedMimes: ['pdf'],
        docTypes: { coa: 'COA', msds: 'MSDS' },
        brand: '',
        product: null,
        showInactive: false,
        showOutOfStock: false,
        page: 1,
        perPage: 10
    };

    function qs(sel, root) { return (root || document).querySelector(sel); }
    function qsa(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
    function esc(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }
    function escAttr(v) {
        return esc(v).replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
    function formatBytes(bytes) {
        bytes = parseInt(bytes, 10) || 0;
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB';
        if (bytes >= 1024) return Math.round(bytes / 1024) + ' KB';
        return bytes + ' B';
    }
    function formatQty(v) {
        var n = parseFloat(v);
        if (isNaN(n)) return String(v);
        return String(Math.round(n * 100) / 100).replace('.', ',');
    }
    function showAlert(msg, type) {
        var el = qs('#cm-alert');
        el.innerHTML = msg ? '<div class="cm-note ' + (type || 'info') + '">' + esc(msg) + '</div>' : '';
    }
    function humanError(res) {
        if (res && res.errors) {
            var first = null;
            Object.keys(res.errors).some(function (key) {
                var arr = res.errors[key];
                if (arr && arr.length) { first = arr[0]; return true; }
                return false;
            });
            if (first) return first;
        }
        return (res && res.message) ? res.message : 'Terjadi kesalahan.';
    }
    function api(url, opts) {
        opts = opts || {};
        opts.headers = Object.assign({ 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, opts.headers || {});
        if (opts.body instanceof FormData) {
            delete opts.headers['Content-Type'];
        }
        return fetch(url, opts).then(function (r) {
            return r.json().catch(function () {
                return { success: false, message: 'Respons server tidak valid.' };
            }).then(function (j) {
                j.__status = r.status;
                return j;
            });
        });
    }
    function post(url, data) {
        var isForm = data instanceof FormData;
        return api(url, {
            method: 'POST',
            body: isForm ? data : new URLSearchParams(data),
            headers: isForm ? {} : { 'Content-Type': 'application/x-www-form-urlencoded' }
        });
    }

    /* ================= STATUS ================= */

    function loadStatus() {
        api(statusUrl).then(function (res) {
            if (!res || !res.success) return;
            state.enabled = !!res.enabled;
            state.canUpload = !!res.can_upload;
            state.maxSizeKb = res.max_size_kb || 20480;
            state.allowedMimes = res.allowed_mimes || ['pdf'];
            state.docTypes = res.doc_types || state.docTypes;
            renderDetail();
        }).catch(function () {});
    }

    /* ================= BRAND & PRODUCT SELECTORS (Select2) ================= */

    function bindSelectEvents() {
        if (!jq) return;

        jq('#cm-filter-brand').off('change.cm').on('change.cm', function () {
            state.brand = this.value || '';
            state.product = null;
            state.page = 1;
            showAlert('');
            initProductSelect();
            renderDetail();
        });

        jq('#cm-filter-product')
            .off('select2:select.cm').on('select2:select.cm', function (e) {
                var data = e.params && e.params.data ? e.params.data : null;
                if (data && data.id) loadProduct(data.id);
            })
            .off('select2:unselect.cm select2:clear.cm').on('select2:unselect.cm select2:clear.cm', function () {
                state.product = null;
                renderDetail();
            });
    }

    function initBrandSelect() {
        if (!jq || !jq.fn.select2) {
            showAlert('Komponen Select2 tidak tersedia. Muat ulang halaman.', 'err');
            return;
        }
        var select = qs('#cm-filter-brand');
        if (jq(select).hasClass('select2-hidden-accessible')) jq(select).select2('destroy');
        jq(select).select2({
            width: '100%',
            placeholder: 'Pilih brand...',
            allowClear: true,
            dropdownParent: jq(app)
        });
    }

    function formatProductOption(item) {
        if (!item.id) return esc(item.text || '');
        if (!item.code && !item.name) return esc(item.text || '');
        var meta = [];
        if (item.brand_name) meta.push(item.brand_name);
        meta.push((item.batch_count != null ? item.batch_count : 0) + ' batch');
        meta.push((item.document_count != null ? item.document_count : 0) + ' dokumen aktif');
        return '<div class="cm-opt">' +
            '<div class="cm-opt-title">' + esc(item.code || '') + (item.name ? ' — ' + esc(item.name) : '') + '</div>' +
            '<div class="cm-opt-meta">' + esc(meta.join(' · ')) + '</div>' +
            '</div>';
    }

    function formatProductSelection(item) {
        if (!item || !item.id) return esc((item && item.text) || '');
        if (item.code || item.name) {
            return esc((item.code || '') + (item.name ? ' — ' + item.name : ''));
        }
        return esc(item.text || '');
    }

    function initProductSelect() {
        if (!jq || !jq.fn.select2) return;
        var select = qs('#cm-filter-product');
        if (jq(select).hasClass('select2-hidden-accessible')) jq(select).select2('destroy');
        select.innerHTML = '<option></option>';
        select.disabled = !state.brand;

        var config = {
            width: '100%',
            placeholder: state.brand ? 'Cari kode / nama / alias produk...' : 'Pilih brand terlebih dahulu',
            allowClear: !!state.brand,
            dropdownParent: jq(app),
            templateResult: formatProductOption,
            templateSelection: formatProductSelection,
            escapeMarkup: function (m) { return m; },
            language: {
                searching: function () { return 'Mencari produk...'; },
                noResults: function () { return 'Produk tidak ditemukan'; }
            }
        };

        if (state.brand) {
            config.ajax = {
                url: base + '/products',
                dataType: 'json',
                delay: 300,
                cache: true,
                data: function (params) {
                    return { q: params.term || '', brand: state.brand };
                },
                processResults: function (res) {
                    var rows = (res && res.success && res.data) ? res.data : [];
                    return {
                        results: rows.map(function (p) {
                            return {
                                id: p.id,
                                text: (p.code || '') + ' — ' + (p.name || ''),
                                code: p.code,
                                name: p.name,
                                brand_name: p.brand_name,
                                batch_count: p.batch_count,
                                document_count: p.document_count
                            };
                        })
                    };
                }
            };
        }

        jq(select).select2(config);
    }

    function loadBrands() {
        api(brandsUrl).then(function (res) {
            if (!res || !res.success) {
                showAlert('Gagal memuat daftar brand.', 'err');
                return;
            }
            var select = qs('#cm-filter-brand');
            var html = '<option></option>';
            (res.data || []).forEach(function (brand) {
                html += '<option value="' + escAttr(brand) + '">' + esc(brand) + '</option>';
            });
            select.innerHTML = html;
            initBrandSelect();
            initProductSelect();
        }).catch(function () {
            showAlert('Gagal memuat daftar brand. Coba refresh halaman.', 'err');
        });
    }

    function loadProduct(id) {
        if (!id) return;
        api(base + '/product?id=' + encodeURIComponent(id) + '&include_inactive=1').then(function (res) {
            if (!res || !res.success) {
                showAlert(humanError(res), 'err');
                return;
            }
            state.product = res.data;
            state.page = 1;
            showAlert('');
            renderDetail();
        }).catch(function () {
            showAlert('Gagal memuat produk. Coba lagi.', 'err');
        });
    }

    /* ================= DETAIL ================= */

    function renderDetail() {
        var detail = qs('#cm-detail');
        var placeholder = qs('#cm-placeholder');
        var placeholderText = qs('#cm-placeholder-text');
        var actions = qs('#cm-detail-actions');

        if (!state.product) {
            detail.hidden = true;
            placeholder.hidden = false;
            if (placeholderText) {
                placeholderText.textContent = state.brand
                    ? 'Pilih produk dari dropdown untuk mengelola dokumen COA/MSDS-nya.'
                    : 'Pilih brand lalu pilih produk untuk mengelola dokumen COA/MSDS-nya.';
            }
            return;
        }

        detail.hidden = false;
        placeholder.hidden = true;

        qs('#cm-p-code').textContent = state.product.code || '';
        qs('#cm-p-name').textContent = state.product.name || '';
        qs('#cm-p-brand').textContent = state.product.brand_name || '';

        var btns = '';
        if (state.canUpload) {
            btns += '<button type="button" class="cm-btn" id="cm-btn-sync"><i class="fa fa-refresh"></i> Sync batch dari receiving</button>';
            btns += '<button type="button" class="cm-btn primary" id="cm-btn-add-batch"><i class="fa fa-plus"></i> Tambah batch</button>';
        }
        actions.innerHTML = btns;

        if (state.canUpload) {
            qs('#cm-btn-sync').addEventListener('click', syncBatches);
            qs('#cm-btn-add-batch').addEventListener('click', function () { openBatchModal(); });
        }

        renderBatches();
    }

    function renderBatches() {
        var grid = qs('#cm-batch-list');
        var empty = qs('#cm-batch-empty');
        var pager = qs('#cm-batch-pager');
        var countEl = qs('#cm-batch-count');
        var all = (state.product && state.product.batches) || [];

        // Default: batch aktif DAN estimasi masih ada stock.
        // est_in_stock null = tidak ada data receiving -> tetap tampil.
        var visible = all.filter(function (b) {
            var activeOk = state.showInactive || b.status === 1;
            var stockOk = state.showOutOfStock || b.est_in_stock !== false;
            return activeOk && stockOk;
        });

        var total = visible.length;
        var pages = Math.max(1, Math.ceil(total / state.perPage));
        if (state.page > pages) state.page = pages;
        if (state.page < 1) state.page = 1;

        var start = (state.page - 1) * state.perPage;
        var rows = visible.slice(start, start + state.perPage);

        if (countEl) {
            var hiddenEst = all.filter(function (b) { return b.est_in_stock === false; }).length;
            countEl.textContent = total + ' batch' +
                (state.showInactive ? ' (termasuk nonaktif)' : ' aktif') +
                (hiddenEst && !state.showOutOfStock ? ' · ' + hiddenEst + ' estimasi habis disembunyikan' : '');
        }

        if (!total) {
            grid.innerHTML = '';
            empty.hidden = false;
            empty.innerHTML = (all.length && !state.showOutOfStock)
                ? 'Semua batch untuk produk ini estimasi sudah habis stock-nya. Centang <b>Tampilkan estimasi habis</b> untuk melihatnya.'
                : (all.length && !state.showInactive
                    ? 'Semua batch sedang nonaktif. Centang <b>Tampilkan batch nonaktif</b> untuk melihatnya.'
                    : 'Belum ada batch untuk produk ini. Klik <b>Sync dari receiving</b> atau <b>Tambah batch</b>.');
            if (pager) pager.hidden = true;
            return;
        }
        empty.hidden = true;

        grid.innerHTML = rows.map(renderBatchCard).join('');

        qsa('[data-act]', grid).forEach(function (btn) {
            btn.addEventListener('click', function () {
                handleRowAction(btn.dataset.act, btn.dataset);
            });
        });

        if (pages > 1 && pager) {
            pager.hidden = false;
            qs('#cm-page-info').textContent = 'Hal ' + state.page + ' / ' + pages +
                ' · ' + (start + 1) + '–' + Math.min(start + state.perPage, total) + ' dari ' + total;
            qs('#cm-page-prev').disabled = state.page <= 1;
            qs('#cm-page-next').disabled = state.page >= pages;
        } else if (pager) {
            pager.hidden = true;
        }
    }

    function renderBatchCard(b) {
        var docsByType = {};
        (b.documents || []).forEach(function (d) { docsByType[d.doc_type] = d; });

        var inactive = b.status !== 1;
        var outOfStock = b.est_in_stock === false;

        var badges = '';
        if (inactive) badges += '<span class="cm-tag cm-tag-muted">Nonaktif</span>';
        if (outOfStock) badges += '<span class="cm-tag cm-tag-amber" title="Estimasi stock habis (FIFO)">Estimasi habis</span>';

        var expiredTxt = b.expired_human
            ? esc(b.expired_human) + (b.is_expired ? ' <span class="cm-tag cm-tag-red">Expired</span>' : '')
            : '<span class="cm-muted">—</span>';
        var receivedTxt = b.received_human ? esc(b.received_human) : '<span class="cm-muted">—</span>';
        var estTxt = (b.est_remaining !== null && b.est_remaining !== undefined)
            ? '± ' + esc(formatQty(b.est_remaining))
            : '<span class="cm-muted">—</span>';
        var rawHtml = (b.no_batch_raw && b.no_batch_raw !== b.no_batch)
            ? '<div class="cm-batch-raw" title="Nilai asli dari receiving">Raw: ' + esc(b.no_batch_raw) + '</div>'
            : '';

        var actions = '';
        if (state.canUpload) {
            var toggleLabel = inactive ? 'Aktifkan' : 'Sembunyikan';
            var toggleIcon = inactive ? 'fa-eye' : 'fa-eye-slash';
            actions =
                '<button type="button" class="cm-card-action" data-act="edit-batch" data-batch="' + b.id + '" title="Edit tanggal expired">' +
                    '<i class="fa fa-pencil"></i><span>Edit Expired</span>' +
                '</button>' +
                '<button type="button" class="cm-card-action" data-act="toggle-batch" data-batch="' + b.id + '" data-status="' + (inactive ? 1 : 0) + '" title="' + (inactive ? 'Tampilkan kembali batch ini' : 'Sembunyikan batch ini') + '">' +
                    '<i class="fa ' + toggleIcon + '"></i><span>' + toggleLabel + '</span>' +
                '</button>';
        }

        var docPanels = Object.keys(state.docTypes || {}).map(function (type) {
            return renderDocPanel(b, docsByType[type], type);
        }).join('');

        return '<article class="cm-batch-card' + (inactive ? ' is-inactive' : '') + (outOfStock ? ' is-out' : '') + '">' +
            '<div class="cm-batch-head">' +
                '<div class="cm-batch-ident">' +
                    '<div class="cm-batch-caption">Kode Batch</div>' +
                    '<div class="cm-batch-no">' + esc(b.no_batch) + '</div>' +
                    (badges ? '<div class="cm-batch-tags">' + badges + '</div>' : '') +
                    rawHtml +
                '</div>' +
                (actions ? '<div class="cm-batch-actions">' + actions + '</div>' : '') +
            '</div>' +
            '<div class="cm-batch-meta">' +
                '<div class="cm-meta-item">' +
                    '<span class="cm-meta-label"><i class="fa fa-calendar-check-o"></i> Tgl Terima</span>' +
                    '<span class="cm-meta-value">' + receivedTxt + '</span>' +
                '</div>' +
                '<div class="cm-meta-item' + (b.is_expired ? ' is-expired' : '') + '">' +
                    '<span class="cm-meta-label"><i class="fa fa-calendar-times-o"></i> Expired</span>' +
                    '<span class="cm-meta-value">' + expiredTxt + '</span>' +
                '</div>' +
                '<div class="cm-meta-item">' +
                    '<span class="cm-meta-label"><i class="fa fa-cubes"></i> Estimasi Sisa</span>' +
                    '<span class="cm-meta-value">' + estTxt + '</span>' +
                '</div>' +
            '</div>' +
            '<div class="cm-doc-grid">' + docPanels + '</div>' +
        '</article>';
    }

    function renderDocPanel(batch, d, type) {
        var label = state.docTypes[type] || String(type).toUpperCase();
        var icon = type === 'coa' ? 'fa-file-text-o' : (type === 'msds' ? 'fa-shield' : 'fa-file-o');
        var doc = (d && d.has_file) ? d.document : null;

        if (!doc) {
            return '<div class="cm-doc-panel is-empty">' +
                '<div class="cm-doc-panel-head">' +
                    '<span class="cm-doc-title"><span class="cm-doc-icon"><i class="fa ' + icon + '"></i></span>' + esc(label) + '</span>' +
                    '<span class="cm-doc-state">Belum ada</span>' +
                '</div>' +
                '<div class="cm-doc-empty-text">Dokumen ' + esc(label) + ' belum tersedia.</div>' +
                (state.canUpload
                    ? '<button type="button" class="cm-btn primary cm-btn-block" data-act="upload" data-batch="' + batch.id + '" data-type="' + escAttr(type) + '">' +
                        '<i class="fa fa-cloud-upload"></i> Unggah ' + esc(label) +
                      '</button>'
                    : '') +
            '</div>';
        }

        return '<div class="cm-doc-panel has-file">' +
            '<div class="cm-doc-panel-head">' +
                '<span class="cm-doc-title"><span class="cm-doc-icon"><i class="fa ' + icon + '"></i></span>' + esc(label) + '</span>' +
                '<span class="cm-doc-version">v' + esc(doc.version) + '</span>' +
            '</div>' +
            '<div class="cm-doc-file" title="' + escAttr(doc.filename || '') + '">' +
                '<i class="fa fa-file-o"></i>' +
                '<div class="cm-doc-file-meta">' +
                    '<span class="cm-doc-filename">' + esc(doc.filename || '') + '</span>' +
                    '<span class="cm-doc-size">' + esc(doc.size_human || '') + '</span>' +
                '</div>' +
            '</div>' +
            '<div class="cm-doc-panel-actions">' +
                '<button type="button" class="cm-btn" data-act="view" data-id="' + doc.id + '" title="Lihat ' + escAttr(doc.filename || '') + '">' +
                    '<i class="fa fa-eye"></i> Lihat' +
                '</button>' +
                (state.canUpload
                    ? '<button type="button" class="cm-btn" data-act="upload" data-batch="' + batch.id + '" data-type="' + escAttr(type) + '">' +
                        '<i class="fa fa-refresh"></i> Ganti' +
                      '</button>'
                    : '') +
                '<button type="button" class="cm-btn" data-act="history" data-batch="' + batch.id + '" data-type="' + escAttr(type) + '">' +
                    '<i class="fa fa-history"></i> Riwayat' +
                '</button>' +
            '</div>' +
        '</div>';
    }

    function handleRowAction(act, ds) {
        if (act === 'view') {
            window.open(base + '/documents/' + ds.id + '/download', '_blank');
        } else if (act === 'history') {
            openHistory(parseInt(ds.batch, 10), ds.type);
        } else if (act === 'upload') {
            openUpload(parseInt(ds.batch, 10), ds.type);
        } else if (act === 'edit-batch') {
            openBatchModal(parseInt(ds.batch, 10));
        } else if (act === 'toggle-batch') {
            toggleBatchStatus(parseInt(ds.batch, 10), parseInt(ds.status, 10));
        }
    }

    function toggleBatchStatus(batchId, newStatus) {
        if (!state.product) return;
        post(base + '/product/batch-status', {
            product_id: state.product.id,
            batch_id: batchId,
            status: newStatus
        }).then(function (res) {
            if (!res || !res.success) {
                showAlert(humanError(res), 'err');
                return;
            }
            if (res.data) state.product = res.data;
            renderDetail();
            showAlert(res.message || 'Status batch diperbarui.', 'ok');
        }).catch(function () {
            showAlert('Gagal mengubah status batch. Coba lagi.', 'err');
        });
    }

    /* ================= BATCH ================= */

    var batchModalEl = new bootstrap.Modal('#cmBatchModal');

    function findBatch(id) {
        var batches = (state.product && state.product.batches) || [];
        for (var i = 0; i < batches.length; i++) {
            if (parseInt(batches[i].id, 10) === parseInt(id, 10)) return batches[i];
        }
        return null;
    }

    function openBatchModal(batchId) {
        var b = batchId ? findBatch(batchId) : null;
        qs('#cm-batch-id').value = b ? b.id : '';
        qs('#cm-batch-no').value = b ? b.no_batch : '';
        qs('#cm-batch-no').readOnly = !!b;
        qs('#cm-batch-expired').value = b && b.expired_date ? b.expired_date : '';
        qs('#cmBatchTitle').textContent = b ? 'Edit Batch' : 'Tambah Batch';
        qs('#cmBatchSub').textContent = b
            ? 'Ubah tanggal expired untuk batch ' + b.no_batch + '.'
            : 'Catat nomor batch untuk produk terpilih.';
        batchModalEl.show();
    }

    qs('#cm-batch-save').addEventListener('click', function () {
        if (!state.product) return;
        var noBatch = qs('#cm-batch-no').value.trim();
        if (!noBatch) {
            showAlert('Nomor batch wajib diisi.', 'err');
            return;
        }
        var btn = qs('#cm-batch-save');
        btn.disabled = true;
        post(base + '/product/save-batch', {
            product_id: state.product.id,
            no_batch: noBatch,
            expired_date: qs('#cm-batch-expired').value || ''
        }).then(function (res) {
            btn.disabled = false;
            if (!res || !res.success) {
                showAlert(humanError(res), 'err');
                return;
            }
            batchModalEl.hide();
            reloadProduct(function () { showAlert(res.message || 'Batch tersimpan.', 'ok'); });
        }).catch(function () {
            btn.disabled = false;
            showAlert('Gagal menyimpan batch. Coba lagi.', 'err');
        });
    });

    function syncBatches() {
        if (!state.product) return;
        var btn = qs('#cm-btn-sync');
        btn.disabled = true;
        post(base + '/product/sync-batches', { product_id: state.product.id }).then(function (res) {
            btn.disabled = false;
            if (!res || !res.success) {
                showAlert(humanError(res), 'err');
                return;
            }
            showAlert(res.message || 'Sinkronisasi selesai.', 'ok');
            reloadProduct();
        }).catch(function () {
            btn.disabled = false;
            showAlert('Sinkronisasi gagal. Coba lagi.', 'err');
        });
    }

    /* ================= UPLOAD ================= */

    var uploadModalEl = new bootstrap.Modal('#cmUploadModal');
    var upContext = { batchId: null, docType: null, existing: false, file: null };
    var uploadFileInput = qs('#cm-up-file');
    var uploadDropzone = qs('#cm-up-dropzone');

    function setUpError(msg) {
        var el = qs('#cm-up-error');
        if (!msg) {
            el.hidden = true;
            el.innerHTML = '';
            return;
        }
        el.hidden = false;
        el.innerHTML = '<i class="fa fa-exclamation-circle"></i><div>' + esc(msg) + '</div>';
    }

    function resetUploadFile() {
        upContext.file = null;
        var info = qs('#cm-up-file-info');
        if (info) info.hidden = true;
        if (uploadFileInput) uploadFileInput.value = '';
        if (uploadDropzone) {
            uploadDropzone.hidden = false;
            uploadDropzone.classList.remove('is-dragover');
        }
    }

    function validateFile(file) {
        var allowed = (state.allowedMimes || []).map(function (x) { return String(x).toLowerCase(); });
        var name = file.name || '';
        var m = /\.([^.]+)$/.exec(name);
        var ext = m ? m[1].toLowerCase() : '';
        if (allowed.length && allowed.indexOf(ext) === -1) {
            return 'Tipe file .' + (ext || '?') + ' tidak diizinkan. Gunakan: ' + allowed.join(', ').toUpperCase() + '.';
        }
        var maxBytes = (parseInt(state.maxSizeKb, 10) || 20480) * 1024;
        if (file.size > maxBytes) {
            return 'Ukuran file ' + formatBytes(file.size) + ' melebihi batas ' + formatBytes(maxBytes) + '.';
        }
        return '';
    }

    function selectUploadFile(file) {
        setUpError('');
        if (!file) {
            resetUploadFile();
            return;
        }
        var err = validateFile(file);
        if (err) {
            resetUploadFile();
            setUpError(err);
            return;
        }
        upContext.file = file;
        qs('#cm-up-file-name').textContent = file.name || 'file';
        qs('#cm-up-file-size').textContent = formatBytes(file.size);
        qs('#cm-up-file-info').hidden = false;
        uploadDropzone.hidden = true;
    }

    function openUpload(batchId, docType) {
        var b = findBatch(batchId);
        if (!b) return;
        var docs = {};
        (b.documents || []).forEach(function (d) { docs[d.doc_type] = d; });
        var existing = !!(docs[docType] && docs[docType].has_file);
        upContext = { batchId: batchId, docType: docType, existing: existing, file: null };

        var label = state.docTypes[docType] || String(docType).toUpperCase();
        var allowed = (state.allowedMimes || []).map(function (x) { return String(x).toUpperCase(); });

        qs('#cm-up-batch-id').value = batchId;
        qs('#cm-up-doc-type').value = docType;
        qs('#cmUploadTitle').textContent = (existing ? 'Ganti Dokumen ' : 'Unggah Dokumen ') + label;
        qs('#cm-up-save-label').textContent = existing ? 'Ganti Dokumen' : 'Unggah Dokumen';
        qs('#cm-up-product').textContent = (state.product.code || '') + (state.product.name ? ' — ' + state.product.name : '');
        qs('#cm-up-batch').textContent = b.no_batch;
        qs('#cm-up-type').textContent = label;
        qs('#cm-up-warn').hidden = !existing;
        qs('#cm-up-notes').value = '';
        qs('#cm-up-formats').textContent = 'Format: ' + allowed.join(', ') + ' · maks ' + Math.round(state.maxSizeKb / 1024) + ' MB';

        resetUploadFile();
        setUpError('');
        uploadModalEl.show();
    }

    uploadFileInput.addEventListener('change', function () {
        var file = uploadFileInput.files && uploadFileInput.files[0] ? uploadFileInput.files[0] : null;
        if (file) selectUploadFile(file);
    });

    uploadDropzone.addEventListener('dragover', function (e) {
        e.preventDefault();
        uploadDropzone.classList.add('is-dragover');
    });
    uploadDropzone.addEventListener('dragleave', function () {
        uploadDropzone.classList.remove('is-dragover');
    });
    uploadDropzone.addEventListener('drop', function (e) {
        e.preventDefault();
        uploadDropzone.classList.remove('is-dragover');
        var files = e.dataTransfer && e.dataTransfer.files ? e.dataTransfer.files : null;
        if (files && files.length) selectUploadFile(files[0]);
    });

    qs('#cm-up-file-clear').addEventListener('click', function () {
        resetUploadFile();
        setUpError('');
    });

    qs('#cm-up-save').addEventListener('click', function () {
        if (!state.product || !upContext.batchId) return;
        var file = upContext.file || (uploadFileInput.files && uploadFileInput.files[0]);
        if (!file) {
            setUpError('Pilih file dokumen terlebih dahulu.');
            return;
        }
        var err = validateFile(file);
        if (err) {
            setUpError(err);
            return;
        }

        var fd = new FormData();
        fd.append('product_id', state.product.id);
        fd.append('batch_id', upContext.batchId);
        fd.append('doc_type', upContext.docType);
        fd.append('file', file);
        fd.append('notes', qs('#cm-up-notes').value || '');

        var btn = qs('#cm-up-save');
        var labelEl = qs('#cm-up-save-label');
        var originalText = labelEl.textContent;
        btn.disabled = true;
        labelEl.textContent = 'Mengunggah...';
        setUpError('');

        post(base + '/product/upload', fd).then(function (res) {
            btn.disabled = false;
            labelEl.textContent = originalText;
            if (!res || !res.success) {
                setUpError(humanError(res));
                return;
            }
            uploadModalEl.hide();
            state.product = res.data || state.product;
            renderDetail();
            showAlert(upContext.existing
                ? 'Dokumen berhasil diganti. Versi lama tidak dapat diunduh lagi.'
                : 'Dokumen berhasil diunggah.', 'ok');
        }).catch(function () {
            btn.disabled = false;
            labelEl.textContent = originalText;
            setUpError('Unggah gagal. Coba lagi.');
        });
    });

    /* ================= HISTORY ================= */

    var historyModalEl = new bootstrap.Modal('#cmHistoryModal');
    var historyCtx = { batchId: null, docType: null };

    function openHistory(batchId, docType) {
        var b = findBatch(batchId);
        if (!b) return;
        historyCtx = { batchId: batchId, docType: docType };
        qs('#cmHistoryTitle').textContent = 'Riwayat ' + (state.docTypes[docType] || String(docType).toUpperCase()) + ' — Batch ' + b.no_batch;
        qs('#cm-history-rows').innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3">Memuat...</td></tr>';
        historyModalEl.show();

        api(base + '/history?product_id=' + encodeURIComponent(state.product.id) + '&batch_id=' + batchId + '&doc_type=' + encodeURIComponent(docType)).then(function (res) {
            if (!res || !res.success) {
                qs('#cm-history-rows').innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3">' + esc(humanError(res)) + '</td></tr>';
                return;
            }
            var rows = res.data || [];
            if (!rows.length) {
                qs('#cm-history-rows').innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3">Belum ada versi.</td></tr>';
                return;
            }
            qs('#cm-history-rows').innerHTML = rows.map(function (d) {
                var status = d.is_active
                    ? '<span class="cm-hist-badge active">Aktif</span>'
                    : '<span class="cm-hist-badge inactive" title="Versi lama tidak dapat diunduh">Nonaktif</span>';
                var action = d.can_download
                    ? '<button type="button" class="cm-hist-dl" data-dl="' + d.id + '" title="Unduh versi aktif"><i class="fa fa-download"></i> Unduh</button>'
                    : '<span class="cm-hist-locked" title="Versi lama tidak dapat diunduh"><i class="fa fa-lock"></i> Tidak tersedia</span>';
                return '<tr>' +
                    '<td><b>v' + esc(d.version) + '</b></td>' +
                    '<td>' + esc(d.filename || '-') + '</td>' +
                    '<td>' + esc(d.size_human || '-') + '</td>' +
                    '<td>' + esc(d.uploaded_by || '-') + '</td>' +
                    '<td>' + esc(d.uploaded_at || '-') + '</td>' +
                    '<td>' + status + '</td>' +
                    '<td class="text-end">' + action + '</td>' +
                    '</tr>';
            }).join('');

            qsa('[data-dl]', qs('#cm-history-rows')).forEach(function (btn) {
                btn.addEventListener('click', function () {
                    window.open(base + '/documents/' + btn.dataset.dl + '/download?download=1', '_blank');
                });
            });
        }).catch(function () {
            qs('#cm-history-rows').innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3">Gagal memuat riwayat.</td></tr>';
        });
    }

    /* ================= HELPERS ================= */

    function reloadProduct(cb) {
        if (!state.product) {
            if (cb) cb();
            return;
        }
        api(base + '/product?id=' + encodeURIComponent(state.product.id) + '&include_inactive=1').then(function (res) {
            if (res && res.success) {
                state.product = res.data;
                renderDetail();
            }
            if (cb) cb();
        }).catch(function () {
            if (cb) cb();
        });
    }

    /* ================= INIT ================= */

    qs('#cm-show-inactive').addEventListener('change', function () {
        state.showInactive = this.checked;
        state.page = 1;
        renderBatches();
    });

    qs('#cm-show-outofstock').addEventListener('change', function () {
        state.showOutOfStock = this.checked;
        state.page = 1;
        renderBatches();
    });

    qs('#cm-page-prev').addEventListener('click', function () {
        if (state.page > 1) {
            state.page--;
            renderBatches();
        }
    });

    qs('#cm-page-next').addEventListener('click', function () {
        state.page++;
        renderBatches();
    });

    bindSelectEvents();
    loadStatus();
    loadBrands();
})();
