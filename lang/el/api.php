<?php

/*
 * The API's refusals in Greek: the twin of lang/en/api.php key for key, in the polite plural
 * throughout; the keys, the placeholders and the choice syntax are that file's, and the words for a
 * booking, a time, a service and a professional are lang/el/booking.php's, since the booking app
 * shows each detail verbatim. A field's name, a wire value (true, false, null) and the format of a
 * date or an instant are spelled as the wire spells them, in Latin letters, since the reader types
 * them so. An item is named by its number, :n counted from one, a number that needs no ordinal
 * ending in Greek either. A limit's choice line counts its Greek forms against the English case by
 * case, one and many.
 */

return [
    // The refusals the booking engine raises by type and the limit's, one sentence per
    // reason.
    'envelope' => [
        'server_error' => 'Υπάρχει πρόβλημα από τη δική μας πλευρά. Δοκιμάστε ξανά σε λίγο.',
        'rate_limited' => 'Έγιναν πολλές προσπάθειες μαζί. Περιμένετε λίγο και δοκιμάστε ξανά.',
        'overlap' => 'Η ώρα μόλις κλείστηκε. Επιλέξτε άλλη ώρα.',
        'unavailable' => 'Η ώρα δεν είναι διαθέσιμη. Επιλέξτε άλλη ώρα.',
        'service_gone' => 'Μια υπηρεσία δεν προσφέρεται πια. Ξεκινήστε από την αρχή και επιλέξτε άλλη.',
        'staff_not_eligible' => 'Ο επαγγελματίας δεν κάνει αυτή την υπηρεσία. Επιλέξτε άλλον επαγγελματία ή άλλη υπηρεσία.',
        'busy' => 'Έχουμε πολλή κίνηση τώρα. Δεν άλλαξε τίποτα. Δοκιμάστε ξανά σε λίγο.',
        'missing_token' => 'Ο σύνδεσμος δεν είναι πλήρης. Ανοίξτε τον ξανά από το email σας.',
        'hold_expired' => 'Η ώρα δεν κρατήθηκε. Πέρασε ο χρόνος για να ολοκληρώσετε την κράτηση. Επιλέξτε ξανά ώρα.',
        'not_confirmable' => 'Η κράτηση δεν περιμένει επιβεβαίωση. Ανανεώστε τη σελίδα για να δείτε την κατάστασή της.',
        'payment_required' => 'Η κράτηση θέλει πρώτα πληρωμή. Πληρώστε την για να επιβεβαιωθεί.',
        'not_cancellable' => 'Η κράτηση δεν ακυρώνεται πια. Ανανεώστε τη σελίδα για να δείτε την κατάστασή της.',
        'not_reschedulable' => 'Η κράτηση δεν αλλάζει πια ώρα. Ανανεώστε τη σελίδα για να δείτε την κατάστασή της.',
        'not_releasable' => 'Η ώρα δεν κρατιέται πια. Δεν χρειάζεται να κάνετε κάτι.',
        'hold_lapsed' => 'Η ώρα δεν κρατιέται πια. Η κράτηση δεν άλλαξε. Κάντε νέα κράτηση.',
        'window_closed' => 'Η κράτηση δεν αλλάζει πια online. Η ώρα της πλησιάζει. Επικοινωνήστε μαζί μας.',
        'not_approvable' => 'Το αίτημα δεν περιμένει έγκριση. Ανανεώστε τη σελίδα για να δείτε την κατάστασή του.',
        'not_rejectable' => 'Το αίτημα δεν περιμένει απάντηση. Ανανεώστε τη σελίδα για να δείτε την κατάστασή του.',
        'not_confirmed' => 'Η κράτηση δεν είναι επιβεβαιωμένη. Μόνο μια επιβεβαιωμένη κράτηση σημειώνεται ως ολοκληρωμένη ή ως μη εμφάνιση.',
        'too_early' => 'Το ραντεβού δεν άρχισε ακόμη. Σημειώστε το ως ολοκληρωμένο ή ως μη εμφάνιση μόλις αρχίσει.',
        'unaccepted_warning' => 'Η ώρα είναι εκτός ωραρίου. Το μέλος της ομάδας δεν δουλεύει τότε ή είναι κλειστά. Επιβεβαιώστε αν θέλετε να μεταφέρετε την κράτηση εκεί.',
        'blocked' => 'Δεν μπορείτε να κλείσετε online. Επικοινωνήστε με την επιχείρηση.',
    ],

    // The admin's move of a booking, read by a signed-in user of the business, not by the
    // customer: one sentence per rule the planner or the catalog refused the chain by that says
    // more than the envelope's unavailable, which the lead time and the horizon read.
    'move' => [
        'past' => 'Η ώρα έχει ήδη περάσει. Επιλέξτε μια ώρα αργότερα.',
        'off_grid' => 'Η ώρα δεν είναι διαθέσιμη. Επιλέξτε μία από τη λίστα.',
        'service_gone' => 'Η κράτηση δεν μεταφέρθηκε. Μια υπηρεσία της δεν προσφέρεται πια.',
        'staff_gone' => 'Η κράτηση δεν μεταφέρθηκε. Ένα μέλος της ομάδας δεν κάνει πια αυτή την υπηρεσία. Επιλέξτε άλλο μέλος.',
        'staff_not_eligible' => 'Το μέλος δεν κάνει αυτή την υπηρεσία. Επιλέξτε άλλο μέλος της ομάδας.',
        'no_such_segment' => 'Η υπηρεσία δεν βρέθηκε. Κλείστε το παράθυρο και ανοίξτε ξανά την κράτηση.',
    ],

    // The sentence a status is answered with where no reason names its own.
    'status' => [
        'bad_request' => 'Κάτι δεν στάλθηκε σωστά. Ανανεώστε τη σελίδα και δοκιμάστε ξανά.',
        'unauthenticated' => 'Δεν είστε συνδεδεμένοι. Συνδεθείτε για να συνεχίσετε.',
        'forbidden' => 'Δεν έχετε αυτό το δικαίωμα. Ζητήστε το από τον κάτοχο της επιχείρησης.',
        'not_found' => 'Δεν το βρήκαμε. Ίσως έχει διαγραφεί ή ο σύνδεσμος είναι λάθος.',
        'method_not_allowed' => 'Αυτό δεν γίνεται εδώ. Ανανεώστε τη σελίδα και δοκιμάστε ξανά.',
        'service_unavailable' => 'Το σύστημα δεν λειτουργεί τώρα. Δοκιμάστε ξανά σε λίγο.',
        'refused' => 'Αυτό δεν έγινε. Ανανεώστε τη σελίδα και δοκιμάστε ξανά.',
    ],

    // A request's first refused field, its detail at 400.
    'validation' => [
        'customer_name' => [
            'required' => 'Γράψτε το όνομά σας.',
            'max' => '{1} Το όνομα μπορεί να έχει έως έναν χαρακτήρα.|[2,*] Το όνομα μπορεί να έχει έως :count χαρακτήρες.',
        ],
        'customer_email' => [
            'required' => 'Γράψτε το email σας.',
            'email' => 'Το email δεν είναι σωστό. Γράψτε το όπως name@example.com.',
            'max' => '{1} Η διεύθυνση email μπορεί να έχει έως έναν χαρακτήρα.|[2,*] Η διεύθυνση email μπορεί να έχει έως :count χαρακτήρες.',
        ],
        'customer_phone' => [
            'string' => 'Ο αριθμός τηλεφώνου πρέπει να είναι κείμενο, αλλιώς παραλείψτε τον.',
            'max' => '{1} Ο αριθμός τηλεφώνου μπορεί να έχει έως έναν χαρακτήρα.|[2,*] Ο αριθμός τηλεφώνου μπορεί να έχει έως :count χαρακτήρες.',
        ],
        'start' => 'Το πεδίο start πρέπει να είναι χρονική στιγμή, π.χ. 2026-11-03T09:00:00+02:00.',
        'same_staff' => 'Το πεδίο same_staff πρέπει να είναι true ή false.',
        'note' => [
            'string' => 'Η σημείωση πρέπει να είναι κείμενο, αλλιώς παραλείψτε την.',
            'max' => '{1} Η σημείωση μπορεί να έχει έως έναν χαρακτήρα.|[2,*] Η σημείωση μπορεί να έχει έως :count χαρακτήρες.',
        ],
        'items' => [
            'required' => 'Το πεδίο items είναι υποχρεωτικό.',
            'list' => 'Το πεδίο items πρέπει να είναι λίστα JSON με στοιχεία.',
            'max' => '{1} Το πεδίο items μπορεί να περιέχει έως ένα στοιχείο.|[2,*] Το πεδίο items μπορεί να περιέχει έως :count στοιχεία.',
        ],
        'item' => [
            'object' => 'Το στοιχείο :n πρέπει να είναι αντικείμενο με service_id και staff_id.',
            'no_service_id' => 'Το στοιχείο :n δεν έχει service_id.',
            'no_staff_id' => 'Το στοιχείο :n δεν έχει staff_id. Στείλτε null αν δεν έχετε προτίμηση.',
            'service_id_integer' => 'Το service_id του στοιχείου :n πρέπει να είναι θετικός ακέραιος.',
            'staff_id_integer' => 'Το staff_id του στοιχείου :n πρέπει να είναι θετικός ακέραιος ή null.',
            'service_unavailable' => 'Το στοιχείο :n αναφέρει μια υπηρεσία που δεν είναι διαθέσιμη.',
            'staff_unqualified' => 'Το στοιχείο :n αναφέρει έναν επαγγελματία που δεν παρέχει αυτήν την υπηρεσία.',
        ],
        'move' => [
            'date' => 'Το πεδίο date πρέπει να είναι ημερομηνία γραμμένη ως YYYY-MM-DD.',
            'one' => 'Δώστε είτε ημερομηνία είτε ώρα έναρξης, όχι και τα δύο.',
            'staff' => 'Το πεδίο staff πρέπει να αντιστοιχίζει τη θέση μιας υπηρεσίας στην κράτηση, μετρώντας από το μηδέν, στο id ενός επαγγελματία.',
            'warning_accepted' => 'Το πεδίο warning_accepted πρέπει να είναι true ή false.',
            'tell_customer' => 'Το πεδίο tell_customer πρέπει να είναι true ή false.',
        ],
        'from' => [
            'day' => 'Το πεδίο from πρέπει να είναι ημερομηνία γραμμένη ως YYYY-MM-DD.',
        ],
        'to' => [
            'day' => 'Το πεδίο to πρέπει να είναι ημερομηνία γραμμένη ως YYYY-MM-DD.',
            'after' => 'Το πεδίο to πρέπει να είναι ημερομηνία μετά το from.',
            'max' => '{1} Το πεδίο to πρέπει να είναι το πολύ μία ημέρα μετά το from.|[2,*] Το πεδίο to πρέπει να είναι το πολύ :count ημέρες μετά το from.',
        ],
    ],
];
