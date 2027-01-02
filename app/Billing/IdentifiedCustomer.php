<?php

declare(strict_types=1);

namespace App\Billing;

/**
 * The provider's customer after a payer's details were put on it, and whether it now carries the
 * tax number: the provider may refuse one, and its checkout must then ask for it.
 */
final readonly class IdentifiedCustomer
{
    public function __construct(public string $customerId, public bool $identified) {}
}
