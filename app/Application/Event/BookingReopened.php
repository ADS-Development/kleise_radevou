<?php

declare(strict_types=1);

namespace App\Application\Event;

/**
 * An outcome was taken back: the booking marked completed or a no-show is confirmed again.
 *
 * Its own record beside BookingConfirmed, because nobody is told: the customer's booking was
 * confirmed to them once, and a wrong button is the business's own affair.
 */
final readonly class BookingReopened implements TransitionEvent
{
    use CarriesTheTransition;
}
