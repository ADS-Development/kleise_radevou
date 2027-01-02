@use(App\Http\BusinessPage)
@if ($business['prices'] !== [])
<section class="hosted-section" id="prices">
    <h2>{{ __(BusinessPage::PRICES) }}</h2>
    <div class="hosted-prices">
        @foreach ($business['prices'] as $group)<div>
            @if ($group['category'] !== null)<h3>{{ $group['category'] }}</h3>@endif
            @foreach ($group['services'] as $service)<a href="{{ $service['href'] }}"><span class="hosted-price-name">{{ $service['name'] }}<small>{{ $service['duration'] }}</small></span> <strong>{{ $service['price'] }}</strong></a>@endforeach
        </div>@endforeach
    </div>
</section>
@endif
