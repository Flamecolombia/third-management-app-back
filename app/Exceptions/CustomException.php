<?php

namespace App\Exceptions;

use Exception;

class CustomException extends Exception
{
    protected $detail;

    public function __construct($message = "Se ha presentado un inconveniente", $code = 0, $detail = null)
    {
        parent::__construct($message, $code);
        $this->detail = $detail;
    }

    public function getDetail()
    {
        return $this->detail;
    }
}
