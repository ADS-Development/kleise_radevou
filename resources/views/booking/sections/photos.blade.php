@use(App\Http\BusinessPage)
@if ($business['gallery'] !== [])
<section class="hosted-section" id="photos">
    <h2>{{ __(BusinessPage::PHOTOS) }}</h2>
    <div class="hosted-gallery">
        @foreach ($business['gallery'] as $photo)<a href="{{ $photo }}"><img src="{{ $photo }}" alt="{{ __(BusinessPage::PHOTO, ['n' => (string) $loop->iteration, 'count' => (string) $loop->count]) }}" loading="lazy"></a>@endforeach
    </div>
</section>
@endif
