<?php

/*
 * The sign-in page in English: a shop's people sign in at their shop's own address, so the page
 * asks for it and sends them there. :host is the platform's domain, which follows the field, and
 * each error is a title over what to do next.
 */

return [
    'title' => 'Sign in - :name',
    'description' => 'Sign in to your shop on :name: type the address of your booking page and continue to your admin.',
    'heading' => 'Sign in to your shop',
    'lead' => 'Type the address of your booking page, and we will take you to your sign-in screen.',
    'field' => 'Your page\'s address',
    'help' => 'The first word of your link, or paste the whole link.',
    'action' => 'Continue',
    'errors' => [
        'empty' => ['title' => 'Type your page\'s address', 'body' => 'You will find it in the link you give your customers.'],
        'unknown' => ['title' => 'We found no shop at this address', 'body' => 'Check the spelling. The address is also in the emails we send you.'],
    ],
    'forgotten' => 'Can\'t find your address?',
    'contact' => 'Write to us',
    'new' => 'No account yet?',
    'signup' => 'Sign up free',
];
