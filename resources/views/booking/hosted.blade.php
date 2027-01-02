@use(App\Http\BusinessPage)
{{--
    The hosted booking page. It renders the mount element, the boot config and the one script tag,
    the same bundle at the same URL the embed snippet names, so the bundle mounts here off the
    inlined config with no request for it. The script sits after the mount element, and the bundle
    waits for DOMContentLoaded anyway when the document is still loading. The theme is one word
    from one column, settings.theme. The body carries it as data-theme for the page chrome, which
    this stylesheet colours through the three tokens it keys on the attribute, the primary, the
    text on it and the ring, neutral's on the body itself; and the mount element carries it again
    because the bundle's stylesheet sets its own tokens on the mount, keyed on the mount's own
    data-theme, which would beat any inherited from the body. Nothing is written inline. The
    noscript sentence is the mount element's only child: the React root replaces the element's
    children on first render, so it goes by itself.

    The header is white under a line, the logo, when the tenant uploaded one, before the name,
    loaded from the tenant's own origin, else a disc in the primary holding the name's first
    letter; the embed never renders either. The logo's alt is empty and the disc is hidden from
    assistive technology, because the name beside it already says who this is. The primary paints
    the disc, the Book now pill and the links that act.

    The mount attributes are the caller's: none for the booking page, and the mode and the
    credentials for the manage page. A null value writes no attribute, because absent and empty
    are the same to every reader of those attributes and an empty credential is the more alarming
    of the two to leave lying in a page.

    The business page, GET / alone, is $business (BusinessPage), in one 1200px column: the
    header's name a link to the top and Book now a pill to the flow; the title block, the page's
    one h1 and the meta line of the open state, the short address and Get directions; the photo
    grid of the cover and the first gallery photos, with a way to the full gallery where it holds
    more; the flow under an anchored heading that is visually hidden, the bundle's own step title
    being what is seen; then the team, the about text, the full gallery, and the hours beside the
    address, the map and the contact pills; then the footer. Each field renders nothing where it
    is empty and no heading stands over nothing. None of it is script: the structured data in the
    head is a data block, and the Book now links are plain anchors. The page's stylesheet holds
    the sticky header, the menu's own line on a narrow window, and the phone's layout and fixed Book now bar;
    the mount's own stylesheet is the bundle's and nothing here reaches into the mount. The bar
    gives way from the first chosen service, while the flow's summary card holds a service and
    is the phone's bottom bar of its own, and on the review and done steps: the rule reads the
    card's class without its empty modifier, or the single-column layout of those two steps,
    and styles nothing inside the mount.

    The owner's layout, $business['design'], changes where the parts stand and nothing of what
    they say: each part is its own view under booking/sections, drawn in the layout's order,
    $business['stack']; the photo layout's opening stands above the column and the side layout's
    card beside it. booking.style is the stylesheet every layout stands on, whose classic page is
    described above, and booking.design what the other two add. The menu, the line under the name,
    the offer, the price list, the reviews, the questions, the contact form and the link to the
    terms each render where the owner has them on and wrote something. The head describes the
    business page to a search engine and to an app showing its link, booking.share; every other
    page of a customer's own asks not to be listed.

    The cover's alt is empty for the logo's reason, and it is no link; each gallery photo, in the
    grid and in the full gallery, is a link to its full image in the order the row stores them.
    The team's faces are decoration beside the names, so the photo's alt is empty and the
    initials are hidden from assistive technology.

    The business page's header and footer also carry My bookings while the tenant sends the
    bookings link: $myBookings is the page's URL then and null otherwise, and on every other page.

    The manage page passes null and keeps the header of the logo and the name alone, the name its
    h1, and the mount centred at 720px; where a redirect flashed a sentence, $notice is its second
    JSON script beside the config, that sentence alone, escaped as the config is, and null
    otherwise and on every other page. My bookings passes null too and keeps that header; its
    mount names the list mode, and $listed is its second JSON script beside the config, the
    session's bookings or null, the flashed sentence and the form's cross-site token, escaped as
    the config is.

    The lang is $language, the request's language, the prefix of the path else the tenant default,
    the language the inlined config names. Every sentence the page prints is a key of pages.php
    read through the translator in that language, the locale SetTenantLocale set: BusinessPage's
    constants hold the keys, and the noscript sentence is pages.noscript; tenant-authored text,
    the name, About and the team, is printed as typed.
--}}
<!doctype html>
<html lang="{{ $language }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $business['title'] ?? $tenant->name }}</title>
    @includeWhen($business !== null, 'booking.share')
    @include('booking.style')
