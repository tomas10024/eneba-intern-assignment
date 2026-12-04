<?php

namespace App\Payments;

/** A new payment session: its ID, and where the buyer pays. */
readonly class PaymentPage
{
    /** @param string $url an address in Ameba ("/pay/…") or on the provider's website */
    public function __construct(public string $sessionId, public string $url) {}
}
