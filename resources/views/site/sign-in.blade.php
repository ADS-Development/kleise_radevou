{{--
    The sign-in page, every sentence from sign-in.php in the page's language: one field for the
    address of the shop's page, $typed in it, with the platform's domain after it, and the button to
    the shop's own sign-in screen. $problem names the error shown over the field. Under the form, the
    way to us for who cannot find the address, and the signup. A plain GET form, with no script.
--}}
@extends('site.layout')

@section('main')
        <div class="mx-auto max-w-xl">
            <h1 class="site-title">{{ __('sign-in.heading') }}</h1>
            <p class="site-lead mt-5">{{ __('sign-in.lead') }}</p>
            <form method="get" action="{{ $action }}" class="site-signin-form mt-10 rounded-tile bg-white p-6 shadow-card sm:p-9" novalidate>
@if ($problem !== null)
                <div id="address-error" role="alert" class="site-signin-error mb-6 rounded-2xl bg-[#fdecee] p-4">
                    <p class="font-semibold text-[#a51824]">{{ __('sign-in.errors.'.$problem.'.title') }}</p>
                    <p class="mt-1">{{ __('sign-in.errors.'.$problem.'.body') }}</p>
                </div>
@endif
                <label for="address" class="block font-semibold">{{ __('sign-in.field') }}</label>
                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-2">
                    <input id="address" name="address" value="{{ $typed }}" type="text" inputmode="url" autocomplete="off" autocapitalize="none" spellcheck="false" required @if ($problem !== null) aria-invalid="true" aria-describedby="address-error address-help" autofocus @else aria-describedby="address-help" @endif class="h-13 min-w-0 flex-1 basis-48 rounded-xl border border-[#7c879f] bg-white px-4 text-lg">
                    <span class="text-brand-muted">.{{ $host }}</span>
                </div>
                <p id="address-help" class="mt-2 text-sm text-brand-muted">{{ __('sign-in.help') }}</p>
                <button type="submit" class="site-button mt-7 w-full">{{ __('sign-in.action') }}</button>
            </form>
            <p class="mt-8 text-brand-muted">{{ __('sign-in.new') }} <a href="{{ $signup }}" class="site-link">{{ __('sign-in.signup') }}</a></p>
            <p class="mt-3 text-brand-muted">{{ __('sign-in.forgotten') }} <a href="{{ $contact }}" class="site-link">{{ __('sign-in.contact') }}</a></p>
        </div>
@endsection
