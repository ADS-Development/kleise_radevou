{{--
    The price, on the home and the pricing page: the whole product at nought beside the one thing
    that costs, a shop's own domain. The amounts and the words after them are $price, DomainPrice's
    in the page's language; every other sentence is pricing.php's.
--}}
            <div class="site-price mt-12 grid gap-5 lg:grid-cols-12">
                <div class="site-price-free site-tile bg-brand-primary p-7 text-white sm:p-12 lg:col-span-7">
                    @include('site.partials.arcs', ['class' => '-right-24 -bottom-28 w-96 text-white/25'])
                    <h3 class="text-xl font-semibold">{{ __('pricing.free.name') }}</h3>
                    <p class="site-price-amount mt-3 font-display text-7xl leading-none font-semibold tracking-[-0.05em] sm:text-8xl">{{ $price['nothing'] }}</p>
                    <p class="mt-6 max-w-md text-lg leading-relaxed text-[#dbe4ff]">{{ __('pricing.free.body') }}</p>
                    <p class="mt-8"><a href="{{ $signup }}" class="site-button site-button--spark site-price-signup">{{ __('pricing.free.action') }}</a></p>
                </div>
                <div class="site-price-domain site-tile bg-brand-paper p-7 sm:p-12 lg:col-span-5">
                    <h3 class="text-xl font-semibold">{{ __('pricing.domain.name') }}</h3>
                    <p class="mt-3 flex flex-wrap items-baseline gap-x-3"><span class="site-price-amount font-display text-5xl leading-none font-semibold tracking-[-0.045em] sm:text-6xl">{{ $price['amount'] }}</span> <span class="site-price-period text-brand-muted">{{ $price['period'] }}</span></p>
                    <p class="mt-6 text-lg leading-relaxed text-brand-muted">{{ __('pricing.domain.body') }}</p>
                </div>
            </div>
