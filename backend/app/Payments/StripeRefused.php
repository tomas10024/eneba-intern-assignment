<?php

namespace App\Payments;

use RuntimeException;

/** Stripe answered, and said no: a wrong request or a session in the wrong state. Logged as an error. */
class StripeRefused extends RuntimeException {}
