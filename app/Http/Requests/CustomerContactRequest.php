<?php

declare(strict_types=1);

namespace App\Http\Requests;

/**
 * The body of POST /admin/customers and PUT /admin/customers/{customer}/contact: a customer's
 * name, and an address and a phone where the business has them, a blank one read as none. The
 * rules and the sentences are the booking's own (HoldBody), so a customer is asked for the same
 * things wherever they are written down.
 */
final class CustomerContactRequest extends AdminWriteRequest
{
    protected function prepareForValidation(): void
    {
        $fields = HoldBody::prepared(...$this->only(['customer_name', 'customer_email', 'customer_phone']));

        $this->merge([...$fields, 'customer_email' => HoldBody::orNone($fields['customer_email'] ?? null)]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return array_intersect_key(HoldBody::addressOptional(), array_flip(['customer_name', 'customer_email', 'customer_phone']));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return HoldBody::messages();
    }

    public function name(): string
    {
        return $this->text('customer_name') ?? '';
    }

    public function email(): ?string
    {
        return $this->text('customer_email');
    }

    public function phone(): ?string
    {
        return $this->text('customer_phone');
    }

    private function text(string $field): ?string
    {
        $value = $this->validated($field);

        return is_string($value) ? $value : null;
    }
}
