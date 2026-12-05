<?php

namespace App\Http\Controllers\Superuser\Account;

use App\Entities\Account\LoginGpsLog;
use App\Entities\Account\Superuser;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\LoginGpsRecorder;

class LoginGpsController extends Controller
{
    public function dailyStatus(Request $request, LoginGpsRecorder $recorder)
    {
        return response()->json($recorder->dailyStatus(
            Auth::guard('superuser')->user(),
            $request->query('device_timezone')
        ));
    }

    public function captureDailyAccess(Request $request, LoginGpsRecorder $recorder)
    {
        $recorded = $recorder->recordDailyAccess(Auth::guard('superuser')->user(), $request);

        return response()->json(['ok' => true, 'recorded' => $recorded]);
    }

    public function index(Request $request)
    {
        $currentUser = Auth::guard('superuser')->user();
        $this->authorizeViewer($currentUser);

        $localDate = $request->input('local_date');
        if (!is_string($localDate) || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $localDate)
            || !checkdate((int) substr($localDate, 5, 2), (int) substr($localDate, 8, 2), (int) substr($localDate, 0, 4))) {
            $localDate = now('Asia/Jakarta')->toDateString();
        }

        $query = LoginGpsLog::with('user.roles')->whereDate('local_login_date', $localDate);
        if ($request->filled('user_id') && is_numeric($request->input('user_id'))) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        $logs = $query->orderBy('login_at', 'asc')
            ->paginate(10)
            ->appends(array_merge($request->query(), ['local_date' => $localDate]));

        return view('superuser.account.login_gps.index', [
            'logs' => $logs,
            'users' => Superuser::orderBy('username')->get(['id', 'username', 'name']),
            'filters' => array_merge($request->only(['user_id']), ['local_date' => $localDate]),
        ]);
    }

    private function authorizeViewer($user)
    {
        if (!$user || (strtolower((string) $user->username) !== 'nia' && !in_array($user->division ?? '', ['Management', 'Developer'], true) && !$user->hasAnyRole(['Developer', 'SuperAdmin', 'Admin']))) {
            abort(403, 'Anda tidak memiliki akses untuk melihat catatan login GPS.');
        }
    }
}
