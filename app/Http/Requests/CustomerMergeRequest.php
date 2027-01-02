<?php

declare(strict_types=1);

namespace App\Http\Requests;

/**
 * The body of POST /admin/customers/{customer}/merge: other, the id of the customer joined to the
 * page's, and details, whose name, phone and email the one card keeps, this for the page's own and
 * other for the joined one's.
 */
final class CustomerMergeRequest extends AdminWriteRequest
{
    public const string OTHER = 'admin/customers.validation.merge';

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'other' => ['required', 'integer', 'min:1'],
            'details' => ['required', 'string', 'in:this,other'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $line = StaffRequest::line(self::OTHER);

        return ['required' => $line, 'integer' => $line, 'min' => $line, 'string' => $line, 'in' => $line];
    }

    public function other(): int
    {
        return $this->integer('other');
    }

    /** Whether the card keeps the details of the customer joined, rather than the page's own. */
    public function keepsOther(): bool
    {
        return $this->validated('details') === 'other';
    }
}
