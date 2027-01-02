{{--
    One picture of the product from public/site, in the page's language: $shot names the file, $w
    and $h are its pixels, which hold its place before it loads, and its alternative text is
    home.shots' sentence under the same name. A phone's picture sits in a phone's frame. Every
    picture but the first screen's loads as it nears the window.
--}}
@php($phone = str_starts_with($shot, 'phone-'))
<span class="{{ $phone ? 'site-phone' : 'block' }} {{ $class ?? '' }}"><img src="/site/{{ app()->getLocale() }}/{{ $shot }}.webp" alt="{{ __('home.shots.'.$shot) }}" width="{{ $w ?? 640 }}" height="{{ $h ?? 1385 }}" @class(['site-shot' => ! $phone]) @if ($eager ?? false) fetchpriority="high" @else loading="lazy" @endif decoding="async"></span>
