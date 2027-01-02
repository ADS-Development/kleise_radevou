<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SetTenantLocale;
use App\Site\SiteLanguage;
use App\Tenancy\Tenant;
use App\Tenancy\TenantPages;
use App\Tenancy\TenantUrls;
use App\Tenancy\VisitedOrigin;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * What a person reads where a page of any host ends in an error nothing else worded: the views
 * under resources/views/errors, which the framework renders for a status it would otherwise
 * answer with a bare English page of its own. A heading of a few words saying what happened, one
 * sentence saying what to do, and one button that does it; on a failure of ours the support code
 * of ErrorReference as well. The sentences are keys of errors.php.
 *
 * On a shop's host the page names the shop, leads back to its booking page, or to its admin from
 * an address under /admin, and speaks the language the request would have been answered in. An
 * address no route takes never reached the tenant group, so the shop is found here by resolution's
 * own rule. The failure may be the database's own, so nothing here may fail for the want of it:
 * what cannot be read is left out, and the language falls back to the path's prefix, else Greek.
 * The central host follows its path, Greek under /el and English elsewhere, and the console is in
 * English.
 */
final readonly class ErrorPage
{
    /** The one view every error view includes, and the one this composes. */
    public const string VIEW = 'errors.page';

    public function __construct(
        private TenantUrls $urls,
        private ResolveTenant $resolver,
        private SetTenantLocale $locale,
        private ErrorReference $reference,
        private Translator $translator,
        private Request $request,
        #[Config('site.name')]
        private string $platform,
    ) {}

    public function compose(View $view): void
    {
        $exception = $view->getData()['exception'] ?? null;
        $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;
        $kind = self::kindOf($status);
        $tenant = $this->tenant();
        $language = $this->language($tenant);
        $line = fn (string $key): string => $this->line($key, [], $language);
        [$label, $href] = $this->action($kind, $tenant, $language);

        $view->with([
            'language' => $language->value,
            'name' => $tenant === null ? $this->platform : $tenant->name,
            'heading' => $line($kind.'.title'),
            'sentence' => $line($kind === 'failure' && ! $this->request->isMethodSafe() ? 'failure.unsure' : $kind.'.sentence'),
            'label' => $line('actions.'.$label),
            'href' => $href,
            'reference' => $kind === 'failure' ? $this->line('reference', ['code' => $this->reference->code()], $language) : null,
        ]);
    }

    /**
     * The words a status reads: its own where a person can do something of their own about it, the
     * refusal's for any other 4xx and the failure's for any other 5xx.
     */
    private static function kindOf(int $status): string
    {
        return match (true) {
            $status === 403 => 'forbidden',
            $status === 404, $status === 405, $status === 410 => 'not_found',
            $status === 419 => 'expired',
            $status === 429 => 'too_many',
            $status === 503 => 'unavailable',
            $status < 500 => 'refused',
            default => 'failure',
        };
    }

    /**
     * The one button: the same address again where trying again is the thing to do and the request
     * only read, the page the form was on where it expired, else the way home.
     *
     * @return array{0: string, 1: string} the label's key and the address
     */
    private function action(string $kind, ?Tenant $tenant, SiteLanguage $language): array
    {
        if (in_array($kind, ['too_many', 'unavailable', 'failure'], true) && $this->request->isMethodSafe()) {
            return ['retry', VisitedOrigin::uri($this->request)];
        }

        $referer = $this->request->headers->get('referer');

        if ($kind === 'expired' && $referer !== null && str_starts_with($referer, VisitedOrigin::of($this->request).'/')) {
            return ['reopen', $referer];
        }

        $root = VisitedOrigin::of($this->request);

        return match (true) {
            $tenant !== null && $this->request->is('admin', 'admin/*') => ['admin', $root.AdminSession::PREFIX],
            $tenant !== null => ['shop', $root.TenantPages::uri('/', TenantPages::prefixOf($this->request->path()))],
            $this->onConsole() => ['home', $root.'/'],
            default => ['home', $this->urls->central($language->uri('/'))],
        };
    }

    /** The shop the host names, or null where it names none or the database cannot say. */
    private function tenant(): ?Tenant
    {
        try {
            return $this->resolver->tenantOf($this->request->getHost());
        } catch (Throwable) {
            return null;
        }
    }

    private function language(?Tenant $tenant): SiteLanguage
    {
        if ($tenant !== null) {
            try {
                return $this->locale->languageAt($this->request, $tenant);
            } catch (Throwable) {
                return TenantPages::prefixOf($this->request->path()) ?? $tenant->locale;
            }
        }

        return match (true) {
            $this->onConsole() => SiteLanguage::English,
            $this->request->getHost() === $this->urls->centralHost() => SiteLanguage::ofPath($this->request->path()),
            default => TenantPages::prefixOf($this->request->path()) ?? SiteLanguage::Greek,
        };
    }

    private function onConsole(): bool
    {
        return $this->request->getHost() === $this->urls->consoleHost();
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace, SiteLanguage $language): string
    {
        $line = $this->translator->get('errors.'.$key, $replace, $language->value);

        return is_string($line) ? $line : $key;
    }
}
