<?php

declare(strict_types=1);

namespace App\Http;

use App\Infrastructure\Db\BookingsInside;
use App\Infrastructure\Db\BudgetExceeded;
use App\Infrastructure\Db\Busy;
use App\Infrastructure\Db\LockedHours;
use App\Infrastructure\Db\RetriesExhausted;
use App\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LogicException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Every admin save of hours over HTTP, a member's pattern, one date and its return to the pattern,
 * the business's opening hours and the week setup gives every member: the save made, or the 409 that lists the bookings it would
 * leave outside the hours (LockedHours) with the choices over them, in BookingsAnswered's shape.
 */
final readonly class HoursAnswered
{
    public const string OUTSIDE = 'admin/shifts.refusals.outside_hours';

    public const string OUTSIDE_CHANGED = 'admin/shifts.refusals.outside_changed';

    public const string CANCELLED = 'admin/shifts.flashes.hours_cancelled';

    public function __construct(
        private CurrentTenant $current,
        private AdminSession $session,
        private BookingsAnswered $answered,
        private LockedHours $hours,
    ) {}

    /**
     * Makes the save, which answers whether its member exists, and answers its flash, or the
     * refusal where it wrote nothing. A null member is the business itself, and a list
     * is the members one save gives the same week to. Seen is read only beside a choice.
     *
     * @param  int|list<int>|null  $staff
     * @param  list<array{uuid: string, status: string}>  $seen
     * @param  Closure(): bool  $write
     * @return array{kind: string, message: string}|JsonResponse
     *
     * @throws NotFoundHttpException where no such member exists
     */
    public function save(Request $request, int|array|null $staff, ?ClosureChoice $choice, array $seen, Closure $write, string $done): array|JsonResponse
    {
        $tenant = $this->current->get();
        $principal = $this->session->principal($request) ?? throw new LogicException('Hours were saved without a principal; the route declares no permission.');
        $shown = $choice === null ? null : $seen;
        $this->answered->admit($tenant, $principal, $choice, $shown);

        try {
            $left = $this->hours->save($tenant, $staff, $shown, $write);
        } catch (BookingsInside $refused) {
            return $this->answered->refusal($tenant, $principal, $refused, self::OUTSIDE, self::OUTSIDE_CHANGED);
        } catch (Busy|RetriesExhausted|BudgetExceeded) {
            // The save lost to another write, or ran out of time, and wrote nothing: press again.
            return ErrorEnvelope::busy()->toResponse();
        }

        if ($left === null) {
            throw new NotFoundHttpException;
        }

        return $this->answered->landed($tenant, $principal, $choice, $left, $done, self::CANCELLED);
    }
}
