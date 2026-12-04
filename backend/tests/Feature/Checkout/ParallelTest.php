<?php

namespace Tests\Feature\Checkout;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDO;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Real processes with their own database connections. All of them wait for one lock
 * and start at the same moment, otherwise such a test would prove nothing.
 */
class ParallelTest extends CheckoutTestCase
{
    private const int START_LOCK = 4242;

    public function test_fifty_buyers_one_key(): void
    {
        $this->addKeys(1, 1);

        $results = $this->together(array_map(fn (int $user) => $this->startJob($user, [1 => 1], 1000), $this->buyers(50)));

        $this->assertSame(['cart_changed' => 49, 'pending' => 1], $results);
        $this->assertSame(1, Order::query()->count());
        $this->assertKeys(['reserved' => 1]);
    }

    public function test_thirty_buyers_thirty_keys(): void
    {
        $this->addKeys(1, 30);

        $results = $this->together(array_map(fn (int $user) => $this->startJob($user, [1 => 1], 1000), $this->buyers(30)));

        // Nobody is told "sold out" while keys are free.
        $this->assertSame(['pending' => 30], $results);
        $this->assertSame(30, DB::table('game_keys')->distinct()->count('order_item_id'));
    }

    public function test_the_same_offers_in_opposite_order_do_not_deadlock(): void
    {
        $this->addKeys(1, 20);
        $this->addKeys(3, 20);
        $before = $this->deadlocks();

        $results = $this->together(array_map(
            fn (int $user) => $this->startJob($user, $user % 2 ? [1 => 1, 3 => 1] : [3 => 1, 1 => 1], 1500),
            $this->buyers(30),
        ));

        $this->assertSame(['cart_changed' => 10, 'pending' => 20], $results);
        $this->assertSame($before, $this->deadlocks());
        $this->assertKeys(['reserved' => 20]);
        $this->assertKeys(['reserved' => 20], offer: 3);
    }

