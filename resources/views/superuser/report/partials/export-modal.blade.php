@push('styles')
<style>
  .rpt-modal .modal-dialog { max-width: 460px; }
  .rpt-modal .modal-dialog::before { display: none !important; content: none !important; height: 0 !important; }
  body:not(.rpt-embed) .rpt-modal .modal-dialog {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    min-height: calc(100vh - 2rem) !important;
    height: auto !important;
    margin: 1rem auto !important;
    overflow: visible !important;
  }
  body:not(.rpt-embed) .rpt-modal .modal-content { width: 100%; max-height: calc(100vh - 2rem); overflow-y: auto; }
  .rpt-modal .modal-content { border: 0; border-radius: 16px; box-shadow: 0 24px 60px -24px rgba(15, 23, 42, .45); }
  .rpt-modal .modal-header { border: 0; padding: 20px 22px 4px; }
  .rpt-modal .modal-title { font-size: 16px; font-weight: 700; color: #1e293b; }
  .rpt-modal .modal-body { padding: 12px 22px 8px; }
  .rpt-modal .modal-footer { border: 0; padding: 8px 22px 20px; }
  .rpt-modal .rpt-export-opt { display: flex; align-items: center; gap: 12px; width: 100%; border: 1px solid #e6eaf2; background: #fff; border-radius: 12px; padding: 12px 14px; margin-bottom: 10px; text-align: left; cursor: pointer; transition: all .15s ease; }
  .rpt-modal .rpt-export-opt:hover { border-color: #bfd3ff; background: #f8fbff; }
  .rpt-modal .rpt-export-opt.is-active { border-color: #2563eb; background: #eff4ff; box-shadow: 0 0 0 3px rgba(37, 99, 235, .08); }
  .rpt-modal .rpt-export-opt i { font-size: 18px; width: 24px; text-align: center; }
  .rpt-modal .rpt-export-opt strong { display: block; font-size: 13.5px; color: #1e293b; }
  .rpt-modal .rpt-export-opt small { display: block; font-size: 12px; color: #64748b; }
  .rpt-modal .rpt-export-opt .fa-file-excel-o { color: #059669; }
  .rpt-modal .rpt-export-opt .fa-file-pdf-o { color: #dc2626; }
  .rpt-modal .rpt-export-note { font-size: 12px; color: #94a3b8; margin: 4px 0 0; }
</style>
@endpush
<div class="modal fade rpt-modal" id="rptExportModal" tabindex="-1" role="dialog" aria-labelledby="rptExportModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="rptExportModalLabel"><i class="fa fa-download"></i> Export Laporan</h5>
        <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <p class="rpt-export-note" id="rpt-export-desc">Pilih format file yang ingin diunduh.</p>
        <button type="button" class="rpt-export-opt is-active" data-format="excel">
          <i class="fa fa-file-excel-o"></i>
          <span><strong>Excel</strong><small>Data tabel dalam file .xlsx</small></span>
        </button>
        <button type="button" class="rpt-export-opt" data-format="pdf">
          <i class="fa fa-file-pdf-o"></i>
          <span><strong>PDF</strong><small>Laporan siap cetak</small></span>
        </button>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-dismiss="modal" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="rpt-export-confirm"><i class="fa fa-download"></i> Unduh</button>
      </div>
    </div>
  </div>
</div>
@push('scripts')
<script>
  window.RptExport = {
    format: 'excel',
    hide: function () {
      var el = document.getElementById('rptExportModal');
      if (!el) { return; }
      try { if ($.fn.modal) { $(el).modal('hide'); } } catch (e) {}
      // Tema memuat lebih dari satu versi Bootstrap; pastikan modal benar
      // tertutup meski plugin aktif mengabaikan data-dismiss.
      setTimeout(function () {
        if (!el.classList.contains('show') && !el.classList.contains('in')) { return; }
        try {
          if (window.bootstrap && bootstrap.Modal) {
            (bootstrap.Modal.getInstance(el) || bootstrap.Modal.getOrCreateInstance(el)).hide();
            return;
          }
        } catch (e) {}
        $(el).removeClass('show in').hide();
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open');
      }, 400);
    },
    open: function (opts) {
      opts = opts || {};
      var $m = $('#rptExportModal');
      var formats = opts.formats || ['excel', 'pdf'];
      $m.find('.rpt-export-opt').each(function () {
        $(this).toggle(formats.indexOf($(this).data('format')) !== -1);
      });
      window.RptExport.format = formats[0];
      $m.find('.rpt-export-opt').removeClass('is-active').filter('[data-format="' + formats[0] + '"]').addClass('is-active');
      $m.find('#rpt-export-desc').text(opts.desc || 'Pilih format file yang ingin diunduh.');
      $m.modal('show');
    }
  };
  $(document).on('click', '#rptExportModal .rpt-export-opt', function () {
    $('#rptExportModal .rpt-export-opt').removeClass('is-active');
    $(this).addClass('is-active');
    window.RptExport.format = $(this).data('format');
  });

  $(document).on('click', '#rptExportModal [data-dismiss="modal"], #rptExportModal [data-bs-dismiss="modal"]', function (e) {
    e.preventDefault();
    window.RptExport.hide();
  });

  // Laporan Crystal Reports: tombol Export membuka modal, lalu form laporan dikirim.
  $(document).on('click', '#rpt-export-btn', function () {
    var $form = $(this).closest('form');
    if (!$form.length || $form.find('table.datatable, table#datatable, table#datatables').length) {
      return;
    }
    var formats = $form.data('export-formats') || ['pdf'];
    window.RptExport.open({ formats: formats, desc: $form.data('export-desc') || 'Laporan dibuat dengan Crystal Reports.' });
  });

  $(document).on('click', '#rpt-export-confirm', function () {
    var $form = $('form').filter(function () {
      return $(this).find('#rpt-export-btn').length > 0 && $(this).find('table.datatable, table#datatable, table#datatables').length === 0;
    }).first();
    if (!$form.length) { return; }
    var $action = $form.find('input[name="action"]');
    if ($action.length) {
      $action.val(window.RptExport.format === 'excel' ? 'excel' : 'print');
    }
    window.RptExport.hide();
    $form.trigger('submit');
  });
</script>
@endpush
