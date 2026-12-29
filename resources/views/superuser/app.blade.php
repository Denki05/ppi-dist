<!DOCTYPE html>
<html lang="en" class="no-focus">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">

    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
    <meta http-equiv="Pragma" content="no-cache" />
    <meta http-equiv="Expires" content="0" />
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
  </head>
  <body>
    <div class="container-scroller">
      <div class="horizontal-menu">
      @if(!session('is_from_agenda', false))
        @include('superuser.component.menu')
      @endif
      </div>
      <main id="main-container">
        <div class="content">
          @yield('content')
        </div>
      </main>
      <footer id="page-footer" class="opacity-1">
        <div class="content font-size-xs d-flex justify-content-between flex-wrap">
          <div>
            <p>This page took {{ round(microtime(true) - LARAVEL_START, 3) }} seconds to render</p>
          </div>
          <div>
            <a class="font-w600" href="#" target="_blank">Copyright &copy; <?php echo date("Y"); ?> <b>Premium Parfume Indonesia</b>. All rights reserved.</a>
          </div>
        </div>
      </footer>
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
    <script>
      window.MaintenanceWatcher = {
        statusUrl: "{{ route('superuser.utility.settings.maintenanceStatus') }}",
        logoutUrl: "{{ route('superuser.logout') }}",
        intervalMs: 15000,
        countdownSec: 15
      };
    </script>
    <script src="{{ asset('utility/superuser/js/maintenance.js') }}"></script>
    @include('superuser.asset.prevent_direct_access')
  </body>
</html>