    public function test_one_attempt_sent_ten_times_is_one_order(): void
    {
        $this->addKeys(1, 10);
        $job = $this->startJob($this->buyer->id, [1 => 1], 1000);

        $this->assertSame(['pending' => 10], $this->together(array_fill(0, 10, $job)));
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, DB::table('simulated_payment_sessions')->count());
        $this->assertKeys(['reserved' => 1, 'available' => 9]);
    }

    public function test_ten_tabs_of_one_buyer_have_at_most_one_open_order(): void
    {
        $this->addKeys(1, 10);
        $jobs = array_map(fn (int $i) => $this->startJob($this->buyer->id, [1 => $i % 5 + 1], ($i % 5 + 1) * 1000), range(1, 10));

        $results = $this->together($jobs);

        $open = Order::query()->whereIn('status', ['pending', 'closing'])->get();
        $this->assertLessThanOrEqual(1, $open->count());
        $this->assertSame((int) $open->first()?->items->sum('quantity'), DB::table('game_keys')->where('status', 'reserved')->count());
        $this->assertSame([], array_diff(array_keys($results), ['pending', 'closing', 'cancelled', 'busy', 'old_order_closing', 'order_ended']));
    }

    public function test_twenty_webhooks_and_checks_deliver_once(): void
    {
        $this->addKeys(1, 5);
        $order = $this->startedOrder([1 => 2]);
        $this->payWithoutTellingUs($order);

        $results = $this->together([
            ...array_fill(0, 10, ['job' => 'webhook', 'order' => $order->id]),
            ...array_fill(0, 10, ['job' => 'check', 'order' => $order->id]),
        ]);

        $this->assertSame(['fulfilled' => 20], $results);
        $this->assertKeys(['sold' => 2, 'available' => 3]);
        $this->assertSame(2, DB::table('products')->where('id', 1)->value('sold_count'));
        $this->assertSame(1, DB::table('payment_events')->count());
    }

    public function test_paying_and_cancelling_at_once_is_never_both(): void
    {
        for ($round = 0; $round < 3; $round++) {
            $this->addKeys(1, 1);
            $order = $this->startedOrder();

            $this->together([
                ...array_fill(0, 6, ['job' => 'pay', 'order' => $order->id]),
                ...array_fill(0, 6, ['job' => 'cancel', 'order' => $order->id]),
                ...array_fill(0, 4, ['job' => 'check', 'order' => $order->id]),
            ]);

            $order = $this->checkPayment($order);
            $session = DB::table('simulated_payment_sessions')->where('order_id', $order->id)->value('status');
            $this->assertContains([$order->status->value, $session], [['fulfilled', 'complete'], ['cancelled', 'expired']]);
            $this->assertSame(0, DB::table('game_keys')->where('status', 'reserved')->count());
        }
    }

    public function test_a_wrong_payment_is_refunded_once(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        DB::table('simulated_payment_sessions')->update(['amount_cents' => 999]);
        $this->payWithoutTellingUs($order);

        $this->assertSame(['refunded' => 12], $this->together(array_fill(0, 12, ['job' => 'check', 'order' => $order->id])));
        $this->assertSame($order->fresh()->refund_id, DB::table('simulated_payment_sessions')->value('refund_id'));
    }

    public function test_buyers_and_cleaners_fight_for_an_overdue_key(): void
    {
        $this->addKeys(1, 1);
        $old = $this->startedOrder();
        DB::table('orders')->update(['reserved_until' => now()->subMinute(), 'updated_at' => now()->subHour()]);

        $results = $this->together([
            ...array_map(fn (int $user) => $this->startJob($user, [1 => 1], 1000), $this->buyers(15)),
            ...array_fill(0, 10, ['job' => 'continue', 'order' => $old->id]),
            ...array_fill(0, 5, ['job' => 'check', 'order' => $old->id]),
        ]);

        $this->assertStatus('expired', $old);
        $this->assertLessThanOrEqual(1, $results['pending'] ?? 0);
        $this->assertSame(0, $results['error'] ?? 0);
        $this->assertSame(1, DB::table('game_keys')->count());
        $this->assertSame(Order::query()->where('status', 'pending')->count(), DB::table('game_keys')->where('status', 'reserved')->count());
    }

    public function test_a_price_that_is_being_changed_is_waited_for(): void
    {
        $this->addKeys(1, 1);
        $seller = $this->separateConnection();
        $seller->beginTransaction();
        $seller->exec('UPDATE offers SET price_cents = 1500 WHERE id = 1');

        $buyer = $this->worker($this->startJob($this->buyer->id, [1 => 1], 1000));
        $buyer->start();
        // Asked on another connection: inside a transaction Postgres repeats its first answer.
        $this->waitUntil(fn () => ! $buyer->isRunning() || DB::scalar(
            "SELECT count(*) FROM pg_stat_activity WHERE datname = current_database() AND wait_event_type = 'Lock'") === 1);
        $seller->commit();
        $buyer->wait();

        // Not sold for the price from before the change.
        $this->assertSame('cart_changed', trim($buyer->getOutput()), $buyer->getErrorOutput());
        $this->assertSame(0, Order::query()->count());
    }

    /** @return list<int> */
    private function buyers(int $amount): array
    {
        return array_map(fn () => User::factory()->create()->id, range(1, $amount));
    }

    private function startJob(int $user, array $cart, int $total): array
    {
        return ['job' => 'start', 'user' => $user, 'cart' => $cart, 'total' => $total, 'key' => (string) Str::uuid()];
    }

    /**
     * @param  list<array<string, mixed>>  $jobs
     * @return array<string, int> amount of each result
     */
    private function together(array $jobs): array
    {
        $gate = $this->separateConnection();
        $gate->exec('SELECT pg_advisory_lock('.self::START_LOCK.')');

        $processes = array_map(function (array $job): Process {
            $process = $this->worker($job);
            $process->start();

            return $process;
        }, $jobs);

        $this->waitUntilAllAreReady($gate, $processes);
        $gate->exec('SELECT pg_advisory_unlock('.self::START_LOCK.')');

        $results = [];
        foreach ($processes as $process) {
            $process->wait();
            $result = trim($process->getOutput());
            if (! $process->isSuccessful()) {
                $this->fail($process->getErrorOutput().$result);
            }
            $results[$result] = ($results[$result] ?? 0) + 1;
        }
        ksort($results);

        return $results;
    }

    private function waitUntilAllAreReady(PDO $gate, array $processes): void
    {
        $this->waitUntil(
            fn () => $gate->query("SELECT count(*) FROM pg_locks WHERE locktype = 'advisory' AND NOT granted")->fetchColumn() === count($processes),
            fn () => $processes[0]->getErrorOutput().$processes[0]->getOutput(),
        );
    }

    private function waitUntil(callable $isReady, ?callable $explain = null): void
    {
        for ($i = 0; $i < 600; $i++) {
            if ($isReady()) {
                return;
            }
            usleep(100_000);
        }

        throw new RuntimeException('This did not happen within a minute. '.($explain ? $explain() : ''));
    }

    private function worker(array $job): Process
    {
        return new Process([PHP_BINARY, base_path('tests/parallel-worker.php'), json_encode($job), (string) self::START_LOCK], timeout: 120);
    }

    private function deadlocks(): int
    {
        return (int) DB::scalar('SELECT deadlocks FROM pg_stat_database WHERE datname = current_database()');
    }

    private function separateConnection(): PDO
    {
        $config = config('database.connections.pgsql');

        return new PDO("pgsql:host={$config['host']};port={$config['port']};dbname={$config['database']}", $config['username'], $config['password']);
    }
}
