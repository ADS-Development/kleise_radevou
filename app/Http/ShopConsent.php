<?php

declare(strict_types=1);

namespace App\Http;

use App\Site\ConsentBanner;
use App\Site\Demo;
use App\Tenancy\ShopPage;
use App\Tenancy\Tenant;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Translation\Translator;

/**
 * The business page's own Google Analytics behind consent: the banner it carries while the owner
 * has an id saved, and none otherwise, so a page without one asks nothing and sets nothing. The
 * same script runs it as on the central host, which loads the tag once the visitor accepts, with
 * cookies kept to this host; it stands on the business page alone, never on a page that carries a
 * customer's booking, the embed or the admin.
 *
 * The demo has none, and no Search Console code either: anyone may sign in to its admin.
 */
final readonly class ShopConsent
{
    private const string LINES = 'pages.business.cookies.';

    public function __construct(
        private Translator $translator,
        private Demo $demo,
        #[Config('services.google_analytics.script')] private ?string $script,
    ) {}

    /** Whether the page measures its visits, and so has a banner and a cookie notice. */
    public function asks(Tenant $tenant, ShopPage $page): bool
    {
        return $page->detail('analytics') !== null && ! $this->demo->is($tenant) && $this->script !== null && $this->script !== '';
    }

    public function banner(Tenant $tenant, ShopPage $page, string $notice): ?ConsentBanner
    {
        if (! $this->asks($tenant, $page)) {
            return null;
        }

        return new ConsentBanner(
            measurementId: (string) $page->detail('analytics'),
            script: (string) $this->script,
            notice: $notice,
            label: $this->line('label', $tenant),
            sentence: $this->line('sentence', $tenant),
            noticeLabel: $this->line('notice', $tenant),
            accept: $this->line('accept', $tenant),
            reject: $this->line('reject', $tenant),
            settings: $this->line('settings', $tenant),
        );
    }

    /** The code Search Console looks for in the page's head, or null. */
    public function searchConsole(Tenant $tenant, ShopPage $page): ?string
    {
        return $this->demo->is($tenant) ? null : $page->detail('search_console');
    }

    /** A line of the cookie notice's group, :business filled in, in the request's language. */
    public function line(string $key, Tenant $tenant): string
    {
        $line = $this->translator->get(self::LINES.$key, ['business' => $tenant->name]);

        return is_string($line) ? $line : self::LINES.$key;
    }
}
