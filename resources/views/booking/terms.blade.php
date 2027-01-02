{{--
    The tenant's own terms, GET /terms: the header of the logo and the name, a link back to the
    business page, and the text as the owner typed it. It exists only while there is a text.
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
            <h1 class="hosted-terms-title">{{ __(App\Http\BusinessPage::TERMS) }}</h1>
            <p class="hosted-terms">{{ $terms }}</p>
        </div>
    </main>
</body>
</html>
