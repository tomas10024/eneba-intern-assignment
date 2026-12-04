<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Contracts\Container\Container;
use LogicException;

/**
 * New orders use the provider in the PAYMENT_PROVIDER setting (decision 146).
 * An order always stays with the provider it started with, also after the setting changes.
 */
class PaymentProviders
{
    public function __construct(private Container $container) {}

    public function current(): PaymentProvider
    {
        return $this->named((string) config('payments.provider'));
    }

    public function for(Order $order): PaymentProvider
    {
        return $this->named($order->payment_provider);
    }

    public function named(string $name): PaymentProvider
    {
        return match ($name) {
            'simulated' => $this->container->make(SimulatedProvider::class),
            'stripe' => $this->container->make(StripeProvider::class),
            default => throw new LogicException("Unknown payment provider \"{$name}\". PAYMENT_PROVIDER must be simulated or stripe."),
        };
    }
}
