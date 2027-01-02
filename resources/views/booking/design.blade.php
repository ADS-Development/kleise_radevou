{{--
    What the other layouts of the business page add over the base stylesheet, after it so each
    rule wins at equal weight. The booking flow keeps its summary beside it from 880px of its own
    width, which every layout leaves it on a laptop's window.
--}}
@if ($business['design'] === 'photo')
    <style>
        .hosted-hero { position: relative; display: flex; align-items: flex-end; min-height: 600px; color: #ffffff; background: var(--kr-primary); }
        .hosted-hero > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .hosted-hero::after { content: ""; position: absolute; inset: 0; background: linear-gradient(to top, rgba(10, 12, 18, 0.88), rgba(10, 12, 18, 0.5) 55%, rgba(10, 12, 18, 0.12)); }
        .hosted-hero:not(:has(> img)) { min-height: 380px; }
        .hosted-hero-text { position: relative; z-index: 1; display: flex; flex-direction: column; gap: 14px; box-sizing: border-box; width: 100%; max-width: 1120px; margin: 0 auto; padding: 48px 40px 56px; }
        .hosted-hero h1 { margin: 0; overflow-wrap: anywhere; font-size: 60px; font-weight: 800; line-height: 1.05; letter-spacing: -0.025em; }
        .hosted-hero .hosted-tagline { font-size: 19px; }
        .hosted-hero .hosted-meta { color: #ffffff; }
        .hosted-hero .hosted-meta a { color: #ffffff; text-decoration: underline; }
        .hosted-hero .hosted-open { color: #ffffff; }
        .hosted-hero .hosted-open::before { background: #34d399; }
        .hosted-hero-acts { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 14px; }
        .hosted-hero-acts a { display: inline-flex; align-items: center; justify-content: center; min-height: 52px; padding: 0 28px; border-radius: 999px; color: var(--kr-primary-foreground); background: var(--kr-primary); font-weight: 700; text-decoration: none; }
        .hosted-hero-acts a + a { color: #111827; background: #ffffff; }
        .hosted-hero:has(> img) .hosted-hero-acts a:first-child { box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.5); }
        .hosted-hero:not(:has(> img)) .hosted-hero-acts a:first-child { color: #111827; background: #ffffff; }
        .hosted-hero:not(:has(> img)) .hosted-hero-acts a + a { color: #ffffff; background: transparent; box-shadow: inset 0 0 0 1px #ffffff; }
        .hosted-business .hosted-main { gap: 88px; padding-top: 80px; padding-bottom: 88px; }
        .hosted-section h2, .hosted-flow-title { font-size: 32px; }
        .hosted-flow-title { margin: 0 0 20px; font-weight: 800; line-height: 1.2; letter-spacing: -0.01em; }
        .hosted-beside { display: grid; grid-template-columns: 1fr 1fr; gap: 56px; align-items: center; }
        .hosted-beside-photo { display: block; width: 100%; height: 340px; object-fit: cover; border-radius: 16px; }
        .hosted-flow { padding: 32px; border: 1px solid #e5e7eb; border-radius: 20px; background: #ffffff; box-shadow: 0 0 0 64px #f6f7f9, 0 0 0 100vmax #f6f7f9; clip-path: inset(-64px -100vmax); margin: 64px 0; }
        .hosted-gallery { grid-template-columns: repeat(3, 1fr); }
        .hosted-gallery img { height: 240px; }
        .hosted-team { gap: 24px 48px; }
        .hosted-team li { width: 150px; }
        .hosted-face { width: 112px; height: 112px; font-size: 32px; }
        .hosted-team-name { font-size: 16px; }
        @media (max-width: 1040px) {
            .hosted-flow { padding: 24px 0; border: 0; border-radius: 0; box-shadow: none; clip-path: none; margin: 0; }
        }
        @media (max-width: 640px) {
            .hosted-hero { min-height: 480px; }
            .hosted-hero:not(:has(> img)) { min-height: 300px; }
            .hosted-hero-text { padding: 28px 16px; }
            .hosted-hero h1 { font-size: 38px; }
            .hosted-hero .hosted-tagline { font-size: 16px; }
            .hosted-hero-acts a { flex: 1; padding: 0 16px; white-space: nowrap; }
            .hosted-business .hosted-main { gap: 56px; padding-top: 44px; padding-bottom: 44px; }
            .hosted-section h2, .hosted-flow-title { font-size: 26px; }
            .hosted-flow { padding: 0; }
            .hosted-beside { grid-template-columns: 1fr; gap: 28px; }
            .hosted-beside-photo { height: 220px; }
            .hosted-gallery { grid-template-columns: 1fr 1fr; }
            .hosted-gallery img { height: auto; }
            .hosted-team { gap: 20px; }
            .hosted-team li { width: 130px; }
            .hosted-face { width: 88px; height: 88px; }
        }
    </style>
@elseif ($business['design'] === 'booking')
    <style>
        .hosted-business .hosted-main { gap: 48px; padding-top: 24px; }
        .hosted-top { position: relative; display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 12px 20px; }
        .hosted-top:not(:has(> img)) { grid-template-columns: minmax(0, 1fr) auto; }
        .hosted-top .hosted-sharing { display: contents; }
        /* What the button says stands on a row of its own, so it never takes the name's width. */
        .hosted-top .hosted-share-said { grid-column: 1 / -1; }
        .hosted-top .hosted-share-said:empty { position: absolute; }
        .hosted-top + .hosted-flow { margin-top: -20px; }
        .hosted-top > img { width: 144px; height: 96px; object-fit: cover; border-radius: 14px; }
        .hosted-top .hosted-title { gap: 6px; min-width: 0; }
        .hosted-top h1 { overflow-wrap: anywhere; font-size: 32px; }
        .hosted-top .hosted-tagline { font-size: 16px; }
        .hosted-gallery { grid-template-columns: repeat(3, 1fr); }
        .hosted-gallery img { height: 220px; }
        @media (max-width: 640px) {
            .hosted-business .hosted-main { gap: 40px; padding-top: 12px; }
            .hosted-top { gap: 8px 12px; }
            .hosted-top .hosted-title { display: contents; }
            .hosted-top > img { grid-row: 1; width: 64px; height: 56px; border-radius: 12px; }
            .hosted-top h1, .hosted-top .hosted-share { grid-row: 1; }
            .hosted-top :is(.hosted-tagline, .hosted-meta) { grid-column: 1 / -1; }
            .hosted-top .hosted-share { justify-content: center; gap: 0; width: 44px; padding: 0; font-size: 0; }
            .hosted-top + .hosted-flow { margin-top: -24px; }
            .hosted-top h1 { font-size: 22px; }
            .hosted-top .hosted-tagline { font-size: 15px; }
            .hosted-gallery { grid-template-columns: 1fr 1fr; }
            .hosted-gallery img { height: auto; }
        }
    </style>
@elseif ($business['design'] === 'side')
    <style>
        .hosted-business .hosted-main { display: grid; grid-template-columns: 280px minmax(0, 1fr); align-items: start; gap: 36px; max-width: 1320px; padding-top: 36px; }
        .hosted-header { padding: 0 max(40px, calc((100% - 1240px) / 2)); }
        .hosted-footer { max-width: 1320px; }
        .hosted-rest { display: flex; flex-direction: column; gap: 48px; min-width: 0; }
        .hosted-card { overflow: hidden; box-sizing: border-box; border: 1px solid #e5e7eb; border-radius: 16px; background: #ffffff; }
        .hosted-card-who > img { display: block; width: 100%; height: 170px; object-fit: cover; }
        .hosted-card-who > div { display: flex; flex-direction: column; gap: 8px; padding: 22px 22px 0; }
        .hosted-card h1 { margin: 0; overflow-wrap: anywhere; font-size: 24px; font-weight: 800; line-height: 1.2; letter-spacing: -0.01em; }
        .hosted-card .hosted-tagline { font-size: 15px; }
        .hosted-card-visit { display: flex; flex-direction: column; gap: 18px; padding: 18px 22px 22px; }
        .hosted-card-visit h2 { margin: 0; font-size: 16px; font-weight: 700; }
        .hosted-gallery { grid-template-columns: repeat(3, 1fr); }
        .hosted-gallery img { height: 160px; }
        .hosted-card-hours { display: flex; flex-direction: column; gap: 18px; }
        .hosted-card-week, .hosted-card-book { display: none; }
        /* A card taller than the window scrolls within itself, so its foot is never out of reach. */
        @media (min-width: 1244px) {
            .hosted-card[data-stays] { position: sticky; top: 96px; overflow: auto; max-height: calc(100vh - 112px); }
            .hosted-card[data-stays] :is(.hosted-meta, .hosted-card-hours) { display: none; }
            .hosted-card-week { display: block; }
            .hosted-card-week summary { position: relative; display: flex; align-items: center; gap: 8px; min-height: 32px; cursor: pointer; font-size: 15px; list-style: none; }
            .hosted-card-week summary::-webkit-details-marker { display: none; }
            .hosted-card-week summary::after { content: ""; width: 7px; height: 7px; margin-top: -4px; border: solid #52606d; border-width: 0 2px 2px 0; transform: rotate(45deg); }
            .hosted-card-week[open] summary::after { margin-top: 4px; transform: rotate(-135deg); }
            .hosted-card-week summary:focus-visible { outline: 2px solid var(--kr-ring); outline-offset: 2px; }
            .hosted-card-week .hosted-hours { padding: 8px 0 4px; }
            .hosted-card-book { display: flex; align-items: center; justify-content: center; min-height: 48px; border-radius: 999px; color: var(--kr-primary-foreground); background: var(--kr-primary); font-weight: 700; text-decoration: none; }
        }
        @media (min-width: 1244px) and (max-width: 1320px) {
            .hosted-with-menu .hosted-card[data-stays] { top: 128px; max-height: calc(100vh - 144px); }
        }
        @media (min-width: 1244px) and (max-height: 820px) {
            .hosted-card[data-stays] .hosted-card-who > img { height: 110px; }
        }
        @media (min-width: 1244px) {
            .hosted-card .hosted-meta > :not(.hosted-status) { display: none; }
            .hosted-card .hosted-address, .hosted-card .hosted-hours { font-size: 14px; }
            .hosted-card .hosted-hours li { align-items: baseline; }
            .hosted-card .hosted-day { width: 84px; }
            .hosted-card .hosted-links li { flex: 1 1 100%; min-width: 0; }
            .hosted-card .hosted-links a { justify-content: center; width: 100%; overflow-wrap: anywhere; }
        }
        @media (min-width: 1244px) and (max-width: 1320px) {
            .hosted-business .hosted-main { padding-right: 24px; padding-left: 24px; }
            .hosted-header { padding: 0 24px; }
        }
        @media (max-width: 1243px) {
            .hosted-business .hosted-main { display: flex; align-items: stretch; gap: 40px; max-width: 1120px; }
            .hosted-header { padding: 0 max(40px, calc((100% - 1040px) / 2)); }
            .hosted-footer { max-width: 1120px; }
            .hosted-card { display: contents; }
            .hosted-card-who { overflow: hidden; border: 1px solid #e5e7eb; border-radius: 16px; }
            .hosted-card-who > div { padding-bottom: 22px; }
            .hosted-rest { order: 1; }
            .hosted-card-visit { order: 2; padding: 0; scroll-margin-top: 104px; }
            .hosted-card-visit h2.hosted-sr { position: static; width: auto; height: auto; margin: 0; overflow: visible; clip: auto; clip-path: none; white-space: normal; }
            .hosted-card-visit h2 { font-size: 22px; }
        }
        @media (max-width: 640px) {
            .hosted-header { padding: 0 16px; }
            .hosted-business .hosted-main { gap: 28px; }
            .hosted-rest { gap: 40px; }
            .hosted-card-who > img { height: 140px; }
            .hosted-card-who > div { padding: 16px; }
            .hosted-gallery { grid-template-columns: 1fr 1fr; }
            .hosted-gallery img { height: auto; }
        }
    </style>
@endif
