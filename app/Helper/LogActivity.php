<?php

namespace App\Helper;

use Request;
use App\Entities\Account\LogActivitys;

class LogActivity
{
    public static function addToLog($subject)
    {
        // Login superuser memakai guard 'superuser', sedangkan auth()->id()
        // membaca guard default 'web'. Tanpa fallback ini user_id log salah
        // (selalu 1) walaupun user sedang login.
        $userId = auth('superuser')->id() ?: auth()->id() ?: 1;

        $log = [
            'subject' => $subject,
            'url' => Request::fullUrl(),
            'method' => Request::method(),
            'ip' => Request::ip(),
            'agent' => Request::header('user-agent'),
            'user_id' => $userId,
        ];

        // Handle any potential exceptions
        try {
            LogActivitys::create($log); // Assuming LogActivitys is a typo and should be LogActivity
        } catch (\Exception $e) {
            // Log or handle the exception appropriately
            \Log::error('Error saving log: ' . $e->getMessage());
        }
    }

    public static function logActivityLists()
    {
        return LogActivitys::latest()->get(); // Assuming LogActivitys is a typo and should be LogActivity
    }
}