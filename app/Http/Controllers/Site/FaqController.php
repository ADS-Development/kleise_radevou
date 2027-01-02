<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Site\Brand;
use App\Site\DomainPrice;
use App\Site\SiteLanguage;
use App\Site\SitePages;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The FAQ, at /faq and /en/faq: faq.php's questions in the page's language, which the route's
 * locale has set, a list rendered as headings over their answers, every answer in the HTML as
 * served, the public name filled in wherever the copy names it. No form and no script.
 */
final readonly class FaqController
{
    public function __invoke(Request $request, SitePages $pages, DomainPrice $price, Brand $brand, Factory $views): View
    {
        $language = SiteLanguage::ofPath($request->path());

        return $views->make('site.faq', [
            'name' => $brand->name,
            'price' => $price->in($language),
            'pricing' => $pages->url(SitePages::PRICING, $language),
        ]);
    }
}
