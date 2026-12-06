<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Contracts\Container\Container;
use LogicException;

/**
 * The buyer picks the provider at checkout (decision 148). An order always stays with the one it started with.
 */
class PaymentProviders
{
    public function __construct(private Container $container) {}

    /**
     * The simulated provider always, Stripe once both of its keys are set.
     *
     * @return list<string>
     */
    public function available(): array
    {
        $hasStripe = filled(config('payments.stripe.secret_key')) && filled(config('payments.stripe.webhook_secret'));

        return $hasStripe ? ['simulated', 'stripe'] : ['simulated'];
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
            default => throw new LogicException("Unknown payment provider \"{$name}\"."),
        };
    }
}
