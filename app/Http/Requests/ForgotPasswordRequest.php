<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The forgotten password's one field: the address the person signs in with, which has the shape of
 * one. Whether anybody signs in with it is never said.
 */
final class ForgotPasswordRequest extends FormRequest
{
    /** The refusal of an address that is missing or is not one, a key of admin/shell.php. */
    public const string INVALID = 'admin/shell.validation.forgot_password.email';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['email' => ['bail', 'required', 'string', 'email', 'max:'.HoldBody::EMAIL_MAX]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $line = __(self::INVALID);

        return ['email.*' => is_string($line) ? $line : self::INVALID];
    }

    public function email(): string
    {
        return $this->string('email')->toString();
    }
}
