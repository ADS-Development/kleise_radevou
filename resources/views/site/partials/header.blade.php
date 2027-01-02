{{--
    The header: the wordmark, the brand's mark beside the public name, linking the home in the
    page's language; the nav, the pages of SitePages::NAV the router holds; the language switch,
    the same page in the other language, labelled in that language; and the two doors, sign in and
    sign up. Below the nav's breakpoint the nav, the switch and sign in fold into a menu, a details
    element that opens with no script; on the narrowest phones sign up folds in beside them. The signup's frame renders this same partial above the
    Inertia root, under the admin's stylesheet, so it is spelled in utilities both builds scan and
    in no class of the site's own stylesheet.
--}}
    <header class="site-header relative z-20 bg-brand-surface">
        <div class="mx-auto flex h-18 w-full max-w-[75rem] items-center gap-2 px-4 sm:gap-3 sm:px-8">
            <a href="{{ $chrome->home }}" class="site-name mr-auto flex text-base min-[25rem]:text-lg text-brand-ink min-[64rem]:mr-6"><span class="brand-wordmark"><span class="brand-wordmark__mark">{{ $chrome->mark }}</span><span class="brand-wordmark__name">{{ $chrome->name }}</span></span></a>
@if ($chrome->nav !== [])
            <nav class="site-nav mr-auto hidden min-[64rem]:block" aria-label="{{ __('site.nav') }}">
                <ul class="flex gap-1 text-[0.9375rem] font-medium">
@foreach ($chrome->nav as $link)
                    <li><a href="{{ $link['href'] }}" class="rounded-full px-3.5 py-2 text-brand-ink hover:bg-brand-paper">{{ $link['label'] }}</a></li>
@endforeach
                </ul>
            </nav>
@endif
            <a href="{{ $chrome->switchHref }}" hreflang="{{ $chrome->language->other()->value }}" lang="{{ $chrome->language->other()->value }}" class="site-switch hidden rounded-full px-3 py-2 text-[0.9375rem] font-medium text-brand-muted hover:bg-brand-paper hover:text-brand-ink min-[64rem]:block">{{ $chrome->switchLabel }}</a>
            <a href="{{ $chrome->signin }}" class="site-signin hidden rounded-full px-4 py-2 text-[0.9375rem] font-semibold text-brand-ink ring-1 ring-brand-line ring-inset hover:bg-brand-paper min-[64rem]:block">{{ __('site.signin') }}</a>
            <a href="{{ $chrome->signup }}" class="site-signup hidden rounded-full bg-brand-primary px-3.5 py-2.5 text-[0.9375rem] leading-5 min-[22rem]:block sm:px-4 font-semibold whitespace-nowrap text-brand-primary-contrast hover:bg-brand-primary-hover">{{ __('site.signup') }}</a>
            <details class="site-menu group min-[64rem]:hidden">
                <summary class="flex size-11 cursor-pointer list-none items-center justify-center rounded-full bg-brand-paper [&::-webkit-details-marker]:hidden" aria-label="{{ __('site.menu') }}"><span class="relative block h-3 w-5 before:absolute before:inset-x-0 before:top-0 before:h-0.5 before:rounded before:bg-brand-ink after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:rounded after:bg-brand-ink group-open:before:top-[5px] group-open:before:rotate-45 group-open:after:bottom-[5px] group-open:after:-rotate-45" aria-hidden="true"></span></summary>
                <div class="absolute inset-x-3 top-full rounded-3xl bg-brand-surface p-3 shadow-2xl ring-1 ring-brand-line">
                    <ul class="grid font-semibold">
@foreach ([...$chrome->nav, ['href' => $chrome->signin, 'label' => __('site.signin')]] as $link)
                        <li><a href="{{ $link['href'] }}" class="block rounded-2xl px-4 py-3.5 text-brand-ink hover:bg-brand-paper">{{ $link['label'] }}</a></li>
@endforeach
                        <li class="min-[22rem]:hidden"><a href="{{ $chrome->signup }}" class="block rounded-2xl px-4 py-3.5 text-brand-primary hover:bg-brand-paper">{{ __('site.signup') }}</a></li>
                        <li><a href="{{ $chrome->switchHref }}" hreflang="{{ $chrome->language->other()->value }}" lang="{{ $chrome->language->other()->value }}" class="block rounded-2xl px-4 py-3.5 text-brand-muted hover:bg-brand-paper">{{ $chrome->switchLabel }}</a></li>
                    </ul>
                </div>
            </details>
        </div>
    </header>
