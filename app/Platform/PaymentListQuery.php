<?php

declare(strict_types=1);

namespace App\Platform;

/**
 * What the payments list is asked, read from the query string at the boundary: the search over the
 * business, who the invoice is to, the tax id and the invoice's number, the two dates over the
 * instant paid, each a calendar date in the console's zone with To inclusive, and the page counted
 * from one. A null is a field left unset, a malformed value having been read as one.
 */
final readonly class PaymentListQuery
{
    public function __construct(
        public ?string $search = null,
        public ?string $from = null,
        public ?string $to = null,
        public int $page = 1,
    ) {}
}
