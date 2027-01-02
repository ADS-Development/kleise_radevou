@if ($business['meta'] !== [])
<p class="hosted-meta">@foreach ($business['meta'] as $part)@unless ($loop->first)<span aria-hidden="true">&middot;</span>@endunless @if ($part['href'] !== null)<a href="{{ $part['href'] }}">{{ $part['text'] }}</a>@elseif ($part['open'] !== null)<span class="hosted-status{{ $part['open'] ? ' hosted-open' : '' }}">{{ $part['text'] }}</span>@else<span>{{ $part['text'] }}</span>@endif @endforeach</p>
@endif
