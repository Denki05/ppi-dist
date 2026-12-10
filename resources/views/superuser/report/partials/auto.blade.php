@push('scripts')
<script>
  /**
   * Filter laporan -> tabel tanpa reload halaman.
   *
   * Satu skrip untuk semua halaman laporan:
   * - tombol Tampilkan / Reset memicu reload tabel (bukan submit form / pindah halaman);
   * - perubahan filter memicu reload otomatis (debounce);
   * - halaman yang punya handler sendiri tetap memakai handler itu (ditandai
   *   data-rpt-filter-bound pada tombolnya).
   */
  $(function () {
    var $table = $('table.datatable, table#datatable, table#datatables').first();
    if (!$table.length) { return; }

    function instance() {
      if ($.fn.DataTable && $.fn.DataTable.isDataTable($table[0])) {
        return $table.DataTable();
      }
      return null;
    }

    function isServerSide(dt) {
      var flag = $table.data('serverSide');
      if (typeof flag !== 'undefined') { return !!flag; }
      var settings = dt.settings()[0];
      return !!(settings && settings.oFeatures && settings.oFeatures.bServerSide);
    }

    function reload() {
      var dt = instance();
      if (!dt) { return; }
      if (isServerSide(dt)) {
        dt.ajax.reload(null, false);
      } else {
        dt.ajax.reload();
      }
    }

    // Halaman yang punya handler sendiri menandai tombolnya lewat
    // data-rpt-filter-bound; skrip ini hanya memicu reload tabel.
    window.RptAuto = {
      bind: function () {
        $('#btn-filter').data('rptFilterBound', true);
      },
      reload: reload
    };

    function apply() {
      reload();
    }

    var timer = null;
    function applyDebounced() {
      clearTimeout(timer);
      timer = setTimeout(apply, 350);
    }

    // Tombol Tampilkan: jangan submit form / pindah halaman.
    $(document).on('click', '#btn-filter', function (e) {
      e.preventDefault();
      if ($(this).data('rptFilterBound')) { return; }
      apply();
    });

    // Tombol Reset: kosongkan filter, lalu muat ulang tabel di halaman yang sama.
    $(document).on('click', '#btn-reset', function (e) {
      e.preventDefault();
      var $filter = $('.rpt-filter');
      $filter.find('input[type="date"], input[type="month"], input[type="text"], input[type="number"]').each(function () {
        var $el = $(this);
        if ($el.is('[readonly]') || $el.is('[type="hidden"]')) { return; }
        $el.val('');
      });
      $filter.find('select').each(function () {
        var $el = $(this);
        if ($el.hasClass('js-select2') && $el.data('select2')) {
          $el.val(null).trigger('change.select2');
        } else {
          $el.prop('selectedIndex', 0);
        }
      });
      $filter.find('input[type="checkbox"]').prop('checked', false);
      apply();
    });

    // Perubahan filter -> reload otomatis.
    $(document).on('change', '.rpt-filter input[type="date"], .rpt-filter input[type="month"], .rpt-filter input[type="number"], .rpt-filter input[type="checkbox"], .rpt-filter input[type="radio"], .rpt-filter .rpt-seg input', applyDebounced);
    $(document).on('change', '.rpt-filter select:not(.js-select2)', applyDebounced);
    // Trigger programatik (mis. isi ulang opsi setelah draw) mengirim argumen
    // kedua true dan tidak boleh memicu reload, jika tidak draw -> trigger ->
    // reload -> draw akan berulang tanpa henti.
    $(document).on('change.select2', '.rpt-filter .js-select2', function (e, programmatic) {
      if (programmatic) { return; }
      applyDebounced();
    });
    $(document).on('click', '.rpt-mode, .rpt-quick-btn', applyDebounced);

    // Muat tabel sekali saat halaman dibuka.
    var tries = 0;
    var boot = setInterval(function () {
      tries++;
      if (instance() || tries > 40) {
        clearInterval(boot);
        if (instance()) { reload(); }
      }
    }, 100);
  });
</script>
@endpush
