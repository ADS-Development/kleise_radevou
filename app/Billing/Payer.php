<?php

declare(strict_types=1);

namespace App\Billing;

use App\Tenancy\BusinessDetails;
use App\Tenancy\TaxNumber;

/**
 * Who a charge is invoiced to, as the business gave it at signup or on its Business details screen:
 * what the provider's customer carries so the checkout does not ask for it again.
 *
 * There is one only where both the legal name and a tax number of a country of the EU are held. The
 * provider's page asks for the two together and hides both once the customer has a number, so a
 * number alone would leave the invoice without a name.
 */
final readonly class Payer
{
    /** The countries whose VAT number the provider takes as eu_vat, by their ISO code. */
    private const array EU = ['AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'HU', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK'];

    /** What a Greek VAT number starts with, which is not the country's ISO code. */
    private const string GREEK_PREFIX = 'EL';

    private function __construct(
        public string $name,
        public string $vatNumber,
        public string $country,
        public ?string $addressLine,
        public ?string $postalCode,
        public ?string $city,
    ) {}

    public static function of(?BusinessDetails $details): ?self
    {
        if ($details === null || $details->taxId === null || $details->legalName === null || ! in_array($details->country, self::EU, true)) {
            return null;
        }

        return new self(
            name: $details->legalName,
            vatNumber: ($details->country === TaxNumber::GREECE ? self::GREEK_PREFIX : $details->country).$details->taxId,
            country: $details->country,
            addressLine: $details->addressLine,
            postalCode: $details->postalCode,
            city: $details->city,
        );
    }

    /** Tells one payer's details from another's without holding them. */
    public function fingerprint(): string
    {
        return hash('sha256', json_encode([$this->name, $this->vatNumber, $this->addressLine, $this->postalCode, $this->city], JSON_THROW_ON_ERROR));
    }
}
