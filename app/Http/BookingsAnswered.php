<?php

declare(strict_types=1);

namespace App\Http;

use App\Application\Dto\BookingRecord;
use App\Infrastructure\Db\BookingsInside;
use App\Infrastructure\Db\SettingsReader;
use App\Notifications\ClosureCause;
use App\Notifications\TenantClock;
use App\Notifications\TenantTime;
use App\Site\SiteLanguage;
use App\Tenancy\Permission;
use App\Tenancy\Tenant;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * What the admin's writes that may leave bookings standing (AnsweredWrite) say over HTTP, one
 * shape for all of them: the refusal that lists the bookings and the choices this principal is
 * offered, the choice judged before anything is written, and the flash after it. Each write
 * brings its own sentences, by key.
 *
 * A booking on the list is its uuid and its status for every principal, and the rest of it, the
 * customer's name, the times and the services, only for one who holds viewBookings.
 */
final readonly class BookingsAnswered
{
    public const string CODE = 'bookings_inside';

    /** The flash naming the bookings a cancel left as they were. */
    public const string SKIPPED = 'admin/staff.flashes.closure_skipped';

    public function __construct(
        private ClosureChoices $choices,
        private ClosureCancellations $cancellations,
        private SettingsReader $settings,
    ) {}

    /**
     * Refuses a choice the principal is not offered over the bookings shown.
     *
     * @param  list<array{uuid: string, status: string}>|null  $seen
     *
     * @throws AccessDeniedHttpException
     */
    public function admit(Tenant $tenant, Principal $principal, ?ClosureChoice $choice, ?array $seen): void
    {
        if ($choice !== null && $seen !== null && ! in_array($choice, $this->choices->offered($tenant, $principal, $seen), true)) {
            throw new AccessDeniedHttpException;
        }
    }

    /**
     * The flash of a write that landed over the bookings given, cancelling them first where that
     * was the choice: the write's own sentence, or the one counting how many were cancelled, and
     * after either the bookings left as they were because they changed meanwhile.
     *
     * @param  list<BookingRecord>  $bookings
     * @return array{kind: string, message: string}
     */
    public function landed(Tenant $tenant, Principal $principal, ?ClosureChoice $choice, array $bookings, string $done, string $cancelledToo, ?ClosureCause $cause = null): array
    {
        if ($choice !== ClosureChoice::Cancel || $bookings === []) {
            return ['kind' => 'success', 'message' => AdminLines::line($done)];
        }

        $skipped = $this->cancellations->run($tenant, $principal, $bookings, $cause);
        $cancelled = count($bookings) - count($skipped);
        $message = $cancelled === 0 ? AdminLines::line($done) : trans_choice($cancelledToo, $cancelled);

        if ($skipped === []) {
            return ['kind' => 'success', 'message' => $message];
        }

        // Kept until dismissed, since somebody has to look at what was left.
        return ['kind' => 'error', 'message' => $message.' '.trans_choice(self::SKIPPED, count($skipped), ['bookings' => $this->named($tenant, $skipped)])];
    }

    public function refusal(Tenant $tenant, Principal $principal, BookingsInside $refused, string $inside, string $changed): JsonResponse
    {
        $count = count($refused->bookings);
        $sees = $principal->holds(Permission::ViewBookings);
        $seen = array_map(self::seen(...), $refused->bookings);

        return (new ErrorEnvelope(self::CODE, 409, $refused->changed ? AdminLines::line($changed) : trans_choice($inside, $count), [
            'count' => $count,
            'changed' => $refused->changed,
            'bookings' => array_map(fn (BookingRecord $record): array => $sees ? self::row($record) : self::seen($record), $refused->bookings),
            'choices' => array_map(fn (ClosureChoice $choice): string => $choice->value, $this->choices->offered($tenant, $principal, $seen)),
        ]))->toResponse();
    }

    /**
     * A booking as the add's next post names it back.
     *
     * @return array{uuid: string, status: string}
     */
    private static function seen(BookingRecord $record): array
    {
        return ['uuid' => $record->snapshot->uuid, 'status' => $record->snapshot->status->value];
    }

    /**
     * A booking as the list shows it: its first start and its last end, the customer's name, null
     * once the customer is erased, and its services in chain order, each with its member and its
     * times, every instant RFC 3339 in UTC.
     *
     * @return array<string, mixed>
     */
    private static function row(BookingRecord $record): array
    {
        $booking = BookingPayload::guest($record->snapshot);

        return [
            'uuid' => $booking['uuid'],
            'status' => $booking['status'],
            'start' => BookingPayload::instant($record->snapshot->startsAt()),
            'end' => BookingPayload::instant($record->snapshot->endsAt()),
            'customer_name' => $booking['customer_name'],
            'items' => array_map(fn (array $item): array => [
                'sort' => $item['sort'],
                'service_id' => $item['service_id'],
                'service_name' => $item['service_name'],
                'staff_id' => $item['staff_id'],
                'staff_name' => $item['staff_name'],
                'start' => $item['start'],
                'end' => $item['end'],
            ], $booking['items']),
        ];
    }

    /**
     * The bookings left as they were, each its customer and its first start in the tenant's
     * clock, in the language of the request, the start alone for a customer erased.
     *
     * @param  list<BookingRecord>  $bookings
     */
    private function named(Tenant $tenant, array $bookings): string
    {
        $clock = TenantClock::of($tenant, $this->settings->read($tenant));
        $language = SiteLanguage::tryFrom(app()->getLocale()) ?? SiteLanguage::English;

        return implode('; ', array_map(function (BookingRecord $record) use ($clock, $language): string {
            $when = TenantTime::instant($record->snapshot->startsAt(), $clock, $language);
            $name = $record->snapshot->customer?->name;

            return $name === null ? $when : $name.', '.$when;
        }, $bookings));
    }
}
