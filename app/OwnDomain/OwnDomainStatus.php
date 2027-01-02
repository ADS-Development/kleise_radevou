<?php

declare(strict_types=1);

namespace App\OwnDomain;

/**
 * Where a connected domain stands: waiting for its DNS record and its certificate, answering, or
 * answering no longer after it did.
 */
enum OwnDomainStatus: string
{
    case Pending = 'pending';

    case Live = 'live';

    case Failing = 'failing';
}
