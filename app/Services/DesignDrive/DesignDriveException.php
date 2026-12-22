<?php

namespace App\Services\DesignDrive;

use Exception;

class DesignDriveException extends Exception
{
    protected $errorCode;

    public function __construct($message, $errorCode = 'INTERNAL_ERROR', $status = 502)
    {
        parent::__construct($message, $status);

        $this->errorCode = $errorCode;
    }

    public function errorCode()
    {
        return $this->errorCode;
    }
}