@if ($business === null)
    <meta name="robots" content="noindex">
@else
    @if ($searchConsole !== null)<meta name="google-site-verification" content="{{ $searchConsole }}">@endif

    @include('booking.design')
    <script type="application/ld+json">{!! $business['jsonLd'] !!}</script>
@endif
</head>
<body id="top" data-theme="{{ $theme }}" @if ($business !== null)class="hosted-business{{ $business['menu'] === [] ? '' : ' hosted-with-menu' }}"@endif>
    <header class="hosted-header{{ $business !== null ? ' hosted-header-sticky' : '' }}">
@if ($business !== null)
        <a class="hosted-brand" href="#top">@if ($logo !== null)<img class="hosted-logo" src="{{ $logo }}" alt="">@else<span class="hosted-disc" aria-hidden="true">{{ $initial }}</span>@endif<span class="hosted-name">{{ $tenant->name }}</span></a>
@else
        <div class="hosted-brand">@if ($logo !== null)<img class="hosted-logo" src="{{ $logo }}" alt="">@else<span class="hosted-disc" aria-hidden="true">{{ $initial }}</span>@endif<h1 class="hosted-name">{{ $tenant->name }}</h1></div>
@endif
        @if ($business !== null && $business['menu'] !== [])<nav class="hosted-menu" aria-label="{{ __(BusinessPage::MENU) }}">@foreach ($business['menu'] as $link)<a href="{{ $link['href'] }}">{{ $link['label'] }}</a>@endforeach</nav>@endif
        @if ($myBookings !== null)<a class="hosted-mine" href="{{ $myBookings }}">{{ __(BusinessPage::MY_BOOKINGS) }}</a>@endif
        @if ($business !== null)<a class="hosted-book" href="#book">{{ __(BusinessPage::BOOK_NOW) }}</a>@endif
    </header>
@if ($business !== null && $business['design'] === 'photo')
    @include('booking.sections.hero')
@endif
    <main class="hosted-main">
@if ($business === null)
        @include('booking.mount')
@else
        @includeWhen($business['design'] === 'side', 'booking.sections.card')
        @if ($business['design'] === 'side')<div class="hosted-rest">@endif
        @foreach ($business['stack'] as $section)@include('booking.sections.'.$section)@endforeach
        @if ($business['design'] === 'side')</div>@endif
@endif
    </main>
@if ($business !== null)
    <footer class="hosted-footer">
        <span>{{ $tenant->name }}</span>
        @if ($myBookings !== null)<a href="{{ $myBookings }}">{{ __(BusinessPage::MY_BOOKINGS) }}</a>@endif
        @if ($business['terms'])<a href="{{ $termsHref }}">{{ __(BusinessPage::TERMS) }}</a>@endif
        @if ($consent !== null)<a id="cookies" class="site-consent-settings" href="{{ $consent->notice }}">{{ $consent->settings }}</a>@endif
        <span class="hosted-by">{{ __(BusinessPage::BOOKING_BY, ['name' => $business['site']]) }}</span>
    </footer>
    <nav class="hosted-bar"><a href="#book">{{ __(BusinessPage::BOOK_NOW) }}</a></nav>
    @includeWhen($consent !== null, 'booking.consent')
    @if ($business['share'])@vite('resources/js/site/share.ts', \App\Http\Middleware\HandleInertiaRequests::BUILD_DIRECTORY)@endif

@endif
</body>
</html>
