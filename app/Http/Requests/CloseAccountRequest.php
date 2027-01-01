<?php

declare(strict_types=1);

namespace App\Http\Requests;

/**
 * The owner's close of the account: the password they sign in with, judged against the signed-in
 * user of the admin's own guard. A missing one and a wrong one read the same sentence.
 */
final class CloseAccountRequest extends AdminWriteRequest
{
    /** The refusal, a key of admin/billing.php. */
    public const string REFUSED = 'admin/billing.danger.close.password_refused';

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['password' => ['bail', 'required', 'string', 'current_password:web']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['password.*' => StaffRequest::line(self::REFUSED)];
    }
}
