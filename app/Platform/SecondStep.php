<?php

declare(strict_types=1);

namespace App\Platform;

use App\Application\Clock;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Crypt;

/**
 * An operator's second sign-in step as their row holds it: setting an authenticator app up, and
 * taking a code. A code is the app's six digits, taken once, or one of ten recovery codes, each
 * taken once too, for the day the phone is lost. The codes are kept as keyed digests and shown
 * once, when the app is set up.
 */
final readonly class SecondStep
{
    private const int RECOVERY_CODES = 10;

    public function __construct(
        private DatabaseManager $db,
        private Clock $clock,
        #[Config('app.key')] private string $key,
    ) {}

    public function isSetUp(Operator $operator): bool
    {
        return $operator->totp_secret !== null;
    }

    /**
     * Sets the operator's app up with the secret it was shown, once the app has answered a code
     * of it, and answers the recovery codes; null where the code is not the secret's, or where the
     * operator set one up meanwhile.
     *
     * @return list<string>|null
     */
    public function setUp(Operator $operator, string $secret, string $typed): ?array
    {
        $step = Totp::stepOf($secret, self::plain($typed), $this->clock->now());

        if ($step === null) {
            return null;
        }

        $codes = array_map(fn (): string => Totp::base32(5).'-'.Totp::base32(5), range(1, self::RECOVERY_CODES));

        $written = $this->db->connection()->update(
            'update operators set totp_secret = ?, totp_step = ?, recovery_codes = ?::jsonb where id = ? and totp_secret is null',
            [Crypt::encryptString($secret), $step, json_encode(array_map($this->digest(...), $codes), JSON_THROW_ON_ERROR), $operator->id],
        );

        return $written === 1 ? $codes : null;
    }

    /**
     * Whether the code typed is the operator's, taking it: an app's code for a step later than the
     * last one taken, or a recovery code not used yet. Each is one conditional write, so two
     * requests with one code cannot both be let in.
     */
    public function takes(Operator $operator, string $typed): bool
    {
        if ($operator->totp_secret === null) {
            return false;
        }

        $code = self::plain($typed);
        $step = Totp::stepOf(Crypt::decryptString($operator->totp_secret), $code, $this->clock->now());

        if ($step !== null) {
            return $this->db->connection()->update('update operators set totp_step = ? where id = ? and (totp_step is null or totp_step < ?)', [$step, $operator->id, $step]) === 1;
        }

        $digest = $this->digest($code);

        return $this->db->connection()->update('update operators set recovery_codes = recovery_codes - ?::text where id = ? and jsonb_exists(recovery_codes, ?)', [$digest, $operator->id, $digest]) === 1;
    }

    /**
     * Forgets the operator's app and codes, so their next sign-in sets a new one up.
     */
    public function forget(Operator $operator): void
    {
        $this->db->connection()->update('update operators set totp_secret = null, totp_step = null, recovery_codes = null where id = ?', [$operator->id]);
    }

    private function digest(string $code): string
    {
        return hash_hmac('sha256', self::plain($code), $this->key);
    }

    /** What was typed, without the spaces and dashes a code is read out with. */
    private static function plain(string $typed): string
    {
        return strtoupper(preg_replace('/[\s-]/', '', $typed) ?? '');
    }
}
