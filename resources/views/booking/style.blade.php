{{-- The stylesheet of the pages a tenant's customers open, the base every layout of the business page stands on. --}}
    <style>
        body { --kr-primary: #171717; --kr-primary-foreground: #fafafa; --kr-ring: #a1a1a1; margin: 0; min-height: 100vh; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; font-size: 15px; line-height: 1.5; color: #111827; background: #ffffff; }
        [data-theme="blue"] { --kr-primary: #2563eb; --kr-primary-foreground: #ffffff; --kr-ring: #2563eb; }
        [data-theme="green"] { --kr-primary: #15803d; --kr-primary-foreground: #ffffff; --kr-ring: #15803d; }
        [data-theme="orange"] { --kr-primary: #c2410c; --kr-primary-foreground: #ffffff; --kr-ring: #c2410c; }
        [data-theme="red"] { --kr-primary: #dc2626; --kr-primary-foreground: #ffffff; --kr-ring: #dc2626; }
        [data-theme="rose"] { --kr-primary: #e11d48; --kr-primary-foreground: #ffffff; --kr-ring: #e11d48; }
        [data-theme="violet"] { --kr-primary: #7c3aed; --kr-primary-foreground: #ffffff; --kr-ring: #7c3aed; }
        .hosted-header { display: flex; align-items: center; gap: 16px; box-sizing: border-box; height: 72px; padding: 0 max(40px, calc((100% - 1120px) / 2)); border-bottom: 1px solid #e5e7eb; color: #111827; background: #ffffff; }
        .hosted-header-sticky { position: sticky; top: 0; z-index: 10; }
        .hosted-brand { display: flex; align-items: center; gap: 12px; min-width: 0; color: inherit; text-decoration: none; }
        .hosted-logo { display: block; max-height: 36px; max-width: 160px; }
        .hosted-disc { display: flex; flex-shrink: 0; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; color: var(--kr-primary-foreground); background: var(--kr-primary); font-size: 18px; font-weight: 700; }
        .hosted-name { overflow: hidden; margin: 0; font-size: 18px; font-weight: 700; line-height: 1.25; white-space: nowrap; text-overflow: ellipsis; }
        .hosted-mine { flex-shrink: 0; margin-left: auto; padding: 10px 14px; border: 1px solid #e5e7eb; border-radius: 999px; color: #111827; background: #ffffff; font-weight: 600; text-decoration: none; }
        .hosted-book { flex-shrink: 0; margin-left: auto; padding: 12px 22px; border-radius: 999px; color: var(--kr-primary-foreground); background: var(--kr-primary); font-weight: 600; text-decoration: none; }
        .hosted-mine + .hosted-book { margin-left: 0; }
        .hosted-main { max-width: 720px; margin: 32px auto; padding: 0 40px; }
        .hosted-business .hosted-main { display: flex; flex-direction: column; gap: 56px; box-sizing: border-box; max-width: 1120px; margin: 0 auto; padding: 32px 40px 64px; }
        .hosted-intro { display: flex; flex-direction: column; gap: 24px; }
        .hosted-title { display: flex; flex-direction: column; gap: 10px; }
        .hosted-title h1 { margin: 0; font-size: 40px; font-weight: 800; line-height: 1.15; letter-spacing: -0.02em; }
        .hosted-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 0; color: #52606d; font-size: 15px; }
        .hosted-meta a, .hosted-address a { color: var(--kr-primary); font-weight: 600; text-decoration: none; }
        .hosted-status { display: inline-flex; align-items: center; gap: 8px; }
        .hosted-status::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: #d1d5db; }
        .hosted-open { color: #047857; font-weight: 600; }
        .hosted-open::before { background: #047857; }
        .hosted-grid { position: relative; display: grid; grid-template-columns: 2fr 1fr; grid-template-rows: 1fr 1fr; gap: 12px; height: 440px; }
        .hosted-grid > .hosted-cell:first-child { grid-row: 1 / span 2; }
        .hosted-grid-2 { grid-template-columns: 1fr 1fr; grid-template-rows: 1fr; }
        .hosted-grid-2 > .hosted-cell:first-child { grid-row: auto; }
        .hosted-grid-1 { display: block; height: auto; }
        .hosted-cell { display: block; overflow: hidden; min-height: 0; border-radius: 16px; background: #f9fafb; }
        .hosted-cell img { display: block; width: 100%; height: 100%; object-fit: cover; }
        .hosted-grid-1 .hosted-cell img { height: auto; aspect-ratio: 21 / 9; max-height: 440px; }
        .hosted-more { position: absolute; right: 16px; bottom: 16px; display: inline-flex; align-items: center; box-sizing: border-box; min-height: 44px; padding: 0 18px; border: 1px solid #d1d5db; border-radius: 999px; color: #111827; background: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none; }
        .hosted-flow { position: relative; }
        .hosted-flow ~ * { overflow-anchor: none; }
        .hosted-lost { padding: 24px; border: 1px solid #d1d5db; border-radius: 16px; }
        .hosted-lost[hidden] { display: none; }
        .hosted-lost p { margin: 0 0 16px; }
        .hosted-lost a { display: inline-flex; align-items: center; min-height: 44px; padding: 0 18px; border-radius: 999px; color: var(--kr-primary-foreground); background: var(--kr-primary); font-weight: 600; text-decoration: none; }
        .hosted-sr { position: absolute; width: 1px; height: 1px; margin: -1px; padding: 0; overflow: hidden; clip: rect(0, 0, 0, 0); clip-path: inset(50%); white-space: nowrap; border: 0; }
        .hosted-flow-title { scroll-margin-top: 96px; }
        .hosted-section { display: flex; flex-direction: column; gap: 20px; }
        .hosted-section h2 { margin: 0; font-size: 28px; font-weight: 800; line-height: 1.2; letter-spacing: -0.01em; }
        .hosted-team { display: flex; flex-wrap: wrap; gap: 24px 32px; margin: 0; padding: 0; list-style: none; }
        .hosted-team li { display: flex; flex-direction: column; align-items: center; gap: 8px; width: 120px; text-align: center; }
        .hosted-face { display: flex; align-items: center; justify-content: center; width: 72px; height: 72px; border-radius: 50%; object-fit: cover; color: var(--kr-primary); background: color-mix(in srgb, var(--kr-primary) 12%, white); font-size: 22px; font-weight: 700; }
        .hosted-team-name { font-size: 14px; font-weight: 600; }
        .hosted-team-title { color: #52606d; font-size: 13px; }
        .hosted-about { max-width: 720px; margin: 0; font-size: 16px; white-space: pre-line; }
        .hosted-gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; }
        .hosted-gallery a { display: block; }
        .hosted-gallery img { display: block; width: 100%; height: 180px; object-fit: cover; border-radius: 14px; }
        .hosted-visit { display: flex; flex-wrap: wrap; gap: 40px; }
        .hosted-visit > .hosted-section { flex: 1 1 320px; gap: 16px; min-width: 0; }
        .hosted-visit > .hosted-section h2 { font-size: 22px; font-weight: 700; }
        .hosted-hours { display: flex; flex-direction: column; gap: 6px; margin: 0; padding: 0; list-style: none; }
        .hosted-hours li { display: flex; align-items: center; gap: 10px; }
        .hosted-hours li::before { content: ""; flex-shrink: 0; width: 8px; height: 8px; border-radius: 50%; background: #047857; }
        .hosted-hours .hosted-closed { color: #52606d; }
        .hosted-hours .hosted-closed::before { background: #d1d5db; }
        .hosted-hours [aria-current] { font-weight: 700; }
        .hosted-day { flex-shrink: 0; width: 120px; }
        .hosted-address { display: grid; justify-items: start; gap: 2px; font-style: normal; }
        .hosted-map { justify-self: stretch; margin-bottom: 12px; }
        .hosted-map img { display: block; width: 100%; height: auto; aspect-ratio: 2 / 1; object-fit: cover; border-radius: 16px; }
        .hosted-address > a:last-child { margin-top: 6px; }
        .hosted-links { display: flex; flex-wrap: wrap; gap: 8px; margin: 0; padding: 0; list-style: none; }
        .hosted-links a { display: inline-flex; align-items: center; box-sizing: border-box; min-height: 44px; padding: 0 18px; border: 1px solid #d1d5db; border-radius: 999px; color: #111827; background: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none; }
        .hosted-footer { display: flex; flex-wrap: wrap; gap: 8px 16px; box-sizing: border-box; max-width: 1120px; margin: 0 auto; padding: 24px 40px; border-top: 1px solid #e5e7eb; color: #52606d; font-size: 13px; }
        .hosted-footer a { color: inherit; }
        .hosted-by { margin-left: auto; }
        .hosted-bar { display: none; }
        .hosted-consent { position: fixed; right: 0; bottom: 0; left: 0; z-index: 20; display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 12px 24px; padding: 16px 24px; border-top: 1px solid #e5e7eb; color: #111827; background: #ffffff; box-shadow: 0 -6px 16px rgba(17, 24, 39, 0.1); font-size: 14px; line-height: 1.5; }
        .hosted-consent[hidden] { display: none; }
        .hosted-consent p { flex: 1 1 280px; max-width: 680px; margin: 0; }
        .hosted-consent a { color: inherit; font-weight: 600; }
        .hosted-consent div { display: grid; flex: 0 1 260px; grid-template-columns: 1fr 1fr; gap: 12px; }
        .hosted-consent button { min-height: 44px; padding: 0 16px; border: 1px solid #111827; border-radius: 999px; color: #111827; background: #ffffff; font: inherit; font-weight: 600; cursor: pointer; }
        .hosted-tagline { max-width: 680px; margin: 0; font-size: 18px; }
        .hosted-menu { display: flex; gap: 24px; margin-left: auto; }
        .hosted-menu a { color: #111827; font-size: 14px; font-weight: 600; white-space: nowrap; text-decoration: none; }
        .hosted-menu a:hover { text-decoration: underline; text-underline-offset: 4px; }
        .hosted-menu ~ .hosted-mine, .hosted-menu + .hosted-book { margin-left: 0; }
        .hosted-section, .hosted-visit { scroll-margin-top: 104px; }
        .hosted-offer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px 24px; padding: 22px 28px; border-radius: 16px; background: color-mix(in srgb, var(--kr-primary) 8%, white); }
        .hosted-offer h2 { margin: 0; font-size: 20px; font-weight: 700; line-height: 1.3; }
        .hosted-offer p { margin: 4px 0 0; color: #52606d; }
        .hosted-offer a { display: inline-flex; align-items: center; min-height: 44px; color: var(--kr-primary); font-weight: 700; }
        .hosted-prices { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(340px, 100%), 1fr)); gap: 32px 56px; }
        .hosted-prices h3 { margin: 0 0 6px; font-size: 18px; font-weight: 700; }
        .hosted-prices a { display: flex; align-items: baseline; justify-content: space-between; gap: 16px; padding: 14px 0; border-bottom: 1px solid #e5e7eb; color: inherit; text-decoration: none; }
        .hosted-prices a:hover .hosted-price-name { color: var(--kr-primary); }
        .hosted-price-name { min-width: 0; overflow-wrap: anywhere; font-size: 16px; font-weight: 600; }
        .hosted-price-name small { display: block; color: #52606d; font-size: 14px; font-weight: 400; }
        .hosted-prices strong { margin-left: auto; white-space: nowrap; }
        .hosted-prices a:has(.hosted-price-book) { align-items: center; }
        .hosted-price-book { display: inline-flex; flex-shrink: 0; align-items: center; min-height: 40px; padding: 0 16px; border: 1px solid #d1d5db; border-radius: 999px; font-size: 14px; font-weight: 600; }
        .hosted-prices a:hover .hosted-price-book { border-color: var(--kr-primary); color: var(--kr-primary-foreground); background: var(--kr-primary); }
        .hosted-sharing { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; }
        .hosted-sharing:has(> [hidden]) { display: none; }
        .hosted-share { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; padding: 0 18px; border: 1px solid #d1d5db; border-radius: 999px; color: #111827; background: #ffffff; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; }
        .hosted-share[hidden] { display: none; }
        .hosted-share:focus-visible { outline: 2px solid var(--kr-ring); outline-offset: 2px; }
        .hosted-share-said { min-width: 0; overflow-wrap: anywhere; font-size: 14px; font-weight: 600; }
        .hosted-reviews { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(280px, 100%), 1fr)); gap: 16px; }
        .hosted-reviews figure { margin: 0; padding: 22px; border: 1px solid #e5e7eb; border-radius: 16px; }
        .hosted-reviews blockquote { margin: 0; overflow-wrap: anywhere; white-space: pre-line; }
        .hosted-reviews figcaption { margin-top: 12px; color: #52606d; font-size: 14px; font-weight: 600; }
        .hosted-faq details { border-bottom: 1px solid #e5e7eb; }
        .hosted-faq summary { padding: 18px 0; cursor: pointer; font-size: 16px; font-weight: 600; }
        .hosted-faq p { max-width: 720px; margin: 0; padding-bottom: 18px; color: #52606d; white-space: pre-line; }
        .hosted-form { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; max-width: 720px; }
        .hosted-form label { display: block; margin-bottom: 6px; font-size: 14px; font-weight: 600; }
        .hosted-form input, .hosted-form textarea { box-sizing: border-box; width: 100%; min-height: 48px; padding: 12px 14px; border: 1px solid #8a94a0; border-radius: 12px; color: inherit; background: #ffffff; font: inherit; font-size: 16px; }
        .hosted-form :is(input, textarea, button):focus-visible { outline: 2px solid var(--kr-ring); outline-offset: 2px; }
        .hosted-form [aria-invalid] { border-color: #b91c1c; }
        .hosted-form button { justify-self: start; min-height: 48px; padding: 0 28px; border: 0; border-radius: 999px; color: var(--kr-primary-foreground); background: var(--kr-primary); font: inherit; font-weight: 700; cursor: pointer; }
        .hosted-field-wide { grid-column: 1 / -1; }
        .hosted-field-error { margin: 6px 0 0; color: #b91c1c; font-size: 14px; }
        .hosted-form-notice { max-width: 720px; box-sizing: border-box; margin: 0; padding: 14px 18px; border-radius: 12px; background: #f3f4f6; font-weight: 600; }
        .hosted-trap { position: absolute; left: -9999px; }
        .hosted-terms-title { margin: 0; font-size: 28px; line-height: 1.2; }
        .hosted-terms { margin: 0; overflow-wrap: anywhere; white-space: pre-line; }
        .hosted-terms-link { display: inline-flex; align-items: center; min-height: 44px; color: inherit; font-weight: 600; }
        @media (max-width: 1320px) {
            .hosted-with-menu .hosted-header { flex-wrap: wrap; row-gap: 0; height: auto; min-height: 72px; }
            .hosted-with-menu .hosted-brand { flex: 1; min-height: 64px; }
            .hosted-menu { order: 1; width: 100%; margin: 0; overflow-x: auto; scrollbar-width: none; }
            .hosted-menu a { padding: 10px 0 14px; }
            .hosted-with-menu :is(.hosted-section, .hosted-visit, .hosted-flow-title) { scroll-margin-top: 136px; }
        }
        @media (max-width: 640px) {
            .hosted-header { gap: 10px; height: 60px; padding: 0 16px; }
            .hosted-header-sticky { position: static; }
            .hosted-header .hosted-book { display: none; }
            .hosted-brand { gap: 10px; }
            .hosted-logo { max-height: 32px; max-width: 120px; }
            .hosted-disc { width: 32px; height: 32px; border-radius: 9px; font-size: 16px; }
            .hosted-name { font-size: 16px; }
            .hosted-mine { padding: 8px 0; border: 0; font-size: 14px; }
            .hosted-main { margin: 16px auto; padding: 0 16px; }
            .hosted-business .hosted-main { gap: 40px; padding: 16px 16px 32px; }
            .hosted-intro { gap: 16px; }
            .hosted-title { gap: 6px; }
            .hosted-title h1 { font-size: 26px; line-height: 1.2; }
            .hosted-meta { gap: 4px 10px; font-size: 14px; }
            .hosted-grid { order: -1; display: block; height: auto; }
            .hosted-grid > .hosted-cell:not(:first-child) { display: none; }
            .hosted-grid > .hosted-cell:first-child { height: 180px; border-radius: 14px; }
            .hosted-grid .hosted-cell img { height: 100%; max-height: none; aspect-ratio: auto; }
            .hosted-more { right: 10px; bottom: 10px; min-height: 0; padding: 8px 14px; }
            .hosted-section h2 { font-size: 22px; }
            .hosted-gallery { grid-template-columns: 1fr 1fr; gap: 8px; }
            .hosted-gallery img { height: auto; aspect-ratio: 4 / 3; }
            .hosted-footer { padding: 20px 16px; }
            .hosted-flow-title { scroll-margin-top: 16px; }
            .hosted-section, .hosted-visit, .hosted-with-menu :is(.hosted-section, .hosted-visit, .hosted-flow-title) { scroll-margin-top: 16px; }
            .hosted-with-menu .hosted-header { min-height: 60px; }
            .hosted-with-menu .hosted-brand { min-height: 56px; }
            .hosted-tagline { font-size: 16px; }
            .hosted-offer { padding: 18px; }
            .hosted-form { grid-template-columns: 1fr; }
            .hosted-form button { justify-self: stretch; }
            .hosted-bar { display: block; position: fixed; right: 0; bottom: 0; left: 0; z-index: 10; padding: 12px 16px 20px; border-top: 1px solid #e5e7eb; background: #ffffff; box-shadow: 0 -6px 16px rgba(17, 24, 39, 0.06); }
            .hosted-bar a { display: flex; align-items: center; justify-content: center; height: 48px; border-radius: 999px; color: var(--kr-primary-foreground); background: var(--kr-primary); font-weight: 700; text-decoration: none; }
            .hosted-business { padding-bottom: 88px; }
            .hosted-business:has(.kr-booking__estimate:not(.kr-booking__estimate--empty), .kr-booking__layout--single) .hosted-bar { display: none; }
        }
    </style>
