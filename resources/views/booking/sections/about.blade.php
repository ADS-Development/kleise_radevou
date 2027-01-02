@use(App\Http\BusinessPage)
{{-- On the photo layout the text stands beside a photo: the gallery's first that the opening does not show. --}}
@php($beside = $business['design'] === 'photo' ? ($business['image'] === ($business['gallery'][0] ?? null) ? ($business['gallery'][1] ?? null) : ($business['gallery'][0] ?? null)) : null)
@if ($business['about'] !== null)
@if ($beside !== null)<div class="hosted-beside">@endif
<section class="hosted-section" id="about">
    <h2>{{ __(BusinessPage::ABOUT) }}</h2>
    <p class="hosted-about">{{ $business['about'] }}</p>
</section>
@if ($beside !== null)<img class="hosted-beside-photo" src="{{ $beside }}" alt="" loading="lazy"></div>@endif
@endif
