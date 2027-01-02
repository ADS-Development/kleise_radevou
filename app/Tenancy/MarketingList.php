<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Application\Clock;
use App\Infrastructure\Db\SqlText;
use App\Models\User;
use App\Site\SiteLanguage;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Database\DatabaseManager;
use stdClass;

/**
 * Who gets the platform's news by email: the owners who asked for it, and the two writes that put
 * one on the list and take one off. An owner counts once their email is confirmed and while their
 * business is open. The list is read whole when a mailing is made, never kept in a copy, so a
 * withdrawal holds from that moment.
 *
 * Every address leaves with a link of its own that stops the news: signed by the application, it
 * names the user alone, needs no sign-in and never expires, since a mail is read years later.
 */
final readonly class MarketingList
{
    /** The page a link opens, in its two languages, and the POST its button makes. */
    public const string ROUTE = 'news.stop';

    public function __construct(private DatabaseManager $db, private Clock $clock, private UrlGenerator $url) {}

    /** The owner's yes, under the sentence's version. A second yes after a no starts afresh. */
    public function join(int $userId, MarketingConsent $consent): void
    {
        $this->db->connection()->update(
            'update users set marketing_consented_at = ?::timestamptz, marketing_consent_version = ?::date, marketing_withdrawn_at = null
             where id = ? and (marketing_consented_at is null or marketing_withdrawn_at is not null)',
            [SqlText::instant($this->clock->now()), $consent->version, $userId],
        );
    }

    /** The owner's no, kept beside the yes it takes back. */
    public function leave(int $userId): void
    {
        $this->db->connection()->update(
            'update users set marketing_withdrawn_at = ?::timestamptz where id = ? and marketing_consented_at is not null and marketing_withdrawn_at is null',
            [SqlText::instant($this->clock->now()), $userId],
        );
    }

    public function holds(int $userId): bool
    {
        return $this->db->connection()->scalar(
            'select exists (select 1 from users where id = ? and marketing_consented_at is not null and marketing_withdrawn_at is null)',
            [$userId],
        ) === true;
    }

    public function count(): int
    {
        $count = $this->db->connection()->scalar('select count(*) '.self::LISTED, self::bindings());

        return is_int($count) ? $count : 0;
    }

    /**
     * Every owner on the list with the link that takes them off it.
     *
     * @return list<array{email: string, name: string, business: string, language: string, stop: string}>
     */
    public function all(): array
    {
        $owners = [];

        foreach ($this->db->connection()->select('select u.id, u.email, u.name, t.name as business, coalesce(u.locale, t.locale) as locale '.self::LISTED.' order by u.id', self::bindings()) as $row) {
            if ($row instanceof stdClass && is_int($row->id) && is_string($row->email) && is_string($row->name) && is_string($row->business) && is_string($row->locale)) {
                $owners[] = ['email' => $row->email, 'name' => $row->name, 'business' => $row->business, 'language' => $row->locale, 'stop' => $this->stopLink($row->id, SiteLanguage::from($row->locale))];
            }
        }

        return $owners;
    }

    public function stopLink(int $userId, SiteLanguage $language): string
    {
        return $this->url->signedRoute($language->routeName(self::ROUTE), ['user' => $userId]);
    }

    private const string LISTED = 'from users u join tenants t on t.id = u.tenant_id
        where t.status = ? and u.role = ? and u.email_verified_at is not null and u.marketing_consented_at is not null and u.marketing_withdrawn_at is null';

    /** @return list<string> */
    private static function bindings(): array
    {
        return [TenantStatus::Active->value, Role::Owner->value];
    }
}
