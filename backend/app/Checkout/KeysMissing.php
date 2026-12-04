<?php

namespace App\Checkout;

use RuntimeException;

/** Not enough free keys. Undoes the whole transaction. */
class KeysMissing extends RuntimeException {}
