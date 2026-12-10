<div class="rpt-card rpt-filter">
  <div class="rpt-card-head">
    <h2 class="rpt-card-title"><i class="fa fa-sliders"></i> Periode &amp; Filter</h2>
    @isset($headRight)
      <div>{{ $headRight }}</div>
    @endisset
  </div>
  <div class="rpt-card-body">
    <div class="rpt-period-bar">
      <div class="rpt-period-modes" role="group">
        @foreach(($periods ?? ['month', 'year']) as $mode)
          <button type="button" class="rpt-mode {{ $mode === ($period ?? 'month') ? 'is-active' : '' }}" data-mode="{{ $mode }}">{{ ['day' => 'Hari', 'month' => 'Bulan', 'year' => 'Tahun', 'range' => 'Rentang'][$mode] }}</button>
        @endforeach
      </div>
      <div class="rpt-period-input" data-mode="month">
        <input type="month" class="form-control" id="hub-month" value="{{ isset($month) ? $month : date('Y-m') }}">
      </div>
      <div class="rpt-period-input" data-mode="year">
        <select class="form-control" id="hub-year">
          @foreach(range(date('Y') - 5, date('Y')) as $year)
            <option value="{{ $year }}" {{ isset($selectedYear) && $selectedYear == $year ? 'selected' : (!isset($selectedYear) && $year == date('Y') ? 'selected' : '') }}>{{ $year }}</option>
          @endforeach
        </select>
      </div>
      <div class="rpt-period-input" data-mode="day">
        <input type="date" class="form-control" id="hub-day" value="{{ isset($day) ? $day : date('Y-m-d') }}">
      </div>
      <div class="rpt-period-input rpt-period-range" data-mode="range">
        <input type="date" class="form-control" id="hub-from" value="{{ isset($from) ? $from : date('Y-m-01') }}">
        <span class="rpt-period-sep">s/d</span>
        <input type="date" class="form-control" id="hub-to" value="{{ isset($to) ? $to : date('Y-m-d') }}">
      </div>
      <div class="rpt-quick" role="group">
        <button type="button" class="rpt-quick-btn" data-quick="tdy">TDY</button>
        <button type="button" class="rpt-quick-btn" data-quick="wtd">WTD</button>
        <button type="button" class="rpt-quick-btn" data-quick="mtd">MTD</button>
        <button type="button" class="rpt-quick-btn" data-quick="ytd">YTD</button>
        <button type="button" class="rpt-quick-btn" data-quick="q1">Q1</button>
        <button type="button" class="rpt-quick-btn" data-quick="q2">Q2</button>
        <button type="button" class="rpt-quick-btn" data-quick="q3">Q3</button>
        <button type="button" class="rpt-quick-btn" data-quick="q4">Q4</button>
        <button type="button" class="rpt-quick-btn" data-quick="3m">3M</button>
      </div>
    </div>

    <div class="rpt-filter-grid" style="margin-top:16px;">
      {{ $slot }}
    </div>

    <div class="rpt-actions">
      <a href="#" id="btn-filter" class="btn btn-primary"><i class="fa fa-search"></i> Tampilkan</a>
      <a href="#" id="btn-reset" class="btn btn-ghost"><i class="fa fa-refresh"></i> Reset</a>
      @isset($actions)
        <div class="rpt-actions-right">{{ $actions }}</div>
      @endisset
    </div>
    <p class="rpt-auto-note"><i class="fa fa-bolt"></i> Tabel diperbarui otomatis setiap filter atau periode diubah.</p>
  </div>
</div>
@push('scripts')
<script>
  $(function () {
    function pad(n) { return ('0' + n).slice(-2); }
    function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function setMonth(d) { $('#hub-month').val(d.getFullYear() + '-' + pad(d.getMonth() + 1)); }

    var mode = $('.rpt-mode.is-active').data('mode') || 'month';
    function showMode(m) {
      mode = m;
      $('.rpt-mode').removeClass('is-active').filter('[data-mode="' + m + '"]').addClass('is-active');
      $('.rpt-period-input').removeClass('is-active').filter('[data-mode="' + m + '"]').addClass('is-active');
    }
    showMode(mode);
    $(document).on('click', '.rpt-mode', function () { showMode($(this).data('mode')); });

    $(document).on('click', '.rpt-quick-btn', function () {
      var q = $(this).data('quick'), now = new Date();
      $('.rpt-quick-btn').removeClass('is-active');
      $(this).addClass('is-active');
      if (q === 'tdy') { showMode('day'); $('#hub-day').val(iso(now)); }
      else if (q === 'wtd') { showMode('range'); $('#hub-from').val(iso(new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6))); $('#hub-to').val(iso(now)); }
      else if (q === 'mtd') { showMode('month'); setMonth(now); }
      else if (q === 'ytd') { showMode('year'); $('#hub-year').val(now.getFullYear()); }
      else if (q === '3m') { showMode('range'); $('#hub-from').val(iso(new Date(now.getFullYear(), now.getMonth() - 2, 1))); $('#hub-to').val(iso(now)); }
      else if (q.charAt(0) === 'q') {
        var qi = parseInt(q.charAt(1), 10) - 1;
        showMode('range');
        $('#hub-from').val(iso(new Date(now.getFullYear(), qi * 3, 1)));
        $('#hub-to').val(iso(new Date(now.getFullYear(), qi * 3 + 3, 0)));
      }
    });
  });
</script>
@endpush
@push('scripts')
<script>
  $(function () {
    function pad(n) { return ('0' + n).slice(-2); }
    function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function fillRange(from, to) {
      $('#range-from input, #range-from select').val(iso(from));
      $('#range-to input, #range-to select').val(iso(to));
      $('#periode_from, #start_date, #period_from').val(iso(from));
      $('#periode_to, #end_date, #period_to').val(iso(to));
    }
    $(document).on('click', '.rpt-mode, .rpt-quick-btn', function () {
      var m = $('.rpt-mode.is-active').data('mode');
      var now = new Date();
      if (m === 'month') {
        var v = $('#hub-month').val() || (now.getFullYear() + '-' + pad(now.getMonth() + 1));
        var y = parseInt(v.substr(0, 4), 10), mo = parseInt(v.substr(5, 2), 10);
        fillRange(new Date(y, mo - 1, 1), new Date(y, mo, 0));
      } else if (m === 'year') {
        var yy = parseInt($('#hub-year').val() || now.getFullYear(), 10);
        fillRange(new Date(yy, 0, 1), new Date(yy, 11, 31));
      } else if (m === 'day') {
        var d = $('#hub-day').val() || iso(now);
        $('#range-from input, #range-from select').val(d);
        $('#range-to input, #range-to select').val(d);
        $('#periode_from, #start_date, #period_from').val(d);
        $('#periode_to, #end_date, #period_to').val(d);
      } else {
        var f = $('#hub-from').val(), t = $('#hub-to').val();
        if (f) { $('#periode_from, #start_date, #period_from').val(f); }
        if (t) { $('#periode_to, #end_date, #period_to').val(t); }
      }
    });
  });
</script>
@endpush
