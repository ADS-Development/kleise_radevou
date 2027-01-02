@use(App\Http\BusinessPage)
{{--
    The side layout's card: who the business is above, and where, how and when below. Beside the
    flow it is one card that stays in view; where the window has no room for both, the page's
    stylesheet opens it up, the first part above the flow and the second after the last section.
--}}
<aside class="hosted-card">
    <div class="hosted-card-who">
        @if ($business['image'] !== null)<img class="hosted-cover" src="{{ $business['image'] }}" alt="">@endif
        <div>
            <h1>{{ $tenant->name }}</h1>
            @if ($business['tagline'] !== null)<p class="hosted-tagline">{{ $business['tagline'] }}</p>@endif
            @include('booking.sections.meta')
        </div>
    </div>
    @if ($business['hours'] !== [] || $business['address'] !== [] || $business['phone'] !== null || $business['email'] !== null || $business['links'] !== [])
    <div class="hosted-card-visit" id="visit">
        @if ($business['address'] !== [] || $business['phone'] !== null || $business['email'] !== null || $business['links'] !== [])<h2 class="hosted-sr">{{ __(BusinessPage::FIND_US) }}</h2>@endif
        @if ($business['address'] !== [])@include('booking.sections.address')@endif
        @if ($business['phone'] !== null || $business['email'] !== null || $business['links'] !== [])@include('booking.sections.links')@endif
        @if ($business['hours'] !== [])<h2>{{ __(BusinessPage::HOURS) }}</h2>@include('booking.sections.hours')@endif
    </div>
    @endif
</aside>
