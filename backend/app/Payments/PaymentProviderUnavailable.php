<?php

namespace App\Payments;

use Illuminate\Http\JsonResponse;
use RuntimeException;

class PaymentProviderUnavailable extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The payment provider does not answer. Please try again in a minute.');
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'reason' => 'provider_unavailable'], 503);
    }

    /** Expected, so it is not logged as an error. */
    public function report(): bool
    {
        return true;
    }
}
