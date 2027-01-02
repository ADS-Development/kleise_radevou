<?php

/*
 * The Business details screen's words in English: who the business is to the tax office and
 * whether its owner wants the platform's news.
 *
 * page is the title, the way back and the lead; details the fields; state the one line under the
 * tax number that says where the registry's check stands, absent while there is nothing to say;
 * news the box that gives or takes back the consent, its sentence signup.php's own word for word,
 * since the consent recorded is to one wording, App\Tenancy\MarketingConsent::VERSION moving with
 * both; save the button, its busy word, the sentence while another save is on its way and the one
 * for a failure the server could not word. validation and flashes are the server's answers, :max
 * a field's length.
 */

return [
    'page' => [
        'title' => 'Business details',
        'back' => 'Settings',
        'lead' => 'Your details for the tax office. They do not show on your booking page.',
    ],
    'details' => [
        'title' => 'Tax number and details',
        'tax_id' => 'Tax number (AFM)',
        'tax_id_help' => 'Nine digits. If your business is not based in Greece, start with the two letters of its country, such as CY.',
        'legal_name' => 'Legal name',
        'tax_office' => 'Tax office',
        'activity' => 'Activity',
        'address_line' => 'Registered address',
        'postal_code' => 'Postal code',
        'city' => 'City',
        'invoice_email' => 'Email for invoices',
        'invoice_email_help' => 'Fill it in only if it is different from your account email.',
    ],
    'state' => [
        'waiting' => 'The tax number will be checked in the Greek business registry (AADE). Any details you left empty are filled in from there.',
        'found' => 'The tax number is confirmed in the Greek business registry (AADE).',
        'not_found' => 'The tax number is not in the Greek business registry (AADE). Check the digits and save again.',
        'inactive' => 'The Greek business registry (AADE) does not show this tax number as active. If it changed, enter the new one.',
    ],
    'news' => [
        'title' => 'News by email',
        'label' => 'I want news and offers by email. Optional, and you can stop it at any time.',
    ],
    'save' => [
        'save' => 'Save',
        'saving' => 'Saving...',
        'wait' => 'Wait for the save to finish.',
        'error' => 'The details were not saved. Please try again.',
    ],
    'validation' => [
        'tax_id' => 'That tax number is not right. Check the digits and enter it again.',
        'long' => 'That text is too long. Use at most :max characters.',
        'invoice_email' => 'Enter an email address, such as you@example.com.',
        'news' => 'Your choice was not saved. Refresh the page and try again.',
    ],
    'flashes' => [
        'saved' => 'Your details are saved.',
        'news_on' => 'You will get our news by email.',
        'news_off' => 'The news emails have stopped.',
    ],
];
