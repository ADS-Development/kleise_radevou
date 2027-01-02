@use(App\Http\BusinessPage)
<address class="hosted-address">
    @if ($business['map'] !== null)<a class="hosted-map" href="{{ $business['directions'] }}"><img src="{{ $business['map'] }}" alt="{{ __(BusinessPage::MAP) }}" width="640" height="320" loading="lazy"></a>@endif
    @foreach ($business['address'] as $line)<span>{{ $line }}</span>@endforeach
    <a href="{{ $business['directions'] }}">{{ __(BusinessPage::DIRECTIONS) }}</a>
</address>
