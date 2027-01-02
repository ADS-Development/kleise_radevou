<?php

declare(strict_types=1);

namespace App\Application\Registry;

/**
 * The tax office's registry of businesses, asked about one Greek tax number. It is off while the
 * server holds no codes for it, and then nothing is asked and nothing is said of any business.
 *
 * An answer is either a business or that the registry knows none of that number. Null is neither:
 * the registry could not be asked, or refused the platform itself, and the caller asks another
 * time. So a bad afternoon there never counts against a business, and nothing here throws.
 *
 * Every question is counted against the platform's monthly limit, and the registry tells the
 * number's holder who asked, so a caller asks only for an owner whose email is confirmed.
 */
interface BusinessRegistry
{
    public function on(): bool;

    /** @param  string  $number  nine digits, TaxNumber's number of a Greek business */
    public function ask(string $number): ?RegistryAnswer;
}
