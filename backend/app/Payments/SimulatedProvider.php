<?php

namespace App\Payments;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use stdClass;

/** Stands in for a real payment provider. Its table is its own memory, the checkout never reads it. */
class SimulatedProvider implements PaymentProvider
{
    private const string TABLE = 'simulated_payment_sessions';

    public function name(): string
    {
        return 'simulated';
    }

    public function createSession(string $orderId, int $amountCents, CarbonInterface $expiresAt): PaymentPage
    {
        $this->refuseInsideTransaction();

        $order = DB::table('orders')->where('public_id', $orderId)->value('id');

        // P3: a repeated call finds the row that is already there.
        DB::table(self::TABLE)->insertOrIgnore([
            'order_id' => $order,
            'amount_cents' => $amountCents,
            'expires_at' => $expiresAt,
            'created_at' => now(),
        ]);

        $id = DB::table(self::TABLE)->where('order_id', $order)->value('id');

        return new PaymentPage($id, "/pay/{$id}");
    }

    public function check(string $sessionId): PaymentState
    {
        $this->refuseInsideTransaction();
        $session = $this->answer($sessionId);

        if ($session->status === 'open' && now()->gte($session->expires_at)) {
            return $this->expire($sessionId);
        }

        return $this->state($session);
    }

    public function expire(string $sessionId): PaymentState
    {
        $this->refuseInsideTransaction();
        $this->answer($sessionId);

        // P4: one conditional update. Paying is another one, so only one of them can win.
        DB::table(self::TABLE)->where('id', $sessionId)->where('status', 'open')
            ->update(['status' => 'expired', 'expired_at' => now()]);

        return $this->state($this->session($sessionId));
    }

    public function refund(string $sessionId, int $amountCents): string
    {
        $this->refuseInsideTransaction();
        $this->answer($sessionId);

        DB::table(self::TABLE)->where('id', $sessionId)->where('status', 'complete')->whereNull('refund_id')
            ->update(['refund_id' => 'refund_'.Str::uuid(), 'refunded_at' => now()]);

        return $this->session($sessionId)->refund_id
            ?? throw new LogicException('Only a paid session can be refunded.');
    }

    /** The buyer pays on the provider's page. True if it is paid now, also when it was already. */
    public function pay(string $sessionId): bool
    {
        $this->refuseInsideTransaction();
        $this->answer($sessionId);

        DB::table(self::TABLE)->where('id', $sessionId)->where('status', 'open')->where('expires_at', '>', now())
            ->update(['status' => 'complete', 'completed_at' => now()]);

        return $this->session($sessionId)->status === 'complete';
    }

    /** The "provider unavailable" button. */
    public function stopAnswering(string $sessionId, int $seconds): void
    {
        DB::table(self::TABLE)->where('id', $sessionId)->update(['unavailable_until' => now()->addSeconds($seconds)]);
    }

    public function session(string $sessionId): stdClass
    {
        return DB::table(self::TABLE)->where('id', $sessionId)->firstOrFail();
    }

    private function answer(string $sessionId): stdClass
    {
        $session = $this->session($sessionId);

        if ($session->unavailable_until !== null && now()->lt($session->unavailable_until)) {
            throw new PaymentProviderUnavailable;
        }

        return $session;
    }

    private function state(stdClass $session): PaymentState
    {
        return match ($session->status) {
            'open' => PaymentState::open(),
            'complete' => PaymentState::paid($session->amount_cents),
            'expired' => PaymentState::expired(),
        };
    }

    private function refuseInsideTransaction(): void
    {
        if (DB::transactionLevel() > 0) {
            throw new LogicException('The payment provider must not be called inside a transaction.');
        }
    }
}
