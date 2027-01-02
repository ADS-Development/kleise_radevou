<?php

declare(strict_types=1);

namespace App\OwnDomain;

use RuntimeException;

/** The own-domain add-on is not sold to this business now: $reason is the line of admin/domain.php that says why. */
final class DomainNotSold extends RuntimeException
{
    public const string CLOSED = 'closed';

    public const string RUNNING = 'running';

    public function __construct(public readonly string $reason)
    {
        parent::__construct('The own-domain add-on is not sold: '.$reason.'.');
    }
}
