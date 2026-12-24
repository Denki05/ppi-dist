<?php

namespace App\Services\DesignDrive;

use Exception;

class DesignDriveException extends Exception
{
    protected $errorCode;

    protected $httpStatus;

    public function __construct($message, $errorCode = 'INTERNAL_ERROR', $status = 502)
    {
        parent::__construct($message, (int) $status);

        $this->errorCode = $errorCode;
        $this->httpStatus = (int) $status;
    }

    public function errorCode()
    {
        return $this->errorCode;
    }

    public function httpStatus()
    {
        return $this->httpStatus;
    }
}
