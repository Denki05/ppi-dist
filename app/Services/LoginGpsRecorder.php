<?php

namespace App\Services;

use App\Entities\Account\LoginGpsLog;
use App\Entities\Account\Superuser;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoginGpsRecorder
{
    private const TIMEZONES = [
        'Asia/Jakarta' => 'WIB',
        'Asia/Pontianak' => 'WIB',
        'Asia/Makassar' => 'WITA',
        'Asia/Ujung_Pandang' => 'WITA',
        'Asia/Jayapura' => 'WIT',
    ];

    public function pendingLocation(Request $request)
    {
        $request->session()->put('login_gps_pending', [
            'location' => $this->locationData($request),
            'prepared_at' => now('UTC')->timestamp,
        ]);
    }

    public function record(Superuser $user, Request $request, string $method, array $location = null)
    {
        if (method_exists($user, 'isExecutive') && $user->isExecutive()) {
            return;
        }

        $loginAt = now('UTC');
        $location = $location ?: $this->locationData($request);
        $timezone = $location['timezone'];
        $localLoginAt = $loginAt->copy()->setTimezone($timezone);

        DB::transaction(function () use ($user, $request, $method, $location, $loginAt, $timezone, $localLoginAt) {
            Superuser::whereKey($user->id)->lockForUpdate()->first();
            $alreadyAccessed = $this->hasAccessForDate($user, $localLoginAt->toDateString(), $timezone);

            LoginGpsLog::create($this->logAttributes(
                $user,
                $request,
                $method,
                $location,
                $loginAt,
                $localLoginAt->toDateString(),
                $alreadyAccessed ? 'login' : 'login_first_daily',
                $alreadyAccessed ? null : $localLoginAt->toDateString()
            ));
        });
    }

    public function dailyStatus(Superuser $user, $deviceTimezone)
    {
        $timezone = $this->timezoneName($deviceTimezone);
        $localDate = now($timezone)->toDateString();

        if (method_exists($user, 'isExecutive') && $user->isExecutive()) {
            return [
                'needs_capture' => false,
                'timezone' => $timezone,
                'local_date' => $localDate,
            ];
        }

        $alreadyAccessed = $this->hasAccessForDate($user, $localDate, $timezone);

        return [
            'needs_capture' => !$alreadyAccessed,
            'timezone' => $timezone,
            'local_date' => $localDate,
        ];
    }

    public function recordDailyAccess(Superuser $user, Request $request)
    {
        if (method_exists($user, 'isExecutive') && $user->isExecutive()) {
            return false;
        }

        $location = $this->locationData($request);
        $loginAt = now('UTC');
        $localDate = $loginAt->copy()->setTimezone($location['timezone'])->toDateString();

        return DB::transaction(function () use ($user, $request, $location, $loginAt, $localDate) {
            Superuser::whereKey($user->id)->lockForUpdate()->first();
            $alreadyAccessed = $this->hasAccessForDate($user, $localDate, $location['timezone']);

            if ($alreadyAccessed) {
                return false;
            }

            LoginGpsLog::create($this->logAttributes(
                $user,
                $request,
                'session',
                $location,
                $loginAt,
                $localDate,
                'daily_access',
                $localDate
            ));

            return true;
        });
    }

    private function hasAccessForDate(Superuser $user, string $localDate, string $timezone)
    {
        return LoginGpsLog::where('user_id', $user->id)
            ->where(function ($query) use ($localDate, $timezone) {
                $query->where(function ($dailyQuery) use ($localDate) {
                    $dailyQuery->where('daily_access_date', $localDate);
                })->orWhere(function ($eventQuery) use ($localDate, $timezone) {
                    $eventQuery->where('local_login_date', $localDate)
                        ->where('timezone', $timezone);
                });
            })
            ->exists();
    }

    private function logAttributes(Superuser $user, Request $request, string $method, array $location, $occurredAt, string $localDate, string $eventType, $dailyAccessDate)
    {
        return [
            'user_id' => $user->id,
            'login_method' => $method,
            'event_type' => $eventType,
            'login_at' => $occurredAt->format('Y-m-d H:i:s'),
            'local_login_date' => $localDate,
            'daily_access_date' => $dailyAccessDate,
            'timezone' => $location['timezone'],
            'timezone_label' => $location['timezone_label'],
            'latitude' => $location['latitude'],
            'longitude' => $location['longitude'],
            'accuracy_meters' => $location['accuracy_meters'],
            'location_captured_at' => $location['location_captured_at'],
            'location_status' => $location['location_status'],
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ];
    }

    private function timezoneName($deviceTimezone)
    {
        $deviceTimezone = is_string($deviceTimezone) ? trim($deviceTimezone) : '';

        return isset(self::TIMEZONES[$deviceTimezone]) ? $deviceTimezone : 'Asia/Jakarta';
    }

    public function consumePendingLocation(Request $request)
    {
        $pending = $request->session()->pull('login_gps_pending');

        if (!$pending || now('UTC')->timestamp - (int) ($pending['prepared_at'] ?? 0) > 600) {
            return null;
        }

        return $pending['location'] ?? null;
    }

    private function locationData(Request $request)
    {
        $deviceTimezoneInput = $request->input('device_timezone');
        $deviceTimezone = is_string($deviceTimezoneInput) ? trim($deviceTimezoneInput) : '';
        $timezone = $this->timezoneName($deviceTimezone);
        $statusInput = $request->input('location_status', 'unavailable');
        $status = is_string($statusInput) ? $statusInput : 'unavailable';
        $allowedStatuses = ['available', 'denied', 'unavailable', 'timeout', 'unsupported'];
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'unavailable';
        }

        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');
        $accuracy = $request->input('accuracy_meters');
        $hasCoordinates = is_numeric($latitude) && is_numeric($longitude)
            && (float) $latitude >= -90 && (float) $latitude <= 90
            && (float) $longitude >= -180 && (float) $longitude <= 180;

        if ($status !== 'available' || !$hasCoordinates) {
            if ($status === 'available') {
                $status = 'unavailable';
            }
            $latitude = null;
            $longitude = null;
            $accuracy = null;
        } elseif (!is_numeric($accuracy) || (float) $accuracy < 0 || (float) $accuracy > 10000000) {
            $accuracy = null;
        }

        $capturedAt = null;
        if ($status === 'available' && $request->filled('location_captured_at')) {
            try {
                $captured = Carbon::parse($request->input('location_captured_at'))->utc();
                if ($captured->lt(now('UTC')->subMinutes(15)) || $captured->gt(now('UTC')->addMinute())) {
                    throw new \UnexpectedValueException();
                }
                $capturedAt = $captured->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
                $status = 'unavailable';
                $latitude = null;
                $longitude = null;
                $accuracy = null;
            }
        }

        if ($status === 'unavailable') {
            $capturedAt = null;
        }

        return [
            'timezone' => $timezone,
            'timezone_label' => self::TIMEZONES[$timezone] . ($deviceTimezone === $timezone ? '' : ' (fallback)'),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'accuracy_meters' => $accuracy,
            'location_captured_at' => $capturedAt,
            'location_status' => $status,
        ];
    }
}
