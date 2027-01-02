<?php

declare(strict_types=1);

namespace App\Platform;

/**
 * One account FreeShape looked at: the subscription state it was in, why it is left as it is, null
 * where it is moved to the free shape, and the provider's customer its subscriptions row named.
 */
final readonly class FreedAccount
{
    public function __construct(
        public string $slug,
        public string $state,
        public ?string $left,
        public ?string $customer,
    ) {}
}
