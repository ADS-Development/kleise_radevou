<?php

/*
 * The pricing page in English. Its title and meta description are the head's and its heading the
 * page's h1. The product is free and one thing costs, a shop's own domain; its amount is never
 * spelled here: it is config/site.php's (App\Site\DomainPrice), :price wherever a value names it,
 * and the words after it on the card are period's, chosen by what the configuration says of VAT.
 * The free and domain cards also stand on the home page. The commission answer keeps the narrowed
 * form the home's hero carries. The title, the description, the heading, the lead and the FAQ's
 * items are read with the public name filled in as :name.
 */

return [
    'title' => 'Pricing - :name',
    'description' => ':name is free for your whole team, with no card and no commission on bookings. You pay only if you connect your own domain.',
    'heading' => 'Free, for the whole team',
    'lead' => 'You pay only if you want your page on your own domain. No contract, and no card to start.',
    // What follows the domain's amount: with nothing said of VAT, with VAT on top, or inside it.
    'period' => [
        'plain' => 'a month',
        'excluded' => 'a month, plus VAT',
        'included' => 'a month, VAT included',
    ],
    'free' => [
        'name' => 'The whole product',
        'body' => 'For one person or for twenty, however many bookings you take. No card needed.',
        'action' => 'Start for free',
    ],
    'domain' => [
        'name' => 'Your own domain',
        'body' => 'Optional. Your page also opens at an address you own, such as yourshop.com. Without it, you keep your free address on ours.',
    ],
    // What the free product includes, the list on the pricing page.
    'includes' => [
        'heading' => 'What you get for free',
        'items' => [
            'Your own booking page, in Greek and in English',
            'A calendar for every person on your team',
            'Shifts, breaks and days off',
            'A customer list, with import from Excel or CSV',
            'Confirmations and reminders by email',
            'Payment online through your own Stripe account, or at the shop',
            'Reports on bookings and takings',
            'Roles for the owner, a manager and the team',
            'Booking inside the website you already have',
            'An admin that works on your phone',
        ],
    ],
    // The questions a business asks about the price, each a heading over its answer's paragraphs,
    // the key its anchor.
    'faq' => [
        'heading' => 'Questions about the price',
        'items' => [
            'free' => [
                'question' => 'Will it stay free?',
                'answer' => [
                    'Everything is free today. If that ever changes, we will tell you before it does, and you will never be charged for something you have not chosen yourself.',
                ],
            ],
            'commission' => [
                'question' => 'Do you take a commission?',
                'answer' => [
                    'No commission on bookings, or on payments through your own provider. If you take cards online, Stripe charges its own fee, straight to your account with them.',
                ],
            ],
            'domain' => [
                'question' => 'What does the price for the domain include?',
                'answer' => [
                    'Connecting a domain you own to your page, and its security certificate. You buy the domain itself from any company that sells them.',
                ],
            ],
            'stop' => [
                'question' => 'What if I stop paying for the domain?',
                'answer' => [
                    'Nothing is lost. Your page goes on working at your free address, with your bookings and your customers.',
                ],
            ],
        ],
    ],
];
