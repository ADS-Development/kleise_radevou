{{-- The booking layout's opening: who the business is in one short band, a small photo beside the name, so the services stand right under it. --}}
<section class="hosted-top">
    @if ($business['image'] !== null)<img class="hosted-cover" src="{{ $business['image'] }}" alt="">@endif
    <div class="hosted-title">
        <h1>{{ $tenant->name }}</h1>
        @if ($business['tagline'] !== null)<p class="hosted-tagline">{{ $business['tagline'] }}</p>@endif
        @include('booking.sections.meta')
    </div>
    @include('booking.sections.sharing')
</section>
