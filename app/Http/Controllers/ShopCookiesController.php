<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\BookingPage;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * GET /cookies: what cookies the business page sets and why, linked from its consent banner. It
 * exists while the page measures its visits; a page that does not asks nothing.
 */
final readonly class ShopCookiesController
{
    public function __invoke(CurrentTenant $current, BookingPage $page): Response
    {
        $view = $page->cookies($current->get()) ?? throw new NotFoundHttpException;

        return new Response($view->render(), Response::HTTP_OK);
    }
}
