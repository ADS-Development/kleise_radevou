@use(App\Http\BusinessPage)
@if ($business['offer'] !== null)
<section class="hosted-offer">
    <div>
        <h2>{{ $business['offer']['title'] }}</h2>
        @if ($business['offer']['text'] !== null)<p>{{ $business['offer']['text'] }}</p>@endif
        @if ($business['offer']['until'] !== null)<p>{{ $business['offer']['until'] }}</p>@endif
    </div>
    <a href="#book">{{ __(BusinessPage::BOOK_NOW) }}</a>
</section>
@endif
