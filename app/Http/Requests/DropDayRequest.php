<?php

declare(strict_types=1);

namespace App\Http\Requests;

/**
 * The body of DELETE /admin/shifts/{id}/days/{date}, a date going back to the pattern: nothing of
 * its own, and the choice over the bookings the pattern would leave outside the hours
 * (AnswersBookings) once the admin has seen them.
 */
final class DropDayRequest extends AdminWriteRequest
{
    use AnswersBookings;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return $this->answerRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_map(ShiftDayRequest::line(...), BlackoutRequest::ANSWERS);
    }
}
