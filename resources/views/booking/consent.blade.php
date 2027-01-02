{{--
    The business page's consent banner, rendered while its owner has a Google Analytics id saved
    and by no other page of the host. It is the central site's banner in this page's clothes: the
    same hooks, which the same script reads, hidden until that script finds no choice stored, with
    two buttons of one weight. Nothing of Google's loads before Accept, and with no script the
    banner stays hidden and nothing ever loads.
--}}
<section class="site-consent hosted-consent" aria-label="{{ $consent->label }}" data-measurement-id="{{ $consent->measurementId }}" data-script="{{ $consent->script }}" hidden>
        <p>{{ $consent->sentence }} <a href="{{ $consent->notice }}">{{ $consent->noticeLabel }}</a></p>
        <div>
            <button type="button" data-consent-choice="granted">{{ $consent->accept }}</button>
            <button type="button" data-consent-choice="denied">{{ $consent->reject }}</button>
        </div>
    </section>
    @vite('resources/js/site/consent.ts', \App\Http\Middleware\HandleInertiaRequests::BUILD_DIRECTORY)
