<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The console's four platform audit actions on who the platform is for: business_reviewed, an
 * operator letting a flagged business be, and business_rechecked, having the registry asked again,
 * each naming the business in tenant_id; activity_added and activity_removed, a change to the list
 * of relevant activities, the code under the payload key activity.
 *
 * The CHECK is dropped and added again in the two statements of migration 000025, for its reasons.
 * The actions it already allows are read from the constraint itself and not spelled out, since
 * another change adds an action of its own beside this one and either may be deployed first.
 */
return new class extends Migration
{
    private const array ACTIONS = ['business_reviewed', 'business_rechecked', 'activity_added', 'activity_removed'];

    /** @var bool */
    public $withinTransaction = false;

    public function up(): void
    {
        $this->allow(array_values(array_unique([...$this->allowed(), ...self::ACTIONS])), ' not valid');

        DB::unprepared('alter table platform_audit_log validate constraint platform_audit_log_action_check');
    }

    /**
     * Back without the four. It fails where a row of one has been written since, which is the
     * answer wanted: a rollback that dropped those rows would rewrite the log.
     */
    public function down(): void
    {
        $this->allow(array_values(array_diff($this->allowed(), self::ACTIONS)), '');
    }

    /** @return list<string> */
    private function allowed(): array
    {
        $definition = DB::scalar("select pg_get_constraintdef(oid) from pg_constraint where conrelid = 'platform_audit_log'::regclass and conname = 'platform_audit_log_action_check'");
        preg_match_all("/'([a-z_]+)'/", is_string($definition) ? $definition : '', $found);

        return $found[1] === [] ? throw new RuntimeException('The platform audit log names no action its check allows.') : $found[1];
    }

    /** @param  list<string>  $actions */
    private function allow(array $actions, string $validity): void
    {
        DB::statement(sprintf(
            'alter table platform_audit_log
                drop constraint platform_audit_log_action_check,
                add constraint platform_audit_log_action_check check (action in (%s))%s',
            implode(', ', array_map(fn (string $action): string => "'".$action."'", $actions)),
            $validity,
        ));
    }
};
