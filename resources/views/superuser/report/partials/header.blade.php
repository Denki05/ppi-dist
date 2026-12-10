@include('superuser.report.partials.style')
<div class="rpt-head">
  <div>
    <div class="rpt-crumb">
      <a href="{{ route('superuser.report.hub') }}"><i class="fa fa-th-large"></i> Pusat Laporan</a>
      @isset($group)
        <i class="fa fa-angle-right"></i> <a href="{{ route('superuser.report.hub', ['group' => $groupKey ?? '']) }}">{{ $group }}</a>
      @endisset
      @isset($report)
        <i class="fa fa-angle-right"></i> <span>{{ $report }}</span>
      @endisset
      @isset($title)
        <i class="fa fa-angle-right"></i> <span>{{ $title }}</span>
      @endisset
    </div>
    <h1 class="rpt-title">{{ $title }}</h1>
    @isset($subtitle)
      <p class="rpt-sub">{{ $subtitle }}</p>
    @endisset
  </div>
  <div class="rpt-head-actions">
    @isset($headerActions)
      {{ $headerActions }}
    @endisset
    <a href="{{ route('superuser.report.hub') }}" class="btn btn-ghost"><i class="fa fa-arrow-left"></i> Semua Laporan</a>
  </div>
</div>
@if(session('error') || session('success'))
<div class="alert alert-{{ session('error') ? 'danger' : 'success' }} alert-dismissible fade show" role="alert">
  @if (session('error'))
    <strong>Gagal!</strong> {!! session('error') !!}
  @else
    <strong>Berhasil!</strong> {!! session('success') !!}
  @endif
  <button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
</div>
@endif
