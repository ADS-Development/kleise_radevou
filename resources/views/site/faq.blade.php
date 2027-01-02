{{--
    The FAQ, every sentence from faq.php in the page's language, the public name filled in: its
    heading over a lead, then the file's questions in its order, each a heading over its answer's
    paragraphs, the question's key its anchor. Every answer is in the HTML as served, and nothing
    folds one away. The banner for the shop's own domain, $price its price, ends the page.
--}}
@extends('site.layout')

@section('main')
        <h1 class="site-title max-w-4xl">{{ __('faq.heading', ['name' => $name]) }}</h1>
        <p class="site-faq-lead site-lead mt-6 max-w-2xl">{{ __('faq.lead', ['name' => $name]) }}</p>
        <div class="site-faq mt-14 max-w-3xl border-t border-brand-line">
@foreach (__('faq.items', ['name' => $name]) as $key => $item)
            <section class="site-faq-item border-b border-brand-line py-8" id="{{ $key }}" aria-labelledby="{{ $key }}-heading">
                <h2 id="{{ $key }}-heading" class="text-xl font-semibold tracking-[-0.02em] sm:text-2xl">{{ $item['question'] }}</h2>
@foreach ($item['answer'] as $paragraph)
                <p class="mt-3 text-lg leading-relaxed text-brand-muted">{{ $paragraph }}</p>
@endforeach
            </section>
@endforeach
        </div>
        <div class="mt-20">@include('site.partials.banner', ['message' => 'domain', 'href' => $pricing])</div>
@endsection
