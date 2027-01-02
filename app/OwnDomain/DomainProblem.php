<?php

declare(strict_types=1);

namespace App\OwnDomain;

/**
 * What a check found missing, each worded for the owner under the domain section's problems.
 */
enum DomainProblem: string
{
    /** The DNS record is not there yet, or points elsewhere. */
    case Record = 'record';

    /** The record is right and the certificate is being issued. */
    case Certificate = 'certificate';

    /** The domain's own CAA record forbids the certificate. */
    case Forbidden = 'forbidden';

    /** The provider refuses this domain; only support can look at it. */
    case Refused = 'refused';

    /** Everything is in place and the domain does not open our page. */
    case Unreachable = 'unreachable';

    /** The provider could not be asked just now. */
    case Unknown = 'unknown';
}
