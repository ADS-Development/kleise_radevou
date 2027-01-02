<?php

declare(strict_types=1);

namespace App\Tenancy;

/**
 * An owner's yes to the platform's news by email: the version of the sentence the box was ticked
 * under, the day its wording was last changed, kept beside the instant so what was agreed to can
 * be shown later. The box is optional and starts unticked; a signup without it carries none.
 */
final readonly class MarketingConsent
{
    /** The day signup.php's and business.php's marketing sentence last changed. */
    public const string VERSION = '2027-01-02';

    public function __construct(public string $version = self::VERSION) {}
}
