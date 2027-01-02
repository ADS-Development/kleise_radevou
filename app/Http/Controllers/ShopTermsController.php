<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\BookingPage;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * GET /terms: the tenant's own terms as it typed them in the admin, linked from the business
 * page's footer. A tenant that wrote none has no such page.
 */
final readonly class ShopTermsController
{
    public function __invoke(CurrentTenant $current, BookingPage $page): Response
    {
        $view = $page->terms($current->get()) ?? throw new NotFoundHttpException;

        return new Response($view->render(), Response::HTTP_OK);
    }
}
