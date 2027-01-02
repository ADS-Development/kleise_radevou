{{--
    Every error page, whatever the host and the status: the framework picks the view by status, a
    file each because it ships a bare page of its own for each of these, and every one of them is
    this page. ErrorPage hands it everything it says. It asks for no asset and no query, since the
    failure may be theirs. Its links leave the frame the admin shows an unexpected answer in, and
    send no address along, since a page's address here may be a credential.
--}}
<!doctype html>
<html lang="{{ $language }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
    <title>{{ $heading }} - {{ $name }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif; color: #1f2933; background: #f5f7fa; }
        main { box-sizing: border-box; width: 100%; max-width: 32rem; padding: 2rem; text-align: center; overflow-wrap: anywhere; }
        h1 { margin: 0 0 0.75rem; font-size: 1.5rem; line-height: 1.25; }
        p { margin: 0; line-height: 1.5; }
        .name { margin-bottom: 1.5rem; font-weight: 600; color: #52606d; }
        .reference { margin-top: 1.5rem; font-size: 0.875rem; color: #52606d; }
        a { display: inline-block; margin-top: 1.5rem; padding: 0.75rem 1.5rem; border-radius: 0.375rem; background: #1f2933; color: #fff; font-weight: 600; text-decoration: none; }
        a:focus-visible { outline: 3px solid #1f2933; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <p class="name">{{ $name }}</p>
        <h1>{{ $heading }}</h1>
        <p>{{ $sentence }}</p>
        <a href="{{ $href }}" target="_top">{{ $label }}</a>
@if ($reference !== null)
        <p class="reference">{{ $reference }}</p>
@endif
    </main>
</body>
</html>
