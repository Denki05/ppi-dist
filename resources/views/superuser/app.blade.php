<!DOCTYPE html>
<html lang="en" class="no-focus">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
      $user = Auth::guard('superuser')->id() ?: Auth::id();
      $notifCount = DB::table('notifications')
        ->where('notifiable_id', $user)
        ->where('read_at', null)
        ->count();
     @endphp
    <title>{{ !empty($notifCount) ? $notifCount : ' ' }} {{ setting('website.name') }}</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" href="{{ asset('superuser_assets/media/logo_ppi.png') }}">
    @stack('plugin-styles')
    @include('superuser.asset.css')
    @stack('styles')
    <style>
      /* Mode embed (popup ReportHub): sembunyikan kerangka halaman dan filter
         duplikat agar isi laporan tampil penuh. */
      body.rpt-embed .breadcrumb,
      body.rpt-embed .pf-filter,
      body.rpt-embed .lgps-filters,
      body.rpt-embed .rpt-filter-panel { display: none !important; }
      body.rpt-embed .content { padding: 8px 12px !important; }
    </style>
  </head>
  <body class="{{ request()->boolean('embed') ? 'rpt-embed' : '' }}">
    <div class="container-scroller">
      <div class="horizontal-menu">
        @if(!request()->boolean('embed'))
        @include('superuser.component.menu')
        @endif
      </div>
      <main id="main-container">
        <div class="content">
          @yield('content')
        </div>
      </main>
      @if(!request()->boolean('embed'))
      <footer id="page-footer" class="opacity-1">
        <div class="content font-size-xs clearfix">
          <div class="float-left">
            <p>This page took {{ round(microtime(true) - LARAVEL_START, 3) }} seconds to render</p>
          </div>
          <div class="float-right">
            <a class="font-w600" href="#" target="_blank">Copyright &copy; 2022 <b>Premium Parfume Indonesia</b>. All rights reserved.</a>
          </div>
        </div>
      </footer>
      @endif
    </div>
    @yield('modal')
    <script>
      var base_url = "{{ url('/') }}";
    </script>
    @include('superuser.asset.js')
    @if(Auth::guard('superuser')->check() && !request()->boolean('embed') && (!method_exists(Auth::guard('superuser')->user(), 'isExecutive') || !Auth::guard('superuser')->user()->isExecutive()))
      <script src="{{ asset('utility/superuser/js/login-gps.js') }}"></script>
      <script>
        window.checkDailyGpsAccess(
          "{{ route('superuser.account.login_gps.daily_status') }}",
          "{{ route('superuser.account.login_gps.daily_access') }}"
        );
      </script>
    @endif
    @stack('scripts')
    <script src="{{ asset('utility/superuser/js/common.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    {{-- Maintenance watcher: beri tahu + paksa logout user online saat maintenance ON.
         Admin Developer/SuperAdmin otomatis di-bypass oleh server. --}}
    @if(!request()->boolean('embed'))
    <script>
      window.MaintenanceWatcher = {
        statusUrl: "{{ route('superuser.utility.settings.maintenanceStatus') }}",
        logoutUrl: "{{ route('superuser.logout') }}",
        intervalMs: 15000,
        countdownSec: 15
      };
    </script>
    <script src="{{ asset('utility/superuser/js/maintenance.js') }}"></script>
    @endif
    @include('superuser.asset.prevent_direct_access')
  </body>
</html>