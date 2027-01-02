<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\AdminLines;
use App\Tenancy\BusinessRecords;
use App\Tenancy\TaxNumber;
use Closure;
use LogicException;

/**
 * The body of PUT /admin/settings/business: the tax number, judged as the signup judges it, and
 * the details beside it, each optional and held to a length. Every refusal is a line of
 * admin/business.php in the request's language.
 */
final class BusinessDetailsRequest extends AdminWriteRequest
{
    public const int TEXT_MAX = 255;

    private const string LINES = 'admin/business.validation.';

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $details = array_fill_keys(BusinessRecords::DETAILS, ['present', 'nullable', 'string', 'max:'.self::TEXT_MAX]);

        return [
            'tax_id' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (TaxNumber::tryFrom(is_string($value) ? $value : '') === null) {
                    $fail(AdminLines::line(self::LINES.'tax_id'));
                }
            }],
            ...$details,
            'invoice_email' => [...$details['invoice_email'], 'email'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $long = AdminLines::line(self::LINES.'long', ['max' => (string) self::TEXT_MAX]);

        return [
            'tax_id.*' => AdminLines::line(self::LINES.'tax_id'),
            'invoice_email.max' => $long,
            'invoice_email.*' => AdminLines::line(self::LINES.'invoice_email'),
            ...array_fill_keys(array_map(fn (string $field): string => $field.'.*', array_diff(BusinessRecords::DETAILS, ['invoice_email'])), $long),
        ];
    }

    public function number(): TaxNumber
    {
        return TaxNumber::tryFrom($this->string('tax_id')->toString()) ?? throw new LogicException('A body that passed holds a tax number.');
    }

    /**
     * The details by column, a blank one null.
     *
     * @return array<string, string|null>
     */
    public function details(): array
    {
        $details = [];

        foreach (BusinessRecords::DETAILS as $field) {
            $text = $this->string($field)->trim()->toString();
            $details[$field] = $text === '' ? null : $text;
        }

        return $details;
    }
}
