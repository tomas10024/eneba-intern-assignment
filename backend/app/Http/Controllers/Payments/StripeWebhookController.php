<?php

namespace App\Http\Controllers\Payments;

use App\Payments\StripeWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Called by Stripe, not by a buyer: no session, only the signature counts. */
class StripeWebhookController
{
    private const int BIGGEST_MESSAGE = 65_536;

    public function __invoke(Request $request, StripeWebhook $webhook): Response
    {
        $message = $request->getContent();
        abort_if(strlen($message) > self::BIGGEST_MESSAGE, 413);

        $webhook->receive($message, (string) $request->header('Stripe-Signature'));

        return response()->noContent();
    }
}
