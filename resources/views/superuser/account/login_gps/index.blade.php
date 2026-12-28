@extends('superuser.app')

@push('styles')
<style>
  .lgps-page.crm-wrapper{max-width:1200px;margin:0 auto}
  .lgps-page{padding:0 12px}
  .lgps-page .breadcrumb{border:1px solid #e8edf4;border-radius:12px;padding:12px 16px;background:#fff;margin-bottom:18px}
  .lgps-hero,.lgps-card{background:#fff;border:1px solid #e7edf4;border-radius:18px;box-shadow:0 8px 28px rgba(32,54,78,.06)}
  .lgps-hero{padding:22px 24px;margin-bottom:16px;background:linear-gradient(125deg,#fff 40%,#f0f7ff)}
  .lgps-hero-row{display:flex;align-items:center;justify-content:space-between;gap:24px}
  .lgps-hero-copy{min-width:220px}
  .lgps-eyebrow{color:#3679d8;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
  .lgps-title{margin:5px 0 0;color:#172b4d;font-size:24px;font-weight:750;white-space:nowrap}
  .lgps-filters{display:flex;align-items:center;justify-content:flex-end;gap:9px;width:min(100%,630px)}
  .lgps-user-filter{flex:1;min-width:190px}
  .lgps-date-filter{width:165px;flex:0 0 165px}
  .lgps-control{height:42px;border:1px solid #dfe6ef;border-radius:10px;box-shadow:none}
  .lgps-control:focus{border-color:#73a7ed;box-shadow:0 0 0 3px rgba(56,128,221,.12)}
  .lgps-filters .select2-container{width:100%!important}
  .lgps-filters .select2-selection--single{height:42px!important;border:1px solid #dfe6ef!important;border-radius:10px!important;padding:6px 8px}
  .lgps-filters .select2-selection__rendered{line-height:28px!important;color:#31445d}
  .lgps-filters .select2-selection__arrow{height:40px!important;right:8px!important}
  .lgps-filter-btn{height:42px;width:42px;flex:0 0 42px;padding:0;border-radius:10px}
  .lgps-card{overflow:hidden;margin-bottom:18px}
  .lgps-table-wrap{padding:0 18px 16px}
  .lgps-table{margin:0;border-collapse:separate;border-spacing:0}
  .lgps-table thead th{padding:13px 12px;border-top:0;border-bottom:1px solid #e8edf4;background:#f8fafd;color:#718096;font-size:10px;letter-spacing:.07em;text-transform:uppercase;white-space:nowrap}
  .lgps-table tbody td{padding:14px 12px;border-top:1px solid #eff2f6;color:#35465d;font-size:12px;vertical-align:middle}
  .lgps-table tbody tr:hover{background:#f8fbff}
  .lgps-user{font-weight:700;color:#203652}.lgps-meta{display:block;margin-top:3px;color:#8996a7;font-size:10px}
  .lgps-badge{display:inline-flex;align-items:center;padding:5px 9px;border-radius:20px;font-size:10px;font-weight:700;white-space:nowrap}
  .lgps-ok{background:#e8f7ef;color:#23834f}.lgps-muted{background:#f1f3f6;color:#718096}.lgps-link{color:#2878d0;font-weight:600}
  .lgps-empty{padding:38px 16px!important;text-align:center;color:#8492a6!important}
  .lgps-pagination{padding:0 18px 16px}
  @media(max-width:767px){.lgps-page{padding:0 8px}.lgps-hero{padding:18px}.lgps-hero-row{align-items:stretch;flex-direction:column;gap:16px}.lgps-title{font-size:21px}.lgps-filters{width:100%;flex-wrap:wrap;justify-content:stretch}.lgps-user-filter{min-width:100%;flex-basis:100%}.lgps-date-filter{flex:1;width:auto}.lgps-table-wrap{padding:0 10px 12px}}
</style>
@endpush

@section('content')
<div class="crm-wrapper lgps-page">
<!-- <nav class="breadcrumb">
  <span class="breadcrumb-item">Laporan</span>
  <span class="breadcrumb-item">Management</span>
  <span class="breadcrumb-item active">Login GPS</span>
</nav> -->

<div class="lgps-hero">
  <div class="lgps-hero-row">
    <div class="lgps-hero-copy">
      <div class="lgps-eyebrow"><i class="fa-solid fa-location-dot"></i> Monitoring akses</div>
      <h1 class="lgps-title">Catatan Login GPS</h1>
    </div>
    <form method="GET" class="lgps-filters">
      <div class="lgps-user-filter">
        <select class="form-control js-select2" id="user_id" name="user_id" data-placeholder="Cari nama atau username">
          <option value="">Semua user</option>
          @foreach($users as $user)
            <option value="{{ $user->id }}" {{ (string) ($filters['user_id'] ?? request('user_id')) === (string) $user->id ? 'selected' : '' }}>{{ $user->name ?: $user->username }} ({{ $user->username }})</option>
          @endforeach
        </select>
      </div>
      <div class="lgps-date-filter">
        <input class="form-control lgps-control" type="date" id="local_date" name="local_date" value="{{ $filters['local_date'] }}" aria-label="Pilih tanggal catatan">
      </div>
      <button class="btn btn-primary lgps-filter-btn" type="submit" title="Terapkan filter" aria-label="Terapkan filter"><i class="fa-solid fa-filter"></i></button>
      <a class="btn btn-light lgps-filter-btn" href="{{ route('superuser.account.login_gps.index') }}" title="Reset filter" aria-label="Reset filter"><i class="fa-solid fa-rotate-left"></i></a>
    </form>
  </div>
</div>

<div class="lgps-card">
  <div class="lgps-table-wrap">
    <div class="table-responsive">
      <table class="table lgps-table">
        <thead>
          <tr>
            <th>User</th>
            <th>Waktu aktivitas</th>
            <th>Jenis aktivitas</th>
            <th>Metode</th>
            <th>Lokasi</th>
            <th>Akurasi</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse($logs as $log)
            <tr>
              <td><span class="lgps-user">{{ optional($log->user)->name ?: optional($log->user)->username ?: 'User dihapus' }}</span><span class="lgps-meta">{{ optional($log->user)->username }}{{ $log->user && $log->user->roles->isNotEmpty() ? ' · ' . $log->user->getRoleNames()->implode(', ') : '' }}</span></td>
              <td><span class="lgps-user">{{ \Carbon\Carbon::parse($log->login_at, 'UTC')->setTimezone($log->timezone)->format('d/m/Y · H:i:s') }}</span><span class="lgps-meta">{{ $log->timezone_label }}</span></td>
              <td><span class="lgps-badge {{ $log->event_type === 'login_first_daily' ? 'lgps-ok' : 'lgps-muted' }}">{{ $log->event_type === 'daily_access' ? 'Akses pertama harian' : ($log->event_type === 'login_first_daily' ? 'Login + akses pertama' : 'Login') }}</span></td>
              <td><span class="lgps-badge lgps-muted">{{ $log->login_method === 'google' ? 'Google SSO' : ($log->login_method === 'session' ? 'Sesi aktif' : 'Password') }}</span></td>
              <td>
                @if($log->latitude !== null && $log->longitude !== null)
                  <a class="lgps-link" href="https://www.google.com/maps?q={{ $log->latitude }},{{ $log->longitude }}" target="_blank" rel="noopener"><i class="fa-solid fa-map-location-dot"></i> Peta</a>
                @else
                  —
                @endif
              </td>
              <td>{{ $log->accuracy_meters !== null ? '±' . number_format((float) $log->accuracy_meters, 0) . ' m' : '—' }}</td>
              <td><span class="lgps-badge {{ $log->location_status === 'available' ? 'lgps-ok' : 'lgps-muted' }}">{{ $log->location_status === 'available' ? 'Tersedia' : ($log->location_status === 'denied' ? 'Izin ditolak' : ($log->location_status === 'timeout' ? 'Waktu habis' : ($log->location_status === 'unsupported' ? 'Browser tidak mendukung' : 'Tidak tersedia'))) }}</span></td>
            </tr>
          @empty
            <tr><td colspan="7" class="lgps-empty"><i class="fa-regular fa-folder-open"></i><br>Belum ada catatan untuk filter ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    </div>
    <div class="lgps-pagination">{{ $logs->links() }}</div>
  </div>
</div>
</div>
@endsection

@include('superuser.asset.plugin.select2')

@push('scripts')
<script>
  $(function () {
    $('.js-select2').select2({width: '100%', placeholder: 'Cari nama atau username', allowClear: true});
  });
</script>
@endpush
