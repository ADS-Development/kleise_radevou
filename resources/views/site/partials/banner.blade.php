{{--
    A banner of the site's design system, every sentence from banners.php in the page's language.
    $message is one of its keys: site (no other website needed), domain (the shop's own domain,
    $price its price) and own_site (booking inside the website a shop already has). $size is wide,
    a tile across the page; card, upright, for a column; or strip, one line. Each message keeps one
    ground wherever it stands, site the primary's, domain the spark's and own_site the paper's, and
    one picture, which the strip leaves out. $href is where its action leads. The container decides
    its width; a wide one stands its picture under the words where there is no room beside them.
--}}
@php($size ??= 'wide')
@php($ground = ['site' => 'bg-brand-primary text-white', 'domain' => 'bg-brand-accent text-brand-ink', 'own_site' => 'bg-brand-paper text-brand-ink'][$message])
@php($button = ['site' => 'site-button--spark', 'domain' => 'bg-brand-ink hover:bg-black', 'own_site' => ''][$message])
@php($words = ['price' => $price['full'] ?? ''])
@if ($size === 'strip')
<aside class="site-banner site-banner--strip flex flex-wrap items-center justify-between gap-x-6 gap-y-3 rounded-3xl px-5 py-4 sm:px-7 {{ $ground }}" data-banner="{{ $message }}">
    <p class="font-semibold">{{ __('banners.'.$message.'.short', $words) }}</p>
    <p><a href="{{ $href }}" class="site-button min-h-11 px-5 py-2 {{ $button }}">{{ __('banners.'.$message.'.action') }}</a></p>
</aside>
@else
<aside class="site-banner site-banner--{{ $size }} site-tile {{ $size === 'wide' ? 'grid lg:grid-cols-2' : 'flex h-full flex-col' }} {{ $ground }}" data-banner="{{ $message }}">
    <div class="flex flex-col items-start justify-center {{ $size === 'wide' ? 'p-7 sm:p-12' : 'p-7' }}">
        <h2 class="{{ $size === 'wide' ? 'site-heading' : 'site-item' }}">{{ __('banners.'.$message.'.title') }}</h2>
        <p class="mt-4 text-pretty {{ $size === 'wide' ? 'max-w-lg text-lg leading-relaxed' : 'leading-relaxed' }} {{ $message === 'site' ? 'text-[#dbe4ff]' : '' }}">{{ __('banners.'.$message.'.body', $words) }}</p>
        <p class="mt-7"><a href="{{ $href }}" class="site-button {{ $button }}">{{ __('banners.'.$message.'.action') }}</a></p>
    </div>
    <div class="relative mt-auto {{ $size === 'wide' ? 'h-64 sm:h-96 lg:mt-0 lg:h-full lg:min-h-[24rem]' : 'h-56' }}">
@if ($message === 'site')
        <div class="absolute top-[34%] left-[8%] w-[62%]">@include('site.partials.shot', ['shot' => 'page-classic', 'w' => 1200, 'h' => 780])</div>
        <div class="absolute top-[17%] left-[24%] w-[62%]">@include('site.partials.shot', ['shot' => 'page-side', 'w' => 1200, 'h' => 780])</div>
        <div class="absolute top-0 left-[42%] w-[70%] lg:top-[8%]">@include('site.partials.shot', ['shot' => 'page-photo', 'w' => 1600, 'h' => 1040])</div>
@else
        <div class="absolute top-2 left-7 w-[115%] overflow-hidden rounded-2xl bg-white shadow-shot sm:left-12 lg:left-4 {{ $size === 'wide' ? 'lg:top-12' : '' }}">
            <p class="flex items-center gap-2 border-b border-brand-line px-5 py-3 text-sm font-semibold text-brand-ink"><svg viewBox="0 0 16 16" class="size-4 text-brand-primary" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="7" width="10" height="7" rx="2"/><path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2"/></svg>{{ __('banners.'.$message.'.address') }}</p>
@if ($message === 'domain')
            <img src="/site/{{ app()->getLocale() }}/page-photo.webp" alt="{{ __('home.shots.page-photo') }}" width="1600" height="1040" loading="lazy" decoding="async" class="h-auto w-full">
@else
            <div class="grid grid-cols-[1fr_auto] gap-6 p-5" aria-hidden="true">
                <div class="grid content-start gap-3"><span class="h-5 w-3/5 rounded-full bg-brand-line"></span><span class="h-3 rounded-full bg-brand-paper"></span><span class="h-3 w-5/6 rounded-full bg-brand-paper"></span><span class="mt-2 h-24 rounded-xl bg-brand-paper"></span><span class="h-3 w-4/6 rounded-full bg-brand-paper"></span></div>
                <img src="/site/{{ app()->getLocale() }}/phone-who.webp" alt="" width="640" height="1385" loading="lazy" decoding="async" class="mr-16 h-auto w-40 rounded-xl ring-2 ring-brand-primary sm:mr-24 {{ $size === 'wide' ? 'sm:w-52' : '' }}">
            </div>
@endif
        </div>
@endif
    </div>
</aside>
@endif
