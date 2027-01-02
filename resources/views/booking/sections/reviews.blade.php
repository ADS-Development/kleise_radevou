@use(App\Http\BusinessPage)
@if ($business['reviews'] !== [])
<section class="hosted-section" id="reviews">
    <h2>{{ __(BusinessPage::PRAISE) }}</h2>
    <div class="hosted-reviews">
        @foreach ($business['reviews'] as $review)<figure><blockquote>{{ $review['text'] }}</blockquote><figcaption>{{ $review['name'] }}</figcaption></figure>@endforeach
    </div>
</section>
@endif
