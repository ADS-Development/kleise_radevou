<?php

/*
 * The site's banners in English. Each message is a title over one or two sentences and its action;
 * short is the whole message in one line, for the strip. :price is the domain's price with its
 * words (App\Site\DomainPrice), never spelled here.
 */

return [
    'site' => [
        'title' => 'You don\'t need another website',
        'body' => 'Your page has photos, prices, your team, a map and booking. Choose one of three layouts.',
        'short' => 'Website and booking in one, in three layouts.',
        'action' => 'Start for free',
    ],
    'domain' => [
        'title' => 'Your website, on your own domain',
        'body' => 'One website and one booking system, for :price. You don\'t pay for another website.',
        'short' => 'Website and booking on your own domain, for :price.',
        'action' => 'See what is included',
        'address' => 'yourshop.com',
    ],
    'own_site' => [
        'title' => 'Already have a website?',
        'body' => 'Booking goes inside it too, with a small piece of code we give you for free. If you want us to do it, or to build you a new website, we will tell you the cost.',
        'short' => 'Put the booking inside the website you already have.',
        'action' => 'Write to us',
        'address' => 'www.yoursite.com',
    ],
];
