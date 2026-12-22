(function ($) {
    'use strict';

    var BRAND_COLORS = ['#2563eb', '#7c3aed', '#0891b2', '#d97706', '#dc2626', '#059669'];

    var state = {
        data: null,
        activeBrand: null,
        lastFailed: null,
        busy: false
    };

    function modal() {
        return $('#modal-product-documents');
    }

    function baseUrl() {
        return String(modal().data('url-index') || '').replace(/\/+$/, '');
    }

    function csrf() {
        return modal().data('csrf');
    }

    function escapeHtml(value) {
        return $('<div>').text(value === null || value === undefined ? '' : value).html();
    }

    function humanSize(bytes) {
        bytes = parseInt(bytes, 10) || 0;

        if (bytes >= 1048576) {
            return (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB';
        }

        if (bytes >= 1024) {
            return Math.round(bytes / 1024) + ' KB';
        }

        return bytes + ' B';
    }

    function uploadAllowed(data) {
        return !!(data && data.can_upload && data.enabled !== false);
    }

    function acceptAttr(data) {
        var mimes = (data && data.allowed_mimes) || ['pdf'];
        var parts = [];

        mimes.forEach(function (mime) {
            if (mime === 'pdf') {
                parts.push('application/pdf', '.pdf');
            } else {
                parts.push('.' + mime);
            }
        });

        return parts.join(',');
    }

    function alertBox(type, message, retry) {
        var cls = type === 'success' ? 'alert-success' : (type === 'danger' ? 'alert-danger' : 'alert-warning');
        var suffix = retry ? ' <button type="button" class="pd-retry">Coba lagi</button>' : '';

        $('#pd-alert').html(
            '<div class="alert ' + cls + ' alert-dismissable" role="alert">' +
            '<button type="button" class="close" data-dismiss="alert" data-bs-dismiss="alert" aria-label="Close">&times;</button>' +
            escapeHtml(message) + suffix +
            '</div>'
        );
    }

    function findSlot(slotKey) {
        if (!state.data || !state.data.slots) {
            return null;
        }

        for (var i = 0; i < state.data.slots.length; i++) {
            if (state.data.slots[i].slot_key === slotKey) {
                return state.data.slots[i];
            }
        }

        return null;
    }

    function slotFileUrl(slotKey, filename, download) {
        return baseUrl() + '/' + slotKey + '/file?name=' + encodeURIComponent(filename) +
            (download ? '&download=1' : '');
    }

    function driveOnlyFiles(slot) {
        var files = (slot && slot.drive_files) || [];

        return files.filter(function (file) {
            return !file.tracked;
        });
    }

    function versionCount(slot) {
        var driveOnly = driveOnlyFiles(slot).length;
        var total = (slot.versions || 0) + driveOnly;

        if (slot.has_file && total === 0) {
            total = 1;
        }

        return total;
    }

    function activeFileBox(doc) {
        var meta = [];
        meta.push('<span class="pd-ver-chip">Versi ' + doc.version + '</span>');

        if (doc.uploaded_at) {
            meta.push('<span>' + escapeHtml(doc.uploaded_at) + '</span>');
        }

        if (doc.uploaded_by) {
            meta.push('<span class="pd-sep">&middot;</span><span>' + escapeHtml(doc.uploaded_by) + '</span>');
        }

        if (doc.size_human) {
            meta.push('<span class="pd-sep">&middot;</span><span>' + escapeHtml(doc.size_human) + '</span>');
        }

        return '<div class="pd-file-box">' +
            '<div class="pd-active-label"><span class="pd-dot"></span> File aktif</div>' +
            '<div class="pd-file-row-top">' +
            '<span class="pd-file-pdf">PDF</span>' +
            '<div class="pd-file-info">' +
            '<div class="pd-file" title="' + escapeHtml(doc.filename) + '">' + escapeHtml(doc.filename) + '</div>' +
            '<div class="pd-meta-line">' + meta.join('') + '</div>' +
            (doc.synced
                ? '<div class="pd-synced-tag"><i class="fa fa-refresh"></i> Terdeteksi otomatis dari Design Drive</div>'
                : '') +
            '</div>' +
            '<a class="pd-view-active" target="_blank" rel="noopener" title="Lihat file aktif di tab baru" ' +
            'aria-label="Lihat ' + escapeHtml(doc.filename) + '" href="' +
            slotFileUrl(doc.slot_key, doc.filename, false) + '">' +
            '<i class="fa fa-eye"></i><span>Lihat</span></a>' +
            '</div>' +
            '</div>';
    }

    function emptyDropzone(slot, data) {
        if (data.enabled === false) {
            return '<div class="pd-dropzone" style="cursor:default">' +
                '<div class="pd-empty-icon"><i class="fa fa-cloud-upload"></i></div>' +
                '<div class="pd-empty-title">Belum ada dokumen</div>' +
                '<div class="pd-empty-text">Unggah dokumen belum diaktifkan. Hubungi IT.</div>' +
                '</div>';
        }

        if (!data.can_upload) {
            return '<div class="pd-dropzone" style="cursor:default">' +
                '<div class="pd-empty-icon"><i class="fa fa-file-text-o"></i></div>' +
                '<div class="pd-empty-title">Belum ada dokumen</div>' +
                '<div class="pd-empty-text">Dokumen belum diunggah untuk brand ini.</div>' +
                '</div>';
        }

        return '<div class="pd-dropzone" role="button" tabindex="0" data-slot="' + slot.slot_key + '" ' +
            'aria-label="Unggah file untuk ' + escapeHtml(slot.label) + '">' +
            '<div class="pd-empty-icon"><i class="fa fa-cloud-upload"></i></div>' +
            '<div class="pd-empty-title">Belum ada dokumen</div>' +
            '<div class="pd-empty-text">Unggah file ' + escapeHtml(slot.label) + ' agar tim selalu memakai versi terbaru.</div>' +
            '<button type="button" class="btn pd-pick" data-slot="' + slot.slot_key + '">' +
            '<i class="fa fa-upload mr-5"></i>Unggah File PDF</button>' +
            '<div class="pd-dropzone-sub">atau tarik &amp; lepas PDF ke sini &middot; maks ' +
            Math.round((data.max_size_kb || 20480) / 1024) + ' MB</div>' +
            '</div>';
    }

    function replaceDropzone(slot, data) {
        var maxMb = Math.round((data.max_size_kb || 20480) / 1024);

        return '<div class="pd-dropzone pd-dropzone-replace" role="button" tabindex="0" data-slot="' + slot.slot_key + '" ' +
            'aria-label="Ganti file untuk ' + escapeHtml(slot.label) + '">' +
            '<div class="pd-empty-icon"><i class="fa fa-cloud-upload"></i></div>' +
            '<div class="pd-empty-title">Ganti dengan versi baru</div>' +
            '<div class="pd-empty-text">Klik untuk memilih file PDF, atau tarik &amp; lepas ke sini.<br>' +
            'File lama tidak dihapus dan tetap tersimpan di riwayat. Maks ' + maxMb + ' MB.</div>' +
            '</div>';
    }

    function card(slot, data) {
        var doc = slot.document;
        var isPd = slot.doc_type === 'product_list';
        var cls = 'pd-card' + (isPd ? ' doc-pd' : ' doc-pl') + (doc ? '' : ' is-empty');
        var versions = versionCount(slot);

        var head =
            '<div class="pd-card-head">' +
            '<span class="pd-doc-icon"><i class="fa ' + (isPd ? 'fa-list-ul' : 'fa-tags') + '"></i></span>' +
            '<div class="pd-card-title-wrap">' +
            '<span class="pd-card-title">' + escapeHtml(isPd ? 'Product List' : 'Price List') + '</span>' +
            '<span class="pd-card-sub">' + (isPd ? 'Daftar produk' : 'Dokumen harga') + '</span>' +
            '</div>' +
            '<span class="pd-badge ' + (doc ? 'on' : 'off') + '">' +
            (doc ? '<i class="fa fa-check"></i> Aktif' : 'Kosong') + '</span>' +
            '</div>' +
            '<div class="pd-folder"><i class="fa fa-folder-o"></i><span>' + escapeHtml(slot.folder) + '</span></div>';

        var body = '';

        if (doc) {
            body += activeFileBox(doc);

            if (uploadAllowed(data)) {
                body += replaceDropzone(slot, data);
            } else if (data.can_upload) {
                body += '<div class="pd-note">Unggah dokumen belum diaktifkan. Hubungi IT.</div>';
            }

            if (versions > 1) {
                body += '<div class="pd-card-foot">' +
                    '<a href="#" class="pd-foot-link pd-history" data-slot="' + slot.slot_key + '">' +
                    '<i class="fa fa-history"></i> Riwayat versi (' + versions + ')</a></div>';
            }
        } else {
            body += emptyDropzone(slot, data);
        }

        return '<div class="col-md-6 mb-15">' +
            '<div class="' + cls + '" data-slot="' + slot.slot_key + '">' +
            head + body +
            '<div class="pd-progress">' +
            '<div class="pd-progress-text">Mengunggah…</div>' +
            '<div class="progress"><div class="progress-bar bg-success" style="width:0%">0%</div></div>' +
            '</div>' +
            '</div></div>';
    }

    function render(data) {
        state.data = data;

        var slots = data.slots || [];
        var brands = [];

        slots.forEach(function (slot) {
            if (brands.indexOf(slot.brand) === -1) {
                brands.push(slot.brand);
            }
        });

        if (state.activeBrand === null || brands.indexOf(state.activeBrand) === -1) {
            state.activeBrand = brands.length ? brands[0] : null;
        }

        var tabs = '<div class="pd-toolbar">' +
            '<div class="pd-brandbar" role="tablist" aria-label="Pilih brand">';
        var content = '';

        brands.forEach(function (brand, index) {
            var isActive = brand === state.activeBrand;
            var brandSlots = slots.filter(function (slot) { return slot.brand === brand; });
            var brandFilled = brandSlots.filter(function (slot) { return slot.has_file; }).length;
            var color = BRAND_COLORS[index % BRAND_COLORS.length];

            tabs += '<button type="button" class="pd-brand-btn' + (isActive ? ' active' : '') + '" ' +
                'data-brand="' + escapeHtml(brand) + '" role="tab" aria-selected="' + isActive + '">' +
                '<span class="pd-brand-dot" style="background:' + color + '"></span>' +
                escapeHtml(brand) +
                '<span class="pd-brand-count">' + brandFilled + '/' + brandSlots.length + '</span>' +
                '</button>';

            content += '<div class="pd-pane' + (isActive ? ' active' : '') + '" data-brand="' +
                escapeHtml(brand) + '" role="tabpanel">' +
                '<div class="row">';

            brandSlots.forEach(function (slot) {
                content += card(slot, data);
            });

            content += '</div></div>';
        });

        tabs += '</div>' +
            '<button type="button" class="pd-print-btn" id="pd-open-print" ' +
            'title="Buka generator Print PL / PD">' +
            '<i class="fa fa-print"></i> Print PL / PD</button>' +
            '</div>';

        $('#pd-tabs').html(tabs);
        $('#pd-tab-content').html(content);
    }

    function loadingState() {
        $('#pd-tabs').empty();
        $('#pd-tab-content').html(
            '<div class="row">' +
            '<div class="col-md-6"><div class="pd-skeleton pd-skeleton-card"></div></div>' +
            '<div class="col-md-6"><div class="pd-skeleton pd-skeleton-card"></div></div>' +
            '</div>'
        );
    }

    function loadStatus() {
        loadingState();

        $.getJSON(baseUrl()).done(function (res) {
            if (!res.success) {
                $('#pd-tab-content').empty();
                alertBox('danger', res.message || 'Gagal memuat status dokumen.');
                return;
            }

            render(res);
        }).fail(function (xhr) {
            var res = xhr.responseJSON || {};
            $('#pd-tab-content').empty();
            alertBox('danger', res.message || 'Gagal memuat status dokumen. Periksa koneksi lalu coba lagi.');
        });
    }

    function pickFile(slotKey) {
        if (!uploadAllowed(state.data) || state.busy) {
            return;
        }

        var input = $('<input type="file" style="display:none">');
        input.attr('accept', acceptAttr(state.data));

        input.on('change', function () {
            if (this.files && this.files[0]) {
                handleFile(slotKey, this.files[0]);
            }

            input.remove();
        });

        $('body').append(input);
        input.trigger('click');
    }

    function validateFile(file) {
        var data = state.data || {};
        var maxKb = parseInt(data.max_size_kb || 20480, 10);
        var mimes = data.allowed_mimes || ['pdf'];
        var ext = (file.name.split('.').pop() || '').toLowerCase();

        if (file.size > maxKb * 1024) {
            return 'Ukuran file ' + humanSize(file.size) + ' melebihi batas ' + Math.round(maxKb / 1024) + ' MB.';
        }

        if (mimes.indexOf(ext) === -1) {
            return 'Tipe file .' + ext + ' tidak diizinkan. Gunakan: ' + mimes.join(', ').toUpperCase() + '.';
        }

        return null;
    }

    function handleFile(slotKey, file) {
        var slot = findSlot(slotKey);

        if (!slot) {
            return;
        }

        var error = validateFile(file);

        if (error) {
            alertBox('danger', error);
            return;
        }

        if (!slot.has_file) {
            doUpload(slotKey, file);
            return;
        }

        confirmReplace(slot, file);
    }

    function confirmReplace(slot, file) {
        var doc = slot.document;
        var previewUrl = baseUrl() + '/' + doc.id + '/download';

        var html =
            '<div class="pd-confirm">' +
            '<div class="pd-confirm-label">File aktif saat ini</div>' +
            '<div class="pd-confirm-box pd-confirm-old">' +
            '<div class="pd-confirm-name">' + escapeHtml(doc.filename) + '</div>' +
            '<div class="pd-confirm-meta">' +
            'Versi ' + doc.version + ' &middot; ' + escapeHtml(doc.size_human || '-') + ' &middot; ' + escapeHtml(doc.uploaded_at || '-') +
            '<br>Diunggah oleh ' + escapeHtml(doc.uploaded_by || '-') +
            '<br><span class="pd-confirm-folder">' + escapeHtml(slot.folder) + '</span>' +
            '</div>' +
            '<a class="pd-confirm-preview" target="_blank" rel="noopener" href="' + previewUrl + '">' +
            '<i class="fa fa-eye"></i> Lihat file aktif</a>' +
            '</div>' +
            '<div class="pd-confirm-arrow"><i class="fa fa-arrow-down"></i></div>' +
            '<div class="pd-confirm-label">File baru (menjadi versi ' + (doc.version + 1) + ')</div>' +
            '<div class="pd-confirm-box pd-confirm-new">' +
            '<div class="pd-confirm-name">' + escapeHtml(file.name) + '</div>' +
            '<div class="pd-confirm-meta">' + escapeHtml(humanSize(file.size)) + '</div>' +
            '</div>' +
            '<div class="pd-confirm-note"><i class="fa fa-info-circle"></i> File lama tidak dihapus dan tetap tersimpan sebagai versi sebelumnya di riwayat.</div>' +
            '</div>';

        Swal.fire({
            title: 'Ganti dengan versi baru?',
            html: html,
            width: 560,
            showCancelButton: true,
            confirmButtonText: 'Ya, ganti',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#2563eb',
            focusCancel: true
        }).then(function (result) {
            if (result.isConfirmed || result.value === true) {
                doUpload(slot.slot_key, file);
            }
        });
    }

    function markSuccess(slotKey) {
        var cardEl = $('.pd-card[data-slot="' + slotKey + '"]');

        if (cardEl.length) {
            cardEl.addClass('is-success');
            window.setTimeout(function () {
                cardEl.removeClass('is-success');
            }, 2000);
        }
    }

    function doUpload(slotKey, file) {
        if (state.busy) {
            return;
        }

        state.busy = true;
        state.lastFailed = null;

        var cardEl = $('.pd-card[data-slot="' + slotKey + '"]');
        var bar = cardEl.find('.pd-progress');
        var progress = bar.find('.progress-bar');

        bar.show();
        progress.css('width', '0%').text('0%');
        $('.pd-pick, .pd-dropzone').prop('disabled', true).css('pointer-events', 'none');

        var form = new FormData();
        form.append('slot_key', slotKey);
        form.append('file', file);
        form.append('_token', csrf());

        $.ajax({
            url: baseUrl() + '/upload',
            type: 'POST',
            data: form,
            processData: false,
            contentType: false,
            dataType: 'json',
            xhr: function () {
                var xhr = new window.XMLHttpRequest();

                xhr.upload.addEventListener('progress', function (event) {
                    if (event.lengthComputable) {
                        var pct = Math.round((event.loaded / event.total) * 100);
                        progress.css('width', pct + '%').text(pct + '%');
                    }
                }, false);

                return xhr;
            }
        }).done(function (res) {
            state.busy = false;
            alertBox('success', res.message || 'Dokumen berhasil diunggah.');
            render(res);
            markSuccess(slotKey);
        }).fail(function (xhr) {
            state.busy = false;

            var res = xhr.responseJSON || {};
            var message = res.message || 'Unggahan gagal. Coba lagi.';
            var canRetry = xhr.status === 0 || xhr.status >= 500;

            if (res.errors) {
                var first = Object.keys(res.errors)[0];
                if (first) {
                    message = res.errors[first][0];
                }
            }

            if (canRetry) {
                state.lastFailed = { slotKey: slotKey, file: file };
            }

            bar.hide();
            $('.pd-pick, .pd-dropzone').prop('disabled', false).css('pointer-events', '');
            alertBox('danger', message, canRetry);
        });
    }

    function showHistory(slotKey) {
        var slot = findSlot(slotKey) || {};

        $.getJSON(baseUrl() + '/' + slotKey + '/history').done(function (res) {
            if (res && res.success === false) {
                alertBox('danger', res.message || 'Gagal memuat riwayat.');
                return;
            }

            var history = (res && res.data) || [];
            var historyNames = [];
            var rows = '';

            history.forEach(function (doc) {
                historyNames.push(String(doc.filename).toLowerCase());

                var action = doc.can_download
                    ? '<a class="btn btn-xs btn-outline-secondary" target="_blank" rel="noopener" href="' +
                        baseUrl() + '/' + doc.id + '/download">Lihat</a> ' +
                      '<a class="btn btn-xs btn-outline-secondary" href="' +
                        baseUrl() + '/' + doc.id + '/download?download=1">Unduh</a>'
                    : '<span class="text-muted">-</span>';

                rows += '<tr>' +
                    '<td class="text-left"><span class="pd-ver-chip">v' + doc.version + '</span>' +
                    (doc.is_active ? ' <span class="badge badge-success">Aktif</span>' : '') + '</td>' +
                    '<td class="text-left">' + escapeHtml(doc.filename) + '</td>' +
                    '<td>' + escapeHtml(doc.size_human || '-') + '</td>' +
                    '<td>' + escapeHtml(doc.uploaded_at || '-') + '</td>' +
                    '<td>' + escapeHtml(doc.uploaded_by || '-') + '</td>' +
                    '<td class="text-nowrap">' + action + '</td>' +
                    '</tr>';
            });

            driveOnlyFiles(slot).forEach(function (file) {
                if (historyNames.indexOf(String(file.name).toLowerCase()) !== -1) {
                    return;
                }

                rows += '<tr>' +
                    '<td class="text-left"><span class="badge badge-secondary">Drive</span></td>' +
                    '<td class="text-left">' + escapeHtml(file.name) + '</td>' +
                    '<td>' + escapeHtml(file.size_human || '-') + '</td>' +
                    '<td>-</td>' +
                    '<td>-</td>' +
                    '<td class="text-nowrap">' +
                    '<a class="btn btn-xs btn-outline-secondary" target="_blank" rel="noopener" href="' +
                        slotFileUrl(slotKey, file.name, false) + '">Lihat</a> ' +
                    '<a class="btn btn-xs btn-outline-secondary" href="' +
                        slotFileUrl(slotKey, file.name, true) + '">Unduh</a>' +
                    '</td>' +
                    '</tr>';
            });

            Swal.fire({
                title: 'Riwayat versi',
                width: 840,
                html: '<div class="text-left" style="font-size:12px;color:#64748b;margin-bottom:10px">' +
                    'Versi terbaru selalu menjadi file aktif. Versi lama tetap tersimpan dan dapat diunduh.</div>' +
                    '<div class="table-responsive"><table class="table table-sm">' +
                    '<thead><tr><th>Versi</th><th>File</th><th>Ukuran</th><th>Waktu</th><th>Oleh</th><th></th></tr></thead>' +
                    '<tbody>' + rows + '</tbody></table></div>'
            });
        }).fail(function (xhr) {
            var res = xhr.responseJSON || {};
            var message = res.message || 'Gagal memuat riwayat.';

            if (!res.message && xhr.status) {
                message += ' (HTTP ' + xhr.status + ')';
            }

            alertBox('danger', message);
        });
    }

    $(document).on('show.bs.modal', '#modal-product-documents', function () {
        $('#pd-alert').empty();
        state.lastFailed = null;
        loadStatus();
    });

    $(document).on('click', '#modal-product-documents .pd-brand-btn', function () {
        var brand = String($(this).data('brand'));

        state.activeBrand = brand;
        $(this).closest('.pd-brandbar').find('.pd-brand-btn').removeClass('active').attr('aria-selected', 'false');
        $(this).addClass('active').attr('aria-selected', 'true');
        $('#pd-tab-content .pd-pane').removeClass('active');
        $('#pd-tab-content .pd-pane[data-brand="' + brand + '"]').addClass('active');
    });

    $(document).on('click', '#modal-product-documents .pd-pick', function (event) {
        event.preventDefault();
        event.stopPropagation();
        pickFile($(this).data('slot'));
    });

    $(document).on('click', '#modal-product-documents .pd-dropzone', function (event) {
        if ($(event.target).closest('.pd-pick').length) {
            return;
        }

        event.preventDefault();
        pickFile($(this).data('slot'));
    });

    $(document).on('keydown', '#modal-product-documents .pd-dropzone', function (event) {
        if (event.key === 'Enter' || event.key === ' ' || event.keyCode === 13 || event.keyCode === 32) {
            event.preventDefault();
            pickFile($(this).data('slot'));
        }
    });

    $(document).on('dragover dragenter', '#modal-product-documents .pd-card', function (event) {
        if (!uploadAllowed(state.data) || state.busy) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        $(this).addClass('is-dragover');
    });

    $(document).on('dragleave', '#modal-product-documents .pd-card', function (event) {
        event.preventDefault();
        $(this).removeClass('is-dragover');
    });

    $(document).on('drop', '#modal-product-documents .pd-card', function (event) {
        event.preventDefault();
        event.stopPropagation();
        $(this).removeClass('is-dragover');

        if (!uploadAllowed(state.data) || state.busy) {
            return;
        }

        var files = event.originalEvent.dataTransfer ? event.originalEvent.dataTransfer.files : null;

        if (files && files.length) {
            handleFile($(this).data('slot'), files[0]);
        }
    });

    $(document).on('click', '#modal-product-documents .pd-history', function (event) {
        event.preventDefault();
        showHistory($(this).data('slot'));
    });

    $(document).on('click', '#pd-alert .pd-retry', function () {
        if (state.lastFailed) {
            var failed = state.lastFailed;
            doUpload(failed.slotKey, failed.file);
        }
    });

    $(document).on('click', '#pd-open-print', function (event) {
        event.preventDefault();
        $('#modal-product-documents').modal('hide');

        window.setTimeout(function () {
            $('#ModalLoginForm').modal('show');
        }, 300);
    });
})(jQuery);
