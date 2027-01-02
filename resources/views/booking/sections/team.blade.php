@use(App\Http\BusinessPage)
@if ($business['team'] !== [])
<section class="hosted-section" id="team">
    <h2>{{ __(BusinessPage::TEAM) }}</h2>
    <ul class="hosted-team">
        @foreach ($business['team'] as $member)<li>@if ($member['photo'] !== null)<img class="hosted-face" src="{{ $member['photo'] }}" alt="" loading="lazy">@else<span class="hosted-face" aria-hidden="true">{{ $member['initials'] }}</span>@endif <span class="hosted-team-name">{{ $member['name'] }}</span>@if ($member['title'] !== null) <span class="hosted-team-title">{{ $member['title'] }}</span>@endif</li>@endforeach
    </ul>
</section>
@endif
