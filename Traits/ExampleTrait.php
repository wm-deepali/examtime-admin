<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;

trait ExampleTrait
{
    public function logMessage($message)
    {
        Log::info($message);
        return "Logged message: " . $message;
    }
}
