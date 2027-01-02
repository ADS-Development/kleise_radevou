{{--
    The pricing page, every sentence from pricing.php in the page's language, the public name filled
    in: its heading over a lead; the two cards, the whole product at nought beside a shop's own
    domain, $price (partials/price); what the free product includes; the banner for a shop that
    already has a website; then the questions about the
    price, the question's key its anchor, and the signup once more.
--}}
@extends('site.layout', ['wide' => true])

@section('main')
        <div class="site-wrap pt-12 sm:pt-20">
            <h1 class="site-title max-w-4xl">{{ __('pricing.heading', ['name' => $name]) }}</h1>
            <p class="site-pricing-lead site-lead mt-6 max-w-2xl">{{ __('pricing.lead', ['name' => $name]) }}</p>
            @include('site.partials.price')
        </div>
        <section class="site-pricing-includes site-section site-wrap" aria-labelledby="pricing-includes-heading">
            <h2 id="pricing-includes-heading" class="site-heading">{{ __('pricing.includes.heading') }}</h2>
            <ul class="mt-10 grid gap-x-16 gap-y-5 text-lg sm:grid-cols-2">
@foreach (__('pricing.includes.items') as $item)
                <li class="site-ticked">{{ $item }}</li>
@endforeach
            </ul>
        </section>
        <div class="site-section site-wrap">@include('site.partials.banner', ['message' => 'own_site', 'href' => $contact])</div>
        <section class="site-pricing-faq site-section site-wrap" aria-labelledby="pricing-faq-heading">
            <h2 id="pricing-faq-heading" class="site-heading">{{ __('pricing.faq.heading') }}</h2>
            <div class="mt-12 grid gap-x-16 gap-y-10 sm:grid-cols-2">
@foreach (__('pricing.faq.items', ['name' => $name]) as $key => $item)
                <section class="site-pricing-faq-item" id="{{ $key }}" aria-labelledby="{{ $key }}-heading">
                    <h3 id="{{ $key }}-heading" class="text-xl font-semibold">{{ $item['question'] }}</h3>
@foreach ($item['answer'] as $paragraph)
                    <p class="mt-3 leading-relaxed text-brand-muted">{{ $paragraph }}</p>
@endforeach
                </section>
@endforeach
            </div>
        </section>
        @include('site.partials.closing', ['class' => 'site-pricing-closing', 'id' => 'pricing-closing-heading', 'heading' => __('home.closing.heading'), 'body' => __('home.closing.body'), 'action' => __('home.closing.action'), 'button' => 'site-pricing-signup'])
@endsection
