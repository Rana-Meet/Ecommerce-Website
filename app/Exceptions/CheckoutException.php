<?php

namespace App\Exceptions;

use RuntimeException;

/** A user-facing problem during checkout (stock, inactive product, empty cart...). */
class CheckoutException extends RuntimeException
{
}
