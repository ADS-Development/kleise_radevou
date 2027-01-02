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
