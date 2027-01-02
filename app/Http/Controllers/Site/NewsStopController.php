<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Site\NotFoundController as SiteNotFound;
use App\Site\SiteLanguage;
use App\Site\SitePages;
use App\Tenancy\MarketingList;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The page the news' own link opens, which stops them: GET and POST /news/stop/{user} in both
 * languages, public, without the session, each judged by the link's signature alone. The link
 * asks for no sign-in and never expires, as a mail's way out must not.
 *
 * Opening it changes nothing, since a mail program opens links on its own to look them over: the
 * page holds one button, and its POST, to the same signed address, takes the owner off the list
 * and says so. Pressing it twice, or after the account is gone, says the same. A link whose
 * signature does not hold is the site's 404.
 */
final readonly class NewsStopController
{
    public function __construct(private MarketingList $list, private ResponseFactory $responses, private SitePages $pages, private SiteNotFound $notFound) {}

    public function show(Request $request): Response
    {
        return $request->hasValidSignature() ? $this->page($request, false) : ($this->notFound)($request, $this->pages, $this->responses);
    }

    public function stop(Request $request, string $user): Response
    {
        if (! $request->hasValidSignature()) {
            return ($this->notFound)($request, $this->pages, $this->responses);
        }

        $this->list->leave((int) $user);

        return $this->page($request, true);
    }

    private function page(Request $request, bool $stopped): Response
    {
        return $this->responses->view('site.news-stop', [
            'stopped' => $stopped,
            'action' => $request->fullUrl(),
            'home' => $this->pages->url(SitePages::HOME, SiteLanguage::ofPath($request->path())),
        ]);
    }
}
