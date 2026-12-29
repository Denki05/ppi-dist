<?php

namespace App\Http\Controllers\Superuser;

use App\Entities\Account\Superuser;
use App\Http\Controllers\Controller;
use App\Services\ModuleAccessService;
use App\Services\ModuleSsoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use App\Models\SuperuserLoginToken;
use Illuminate\Support\Str;

class AuthenticationController extends Controller
{
    public function index()
    {
        $down = app()->isDownForMaintenance();

        return view('superuser.auth', [
            'maintenanceDown' => $down,
            'maintenanceMessage' => $down ? $this->maintenanceMessage() : null,
        ]);
    }

    public function storeLoginLocation(Request $request)
    {
        app(\App\Services\LoginGpsRecorder::class)->pendingLocation($request);

        return response()->json(['ok' => true]);
    }

    public function login(Request $request)
    {
        if ($request->ajax()) {
            $rules = [
                'account_name' => 'required|string',
                'password' => 'required|string',
                'remember' => 'nullable',
            ];

            $validator = validator($request->all(), $rules);

            $superuser = Superuser::where('username', $request->account_name)->orWhere('email', $request->account_name)->first();

            // Gate maintenance: user biasa (semua role selain
            // Developer/SuperAdmin) ditolak login sejak awal dengan
            // pesan yang jelas, agar tidak "login sukses lalu mental".
            // Admin tetap boleh login untuk mematikan maintenance.
            if (app()->isDownForMaintenance() && !$this->isMaintenanceAdmin($superuser)) {
                $response['notification'] = [
                    'alert' => 'notify',
                    'type' => 'danger',
                    'content' => $this->maintenanceMessage(),
                ];

                return $this->response(503, $response);
            }

            if (filter_var($request->account_name, FILTER_VALIDATE_EMAIL)) {
                $field = 'email';
            } else {
                $field = 'username';
            }

            $credentials = [
                $field => $request->account_name,
                'password' => $request->password,
                'is_active' => true
            ];

            $remember = $request->remember ?? false;

            if ($validator->fails() OR Auth::guard('superuser')->attempt($credentials) == false OR !$superuser) {
                $response['notification'] = [
                    'alert' => 'notify',
                    'type' => 'danger',
                    'content' => 'Login Failed',
                ];

                return $this->response(400, $response);
            } else if ($validator->passes() AND Auth::guard('superuser')->attempt($credentials, $remember) == true) {
                $request->session()->regenerate();

                $user = Auth::guard('superuser')->user();

                try {
                    app(\App\Services\LoginGpsRecorder::class)->record($user, $request, 'password');
                } catch (\Throwable $e) {
                    report($e);
                }

                // Warning akun lama: email random / belum link Google -> arahkan ke Profil portal.
                if ($this->needsEmailFix($user)) {
                    $response['notification'] = [
                        'alert' => 'notify',
                        'type' => 'warning',
                        'content' => 'Login berhasil. Email akun Anda (' . e($user->email) . ') perlu diperbarui ke Gmail asli agar bisa hubungkan Google. Anda diarahkan ke halaman Profil.',
                    ];
                    $response['redirect_to'] = route('portal.profile');
                    return $this->response(200, $response);
                }

                if (empty($user->google_id)) {
                    $response['notification'] = [
                        'alert' => 'notify',
                        'type' => 'success',
                        'content' => 'Login berhasil. Akun belum terhubung Google — hubungkan di halaman Profile agar ke depan bisa login 1 klik.',
                    ];
                } else {
                    $response['notification'] = [
                        'alert' => 'notify',
                        'type' => 'success',
                        'content' => 'Success',
                    ];
                }

                return $this->response(200, $this->withModuleRedirect($user, $response));
            }
        } else {
            return redirect()->route('auth.superuser.index');
        }
    }

    public function logout(Request $request)
    {
        Auth::guard('superuser')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('auth.superuser.index');
    }

    public function getToken(Request $request) {
        if ($request->ajax()) {
            $superuser = Auth::guard('superuser')->user();
            $passcode = $request->link . '###' . $superuser->username;
            $encrypted = Crypt::encryptString($passcode);

            return response()->json($encrypted);
        } else {
            return 'hello';
        }
    }

    public function generateMagicLink($superuserId)
    {
        $user = Superuser::findOrFail($superuserId);

        $plainToken = Str::random(64);

        SuperuserLoginToken::create([
            'superuser_id' => $user->id,
            'token' => hash('sha256', $plainToken),
            'expires_at' => now()->addHours(12),
            'used' => false,
        ]);

        // Gunakan route agar lebih fleksibel
        return route('superuser.magic-login', ['token' => $plainToken]);
    }

