{{--
    One text on a page of its own: the tenant's terms as the owner typed them, GET /terms, and the
    cookie notice of a page that measures its visits, GET /cookies. The header of the logo and the
    name leads back to the business page, and the notice's link to the cookie choice at its foot.
--}}
<!doctype html>
<html lang="{{ $language }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $shareTitle }}</title>
    @include('booking.share')
    @include('booking.style')
</head>
<body data-theme="{{ $theme }}">
    <header class="hosted-header">
        <a class="hosted-brand" href="{{ $home }}">@if ($logo !== null)<img class="hosted-logo" src="{{ $logo }}" alt="">@else<span class="hosted-disc" aria-hidden="true">{{ $initial }}</span>@endif<span class="hosted-name">{{ $tenant->name }}</span></a>
        <a class="hosted-book" href="{{ $home }}#book">{{ __(App\Http\BusinessPage::BOOK_NOW) }}</a>
    </header>
    <main class="hosted-main">
        <div class="hosted-section">
            <h1 class="hosted-terms-title">{{ __($heading) }}</h1>
            <p class="hosted-terms">{{ $text }}</p>
            @if ($settings !== null)<p><a class="hosted-terms-link" href="{{ $settings }}">{{ __(App\Http\BusinessPage::COOKIE_SETTINGS) }}</a></p>@endif
        </div>
    </main>
</body>
</html>
