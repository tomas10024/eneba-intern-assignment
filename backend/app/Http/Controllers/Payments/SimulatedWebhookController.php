<?php

namespace App\Http\Controllers\Payments;

use App\Payments\SimulatedWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Called by the provider, not by a buyer: no session, only the signature counts. */
class SimulatedWebhookController
{
    private const int BIGGEST_MESSAGE = 65_536;

    public function __invoke(Request $request, SimulatedWebhook $webhook): Response
    {
        $message = $request->getContent();
        abort_if(strlen($message) > self::BIGGEST_MESSAGE, 413);

        $webhook->receive($message, (string) $request->header('X-Simulated-Signature'));

        return response()->noContent();
    }
}
