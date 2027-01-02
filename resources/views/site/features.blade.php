{{--
    The features page, every sentence from features.php in the page's language, the public name
    filled in: its heading over a lead, then the product's features in the file's groups, each a
    heading over its short paragraphs, the group's key its anchor, beside the screen it speaks of
    where there is one ($shots), then two banners, no other website needed and booking inside a website
    it already has, and the signup.
--}}
@extends('site.layout', ['wide' => true])

@php($shots = ['page' => ['page-photo', 1600, 1040], 'look' => ['pagelook', 1400, 910], 'calendar' => ['calendar', 1600, 1067], 'customers' => ['customers', 1400, 910], 'team' => ['shifts', 1400, 910], 'reports' => ['reports', 1400, 933], 'phone' => ['phone-home', 640, 1385]])

@section('main')
        <div class="site-wrap pt-12 sm:pt-20">
            <h1 class="site-title max-w-4xl">{{ __('features.heading', ['name' => $name]) }}</h1>
            <p class="site-features-lead site-lead mt-6 max-w-2xl">{{ __('features.lead', ['name' => $name]) }}</p>
            <div class="mt-16 grid gap-20 sm:mt-24 sm:gap-28">
@foreach (__('features.groups', ['name' => $name]) as $key => $group)
                <section class="site-features-group grid scroll-mt-8 items-center gap-x-16 gap-y-9 lg:grid-cols-12" id="{{ $key }}" aria-labelledby="{{ $key }}-heading">
@if (isset($shots[$key]))
                    <div class="lg:col-span-5">
@else
                    <div class="border-t border-brand-line pt-10 lg:col-span-12 lg:grid lg:grid-cols-12 lg:gap-16">
@endif
                        <h2 id="{{ $key }}-heading" class="site-item {{ isset($shots[$key]) ? '' : 'lg:col-span-5' }}">{{ $group['heading'] }}</h2>
                        <div class="{{ isset($shots[$key]) ? '' : 'lg:col-span-7 lg:-mt-4' }}">
@foreach ($group['body'] as $paragraph)
                            <p class="mt-4 text-lg leading-relaxed text-brand-muted">{{ $paragraph }}</p>
@endforeach
                        </div>
                    </div>
@if (isset($shots[$key]))
                    <div class="lg:col-span-7 {{ $key === 'phone' ? 'mx-auto w-56' : '' }}">@include('site.partials.shot', ['shot' => $shots[$key][0], 'w' => $shots[$key][1], 'h' => $shots[$key][2], 'eager' => $loop->first])</div>
@endif
                </section>
@endforeach
            </div>
        </div>
        <div class="site-section site-wrap grid gap-6 lg:grid-cols-2">
            <div>@include('site.partials.banner', ['message' => 'site', 'size' => 'card', 'href' => $signup])</div>
            <div>@include('site.partials.banner', ['message' => 'own_site', 'size' => 'card', 'href' => $contact])</div>
        </div>
        @include('site.partials.closing', ['class' => 'site-features-closing', 'id' => 'features-closing-heading', 'heading' => __('home.closing.heading'), 'body' => __('home.closing.body'), 'action' => __('home.closing.action'), 'button' => 'site-features-signup'])
@endsection
