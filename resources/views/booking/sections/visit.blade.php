@use(App\Http\BusinessPage)
@php($contact = $business['phone'] !== null || $business['email'] !== null || $business['links'] !== [])
@if ($business['hours'] !== [] || $business['address'] !== [] || $contact)
<div class="hosted-visit" id="visit">
    @if ($business['hours'] !== [])
    <section class="hosted-section">
        <h2>{{ __(BusinessPage::HOURS) }}</h2>
        @include('booking.sections.hours')
    </section>
    @endif
    @if ($business['address'] !== [] || $contact)
    <section class="hosted-section">
        <h2>{{ __(BusinessPage::FIND_US) }}</h2>
        @if ($business['address'] !== [])
        @include('booking.sections.address')
        @endif
        @if ($contact)
        @include('booking.sections.links')
        @endif
    </section>
    @endif
</div>
@endif
