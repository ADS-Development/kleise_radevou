<?php

/*
 * The FAQ in English. Its title and meta description are the head's and its heading the page's
 * h1. The questions render in this order, each a heading over its answer's paragraphs, its key
 * the question's anchor. Every answer is true of the product as built, the commission answer
 * keeps the narrowed form the home's hero carries, and whether it stays free is answered as
 * pricing.php answers it. Every value may name the public name as :name.
 */

return [
    'title' => 'Questions - :name',
    'description' => 'Answers about :name: what is free, the card, commission, moving your customer list, where your data is kept, booking on your website and booking without an account.',
    'heading' => 'Questions and answers',
    'lead' => 'What businesses ask before they start.',
    'items' => [
        'website' => [
            'question' => 'Do I need a separate website as well?',
            'answer' => [
                'No. Your page has photos, prices, your team, opening hours, a map and booking, and you choose one of three layouts. On your own domain, it is your shop\'s website.',
            ],
        ],
        'free' => [
            'question' => 'Will it stay free?',
            'answer' => [
                'Everything is free today. If that ever changes, we will tell you before it does, and you will never be charged for something you have not chosen yourself.',
            ],
        ],
        'card' => [
            'question' => 'Do I need a card to start?',
            'answer' => [
                'No. You need a card only if you connect your own domain.',
            ],
        ],
        'help' => [
            'question' => 'Do I need someone to set it up for me?',
            'answer' => [
                'No. Your admin shows you, in order, what is left to fill in: services, hours, team and the look of your page.',
                'If you get stuck, open Help in your admin. It has answers, and you can write to us from there.',
            ],
        ],
        'move' => [
            'question' => 'I already have a customer list. Do I lose it?',
            'answer' => [
                'No. Export it from the program you use to an Excel or CSV file and upload it under Customers. You see first what will go in and who is already there, and then you confirm. An import can be undone for 7 days.',
            ],
        ],
        'commission' => [
            'question' => 'Do you take a commission?',
            'answer' => [
                'No commission on bookings, or on payments through your own provider. If you take cards online, Stripe charges its own fee, straight to your account with them.',
            ],
        ],
        'data' => [
            'question' => 'Where is my data kept?',
            'answer' => [
                'Your business\'s data and your customers\' details are kept on servers in the European Union.',
            ],
        ],
        'own_site' => [
            'question' => 'I already have a website. What do I do?',
            'answer' => [
                'You can keep it. Booking goes inside it too: take a small piece of code from your Settings and paste it on the page you want, at no charge.',
                'If you would like us to do it, or to build you a website from scratch, write to us and we will tell you the cost.',
            ],
        ],
        'embed' => [
            'question' => 'How do I put the booking on my website?',
            'answer' => [
                'In your admin, open Settings, go to the Booking page section and copy the snippet from the Links card. Paste it into your website where the booking should appear. Customers book there in the same way as on your booking page.',
            ],
        ],
        'accounts' => [
            'question' => 'Do my customers need an account?',
            'answer' => [
                'No. They book with their name and contact details, and the confirmation they receive has a link to cancel or move the booking.',
                'A customer who wants to can also open My bookings from a one-time link sent to their email, to see every booking they have with you and book again.',
            ],
        ],
    ],
];
