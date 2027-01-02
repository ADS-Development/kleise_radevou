@use(App\Http\BusinessPage)
{{-- The photo layout's opening: the cover across the window, else the first photo, else the theme's primary, the page's one h1 on it. --}}
<section class="hosted-hero">
    @if ($business['image'] !== null)<img class="hosted-cover" src="{{ $business['image'] }}" alt="">@endif
    <div class="hosted-hero-text">
        <h1>{{ $tenant->name }}</h1>
        @if ($business['tagline'] !== null)<p class="hosted-tagline">{{ $business['tagline'] }}</p>@endif
        @include('booking.sections.meta')
        @include('booking.sections.sharing')
        <div class="hosted-hero-acts"><a href="#book">{{ __(BusinessPage::BOOK_NOW) }}</a>@if ($business['tel'] !== null)<a href="{{ $business['tel'] }}">{{ __(BusinessPage::CALL) }}</a>@endif</div>
    </div>
</section>
