<?php

/*
 * The Own domain screen, GET /admin/settings/domain: connecting a domain the business bought to its
 * booking page, the one DNS record it asks for, where the connection stands, and the server's
 * refusals and flashes. :domain is the domain as bought, :host the address that opens the page,
 * :address the business's subdomain, :amount the add-on's price, :name and :target the two halves of
 * the DNS record.
 */

return [
    'page' => [
        'title' => 'Own domain',
        'back' => 'Settings',
        'lead' => 'Your booking page can also open on a domain you have bought, such as www.mybusiness.com.',
    ],
    'address' => [
        'title' => 'Your address',
        'help' => 'This address is always yours and always works. Once your own domain is connected, it leads there.',
    ],
    'offer' => [
        'title' => 'Make this page your website',
        'body' => 'Put it on your own domain, for :amount a month + VAT. You need no other website.',
        'short' => 'Your page on your own domain, for :amount a month + VAT.',
        'action' => 'See how',
        'close' => 'Do not show this again',
        'example' => 'yourshop.com',
    ],
    'off' => [
        'title' => 'Own domain',
        'what' => 'Connecting your own domain is an extra that costs :amount a month + VAT.',
        'next' => 'To switch it on, write to us from Help.',
        'stopped' => 'The own domain extra is off, so :host leads to :address.',
        'inactive' => 'Your subscription is not active, so :host leads to :address.',
    ],
    // The add-on's payment by the business itself: :date is a day.
    'billing' => [
        'title' => 'Payment',
        'keeps' => 'Whatever happens with this payment, your account and your bookings stay as they are. The address :address always works.',
        'details' => 'You pay by card on a secure payment page. The invoice needs your business name, tax number and address.',
        'active' => 'The extra is active and paid until :date.',
        'grace' => 'The last payment did not go through. Change or check your card by :date, so that your domain keeps working.',
        'open' => 'The payment has not been confirmed yet. If you have just paid, refresh the page in a few minutes. If you have not, you can continue.',
        'unpaid' => 'The extra has stopped because the payment did not go through. Check your card to start it again.',
        'ended' => 'The extra has ended. You can switch it on again whenever you like.',
        'cancel' => 'The same page is where you change your card, see your payments and cancel whenever you like.',
        'owner' => 'Only the owner of the account can pay.',
        'buy' => 'Switch on for :amount a month + VAT',
        'continue' => 'Continue to payment',
        'manage' => 'Card and payments',
        'opening' => 'Opening the payment page',
        'wait' => 'Please wait until the payment page opens.',
        'refusals' => [
            'closed' => 'It cannot be bought right now. Write to us from Help.',
            'running' => 'You already have a subscription for your domain. Press "Card and payments" to see it.',
            'nothing' => 'There is no payment for your domain yet. Switch the extra on first.',
            'failed' => 'The payment page did not open. Nothing was charged. Try again in a few minutes.',
        ],
    ],
    'closed' => [
        'what' => 'Domains cannot be connected yet.',
        'next' => 'Write to us from Help and we will tell you when it opens.',
    ],
    'form' => [
        'title' => 'Connect your domain',
        'price' => 'The own domain extra costs :amount a month + VAT.',
        'label' => 'Your domain',
        'help' => 'For example mybusiness.com. Your page will open at www.mybusiness.com.',
        'site' => 'Is there another website on this domain already? Write a different name in front, for example book.mybusiness.com, so that the site stays as it is.',
        'connect' => 'Connect',
        'connecting' => 'Connecting',
        'wait' => 'Please wait until the domain is connected.',
    ],
    'status' => [
        'title' => 'Your domain',
        'live' => 'Your domain is connected. Your booking page opens at :host.',
        'pending' => 'Your domain is not ready yet. Your page keeps opening at :address.',
        'failing' => 'Your domain has stopped opening your page. Customers are kept at :address.',
        'checked' => 'Last checked: :time',
        'open' => 'Open the page',
        'check' => 'Check now',
        'checking' => 'Checking',
        'check_wait' => 'Please wait until the check finishes.',
    ],
    'problems' => [
        'record' => 'We cannot see the DNS record below yet. If you have added it, it may need a few hours to show.',
        'certificate' => 'We found the record. The security certificate is being issued, which usually takes a few minutes.',
        'forbidden' => 'Your domain does not allow our security certificate to be issued. Ask the company you bought it from to remove the CAA record or to allow our certificates.',
        'refused' => 'This domain needs to be looked at by us. Write to us from Help.',
        'unreachable' => 'The domain does not open your booking page. Check that the DNS record is exactly as below.',
        'unknown' => 'The check could not be completed. We will try again on our own in a few minutes.',
    ],
    'record' => [
        'title' => 'The DNS record you need',
        'help' => 'Sign in to the company you bought :domain from, find the DNS settings and add this record. If there is already a record with the same name, replace it.',
        'type' => 'Type',
        'name' => 'Name',
        'target' => 'Value',
        'copy_target' => 'Copy the value',
        'cloudflare' => 'If the domain is on Cloudflare, set the record to "DNS only".',
        'bare' => 'So that :domain opens your page without the www too, ask for it to be forwarded to https://:host.',
        'share' => 'Copy the instructions for your technician',
        'instructions' => 'For the domain :domain, please add a DNS record of type CNAME, with the name :name and the value :target. If the domain is on Cloudflare, set the record to "DNS only".',
        'copied' => 'Copied.',
        'copy_failed' => 'It was not copied. Select the text and copy it by hand.',
    ],
    'remove' => [
        'title' => 'Disconnect the domain',
        'help' => 'Your page opens at :address again. The domain remains yours.',
        'button' => 'Disconnect',
        'ask' => 'Disconnect :host?',
        'warning' => 'Customers will find your booking page at :address. Links with :host will stop working after a while.',
        'removing' => 'Disconnecting',
        'wait' => 'Please wait until the domain is disconnected.',
    ],
    'validation' => [
        'host' => 'Write a domain, for example mybusiness.com.',
    ],
    'refusals' => [
        'closed' => 'Domains cannot be connected yet. Write to us from Help.',
        'not_bought' => 'The own domain extra is off. Write to us from Help to switch it on.',
        'holds_one' => 'A domain is already connected. Disconnect it first to connect another.',
        'taken' => 'This domain is already connected to another business. If it is yours, write to us from Help.',
    ],
    'flashes' => [
        'added' => 'The domain was added. The DNS record comes next.',
        'live' => 'Your domain is connected.',
        'checked' => 'The check is done. Your domain is not ready yet.',
        'failing' => 'The check is done. Your domain still does not open your page.',
        'removed' => 'The domain was disconnected.',
    ],
];
