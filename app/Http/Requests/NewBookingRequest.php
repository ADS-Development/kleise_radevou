<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Application\Dto\HoldRequest;
use App\Application\Dto\Intake;
use App\Domain\Enum\BookingSource;
use App\Site\SiteLanguage;

/**
 * The body of POST /admin/bookings: the customer and the ordered segments the wizard sends,
 * with the start as one of the availability answer's own machine values, verbatim. It is
 * HoldBody, the same vocabulary the public hold takes, so a start the admin's availability
 * read offered is one this route accepts, with one rule loosened: the address may be left blank,
 * since a customer on the phone may have none. Two keys say which customer it is: customer_id, one
 * the business has, and separate, a new one although another has the same address. With neither
 * the address finds the customer, as it does for the public hold.
 *
 * A refusal is the 400 envelope AdminWriteRequest answers with, the first field's own sentence
 * as its detail, which the wizard shows as an error toast with every answer intact. There is
 * no client-side email format check: this sentence is the one the operator reads for a bad
 * address.
 *
 * Nothing here decides who may write. The route declares manageBookings, and no subscription
 * gate stands beside it: the booking lifecycle is never frozen.
 */
final class NewBookingRequest extends AdminWriteRequest
{
    /** The sentence for a customer the business does not have, a key of customers.php. */
    public const string UNKNOWN = 'admin/customers.refusals.unknown';

    /** The customer of the business's the booking is for, or null where it picked none. */
    public function customerId(): ?int
    {
        return $this->filled('customer_id') ? $this->integer('customer_id') : null;
    }

    protected function prepareForValidation(): void
    {
        $fields = HoldBody::prepared(...$this->only(['customer_name', 'customer_email', 'customer_phone', 'start']));

        $this->merge([...$fields, 'customer_email' => HoldBody::orNone($fields['customer_email'] ?? null)]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...HoldBody::addressOptional(),
            'customer_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'separate' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...HoldBody::messages(),
            'customer_id.integer' => StaffRequest::line(self::UNKNOWN),
            'customer_id.min' => StaffRequest::line(self::UNKNOWN),
            'separate.boolean' => StaffRequest::line(self::UNKNOWN),
        ];
    }

    /**
     * The manual booking's request, its source the admin's and its language the tenant default at
     * its create, and nothing else of the intake: the wizard asks for no note and follows no
     * tagged link. The language is never the staff member's own, which the admin's request
     * carries, since the customer's choice is unknown and the mails go to the customer.
     *
     * @param  SiteLanguage  $tenantDefault  the tenant default, Languages::tenantDefault
     */
    public function toHoldRequest(SiteLanguage $tenantDefault): HoldRequest
    {
        return HoldBody::toHoldRequest($this->validated(), $this->boolean('same_staff'), new Intake(BookingSource::Admin, language: $tenantDefault->value), $this->customerId(), $this->customerId() === null && $this->boolean('separate'));
    }
}
