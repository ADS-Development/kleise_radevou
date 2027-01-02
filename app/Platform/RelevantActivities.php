<?php

declare(strict_types=1);

namespace App\Platform;

use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use stdClass;

/**
 * The kinds of business the platform is for, as the first digits of their activity codes, which
 * the operators keep. Each change is written with its platform audit row in one transaction, the
 * code its payload.
 */
final readonly class RelevantActivities
{
    public const int LABEL_MAX = 100;

    public function __construct(private DatabaseManager $db) {}

    /** @return list<array{id: int, code: string, label: string}> */
    public function all(): array
    {
        $activities = [];

        foreach ($this->db->connection()->select('select id, code, label from relevant_activities order by code') as $row) {
            if ($row instanceof stdClass && is_int($row->id) && is_string($row->code) && is_string($row->label)) {
                $activities[] = ['id' => $row->id, 'code' => $row->code, 'label' => $row->label];
            }
        }

        return $activities;
    }

    /** False where the code is already listed, nothing written. */
    public function add(string $code, string $label, int $operatorId): bool
    {
        return $this->db->connection()->transaction(function (Connection $db) use ($code, $label, $operatorId): bool {
            if ($db->affectingStatement('insert into relevant_activities (code, label) values (?, ?) on conflict (code) do nothing', [$code, $label]) !== 1) {
                return false;
            }

            self::record($db, $operatorId, PlatformAuditAction::ActivityAdded, $code);

            return true;
        });
    }

    /** The code removed, or null where the id names none. */
    public function remove(int $id, int $operatorId): ?string
    {
        return $this->db->connection()->transaction(function (Connection $db) use ($id, $operatorId): ?string {
            $code = $db->scalar('delete from relevant_activities where id = ? returning code', [$id], false);

            if (! is_string($code)) {
                return null;
            }

            self::record($db, $operatorId, PlatformAuditAction::ActivityRemoved, $code);

            return $code;
        });
    }

    private static function record(Connection $db, int $operatorId, PlatformAuditAction $action, string $code): void
    {
        PlatformAudit::record($db, $operatorId, new PlatformAuditEntry($action, [PlatformAuditKey::Activity->value => $code]), null);
    }
}
