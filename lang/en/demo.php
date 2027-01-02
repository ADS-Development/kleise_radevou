<?php

/*
 * The demo salon's own words in English, as its page shows them: what App\Site\DemoSalon writes into
 * the demo's rows, each under the name the seed gives it.
 */

return [
    'salon' => [
        'kallisti_hair_studio' => [
            'about' => 'A small salon in Pangrati, open since 2009: cuts, colour and styling by appointment, with a coffee while you wait.',
            'address' => '12 Archimidous Street',
            'city' => 'Athens',
            'info' => 'This is a sample salon: every booking made here is reset each night.',
        ],
    ],
    'stylists' => [
        'eleni_papadopoulou' => [
            'title' => 'Owner and senior stylist',
            'bio' => 'Opened the studio in 2009 after fifteen years in salons across Athens. Precision cuts and colour.',
        ],
        'giorgos_antoniou' => [
            'title' => 'Barber',
            'bio' => 'Classic and modern cuts for men, beard shaping and hot-towel shaves.',
        ],
        'maria_konstantinou' => [
            'title' => 'Colourist',
            'bio' => 'Balayage, highlights and colour corrections; trained in Thessaloniki and Milan.',
        ],
        'katerina_nikolaou' => [
            'title' => 'Stylist',
            'bio' => 'Cuts and blow-dries for every hair type, and the fastest hands in the studio.',
        ],
    ],
    'services' => [
        'womens_haircut' => [
            'name' => 'Women\'s haircut',
            'category' => 'Cuts',
            'description' => 'Consultation, wash, cut and blow-dry finish.',
        ],
        'mens_haircut' => [
            'name' => 'Men\'s haircut',
            'category' => 'Cuts',
            'description' => 'Scissor or clipper cut, washed and styled.',
        ],
        'blow_dry' => [
            'name' => 'Blow-dry',
            'category' => 'Styling',
            'description' => 'Wash and blow-dry, straight or with waves.',
        ],
        'root_colour' => [
            'name' => 'Root colour',
            'category' => 'Colour',
            'description' => 'Regrowth colour on the roots, with a gloss to finish.',
        ],
        'highlights' => [
            'name' => 'Highlights',
            'category' => 'Colour',
            'description' => 'Foil highlights or balayage, toned and blow-dried.',
        ],
        'bridal_hair' => [
            'name' => 'Bridal hair',
            'category' => 'Styling',
            'description' => 'A trial run of the wedding-day style. We confirm each request by hand.',
        ],
    ],
];
