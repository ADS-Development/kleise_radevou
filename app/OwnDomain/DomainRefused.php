<?php

declare(strict_types=1);

namespace App\OwnDomain;

use RuntimeException;

/**
 * A domain that cannot be connected, by the code of its sentence in admin/domain.php's refusals.
 */
final class DomainRefused extends RuntimeException
{
    public const string CLOSED = 'closed';

    public const string NOT_BOUGHT = 'not_bought';

    public const string HOLDS_ONE = 'holds_one';

    public const string TAKEN = 'taken';

    public function __construct(public readonly string $reason)
    {
        parent::__construct('The domain was refused: '.$reason.'.');
    }
}
