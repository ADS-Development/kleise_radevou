<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Clock;
use App\Infrastructure\Db\SqlText;
use App\Tenancy\Tenant;
use Illuminate\Console\Command;
use Illuminate\Database\DatabaseManager;

/**
 * What the rule that the business's own row takes no bookings beside a team (BusinessRow) means
 * for each shop that already has one: the coming bookings still on that row, which somebody has to
 * give to a member, the active services linked to no active member, which nobody can book until
 * one is picked, and the active members with no hours. Reads only, and writes nothing.
 *
 * A shop with no active member is left out, since there the row serves as it always did, and so is
 * one with nothing to report. Run by hand, before the deploy that brings the rule and after it.
 */
final class ReportBusinessRowsCommand extends Command
{
    public const string LINE = '%s: %d coming bookings on the business row, %d services with no member, %d members with no hours.';

    public const string NONE = 'No shop needs attention.';

    protected $signature = 'staff:business-rows';

    protected $description = 'Report, for every shop with a team, the coming bookings on the business\'s own row, the services no active member performs and the members with no hours. Changes nothing.';

    public function handle(DatabaseManager $db, Clock $clock): int
    {
        $reported = 0;

        foreach (Tenant::built()->orderBy('slug')->get() as $tenant) {
            $schema = $tenant->schema_name;
            $member = "not member.is_implicit and member.status = 'active'";
            $row = (array) $db->connection()->selectOne(
                "select (select count(*) from {$schema}.staff member where {$member}) as team,"
                ." (select count(distinct booking.id) from {$schema}.bookings booking join {$schema}.booking_items item on item.booking_id = booking.id join {$schema}.staff holder on holder.id = item.staff_id"
                ." where holder.is_implicit and item.end_utc > ?::timestamptz and booking.status in ('confirmed', 'awaiting_approval', 'awaiting_payment')) as bookings,"
                ." (select count(*) from {$schema}.services service where service.status = 'active' and not exists (select 1 from {$schema}.service_staff link join {$schema}.staff member on member.id = link.staff_id where link.service_id = service.id and {$member})) as services,"
                ." (select count(*) from {$schema}.staff member where {$member} and not exists (select 1 from {$schema}.shift_patterns pattern where pattern.staff_id = member.id)) as hourless",
                [SqlText::instant($clock->now())],
            );
            [$team, $bookings, $services, $hourless] = array_map(fn (string $name): int => is_int($row[$name] ?? null) ? $row[$name] : 0, ['team', 'bookings', 'services', 'hourless']);

            if ($team > 0 && $bookings + $services + $hourless > 0) {
                $this->line(sprintf(self::LINE, $tenant->slug, $bookings, $services, $hourless));
                $reported++;
            }
        }

        if ($reported === 0) {
            $this->info(self::NONE);
        }

        return self::SUCCESS;
    }
}
