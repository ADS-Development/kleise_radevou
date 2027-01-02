{{--
    The page that stops the platform's news by email, every sentence from news.php in the page's
    language: what is about to stop and one button, or, once pressed, that it has.
--}}
@extends('site.layout')

@section('main')
@if ($stopped)
        <h1 class="site-title">{{ __('news.stopped.heading') }}</h1>
        <p class="site-news-stopped site-lead mt-5 max-w-2xl" role="status">{{ __('news.stopped.body') }}</p>
        <p class="mt-8"><a href="{{ $home }}" class="site-button">{{ __('news.stopped.home') }}</a></p>
@else
        <h1 class="site-title">{{ __('news.heading') }}</h1>
        <p class="site-lead mt-5 max-w-2xl">{{ __('news.body') }}</p>
        <form method="post" action="{{ $action }}" class="site-news-stop mt-8">
            <button type="submit" class="site-button">{{ __('news.stop') }}</button>
        </form>
@endif
@endsection
