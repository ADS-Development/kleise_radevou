<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Site\Brand;
use App\Site\SiteLanguage;
use App\Site\SitePages;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The features page, at /features and /en/features: the product's features in groups, each a
 * heading over short paragraphs, every sentence from features.php in the page's language, which
 * the route's locale has set, the public name filled in wherever the copy names it. Its closing
 * call links the signup. No form and no script.
 */
final readonly class FeaturesController
{
    public function __invoke(Request $request, SitePages $pages, Brand $brand, Factory $views): View
    {
        $language = SiteLanguage::ofPath($request->path());

        return $views->make('site.features', [
            'name' => $brand->name,
            'signup' => $pages->signup($language),
            'contact' => $pages->url(SitePages::CONTACT, $language),
        ]);
    }
}
