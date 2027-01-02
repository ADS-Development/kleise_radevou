{{--
    The footer: a link to every page of the site but the home, in the page's language, as the
    router holds them, in the composer's groups; the wordmark; and on a line of its own the entity
    line, the legal entity's name, address and VAT number from configuration, and the copyright notice under it. The signup's frame
    renders this same partial below the Inertia root, so it is spelled in utilities both builds
    scan. While the analytics tag's id is set it carries "Cookie settings", which the consent
    script makes reopen the banner and which is a link to the cookie notice where no script runs;
    while it is unset, nothing in its place.
--}}
    <footer class="site-footer mt-24 border-t border-brand-line bg-brand-surface">
        <div class="mx-auto w-full max-w-[75rem] px-5 py-14 text-[0.9375rem] text-brand-muted sm:px-8">
            <div class="flex flex-wrap justify-between gap-x-16 gap-y-10">
                <a href="{{ $chrome->home }}" class="self-start text-lg text-brand-ink"><span class="brand-wordmark"><span class="brand-wordmark__mark">{{ $chrome->mark }}</span><span class="brand-wordmark__name">{{ $chrome->name }}</span></span></a>
                <nav class="site-footer-nav flex flex-wrap gap-x-16 gap-y-10" aria-label="{{ __('site.footer') }}">
@foreach ($chrome->footer as $group)
                    <div>
                        <h2 class="text-sm font-semibold text-brand-ink">{{ $group['heading'] }}</h2>
                        <ul class="mt-3 grid gap-1">
@foreach ($group['links'] as $link)
                            <li><a href="{{ $link['href'] }}" class="inline-block py-1 hover:text-brand-primary hover:underline">{{ $link['label'] }}</a></li>
@endforeach
                        </ul>
                    </div>
@endforeach
                </nav>
            </div>
            <div class="mt-12 flex flex-wrap items-center justify-between gap-4 border-t border-brand-line pt-6 text-sm">
                <p class="site-entity">{{ $chrome->entity }}</p>
@if ($chrome->consent !== null)
                <a href="{{ $chrome->consent->notice }}" class="site-consent-settings hover:text-brand-primary hover:underline">{{ $chrome->consent->settings }}</a>
@endif
                <p class="site-rights -mt-2 basis-full text-xs">{{ $chrome->rights }}</p>
            </div>
        </div>
    </footer>
