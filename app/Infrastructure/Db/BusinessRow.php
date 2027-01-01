<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use Closure;
use Illuminate\Database\Query\Builder;

/**
 * When the implicit member, the staff row that stands for the business, takes bookings: only
 * while the business has no active member of its own. With a team the business is open when its
 * members work, so a row nobody works as would offer hours nobody covers and room for one more
 * customer than there are people. An owner who serves customers is a member like any other, linked
 * to their own user.
 *
 * The rule is read where members are, never stored: the row keeps its links, its hours and its
 * bookings, and stands in again by itself once the last member is deactivated or removed.
 */
final readonly class BusinessRow
{
    /**
     * The condition a staff row meets while it may take bookings as far as this rule goes: a
     * member always, the implicit row while no member is active. The table is named as the query
     * names it, by its alias.
     *
     * @return Closure(Builder): void
     */
    public static function mayServe(string $schema, string $alias): Closure
    {
        return function (Builder $row) use ($schema, $alias): void {
            $row->where($alias.'.is_implicit', false)->orWhereNotExists(
                fn (Builder $team): Builder => $team->selectRaw('1')->from($schema.'.staff', 'teammate')->where('teammate.is_implicit', false)->where('teammate.status', 'active'),
            );
        };
    }
}
