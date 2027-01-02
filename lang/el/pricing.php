<?php

/*
 * The pricing page in Greek: translated from the English of lang/en/pricing.php; the keys and the
 * placeholders are that file's. Its title and meta description are the head's and its heading the
 * page's h1. The product is free and one thing costs, a shop's own domain; its amount is never
 * spelled here: it is config/site.php's (App\Site\DomainPrice), formatted in Greek, and the words
 * after it on the card are period's, chosen by what the configuration says of VAT. The free and
 * domain cards also stand on the home page. The commission answer keeps the narrowed form the
 * home's hero carries, word for word. The title, the description, the heading, the lead and the
 * FAQ's items are read with the public name filled in as :name.
 */

return [
    'title' => 'Τιμές - :name',
    'description' => 'Το :name είναι δωρεάν για όλη την ομάδα, χωρίς κάρτα και χωρίς προμήθεια στις κρατήσεις. Πληρώνετε μόνο αν συνδέσετε δικό σας domain.',
    'heading' => 'Δωρεάν, για όλη την ομάδα',
    'lead' => 'Πληρώνετε μόνο αν θέλετε τη σελίδα σας σε δικό σας domain. Χωρίς δέσμευση, και χωρίς κάρτα για να ξεκινήσετε.',
    // What follows the domain's amount: with nothing said of VAT, with VAT on top, or inside it.
    'period' => [
        'plain' => 'τον μήνα',
        'excluded' => 'τον μήνα, συν ΦΠΑ',
        'included' => 'τον μήνα, με ΦΠΑ',
    ],
    'free' => [
        'name' => 'Όλο το πρόγραμμα',
        'body' => 'Για ένα άτομο ή για είκοσι, όσες κρατήσεις κι αν δέχεστε. Χωρίς κάρτα.',
        'action' => 'Ξεκινήστε δωρεάν',
    ],
    'domain' => [
        'name' => 'Δικό σας domain',
        'body' => 'Προαιρετικό. Η σελίδα σας ανοίγει και σε διεύθυνση που έχετε αγοράσει, π.χ. tomagazisas.gr. Χωρίς αυτό, κρατάτε τη δωρεάν διεύθυνση που σας δίνουμε.',
    ],
    // What the free product includes, the list on the pricing page.
    'includes' => [
        'heading' => 'Τι παίρνετε δωρεάν',
        'items' => [
            'Δική σας σελίδα κρατήσεων, στα ελληνικά και στα αγγλικά',
            'Ημερολόγιο για κάθε άτομο της ομάδας',
            'Βάρδιες, διαλείμματα και ρεπό',
            'Πελατολόγιο, με εισαγωγή από Excel ή CSV',
            'Επιβεβαιώσεις και υπενθυμίσεις με email',
            'Πληρωμή online μέσω του δικού σας λογαριασμού Stripe ή στο μαγαζί',
            'Αναφορές για κρατήσεις και έσοδα',
            'Ρόλοι για κάτοχο, διευθυντή και ομάδα',
            'Κρατήσεις και μέσα από το site που ήδη έχετε',
            'Διαχειριστικό που δουλεύει και στο κινητό',
        ],
    ],
    // The questions a business asks about the price, each a heading over its answer's paragraphs,
    // the key its anchor.
    'faq' => [
        'heading' => 'Ερωτήσεις για την τιμή',
        'items' => [
            'free' => [
                'question' => 'Θα μείνει δωρεάν;',
                'answer' => [
                    'Σήμερα όλα είναι δωρεάν. Αν αυτό αλλάξει κάποτε, θα σας το πούμε πριν γίνει, και δεν θα χρεωθείτε ποτέ για κάτι που δεν διαλέξατε εσείς.',
                ],
            ],
            'commission' => [
                'question' => 'Παίρνετε προμήθεια;',
                'answer' => [
                    'Χωρίς προμήθεια στις κρατήσεις, ούτε στις πληρωμές μέσω του δικού σας παρόχου. Αν δέχεστε κάρτες online, η Stripe κρατά τη δική της χρέωση, απευθείας στον λογαριασμό που έχετε εκεί.',
                ],
            ],
            'domain' => [
                'question' => 'Τι περιλαμβάνει η τιμή για το domain;',
                'answer' => [
                    'Τη σύνδεση ενός domain που έχετε με τη σελίδα σας, και το πιστοποιητικό ασφαλείας του. Το ίδιο το domain το αγοράζετε από όποια εταιρεία θέλετε.',
                ],
            ],
            'stop' => [
                'question' => 'Τι γίνεται αν σταματήσω το domain;',
                'answer' => [
                    'Δεν χάνεται τίποτα. Η σελίδα σας συνεχίζει στη δωρεάν διεύθυνσή σας, με τις κρατήσεις και τους πελάτες σας.',
                ],
            ],
        ],
    ],
];
