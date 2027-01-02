<?php

declare(strict_types=1);

namespace App\Application;

use App\Application\Dto\LockedBooking;
use App\Application\Dto\Transition;
use App\Application\Dto\TransitionLanding;
use App\Application\Event\BookingReopened;
use App\Application\Event\TransitionEvent;
use App\Domain\Audit\Actor;
use App\Domain\Audit\AuditAction;
use App\Domain\Booking\TransitionRefusal;
use App\Domain\Enum\BookingStatus;
use App\Domain\Enum\HoldClass;

/**
 * The owner takes back how an appointment ended: completed or no_show, back to confirmed, for the
 * wrong button pressed. The outcome is then marked again or left.
 *
 * It is a description handed to the shared transition implementation, as the mark is, which makes
 * the items block again and refuses where another booking has taken their time since. The trail
 * keeps both the mark and its undoing, and nothing is sent to the customer.
 */
final readonly class UndoBookingOutcome
{
    public function __construct(private GuardedWrite $writes) {}

    /**
     * @param  Actor  $actor  the signed-in user taking it back; which user may is a permission checked by the caller
     *
     * @throws BookingUnknown when no booking of this tenant carries the identifier
     * @throws TransitionRefused when the booking carries no outcome, or its time has been taken since
     * @throws WriteContended when the booking's items moved under the lock on every attempt
     */
    public function undo(string $uuid, Actor $actor): void
    {
        $this->writes->apply(new Transition(
            $uuid,
            $actor,
            fn (LockedBooking $booking): ?TransitionRefusal => self::refusal($booking->status),
            fn (): TransitionLanding => new TransitionLanding(BookingStatus::Confirmed),
            AuditAction::Reopened,
            fn (BookingStatus $from, BookingStatus $to, ?HoldClass $holdClass): TransitionEvent => new BookingReopened($uuid, $from, $to, $holdClass, $actor),
        ));
    }

    /**
     * The guard, public so that the admin's list of the actions allowed now asks it too.
     */
    public static function refusal(BookingStatus $status): ?TransitionRefusal
    {
        return $status === BookingStatus::Completed || $status === BookingStatus::NoShow ? null : TransitionRefusal::NotMarked;
    }
}
