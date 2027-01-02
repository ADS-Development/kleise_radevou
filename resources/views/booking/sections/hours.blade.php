<ul class="hosted-hours">
    @foreach ($business['hours'] as $row)<li @if (! $row['open'])class="hosted-closed"@endif @if ($row['today'])aria-current="date"@endif><span class="hosted-day">{{ $row['day'] }}</span> <span>{{ $row['times'] }}</span></li>@endforeach
</ul>
