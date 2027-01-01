<?php

declare(strict_types=1);

namespace App\Http;

use App\Tenancy\Role;
use App\Tenancy\Tenant;
use Illuminate\Database\DatabaseManager;

/**
 * Whether a team member's sign-in is open: a user of the staff role is let in unless every staff
 * row linked to them is inactive, and one linked to no row is let in, having nothing to be
 * inactive. An owner and a manager always are, whatever their own row says, because their work in
 * the admin is the business and not their hours. Nothing is written on the user, so activating the
 * member again opens the sign-in again with the password they had.
 */
final readonly class MemberAccess
{
    public function __construct(private DatabaseManager $db) {}

    public function open(Tenant $tenant, Role $role, int $userId): bool
    {
        if ($role !== Role::Staff) {
            return true;
        }

        $statuses = $this->db->connection()->table($tenant->schema_name.'.staff')->where('user_id', $userId)->pluck('status');

        return $statuses->isEmpty() || $statuses->contains('active');
    }
}
