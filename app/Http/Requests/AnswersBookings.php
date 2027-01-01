<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Enum\BookingStatus;
use App\Http\ClosureChoice;

/**
 * The two fields a write that may leave bookings standing carries once the admin has seen them:
 * the choice, keep, move or cancel, and seen, the bookings the admin's list showed, each its
 * uuid and its status, which the write compares with what it finds. A choice that is null or
 * empty is no choice. A choice with no seen is refused; seen with no choice is ignored, whatever
 * it holds.
 *
 * The refusals are keys of lang/{en,el}/admin/staff.php under validation.
 */
trait AnswersBookings
{
    /**
     * Seen is ruled only beside a choice that is filled: a body with no choice, or with one that
     * is null or empty, is the plain write, and whatever it holds under seen is neither asked
     * for nor read.
     *
     * @return array<string, list<string>>
     */
    private function answerRules(): array
    {
        $choice = ['choice' => ['sometimes', 'nullable', 'string', 'in:'.implode(',', array_map(fn (ClosureChoice $choice): string => $choice->value, ClosureChoice::cases()))]];

        if (! $this->filled('choice')) {
            return $choice;
        }

        return [
            ...$choice,
            'seen' => ['present_with:choice', 'array'],
            'seen.*' => ['array'],
            'seen.*.uuid' => ['required', 'string', 'uuid'],
            'seen.*.status' => ['required', 'string', 'in:'.implode(',', array_map(fn (BookingStatus $status): string => $status->value, BlackoutRequest::SEEN_STATUSES))],
        ];
    }

    /** The choice over the bookings standing, or null where none was made. */
    public function choice(): ?ClosureChoice
    {
        $choice = $this->validated('choice');

        return is_string($choice) && $choice !== '' ? ClosureChoice::from($choice) : null;
    }

    /**
     * The bookings the admin's list showed, each by its uuid and its status; none where the body
     * carries no list, or no choice to read one beside. A uuid is answered in lower case, as the
     * database spells one, so a list that names a booking in upper case still names it.
     *
     * @return list<array{uuid: string, status: string}>
     */
    public function seen(): array
    {
        $seen = $this->validated('seen');
        $bookings = [];

        foreach (is_array($seen) ? $seen : [] as $booking) {
            $uuid = is_array($booking) ? $booking['uuid'] ?? null : null;
            $status = is_array($booking) ? $booking['status'] ?? null : null;

            if (is_string($uuid) && is_string($status)) {
                $bookings[] = ['uuid' => strtolower($uuid), 'status' => $status];
            }
        }

        return $bookings;
    }
}
