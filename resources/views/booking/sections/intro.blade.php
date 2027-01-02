@use(App\Http\BusinessPage)
<section class="hosted-intro">
    <div class="hosted-title">
        <h1>{{ $tenant->name }}</h1>
        @if ($business['tagline'] !== null)<p class="hosted-tagline">{{ $business['tagline'] }}</p>@endif
        @include('booking.sections.meta')
        @include('booking.sections.sharing')
    </div>
    @if ($business['grid'] !== [])
    <div class="hosted-grid hosted-grid-{{ count($business['grid']) }}">
        @foreach ($business['grid'] as $cell)@if ($cell['place'] === null)<div class="hosted-cell"><img class="hosted-cover" src="{{ $cell['photo'] }}" alt=""></div>@else<a class="hosted-cell" href="{{ $cell['photo'] }}"><img src="{{ $cell['photo'] }}" alt="{{ __(BusinessPage::PHOTO, ['n' => (string) $cell['place'], 'count' => (string) count($business['gallery'])]) }}"></a>@endif @endforeach
        @if ($business['more'] !== null)<a class="hosted-more" href="#photos">{{ trans_choice(BusinessPage::SEE_ALL, $business['more']) }}</a>@endif
    </div>
    @endif
</section>
