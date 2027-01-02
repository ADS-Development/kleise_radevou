@use(App\Http\BusinessPage)
{{--
    The side layout's card: who the business is above, and where, how and when below. Beside the
    flow it is one card; where the window has no room for both, the page's stylesheet opens it up,
    the first part above the flow and the second after the last section.

    While the owner has it stay in view it has to fit a laptop's window, so there, and there alone,
    the hours fold under the open state, a way to the booking stands under it, and the full list
    below is put away. What a fold and a list both hold is the same rows.
--}}
<aside class="hosted-card" @if ($business['stays'])data-stays @endif>
    <div class="hosted-card-who">
        @if ($business['image'] !== null)<img class="hosted-cover" src="{{ $business['image'] }}" alt="">@endif
        <div>
            <h1>{{ $tenant->name }}</h1>
            @if ($business['tagline'] !== null)<p class="hosted-tagline">{{ $business['tagline'] }}</p>@endif
            @include('booking.sections.meta')
            @if ($business['stays'] && $business['hours'] !== [])
            <details class="hosted-card-week">
                <summary>@foreach ($business['meta'] as $part)@if ($part['open'] !== null)<span class="hosted-status{{ $part['open'] ? ' hosted-open' : '' }}">{{ $part['text'] }}</span>@endif @endforeach<span class="hosted-sr">{{ __(BusinessPage::HOURS) }}</span></summary>
                @include('booking.sections.hours')
            </details>
            @endif
            @if ($business['stays'])<a class="hosted-card-book" href="#book">{{ __(BusinessPage::BOOK_NOW) }}</a>@endif
            @include('booking.sections.sharing')
        </div>
    </div>
    @if ($business['hours'] !== [] || $business['address'] !== [] || $business['phone'] !== null || $business['email'] !== null || $business['links'] !== [])
    <div class="hosted-card-visit" id="visit">
        @if ($business['address'] !== [] || $business['phone'] !== null || $business['email'] !== null || $business['links'] !== [])<h2 class="hosted-sr">{{ __(BusinessPage::FIND_US) }}</h2>@endif
        @if ($business['address'] !== [])@include('booking.sections.address')@endif
        @if ($business['phone'] !== null || $business['email'] !== null || $business['links'] !== [])@include('booking.sections.links')@endif
        @if ($business['hours'] !== [])<div class="hosted-card-hours"><h2>{{ __(BusinessPage::HOURS) }}</h2>@include('booking.sections.hours')</div>@endif
    </div>
    @endif
</aside>
