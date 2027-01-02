<?php

declare(strict_types=1);

namespace App\Application\Registry;

/**
 * A business as the registry holds it. A text the registry leaves empty is null. The codes are
 * every activity's, the main one first, eight digits each, and the activity is the main one's
 * own description.
 */
final readonly class RegisteredBusiness
{
    /** @param  list<string>  $activityCodes */
    public function __construct(
        public bool $active,
        public ?string $legalName,
        public ?string $taxOffice,
        public ?string $activity,
        public ?string $addressLine,
        public ?string $postalCode,
        public ?string $city,
        public array $activityCodes,
    ) {}
}
