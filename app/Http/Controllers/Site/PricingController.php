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
 * The pricing page, at /pricing in each language: the product at nought beside the one price,
 * DomainPrice's in the page's language, what the free product includes and the questions about the
 * price from pricing.php, the public name filled in. Its signup actions link the form the one
 * helper names for the page's language. No form and no script.
 */
final readonly class PricingController
{
    public function __invoke(Request $request, DomainPrice $price, SitePages $pages, Brand $brand, Factory $views): View
    {
        $language = SiteLanguage::ofPath($request->path());

        return $views->make('site.pricing', [
            'price' => $price->in($language),
            'name' => $brand->name,
            'contact' => $pages->url(SitePages::CONTACT, $language),
            'signup' => $pages->signup($language),
        ]);
    }
}
