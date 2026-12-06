<?php

// One buyer, webhook or check in its own process. Started by ParallelTest.

use App\Checkout\Cart;
use App\Checkout\CheckoutRefused;
use App\Checkout\CheckPayment;
use App\Checkout\CloseOrder;
use App\Checkout\CloseReason;
use App\Checkout\ContinueOrders;
use App\Checkout\StartOrder;
use App\Models\Order;
use App\Payments\SimulatedProvider;
use App\Payments\SimulatedWebhook;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! str_ends_with((string) DB::connection()->getDatabaseName(), '_test')) {
    fwrite(STDERR, 'Refusing to run on this database.');
    exit(1);
}

$job = json_decode($argv[1], true);
$order = isset($job['order']) ? Order::query()->findOrFail($job['order']) : null;

$work = match ($job['job']) {
    'start' => fn () => app(StartOrder::class)->handle($job['user'], new Cart($job['cart']), $job['total'], $job['key'], 'simulated'),
    'check' => fn () => app(CheckPayment::class)->handle($order),
    'cancel' => fn () => app(CloseOrder::class)->handle($order, CloseReason::BuyerCancelled),
    'pay' => function () use ($order) {
        app(SimulatedProvider::class)->pay($order->payment_session_id);

        return $order;
    },
    'webhook' => function () use ($order) {
        app(SimulatedWebhook::class)->send($order->payment_session_id, $order->public_id);

        return $order->refresh();
    },
    'continue' => function () use ($order) {
        app(ContinueOrders::class)->few();

        return $order;
    },
};

// The starting gate.
DB::statement('SELECT pg_advisory_lock_shared(?)', [$argv[2]]);
DB::statement('SELECT pg_advisory_unlock_shared(?)', [$argv[2]]);

try {
    $result = $work();
    echo $job['job'] === 'continue' ? 'continued' : $result->status->value;
} catch (CheckoutRefused $refused) {
    echo $refused->reason;
}
