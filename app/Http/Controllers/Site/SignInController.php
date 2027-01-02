<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Site\SiteLanguage;
use App\Site\SitePages;
use App\Tenancy\InvalidSlug;
use App\Tenancy\Slug;
use App\Tenancy\Tenant;
use App\Tenancy\TenantUrls;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The sign-in page, at /sign-in: a shop's people sign in on the shop's own address, so the page
 * asks for that address and nothing else, and sends the person to that shop's admin, which shows
 * its sign-in form. The address is read however a person copies it: the label alone, the whole
 * host, or a link to any page of the shop. One no shop answers at shows the page again with what
 * to check, the typing kept. Whether a shop exists is public already, since its booking page is.
 */
final readonly class SignInController
{
    public function __invoke(Request $request, SitePages $pages, TenantUrls $urls, Factory $views): View|RedirectResponse
    {
        $language = SiteLanguage::ofPath($request->path());
        $asked = $request->query->has('address');
        $typed = $request->query('address');
        $typed = is_string($typed) ? trim($typed) : '';
        $slug = $typed === '' ? null : self::slug($typed, $urls->centralHost());

        if ($slug !== null && Tenant::query()->where('slug', $slug->value)->exists()) {
            return new RedirectResponse($urls->signIn($slug));
        }

        return $views->make('site.sign-in', [
            'action' => $pages->url(SitePages::SIGNIN, $language),
            'signup' => $pages->signup($language),
            'contact' => $pages->url(SitePages::CONTACT, $language),
            'host' => $urls->centralHost(),
            'typed' => $typed,
            'problem' => $asked ? ($typed === '' ? 'empty' : 'unknown') : null,
        ]);
    }

    /** The shop's label in what was typed, or null where it holds none. */
    private static function slug(string $typed, string $central): ?Slug
    {
        $host = (string) preg_replace('~^[a-z]+://|[/?#:].*$~', '', mb_strtolower($typed));
        $host = str_ends_with($host, '.'.$central) ? substr($host, 0, -strlen('.'.$central)) : $host;

        try {
            return Slug::of($host);
        } catch (InvalidSlug) {
            return null;
        }
    }
}
