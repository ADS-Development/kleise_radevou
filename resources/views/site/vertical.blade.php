{{--
    The vertical pages' one template, every sentence from the slots under the vertical's key in
    verticals.php, $copy, in the page's language, the public name filled in: the headline over the
    intro and the signup, beside a customer's phone; the three benefits, each a title over a
    sentence; the example services under their heading; the banner that says no other
    website is needed; and the closing line over the signup action
    to $signup, the form the controller's one helper names for the page's language.
--}}
@extends('site.layout', ['wide' => true])

@section('main')
        <section class="site-vertical-hero site-wrap grid items-center gap-x-16 gap-y-12 pt-12 sm:pt-20 lg:grid-cols-12" aria-labelledby="vertical-heading">
            <div class="lg:col-span-7">
                <h1 id="vertical-heading" class="site-title">{{ __($copy.'.heading', ['name' => $name]) }}</h1>
                <p class="site-vertical-intro site-lead mt-6 max-w-2xl">{{ __($copy.'.intro', ['name' => $name]) }}</p>
                <p class="mt-9"><a href="{{ $signup }}" class="site-button site-vertical-signup">{{ __($copy.'.closing.action', ['name' => $name]) }}</a></p>
            </div>
            <div class="mx-auto flex w-full max-w-lg gap-4 sm:gap-6 lg:col-span-5">
                @include('site.partials.shot', ['shot' => 'phone-page', 'class' => 'min-w-0 flex-1', 'eager' => true])
                @include('site.partials.shot', ['shot' => 'phone-who', 'class' => 'min-w-0 flex-1', 'eager' => true])
            </div>
        </section>
        <ul class="site-vertical-benefits site-section site-wrap grid gap-x-12 gap-y-10 lg:grid-cols-3">
@foreach (__($copy.'.benefits', ['name' => $name]) as $benefit)
            <li class="border-t border-brand-line pt-7">
                <h2 class="text-2xl leading-tight font-semibold tracking-[-0.03em]">{{ $benefit['title'] }}</h2>
                <p class="mt-3 text-lg leading-relaxed text-brand-muted">{{ $benefit['body'] }}</p>
            </li>
@endforeach
        </ul>
        <section class="site-vertical-services site-section site-wrap" aria-labelledby="vertical-services-heading">
            <h2 id="vertical-services-heading" class="site-heading">{{ __($copy.'.services.heading', ['name' => $name]) }}</h2>
            <ul class="mt-9 flex flex-wrap gap-3 text-lg font-medium">
@foreach (__($copy.'.services.items', ['name' => $name]) as $service)
                <li class="rounded-full bg-brand-paper px-5 py-2.5">{{ $service }}</li>
@endforeach
            </ul>
        </section>
        <div class="site-section site-wrap">@include('site.partials.banner', ['message' => 'site', 'href' => $signup])</div>
        @include('site.partials.closing', ['class' => 'site-vertical-closing', 'id' => 'vertical-closing-line', 'heading' => __($copy.'.closing.line', ['name' => $name]), 'body' => null, 'action' => __($copy.'.closing.action', ['name' => $name]), 'button' => 'site-vertical-signup'])
@endsection
