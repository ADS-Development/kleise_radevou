{{--
    The home page, every sentence from home.php in the page's language. The hero: the headline over
    a lead and two actions, the signup and the demo below, on the primary's tile, a shop's page as a
    website and its calendar on a phone running out of the tile's foot, then the four claims. The
    shop's page in three of its layouts, its free address and the one thing that costs, $price, the
    shop's own domain. A day at a shop: five hours in order, each under the calendar's now line at
    its time, each with the screen a shop sees then. How a shop sets itself up in four steps, the
    import among them. What else every shop gets. The price. The demo section the second action
    reaches (#demo). The verticals strip, $verticals. Five questions from faq.php. A closing call to
    the signup.

    Every picture is a photograph of the running product with an invented shop's data, in the
    page's language (partials/shot). Every signup action links $signup, the form the controller's
    one helper names for the page's language.

    The demo section mounts the embed exactly as a tenant pastes it: the mount element with no
    data attribute, its one child the noscript sentence, and the script from the demo's own
    origin, $demo['script'], so the booking it makes is the demo's and every call it makes goes to
    the demo's host, the product itself, which needs no consent. The embed's stylesheet is the
    bundle's own, injected by the script; nothing of the site's styles reaches the mount, which
    carries no class but its own. Under it, a link to the demo's hosted page, $demo['page'].
--}}
@extends('site.layout', ['wide' => true])

@section('main')
        <section class="site-hero" aria-labelledby="home-hero-heading">
            <div class="site-tile mx-2 bg-brand-primary px-5 pt-14 pb-[46vw] text-white sm:mx-4 sm:px-8 sm:pt-24 lg:pb-[24rem]">
                @include('site.partials.arcs', ['class' => '-top-40 -right-24 w-[44rem] text-white/25 sm:-right-10'])
                <div class="mx-auto max-w-[71rem]">
                    <h1 id="home-hero-heading" class="text-[2.75rem] leading-[1.02] font-semibold tracking-[-0.05em] sm:text-7xl lg:text-[5.75rem]">@foreach (__('home.heading_lines') as $line)<span class="sm:block">{{ $line }}</span> @endforeach</h1>
                    <div class="mt-8 flex flex-col gap-8 lg:mt-10 lg:flex-row lg:items-end lg:justify-between">
                        <p class="site-hero-lead max-w-xl text-lg leading-relaxed text-pretty text-[#dbe4ff] sm:text-xl sm:leading-relaxed">{{ __('home.hero.lead') }}</p>
                        <p class="flex flex-wrap gap-3 lg:flex-none lg:flex-nowrap">
                            <a href="{{ $signup }}" class="site-button site-button--spark site-home-signup site-hero-start">{{ __('home.hero.start') }}</a>
                            <a href="#demo" class="site-button site-button--line site-hero-demo">{{ __('home.hero.demo') }}</a>
                        </p>
                    </div>
                </div>
            </div>
            <div class="site-wrap relative -mt-[40vw] lg:-mt-[20.5rem]">
                <div class="mr-[9%] sm:mr-[12%]">@include('site.partials.shot', ['shot' => 'page-photo', 'w' => 1600, 'h' => 1040, 'eager' => true])</div>
                <div class="absolute right-5 -bottom-10 w-[27%] max-w-60 sm:right-8">@include('site.partials.shot', ['shot' => 'phone-calendar', 'eager' => true])</div>
            </div>
            <ul class="site-hero-claims site-wrap mt-20 grid gap-x-10 gap-y-5 font-medium sm:grid-cols-2 lg:grid-cols-4">
@foreach (['free', 'team', 'commission', 'domain'] as $claim)
                <li class="site-ticked">{{ __('home.hero.claims.'.$claim, ['price' => $price['full']]) }}</li>
@endforeach
            </ul>
        </section>

        <section class="site-home-page site-section site-wrap" aria-labelledby="home-page-heading">
            <div class="grid gap-x-16 gap-y-6 lg:grid-cols-2">
                <h2 id="home-page-heading" class="site-heading">{{ __('home.page.heading') }}</h2>
                <div>
                    <p class="site-lead">{{ __('home.page.body') }}</p>
                    <p class="mt-5 leading-relaxed">{{ __('home.page.domain', ['price' => $price['full']]) }}</p>
                </div>
            </div>
            <ul class="mt-14 grid gap-10 sm:grid-cols-2 lg:grid-cols-3 lg:gap-7">
@foreach (['photo', 'classic', 'side'] as $design)
                <li class="sm:last:max-lg:hidden">
                    @include('site.partials.shot', ['shot' => 'page-'.$design, 'w' => $design === 'photo' ? 1600 : 1200, 'h' => $design === 'photo' ? 1040 : 780])
                    <p class="mt-5 font-semibold">{{ __('home.page.designs.'.$design) }}</p>
                </li>
@endforeach
            </ul>
        </section>

        <section class="site-home-day site-section site-wrap" aria-labelledby="home-day-heading">
            <h2 id="home-day-heading" class="site-heading">{{ __('home.day.heading') }}</h2>
            <p class="site-lead mt-5 max-w-2xl">{{ __('home.day.lead') }}</p>
            <ol class="mt-14 grid gap-20 sm:gap-28">
@foreach (['morning' => ['08:30', ['calendar', 1600, 1067]], 'booking' => ['11:20', ['phone-page', 'phone-who']], 'call' => ['14:05', ['newbooking', 1200, 804]], 'reminder' => ['18:30', null], 'close' => ['21:00', ['reports', 1400, 933]]] as $hour => [$time, $shot])
                <li class="site-hour">
                    <p class="site-hour__now"><time datetime="{{ $time }}">{{ $time }}</time></p>
                    <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-16">
                        <div class="{{ $shot === null ? 'lg:col-span-12 lg:grid lg:grid-cols-12 lg:items-start lg:gap-16' : 'lg:col-span-5' }}">
                            <h3 class="site-item {{ $shot === null ? 'lg:col-span-5' : '' }}">{{ __('home.day.hours.'.$hour.'.title') }}</h3>
                            <p class="site-lead mt-4 {{ $shot === null ? 'lg:col-span-7 lg:mt-0' : '' }}">{{ __('home.day.hours.'.$hour.'.body') }}</p>
                        </div>
@if ($shot !== null)
                        <div class="lg:col-span-7">
@if (is_int($shot[1]))
                            @include('site.partials.shot', ['shot' => $shot[0], 'w' => $shot[1], 'h' => $shot[2]])
@else
                            <div class="mx-auto flex max-w-lg gap-4 sm:gap-6">
@foreach ($shot as $phone)
                                @include('site.partials.shot', ['shot' => $phone, 'class' => 'min-w-0 flex-1'])
@endforeach
                            </div>
@endif
                        </div>
@endif
                    </div>
                </li>
@endforeach
            </ol>
        </section>

        <section class="site-home-steps site-section" aria-labelledby="home-steps-heading">
            <div class="site-tile mx-2 bg-brand-paper py-16 sm:mx-4 sm:py-24">
                <div class="site-wrap">
                    <h2 id="home-steps-heading" class="site-heading">{{ __('home.steps.heading') }}</h2>
                    <p class="site-lead mt-5 max-w-2xl">{{ __('home.steps.lead') }}</p>
                    <div class="mt-14 grid items-center gap-12 lg:grid-cols-12 lg:gap-16">
                        <ol class="grid gap-9 lg:col-span-5">
@foreach (['signup', 'setup', 'customers', 'share'] as $step)
                            <li class="grid grid-cols-[2.5rem_1fr] gap-x-5">
                                <span class="flex size-10 items-center justify-center rounded-full bg-brand-primary font-display font-semibold text-white" aria-hidden="true">{{ $loop->iteration }}</span>
                                <div>
                                    <h3 class="pt-1.5 text-xl font-semibold tracking-[-0.02em]">{{ __('home.steps.items.'.$step.'.title') }}</h3>
                                    <p class="mt-1.5 leading-relaxed text-brand-muted">{{ __('home.steps.items.'.$step.'.body') }}</p>
                                </div>
                            </li>
@endforeach
                        </ol>
                        <div class="lg:col-span-7">@include('site.partials.shot', ['shot' => 'import', 'w' => 1400, 'h' => 797])</div>
                    </div>
                    <p class="mt-12"><a href="{{ $signup }}" class="site-button site-home-signup">{{ __('home.steps.action') }}</a></p>
                </div>
            </div>
        </section>

        <section class="site-home-more site-section site-wrap" aria-labelledby="home-more-heading">
            <h2 id="home-more-heading" class="site-heading">{{ __('home.more.heading') }}</h2>
            <ul class="mt-12 grid gap-x-16 border-t border-brand-line sm:grid-cols-2">
@foreach (__('home.more.items') as $item)
                <li class="border-b border-brand-line py-5 text-lg font-medium">{{ $item }}</li>
@endforeach
            </ul>
            <p class="mt-8"><a href="{{ $features }}" class="site-link">{{ __('home.more.link') }}</a></p>
        </section>

        <section class="site-home-price site-section site-wrap" aria-labelledby="home-price-heading">
            <h2 id="home-price-heading" class="site-heading">{{ __('home.price.heading') }}</h2>
            @include('site.partials.price')
            <p class="mt-8"><a href="{{ $pricing }}" class="site-link">{{ __('home.price.link') }}</a></p>
        </section>

        <section id="demo" class="site-home-demo site-section site-wrap scroll-mt-8" aria-labelledby="home-demo-heading">
            <h2 id="home-demo-heading" class="site-heading">{{ __('home.demo.heading') }}</h2>
            <p class="site-home-demo-body site-lead mt-5 max-w-3xl">{{ __('home.demo.body') }}</p>
            <div class="site-home-demo-embed mt-10 rounded-tile bg-white p-5 shadow-card sm:p-10">
                <div class="kr-booking"><noscript>{{ __('home.demo.noscript') }}</noscript></div>
                <script src="{{ $demo['script'] }}" async></script>
            </div>
            <p class="mt-6"><a href="{{ $demo['page'] }}" class="site-link site-home-demo-page">{{ __('home.demo.page') }}</a></p>
        </section>

        <section class="site-home-verticals site-section site-wrap" aria-labelledby="home-verticals-heading">
            <h2 id="home-verticals-heading" class="site-heading">{{ __('home.verticals.heading') }}</h2>
            <ul class="mt-10 flex flex-wrap gap-3">
@foreach ($verticals as $link)
                <li><a href="{{ $link['href'] }}" class="inline-flex min-h-12 items-center rounded-full px-6 text-lg font-semibold ring-1 ring-brand-line ring-inset hover:bg-brand-paper hover:text-brand-primary">{{ $link['label'] }}</a></li>
@endforeach
            </ul>
        </section>

        <section class="site-home-faq site-section site-wrap grid gap-x-16 gap-y-8 lg:grid-cols-12" aria-labelledby="home-faq-heading">
            <div class="lg:col-span-4">
                <h2 id="home-faq-heading" class="site-heading">{{ __('home.faq.heading') }}</h2>
                <p class="mt-6"><a href="{{ $faq }}" class="site-link">{{ __('home.faq.link') }}</a></p>
            </div>
            <div class="border-t border-brand-line lg:col-span-8">
@foreach (['website', 'own_site', 'help', 'move', 'free'] as $question)
                <details class="site-question border-b border-brand-line">
                    <summary>{{ __('faq.items.'.$question.'.question') }}</summary>
@foreach (__('faq.items.'.$question.'.answer') as $paragraph)
                    <p class="max-w-2xl pb-6 leading-relaxed text-brand-muted">{{ $paragraph }}</p>
@endforeach
                </details>
@endforeach
            </div>
        </section>

        @include('site.partials.closing', ['class' => 'site-home-closing', 'id' => 'home-closing-heading', 'heading' => __('home.closing.heading'), 'body' => __('home.closing.body'), 'action' => __('home.closing.action'), 'button' => 'site-home-signup'])
@endsection
