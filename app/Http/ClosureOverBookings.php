<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Requests\BlackoutRequest;
use App\Infrastructure\Db\BookingsInside;
use App\Infrastructure\Db\BudgetExceeded;
use App\Infrastructure\Db\Busy;
use App\Infrastructure\Db\LockedClosures;
use App\Infrastructure\Db\RetriesExhausted;
use App\Notifications\ClosureCause;
use App\Tenancy\Tenant;
use Illuminate\Http\JsonResponse;

/**
 * Adding a closure over time that may hold bookings, for the business or for one person.
 *
 * An add with no choice over no bookings is written as it always was. Over bookings, it writes
 * nothing and answers 409 bookings_inside with the bookings and the choices this principal is
 * offered; the admin shows them and posts again with its choice and the bookings it showed. That
 * add is written only when the bookings inside are still exactly those shown, and otherwise
 * answers the same refusal with the bookings as they now stand, changed set to true.
 *
 * An add that waited too long for a lock, lost to another transaction or ran past its time wrote
 * nothing, and is answered 503 busy with a Retry-After, whichever of those it was.
 *
 * A choice the principal is not offered for the bookings shown is a 403, asked before anything is
 * written. Keep and move write the closure and leave the bookings; cancel then cancels or
 * rejects each one in its own write, and the flash says how many went and names any left as they
 * were because they changed meanwhile.
 */
final readonly class ClosureOverBookings
{
    public const string CODE = BookingsAnswered::CODE;

    /** The refusal's sentence, by the count, and the one for a list that changed. */
    public const string INSIDE = 'admin/staff.refusals.bookings_inside';

    public const string CHANGED = 'admin/staff.refusals.bookings_changed';

    /** The flashes: the closure added, the bookings cancelled, and those left as they were. */
    public const string ADDED = 'admin/staff.flashes.closure_added';

    public const string CANCELLED = 'admin/staff.flashes.closure_cancelled';

    public const string SKIPPED = BookingsAnswered::SKIPPED;

    public function __construct(
        private LockedClosures $closures,
        private BookingsAnswered $answered,
    ) {}

    /**
     * Adds the closure and answers the flash for the redirect back, or the refusal to answer in
     * its place.
     *
     * @return array{kind: string, message: string}|JsonResponse
     */
    public function add(Tenant $tenant, Principal $principal, BlackoutRequest $request, ?int $staffId): array|JsonResponse
    {
        $choice = $request->choice();
        $seen = $choice === null ? null : $request->seen();
        $this->answered->admit($tenant, $principal, $choice, $seen);

        [$start, $end] = $request->window();
        $reason = $request->reason();

        try {
            $inside = $this->closures->add($tenant, $staffId, $request->day(), $request->until(), $start, $end, $reason, $seen);
        } catch (BookingsInside $refused) {
            return $this->answered->refusal($tenant, $principal, $refused, self::INSIDE, self::CHANGED);
        } catch (Busy|RetriesExhausted|BudgetExceeded) {
            // The add lost to another write, or ran out of time, and wrote nothing: press again.
            return ErrorEnvelope::busy()->toResponse();
        }

        return $this->answered->landed($tenant, $principal, $choice, $inside, self::ADDED, self::CANCELLED, new ClosureCause($reason));
    }
}
