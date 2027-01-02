<?php

/*
 * The Page look screen, GET /admin/settings/page: the layouts, the parts the business page shows
 * and the texts only that page carries, with the save's words, the server's refusals and its
 * flash. :design is a layout's name from this file, :n a row's place in its list and :max the
 * most characters or rows a field takes.
 */

return [
    'page' => [
        'title' => 'Page look',
        'back' => 'Settings',
        'lead' => 'Choose how your page looks and what it says. Your details, logo and photos are changed in Settings.',
        'view' => 'View the page',
    ],
    'designs' => [
        'title' => 'Layout',
        'label' => 'Page layout',
        'help' => 'The content is the same in all of them. You can change layout whenever you like.',
        'classic' => 'Classic',
        'classic_help' => 'The title, the photos and booking straight away.',
        'photo' => 'Large photo',
        'photo_help' => 'Opens with your cover and reads like a website. Booking is further down.',
        'side' => 'Card at the side',
        'side_help' => 'Your details and hours stay beside the booking.',
        'preview' => 'See it on your page: :design',
    ],
    'parts' => [
        'title' => 'What the page shows',
        'help' => 'A part with no content does not show, even when it is ticked. Booking always shows.',
        'menu' => 'Menu of the sections',
        'offer' => 'Offer',
        'prices' => 'Price list',
        'team' => 'Team',
        'about' => 'About',
        'photos' => 'Photos',
        'reviews' => 'Customer reviews',
        'faq' => 'Questions and answers',
        'hours' => 'Opening times',
        'contact' => 'Address and contact',
        'form' => 'Contact form',
        'form_help' => 'Messages go to your public email or, without one, to the email of the owner.',
    ],
    'texts' => [
        'title' => 'In a few words',
        'tagline' => 'Line under the name',
        'tagline_help' => 'One sentence about what you do. It also shows when you share the link on Viber or Facebook.',
    ],
    'offer' => [
        'title' => 'Offer',
        'name' => 'Offer title',
        'text' => 'Description',
        'until' => 'Last day',
        'until_help' => 'After it the offer leaves the page by itself. Empty for no end.',
    ],
    'reviews' => [
        'title' => 'Customer reviews',
        'help' => 'Write only what your customers really said, with their permission.',
        'text' => 'What they said',
        'name' => 'Customer name',
        'add' => 'Add a review',
        'remove' => 'Remove',
        'remove_of' => 'Remove review :n',
    ],
    'faq' => [
        'title' => 'Questions and answers',
        'help' => 'For example: parking, ways to pay, changing a booking.',
        'question' => 'Question',
        'answer' => 'Answer',
        'add' => 'Add a question',
        'remove' => 'Remove',
        'remove_of' => 'Remove question :n',
    ],
    'terms' => [
        'title' => 'Terms of use',
        'label' => 'Terms text',
        'help' => 'Opens on a page of its own, linked at the foot of your page. Empty for none.',
    ],
    'save' => [
        'save' => 'Save',
        'saving' => 'Saving...',
        'wait' => 'Wait for the save to finish.',
        'error' => 'The changes were not saved. Check your connection and try again.',
    ],
    'validation' => [
        'design' => 'Choose one of the three layouts.',
        'parts' => 'Choose which parts show.',
        'long' => 'Use up to :max characters.',
        'offer_title' => 'Write a title for the offer.',
        'offer_until' => 'Choose a date from the calendar.',
        'review' => 'Write both the words and the name in each review.',
        'reviews' => 'You can have up to :max reviews.',
        'question' => 'Write both the question and the answer.',
        'faq' => 'You can have up to :max questions.',
    ],
    'flashes' => [
        'saved' => 'Your page has been updated.',
    ],
];
