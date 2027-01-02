<ul class="hosted-links">
    @if ($business['phone'] !== null)<li><a href="{{ $business['tel'] }}">{{ $business['phone'] }}</a></li>@endif
    @if ($business['email'] !== null)<li><a href="mailto:{{ $business['email'] }}">{{ $business['email'] }}</a></li>@endif
    @foreach ($business['links'] as $link)<li><a href="{{ $link['href'] }}">{{ $link['label'] }}</a></li>@endforeach
</ul>
