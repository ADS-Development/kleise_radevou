<?php

/*
 * The home page in Greek: translated from the English of lang/en/home.php; the keys and the
 * placeholders are that file's. Its title and meta description are the head's, its heading the
 * hero's headline in one sentence, and heading_lines the same words as the hero breaks them. Every
 * claim is true of the product as built: no proof, no outcome numbers, no competitor and no fiscal
 * claim. Only the title and the description are read with the public name filled in, so no other
 * value names :name. The one price, a shop's own domain, is :price wherever a value names it, from
 * config/site.php (App\Site\DomainPrice), so a changed price changes the page with no edit here.
 */

return [
    'title' => ':name - ιστοσελίδα και ραντεβού online για το μαγαζί σας',
    'description' => 'Ιστοσελίδα και σύστημα κρατήσεων μαζί, για κουρεία, κομμωτήρια και κάθε μαγαζί που δουλεύει με ραντεβού. Δωρεάν για όλη την ομάδα, χωρίς κάρτα και χωρίς προμήθεια.',
    'heading' => 'Το site σας κλείνει και τα ραντεβού.',
    'heading_lines' => ['Το site σας', 'κλείνει και', 'τα ραντεβού.'],
    'hero' => [
        'lead' => 'Ιστοσελίδα και σύστημα κρατήσεων μαζί, για κουρεία, κομμωτήρια και κάθε μαγαζί που δουλεύει με ραντεβού. Τα στήνετε μόνοι σας και ξεκινάτε δωρεάν.',
        // The primary action, to the signup form, and the second, to the demo section below.
        'start' => 'Ξεκινήστε δωρεάν',
        'demo' => 'Κλείστε ένα δοκιμαστικό ραντεβού',
        // The four claims under the hero, the last with the domain's :price. The commission claim names the business's own provider: a
        // payment through a platform connection can carry the platform's fee
        // (payments.platform_fee), so the bare claim would be true only while that fee is zero. The
        // same sentence stands in features.php, faq.php and pricing.php.
        'claims' => [
            'free' => 'Όλο το πρόγραμμα δωρεάν. Χωρίς κάρτα.',
            'team' => 'Χωρίς όριο στα άτομα της ομάδας.',
            'commission' => 'Χωρίς προμήθεια στις κρατήσεις, ούτε στις πληρωμές μέσω του δικού σας παρόχου.',
            'domain' => 'Στο δικό σας domain με :price, αν το θέλετε.',
        ],
    ],
    // What each picture of the product shows, by its file's name in public/site.
    'shots' => [
        'calendar' => 'Το ημερολόγιο μιας ημέρας, με μία στήλη για κάθε κουρέα και τα ραντεβού του.',
        'newbooking' => 'Η φόρμα για νέο ραντεβού από το τηλέφωνο, με τον πελάτη, την υπηρεσία και την ώρα.',
        'reports' => 'Οι αναφορές, με τις κρατήσεις και τα έσοδα της περιόδου.',
        'import' => 'Η εισαγωγή πελατών από αρχείο, με έλεγχο πριν αποθηκευτούν.',
        'page-classic' => 'Σελίδα κρατήσεων ενός κουρείου στην κλασική διάταξη.',
        'page-photo' => 'Σελίδα κρατήσεων ενός κουρείου με μεγάλη φωτογραφία στην αρχή.',
        'page-side' => 'Σελίδα κρατήσεων ενός κουρείου με την κάρτα του μαγαζιού στο πλάι.',
        'customers' => 'Το πελατολόγιο, με αναζήτηση και τις επισκέψεις κάθε πελάτη.',
        'shifts' => 'Το ωράριο της εβδομάδας για κάθε άτομο της ομάδας.',
        'pagelook' => 'Η οθόνη όπου διαλέγετε διάταξη και χρώματα για τη σελίδα σας.',
        'phone-page' => 'Η σελίδα κρατήσεων ενός κουρείου στο κινητό του πελάτη.',
        'phone-who' => 'Ο πελάτης διαλέγει κουρέα από το κινητό του.',
        'phone-home' => 'Η αρχική οθόνη του διαχειριστικού στο κινητό, με τη μέρα του μαγαζιού.',
        'phone-calendar' => 'Το ημερολόγιο της ημέρας στο κινητό.',
    ],
    // A day at a shop: five hours in order, each what the product does then.
    'day' => [
        'heading' => 'Εσείς δουλεύετε. Τα ραντεβού κλείνουν μόνα τους.',
        'lead' => 'Μια μέρα στο μαγαζί σας, ώρα με την ώρα. Οι εικόνες είναι από το ίδιο το πρόγραμμα, με ένα δοκιμαστικό κουρείο.',
        'hours' => [
            'morning' => [
                'title' => 'Βλέπετε τη μέρα πριν ανοίξετε',
                'body' => 'Ποιος έρχεται, τι ώρα και σε ποιον. Στο κινητό ή στον υπολογιστή, με τον καφέ στο χέρι.',
            ],
            'booking' => [
                'title' => 'Κλείνει ραντεβού όσο εσείς κουρεύετε',
                'body' => 'Ο πελάτης ανοίγει τη σελίδα σας, διαλέγει υπηρεσία, άτομο και ώρα. Βλέπει μόνο τις ώρες που είναι πραγματικά ελεύθερες, και δεν χρειάζεται λογαριασμό. Το ραντεβού μπαίνει μόνο του στο ημερολόγιο.',
            ],
            'call' => [
                'title' => 'Χτυπάει το τηλέφωνο;',
                'body' => 'Περνάτε το ραντεβού με ένα όνομα. Αν έχει ξανάρθει, τον βρίσκετε και με τα τελευταία ψηφία του κινητού του.',
            ],
            'reminder' => [
                'title' => 'Οι αυριανοί θυμούνται το ραντεβού τους',
                'body' => 'Η υπενθύμιση φεύγει μόνη της με email, όσες ώρες πριν ορίσετε εσείς. Αν κάποιος δεν μπορεί, ακυρώνει ή αλλάζει ώρα από τον σύνδεσμο που έχει στην επιβεβαίωσή του, με τους κανόνες του μαγαζιού σας.',
            ],
            'close' => [
                'title' => 'Κλείνετε και ξέρετε πώς πήγε',
                'body' => 'Κρατήσεις, έσοδα, ακυρώσεις και ποιοι δεν ήρθαν, για όλο το μαγαζί ή για κάθε άτομο χωριστά.',
            ],
        ],
    ],
    // How a shop sets itself up, four steps in order.
    'steps' => [
        'heading' => 'Το στήνετε μόνοι σας',
        'lead' => 'Δεν χρειάζεται τεχνικός, ούτε να περιμένετε κάποιον από εμάς.',
        'action' => 'Ξεκινήστε δωρεάν',
        'items' => [
            'signup' => [
                'title' => 'Εγγραφείτε',
                'body' => 'Λίγα στοιχεία για το μαγαζί, το email σας και ένας κωδικός. Η σελίδα σας ανοίγει μόλις επιβεβαιώσετε το email.',
            ],
            'setup' => [
                'title' => 'Βάλτε υπηρεσίες και ωράριο',
                'body' => 'Τι κάνετε, πόση ώρα παίρνει, πόσο κοστίζει και πότε δουλεύει ο καθένας.',
            ],
            'customers' => [
                'title' => 'Φέρτε τους πελάτες σας',
                'body' => 'Ανεβάστε το πελατολόγιο από αρχείο Excel ή CSV. Το ελέγχετε πριν μπει, και αν κάτι δεν σας αρέσει, το αναιρείτε.',
            ],
            'share' => [
                'title' => 'Στείλτε τον σύνδεσμό σας',
                'body' => 'Βάλτε τον στο Instagram και στο Google, ή τυπώστε τον κωδικό QR για τον πάγκο.',
            ],
        ],
    ],
    // The shop's page: its three layouts, its free address and its own domain, the one thing that costs.
    'page' => [
        'heading' => 'Δεν χρειάζεστε άλλο site',
        'body' => 'Φωτογραφίες, τιμές, ομάδα, ωράριο, χάρτης και κρατήσεις σε μία σελίδα. Διαλέγετε μία από τρεις διατάξεις και τα χρώματά σας, και κρύβετε ό,τι δεν θέλετε.',
        'domain' => 'Ξεκινάτε δωρεάν στη διεύθυνση tomagazisas.kleiseradevou.gr. Με :price ανοίγει στο δικό σας domain, π.χ. tomagazisas.gr.',
        'designs' => [
            'photo' => 'Μεγάλη φωτογραφία',
            'classic' => 'Κλασική',
            'side' => 'Κάρτα στο πλάι',
        ],
    ],
    'more' => [
        'heading' => 'Και όσα ζητάει η δουλειά',
        'link' => 'Δείτε όλες τις δυνατότητες',
        'items' => [
            'Βάρδιες, διαλείμματα και ρεπό για κάθε άτομο',
            'Πολλές υπηρεσίες σε μία επίσκεψη',
            'Έγκριση πριν κλειστεί το ραντεβού, όπου τη θέλετε',
            'Πληρωμή με κάρτα online ή στο μαγαζί',
            'Καρτέλα πελάτη με ιστορικό και σημειώσεις',
            'Ρόλοι για κάτοχο, διευθυντή και ομάδα',
            'Κρατήσεις και μέσα από το site που ήδη έχετε',
            'Σελίδα και μηνύματα στα ελληνικά και στα αγγλικά',
        ],
    ],
    'price' => [
        'heading' => 'Πόσο κοστίζει',
        'link' => 'Δείτε τι περιλαμβάνει',
    ],
    // The demo section: the demo's embed mounted from the demo's own origin under a heading and one
    // paragraph, the noscript sentence the mount element holds until the embed replaces it, and a
    // link to the demo's own booking page. The paragraph says what holds of the demo: it is a
    // sample salon, any time it shows can be booked, what is typed is replaced with the sample
    // customer's details and not kept, and no email is sent.
    'demo' => [
        'heading' => 'Κλείστε ένα ραντεβού για δοκιμή',
        'body' => 'Αυτό είναι ένα δοκιμαστικό κομμωτήριο, και μπορείτε να κλείσετε όποια ώρα δείχνει. Τα στοιχεία που γράφετε αντικαθίστανται από τα στοιχεία ενός δοκιμαστικού πελάτη και δεν αποθηκεύονται, και δεν στέλνεται κανένα email.',
        'noscript' => 'Το demo λειτουργεί στο πρόγραμμα περιήγησής σας και χρειάζεται ενεργοποιημένη JavaScript.',
        'page' => 'Ανοίξτε τη σελίδα κρατήσεων του δοκιμαστικού κομμωτηρίου',
    ],
    // The verticals strip: a heading over a link to each of the six vertical pages, each labelled
    // from site.php's pages.vertical.
    'verticals' => [
        'heading' => 'Για όποιον δουλεύει με ραντεβού',
    ],
    // Five of faq.php's questions, and the link to the rest.
    'faq' => [
        'heading' => 'Πριν ξεκινήσετε',
        'link' => 'Όλες οι ερωτήσεις',
    ],
    // The closing call to the signup.
    'closing' => [
        'heading' => 'Ανοίξτε τη σελίδα σας σήμερα',
        'body' => 'Δωρεάν και χωρίς κάρτα. Αν αλλάξετε γνώμη, κλείνετε τον λογαριασμό μόνοι σας.',
        'action' => 'Ξεκινήστε δωρεάν',
    ],
];
