<?php

declare(strict_types=1);

namespace App\Application\Registry;

/** What the registry said of a number: the business that holds it, or null for none. */
final readonly class RegistryAnswer
{
    public function __construct(public ?RegisteredBusiness $business) {}
}
