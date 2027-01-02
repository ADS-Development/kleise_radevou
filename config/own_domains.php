<?php

return [

    /*
    |--------------------------------------------------------------------------
    | A business's own domain
    |--------------------------------------------------------------------------
    |
    | Who issues the certificate of a connected domain and brings its visitors here. "cloudflare"
    | is Cloudflare for SaaS on the platform's own zone. "local" connects at once and asks nobody,
    | for a copy on one computer, and is refused in production. Empty, no domain can be connected
    | and the screen says so; the ones connected already keep answering.
    |
    */

    'provider' => env('OWN_DOMAINS_PROVIDER', ''),

    // What the add-on costs a month ex VAT, in minor units, as the Own domain screen shows it. It must agree
    // with what is charged, which nothing here can check.
    'price' => ['amount' => 2500, 'currency' => 'EUR'],

    // The billing provider's monthly price the add-on is sold under (price_...). Empty, the business
    // cannot buy it on its own: the screen says to write to us, and the console gives it by hand.
    'price_id' => env('OWN_DOMAINS_PRICE', ''),

    // The provider's tax rate for VAT (txr_...), made there as exclusive: the price above is net, and
    // VAT is added to every charge. Not used where BILLING_AUTOMATIC_TAX lets the provider work the tax
    // out. With neither, the add-on is not sold, so nobody is charged without VAT.
    'tax_rate' => env('OWN_DOMAINS_TAX_RATE', ''),

    'cloudflare' => [
        'zone' => env('CLOUDFLARE_ZONE_ID'),
        // A token for this zone alone with SSL and Certificates: Edit, and nothing more.
        'token' => env('CLOUDFLARE_TOKEN'),
    ],

    /*
    | The secret the Worker of cloudflare/own-domains-worker.js sends with every request it
    | carries, at least 32 characters, the same on both sides. It alone lets a request name the
    | domain its visitor opened and the visitor's address. Unset, no request may.
    */

    'worker_secret' => env('OWN_DOMAINS_WORKER_SECRET'),

];
