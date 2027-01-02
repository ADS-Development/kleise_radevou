<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\CustomerNotice;
use App\Http\Requests\ShopMessageRequest;
use App\Infrastructure\Db\ShopPageRecords;
use App\Notifications\ShopMessageReceived;
use App\Site\Demo;
use App\Tenancy\CurrentTenant;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * POST /message: the business page's contact form, mailed to the business at once and stored
 * nowhere. While the owner has the form off there is nothing here.
 *
 * It runs in the order the site's own contact form does: the route's limit, then the trap, a
 * filled one answered exactly as a good message is with nothing sent, and only then the form's
 * judgement. The demo thanks and sends nothing. Every answer is a redirect to the form on the
 * page the visitor came from, in its language, on the host it was asked at.
 */
final readonly class ShopMessageController
{
    /** The sentences the page shows above the form, keys of lang/{en,el}/pages.php. */
    public const string SENT = 'pages.business.form.sent';

    public const string TOO_MANY = 'pages.business.form.too_many';

    public function __invoke(Request $request, CurrentTenant $current, ShopPageRecords $pages, Container $container, ShopMessageReceived $mail, Demo $demo, CustomerNotice $notice): RedirectResponse
    {
        $tenant = $current->get();

        if (! $pages->read($tenant)->shows('form')) {
            throw new NotFoundHttpException;
        }

        if (! $request->filled(ShopMessageRequest::TRAP)) {
            $form = $container->make(ShopMessageRequest::class);

            if (! $demo->is($tenant)) {
                $mail->send($tenant, $form->string('name')->toString(), $form->string('contact')->toString(), $form->string('message')->toString());
            }
        }

        $notice->flash('success', self::SENT);

        return redirect()->to(ShopMessageRequest::formOn($request));
    }

    /**
     * Past the limit: back to the form with the refusal above it and what was typed still in it.
     *
     * @param  array<string, string>  $headers
     */
    public static function tooMany(Request $request, array $headers): RedirectResponse
    {
        app(CustomerNotice::class)->flash('warning', self::TOO_MANY);

        return redirect()->to(ShopMessageRequest::formOn($request), headers: $headers)->withInput($request->only('name', 'contact', 'message'));
    }
}
