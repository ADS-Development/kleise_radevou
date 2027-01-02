{{--
    What a shared link's preview and a search engine read: the description, the page's own address,
    its two languages' addresses, and the title, the sentence and the picture an app shows.
--}}
<meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $addresses->canonical }}">
    @foreach ($addresses->alternates as $code => $href)<link rel="alternate" hreflang="{{ $code }}" href="{{ $href }}">@endforeach

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $tenant->name }}">
    <meta property="og:title" content="{{ $shareTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $addresses->canonical }}">
    @if ($shareImage !== null)<meta property="og:image" content="{{ $shareImage }}">@endif

    <meta name="twitter:card" content="{{ $shareWide ? 'summary_large_image' : 'summary' }}">
