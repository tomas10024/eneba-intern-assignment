<?php

namespace App\Checkout;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** A normal reason why an order cannot start. The browser shows it and offers the next step. */
class CheckoutRefused extends RuntimeException
{
    /** @param array<string, mixed> $details */
    private function __construct(public readonly string $reason, string $message, public readonly array $details = [])
    {
        parent::__construct($message);
    }

    public static function soldOut(): self
    {
        return new self('cart_changed', 'Something in your cart is no longer available.');
    }

    public static function priceChanged(): self
    {
        return new self('cart_changed', 'A price has changed. Please check the new total.');
    }

    public static function keyUsedForAnotherCart(): self
    {
        return new self('order_ended', 'This checkout was already used for another cart.');
    }

    public static function orderEnded(): self
    {
        return new self('order_ended', 'The reservation has ended.');
    }

    public static function oldOrderIsPaid(string $orderId): self
    {
        return new self('old_order_paid', 'Your previous order was already paid. Nothing new was started.', ['order_id' => $orderId]);
    }

    public static function oldOrderIsClosing(string $orderId): self
    {
        return new self('old_order_closing', 'Your previous payment is still being checked. Please try again in a minute.', ['order_id' => $orderId]);
    }

    public static function tooManyAtOnce(): self
    {
        return new self('busy', 'Several checkouts are running at once. Please try again.');
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'reason' => $this->reason, ...$this->details], 409);
    }

    /** Expected, so it is not logged as an error. */
    public function report(): bool
    {
        return true;
    }
}
