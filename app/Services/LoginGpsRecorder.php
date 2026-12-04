<?php

namespace App\Services;

use App\Entities\Account\LoginGpsLog;
use App\Entities\Account\Superuser;
use Carbon\Carbon;
use Illuminate\Http\Request;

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
        $loginAt = now('UTC');
        $location = $location ?: $this->locationData($request);
        $timezone = $location['timezone'];
        $localLoginAt = $loginAt->copy()->setTimezone($timezone);

        LoginGpsLog::create([
            'user_id' => $user->id,
            'login_method' => $method,
            'login_at' => $loginAt->format('Y-m-d H:i:s'),
            'local_login_date' => $localLoginAt->toDateString(),
            'timezone' => $timezone,
            'timezone_label' => $location['timezone_label'],
            'latitude' => $location['latitude'],
            'longitude' => $location['longitude'],
            'accuracy_meters' => $location['accuracy_meters'],
            'location_captured_at' => $location['location_captured_at'],
            'location_status' => $location['location_status'],
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);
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
        $timezone = isset(self::TIMEZONES[$deviceTimezone]) ? $deviceTimezone : 'Asia/Jakarta';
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
