<?php

/*
 * The home page in English. Its title and meta description are the head's, its heading the
 * hero's headline in one sentence, and heading_lines the same words as the hero breaks them. Every
 * claim is true of the product as built: no proof, no outcome numbers, no competitor and no fiscal
 * claim. Only the title and the description are read with the public name filled in, so no other
 * value names :name. The one price, a shop's own domain, is :price wherever a value names it, from
 * config/site.php (App\Site\DomainPrice), so a changed price changes the page with no edit here.
 */

return [
    'title' => ':name - a website and online booking for your shop',
    'description' => 'A website and a booking system in one, for barbers, hair salons and any shop that works by appointment. Free for the whole team, with no card and no commission.',
    'heading' => 'Your website takes the bookings too.',
    'heading_lines' => ['Your website', 'takes the', 'bookings too.'],
    'hero' => [
        'lead' => 'A website and a booking system in one, for barbers, hair salons and any shop that works by appointment. Set it up yourself and start for free.',
        // The primary action, to the signup form, and the second, to the demo section below.
        'start' => 'Start for free',
        'demo' => 'Make a test booking',
        // The four claims under the hero, the last with the domain's :price. The commission claim names the business's own provider: a
        // payment through a platform connection can carry the platform's fee
        // (payments.platform_fee), so the bare claim would be true only while that fee is zero. The
        // same sentence stands in features.php, faq.php and pricing.php.
        'claims' => [
            'free' => 'Everything is free. No card needed.',
            'team' => 'No limit on the size of your team.',
            'commission' => 'No commission on bookings, or on payments through your own provider.',
            'domain' => 'On your own domain for :price, if you want it.',
        ],
    ],
    // What each picture of the product shows, by its file's name in public/site.
    'shots' => [
        'calendar' => 'One day\'s calendar, with a column of appointments for each barber.',
        'newbooking' => 'The form for a booking taken by phone, with the customer, the service and the time.',
        'reports' => 'The reports, with the period\'s bookings and takings.',
        'import' => 'Importing customers from a file, checked before they are saved.',
        'page-classic' => 'A barbershop\'s booking page in the classic layout.',
        'page-photo' => 'A barbershop\'s booking page that opens with a large photo.',
        'page-side' => 'A barbershop\'s booking page with the shop\'s card at the side.',
        'customers' => 'The customer list, with search and each customer\'s visits.',
        'shifts' => 'The week\'s hours for each person on the team.',
        'pagelook' => 'The screen where you choose your page\'s layout and colours.',
        'phone-page' => 'A barbershop\'s booking page on a customer\'s phone.',
        'phone-who' => 'A customer choosing a barber on their phone.',
        'phone-home' => 'The admin\'s home screen on a phone, with the shop\'s day.',
        'phone-calendar' => 'The day\'s calendar on a phone.',
    ],
    // A day at a shop: five hours in order, each what the product does then.
    'day' => [
        'heading' => 'You do the work. The bookings take care of themselves.',
        'lead' => 'A day at your shop, hour by hour. The pictures are of the product itself, with a sample barbershop.',
        'hours' => [
            'morning' => [
                'title' => 'See the day before you open',
                'body' => 'Who is coming, when, and to whom. On your phone or your computer, over your first coffee.',
            ],
            'booking' => [
                'title' => 'A booking comes in while you cut',
                'body' => 'The customer opens your page and picks a service, a person and a time. They see only the times that are really free, and they need no account. The booking goes straight into your calendar.',
            ],
            'call' => [
                'title' => 'The phone rings?',
                'body' => 'Add the booking with just a name. If they have been before, the last digits of their phone number find them.',
            ],
            'reminder' => [
                'title' => 'Tomorrow\'s customers remember',
                'body' => 'The reminder goes out by email on its own, as many hours ahead as you choose. Anyone who can\'t make it cancels or moves the booking from the link in their confirmation, by your shop\'s rules.',
            ],
            'close' => [
                'title' => 'Close up knowing how it went',
                'body' => 'Bookings, takings, cancellations and no-shows, for the whole shop or for each person.',
            ],
        ],
    ],
    // How a shop sets itself up, four steps in order.
    'steps' => [
        'heading' => 'Set it up yourself',
        'lead' => 'You don\'t need a technician, and you don\'t have to wait for us.',
        'action' => 'Start for free',
        'items' => [
            'signup' => [
                'title' => 'Sign up',
                'body' => 'A few details about your shop, your email and a password. Your page opens as soon as you confirm the email.',
            ],
            'setup' => [
                'title' => 'Add services and hours',
                'body' => 'What you do, how long it takes, what it costs and when each person works.',
            ],
            'customers' => [
                'title' => 'Bring your customers',
                'body' => 'Upload your customer list from an Excel or CSV file. You check it before it goes in, and you can undo it afterwards.',
            ],
            'share' => [
                'title' => 'Share your link',
                'body' => 'Put it on Instagram and Google, or print the QR code for the counter.',
            ],
        ],
    ],
    // The shop's page: its three layouts, its free address and its own domain, the one thing that costs.
    'page' => [
        'heading' => 'You don\'t need another website',
        'body' => 'Photos, prices, team, opening hours, map and booking on one page. Choose one of three layouts and your colours, and hide what you don\'t want.',
        'domain' => 'Start for free at yourshop.kleiseradevou.gr. For :price it opens on your own domain, such as yourshop.com.',
        'designs' => [
            'photo' => 'Large photo',
            'classic' => 'Classic',
            'side' => 'Side card',
        ],
    ],
    'more' => [
        'heading' => 'And the rest of the job',
        'link' => 'See every feature',
        'items' => [
            'Shifts, breaks and days off for each person',
            'Several services in one visit',
            'Your approval before a booking is final, where you want it',
            'Payment by card online, or at the shop',
            'A record for each customer, with history and notes',
            'Roles for the owner, a manager and the team',
            'Booking inside the website you already have',
            'Page and messages in Greek and in English',
        ],
    ],
    'price' => [
        'heading' => 'What it costs',
        'link' => 'See what is included',
    ],
    // The demo section: the demo's embed mounted from the demo's own origin under a heading and one
    // paragraph, the noscript sentence the mount element holds until the embed replaces it, and a
    // link to the demo's own booking page. The paragraph says what holds of the demo: it is a
    // sample salon, any time it shows can be booked, what is typed is replaced with the sample
    // customer's details and not kept, and no email is sent.
    'demo' => [
        'heading' => 'Try a booking yourself',
        'body' => 'This is a sample hair salon, and you can book any time it shows. The details you type are replaced with a sample customer\'s and are not kept, and no email is sent.',
        'noscript' => 'The demo runs in your browser and needs JavaScript switched on.',
        'page' => 'Open the sample salon\'s own booking page',
    ],
    // The verticals strip: a heading over a link to each of the six vertical pages, each labelled
    // from site.php's pages.vertical.
    'verticals' => [
        'heading' => 'For anyone who works by appointment',
    ],
    // Five of faq.php's questions, and the link to the rest.
    'faq' => [
        'heading' => 'Before you start',
        'link' => 'All the questions',
    ],
    // The closing call to the signup.
    'closing' => [
        'heading' => 'Open your page today',
        'body' => 'Free, with no card. If you change your mind, you can close the account yourself.',
        'action' => 'Start for free',
    ],
];