    public function magicLogin($plainToken)
    {
        // Cari token di database
        $tokenData = SuperuserLoginToken::where('token', hash('sha256', $plainToken))
            ->where('used', false)
            ->where(function($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->first();

        if (!$tokenData) {
            return redirect()->route('auth.superuser.index')
                ->withErrors(['Token tidak valid atau sudah kadaluarsa.']);
        }

        // Gate maintenance: user biasa ditolak dengan pesan jelas.
        // Token sengaja TIDAK ditandai used agar bisa dipakai lagi
        // setelah maintenance selesai.
        if (app()->isDownForMaintenance() && !$this->isMaintenanceAdmin($tokenData->superuser)) {
            return redirect()->route('auth.superuser.index')
                ->withErrors([$this->maintenanceMessage()]);
        }

        $user = $tokenData->superuser;

        if (!$user || (int) ($user->is_active ?? 0) !== 1) {
            return redirect()->route('auth.superuser.index')
                ->withErrors(['Akun belum aktif. Hubungi admin untuk verifikasi.']);
        }

        // Konsumsi token secara atomik: hanya satu request yang boleh menang.
        $consumed = SuperuserLoginToken::where('id', $tokenData->id)
            ->where('used', false)
            ->update(['used' => true]);

        if ($consumed !== 1) {
            return redirect()->route('auth.superuser.index')
                ->withErrors(['Token tidak valid atau sudah kadaluarsa.']);
        }

        // Login otomatis
        Auth::guard('superuser')->login($user);
        request()->session()->regenerate();

        // Gateway selalu jadi halaman pertama agar profil & tautan Google
        // bisa dicek sebelum user masuk ke modul.
        return redirect()->route('portal.modules');
    }

    /**
     * Arahkan user ke gateway portal setelah login berhasil.
     * Gateway selalu tampil; user memilih modul dari sana.
     */
    protected function withModuleRedirect($user, array $response)
    {
        $modules = ModuleAccessService::forUser($user);

        if (count($modules) === 0) {
            $response['notification'] = [
                'alert' => 'notify',
                'type' => 'warning',
                'content' => 'Login berhasil, tetapi akun Anda belum memiliki akses modul. Hubungi admin untuk mendapatkan akses.',
            ];
        }

        $response['redirect_to'] = route('portal.modules');

        return $response;
    }

    /**
     * Email butuh diperbaiki kalau bukan Gmail / bukan domain kantor.
     * Akun lama yang pakai email random akan kena warning + diarahkan ke Profile.
     */
    protected function needsEmailFix($user)
    {
        if (!$user || empty($user->email)) {
            return true;
        }

        $email = strtolower(trim($user->email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return true;
        }

        $allowed = config('services.google.allowed_domains', ['gmail.com', 'googlemail.com']);
        $domain = substr(strrchr($email, '@'), 1);

        return !in_array($domain, $allowed, true);
    }

    /**
     * Admin (Developer/SuperAdmin) boleh login saat maintenance.
     * $user null (username tidak dikenal) dianggap bukan admin.
     */
    protected function isMaintenanceAdmin($user)
    {
        try {
            if ($user && method_exists($user, 'isExecutive') && $user->isExecutive()) {
                return true;
            }

            if ($user && method_exists($user, 'hasAnyRole')) {
                return $user->hasAnyRole(['Developer', 'SuperAdmin']);
            }

            if ($user && isset($user->is_superuser) && $user->is_superuser == 1) {
                return true;
            }
        } catch (\Throwable $e) {
            // abaikan, anggap bukan admin
        }

        return false;
    }

    /**
     * Ambil pesan maintenance dari file storage/framework/down,
     * fallback ke pesan default bila file tidak ada.
     */
    protected function maintenanceMessage()
    {
        $default = 'Sistem sedang dalam pemeliharaan (update fitur). Mohon simpan pekerjaan Anda dan coba login kembali nanti.';

        try {
            $raw = @file_get_contents(storage_path('framework/down'));
            $data = json_decode($raw, true);
            if (!empty($data['message'])) {
                return $data['message'];
            }
        } catch (\Throwable $e) {
            // pakai pesan default
        }

        return $default;
    }

    public function directLogin($id, Request $request)
    {
        try {
            Auth::guard('superuser')->loginUsingId($id);
            $request->session()->regenerate();

            $redirectPath = $request->query('redirect');
            $flag = $request->query('x', 'false');

            // Simpan flag agar bisa dipakai untuk pembatasan tampilan
            session(['is_from_agenda' => $flag === 'true']);

            // Direct login bisa langsung masuk ke modul lain (mis. AO)
            // lewat SSO portal, contoh:
            // /auth/superuser/direct-login/32?module=AO
            $user = Auth::guard('superuser')->user();
            $module = strtoupper(trim((string) $request->query('module', '')));

            if ($module === '' && is_string($redirectPath)) {
                $candidate = trim($redirectPath);

                if (preg_match('#^module[:/]([A-Za-z0-9_-]+)$#', $candidate, $match)) {
                    $module = strtoupper($match[1]);
                } elseif (in_array(strtoupper($candidate), ModuleAccessService::codes(), true)) {
                    $module = strtoupper($candidate);
                }
            }

            if ($module !== ''
                && ModuleAccessService::item($module)
                && ModuleAccessService::hasAccess($user, $module)) {
                return redirect()->away(ModuleSsoService::urlFor($module, $user));
            }

            // Validasi redirect agar tidak bisa sembarangan path
            $allowedPaths = [
                'superuser/penjualan/so_awal',
                'superuser/penjualan/sales_order_kontrak',
                'superuser/penjualan/sales_order_indent',
                'superuser/penjualan/so_proforma',
                'superuser/penjualan/sales_order_ppn/index_ppn_awal',
            ];

            if ($redirectPath && in_array($redirectPath, $allowedPaths)) {
                $redirectUrl = url($redirectPath);
            } else {
                $redirectUrl = route('superuser.index');
            }

            return redirect($redirectUrl);
        } catch (\Exception $e) {
            return redirect('/auth/superuser')->withErrors([
                'login' => 'Gagal login langsung: ' . $e->getMessage(),
            ]);
        }
    }
}
