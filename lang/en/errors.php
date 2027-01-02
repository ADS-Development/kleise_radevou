<?php

/*
 * The error pages in English, on every host: a heading of at most five words saying what happened
 * and one sentence saying what to do, by what the status means to the person reading it, the
 * labels of the one button, and the line naming the support code of a failure of ours. ErrorPage
 * chooses among them. Its Greek twin is lang/el/errors.php, key for key. No technical word and no
 * status number is ever here. :code is the support code.
 */

return [
    'not_found' => [
        'title' => 'Page not found',
        'sentence' => 'Check the address, or carry on from the button below.',
    ],
    'expired' => [
        'title' => 'The page has expired',
        'sentence' => 'Open it again and send the form once more.',
    ],
    'forbidden' => [
        'title' => 'You do not have access',
        'sentence' => 'Ask the person in charge of the business to give you access.',
    ],
    'too_many' => [
        'title' => 'Too many attempts',
        'sentence' => 'Wait a minute and try again.',
    ],
    'refused' => [
        'title' => 'That did not work',
        'sentence' => 'Go back and try again from the start.',
    ],
    'unavailable' => [
        'title' => 'We will be right back',
        'sentence' => 'We are working on the system. Try again in a few minutes.',
    ],
    // unsure stands for the sentence after something was sent: whether it was done is not known.
    'failure' => [
        'title' => 'Something broke on our side',
        'sentence' => 'It is not your fault. Try again in a moment.',
        'unsure' => 'We do not know whether what you sent was completed. Check before you send it again.',
    ],
    'actions' => [
        'retry' => 'Try again',
        'reopen' => 'Open the page again',
        'shop' => 'Go to the booking page',
        'admin' => 'Go to the admin',
        'home' => 'Go to the home page',
    ],
    'reference' => 'Code for support: :code',
];
