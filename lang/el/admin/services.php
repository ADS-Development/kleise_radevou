<?php

/*
 * The Services screen in Greek: the twin of lang/en/admin/services.php key for key, in the polite
 * plural throughout; the keys, the groups and the placeholders are that file's, and its header says
 * which code reads which group. The reader is the business's owner or manager: a staff member is a
 * member of the team, an appointment the customer's, the booking window and the minutes are the
 * words Greek booking tools write, a deadline to act is a deadline, and the approval's two outcomes
 * take decision.php's verbs. A refusal that names a value the form sends, a payment mode, a status
 * or a timeout, names it as sent. :staff follows the words for a member of the team or stands
 * before its parenthesis, :reason follows a colon, :currency its noun or stands in its parenthesis,
 * :n stands before the noun it counts, :count and :ticked where the English has them (in
 * table.minutes_gap :count is the gap, before its noun); staff.window keeps the English order.
 * Service names, descriptions and categories are the tenant's own text and never pass through here.
 *
 * Three keys are read as choices, table.count by the rows shown, table.minutes_gap by the gap
 * and staff.ticked by the members listed; the first and the last keep the English cases of one
 * and more than one, and the gap takes the singular at one, since a gap of one minute is reachable.
 */

return [
    'page' => [
        'title' => 'Υπηρεσίες',
        'new' => 'Νέα υπηρεσία',
        'show_inactive' => 'Εμφάνιση ανενεργών υπηρεσιών (:count)',
        'none' => 'Δεν υπάρχουν ακόμη υπηρεσίες',
        'none_sentence' => 'Υπηρεσία είναι ό,τι κλείνει ένας πελάτης. Προσθέστε την πρώτη με το κουμπί παραπάνω.',
        'detail_title' => 'Υπηρεσία',
        'loading' => 'Φορτώνονται οι υπηρεσίες',
        'list_error' => 'Οι υπηρεσίες δεν φορτώθηκαν. Ελέγξτε το ίντερνετ σας και δοκιμάστε ξανά.',
        'not_found' => 'Η υπηρεσία δεν βρέθηκε. Ίσως έχει διαγραφεί.',
        'back' => 'Επιστροφή στη λίστα',
        'save_error' => 'Δεν ξέρουμε αν αποθηκεύτηκε η υπηρεσία. Δείτε τη λίστα των υπηρεσιών πριν δοκιμάσετε ξανά.',
        'delete_error' => 'Η υπηρεσία δεν διαγράφηκε. Ελέγξτε το ίντερνετ σας και δοκιμάστε ξανά.',
        'links_failed' => 'Η υπηρεσία αποθηκεύτηκε. Δεν άλλαξε όμως ποιες υπηρεσίες κάνει το μέλος :staff: :reason',
    ],
    'table' => [
        'title' => 'Μενού υπηρεσιών',
        'count' => '{1} Εμφανίζεται :count|[2,*] Εμφανίζονται :count',
        'id' => 'ID',
        'name' => 'Όνομα',
        'category' => 'Κατηγορία',
        'duration' => 'Διάρκεια',
        'price' => 'Τιμή',
        'payment' => 'Πληρωμή',
        'status' => 'Κατάσταση',
        'minutes' => ':n λεπτά',
        'minutes_gap' => '{1} :n λεπτά, με :count λεπτό αναμονής|[2,*] :n λεπτά, με :count λεπτά αναμονής',
        'online' => 'Online',
        'not_online' => 'Όχι online',
        'nobody' => 'Δεν την κάνει κανείς. Διαλέξτε ποιος.',
    ],
    'modes' => [
        'free' => 'Δωρεάν',
        'online' => 'Online',
        'onsite' => 'Επί τόπου',
    ],
    'timeouts' => [
        'expire' => 'Λήξη του αιτήματος',
        'auto_approve' => 'Αυτόματη έγκριση',
    ],
    'statuses' => [
        'active' => 'Ενεργή',
        'inactive' => 'Ανενεργή',
    ],
    'form' => [
        'breadcrumb' => 'Διαδρομή πλοήγησης',
        'list' => 'Υπηρεσίες',
        'basics' => 'Βασικά στοιχεία',
        'timing' => 'Χρόνοι',
        'rules' => 'Κανόνες κράτησης',
        'payment' => 'Πληρωμή',
        'name' => 'Όνομα',
        'status' => 'Κατάσταση',
        'description' => 'Περιγραφή',
        'description_help' => 'Εμφανίζεται στους πελάτες στη σελίδα κρατήσεων, κάτω από το όνομα της υπηρεσίας.',
        'category' => 'Κατηγορία',
        'category_help' => 'Οι υπηρεσίες της ίδιας κατηγορίας εμφανίζονται κάτω από αυτήν στη σελίδα κρατήσεων. Αφήστε το πεδίο κενό για καμία κατηγορία.',
        'online' => 'Διαθέσιμη online',
        'online_help' => 'Οι πελάτες μπορούν να την κλείσουν online. Αποεπιλέξτε το πλαίσιο για να είναι διαθέσιμη μόνο στις κρατήσεις που προσθέτετε εσείς.',
        'duration' => 'Διάρκεια (λεπτά)',
        'duration_help' => 'Πρέπει να είναι πολλαπλάσιο των :n λεπτών.',
        'gap' => 'Χρόνος αναμονής (λεπτά)',
        'gap_help' => 'Το διάστημα μετά την υπηρεσία κατά το οποίο ο πελάτης είναι ακόμη παρών αλλά το μέλος της ομάδας είναι ελεύθερο, όπως όσο δρα μια βαφή: δεν απασχολεί το μέλος της ομάδας, οπότε μια άλλη κράτηση μπορεί να ξεκινήσει μέσα σε αυτό.',
        'buffer_before' => 'Χρόνος πριν (λεπτά)',
        'buffer_before_help' => 'Τα λεπτά κατά τα οποία το μέλος της ομάδας είναι απασχολημένο πριν από την έναρξη της υπηρεσίας.',
        'buffer_after' => 'Χρόνος μετά (λεπτά)',
        'buffer_after_help' => 'Τα λεπτά κατά τα οποία το μέλος της ομάδας είναι απασχολημένο μετά τη λήξη της υπηρεσίας.',
        'lead_time' => 'Ελάχιστη προειδοποίηση (λεπτά)',
        'lead_time_help' => 'Πόσο νωρίτερα από την ώρα του ραντεβού πρέπει να κάνουν την online κράτησή τους οι πελάτες.',
        'horizon' => 'Χρονικό πλαίσιο κράτησης (ημέρες)',
        'horizon_help' => 'Πόσο μακριά στο μέλλον μπορούν να κλείσουν οι πελάτες που κάνουν online κράτηση.',
        'cancel_window' => 'Προθεσμία ακύρωσης (ώρες)',
        'cancel_window_help' => 'Μέχρι πόσο πριν από την έναρξη μπορεί ένας πελάτης να ακυρώσει ακόμη online.',
        'reschedule_window' => 'Προθεσμία αλλαγής ραντεβού (ώρες)',
        'reschedule_window_help' => 'Μέχρι πόσο πριν από την έναρξη μπορεί ένας πελάτης να αλλάξει ακόμη online το ραντεβού.',
        'approval' => 'Απαιτεί έγκριση',
        'hold' => 'Προθεσμία έγκρισης (ώρες)',
        'hold_help' => 'Πόσο χρόνο περιμένει ένα αίτημα απόφαση. Αφήστε το πεδίο κενό για την προεπιλογή της επιχείρησης.',
        'timeout' => 'Όταν λήξει η προθεσμία έγκρισης',
        'price' => 'Τιμή (:currency)',
        'price_help' => 'Γράψτε την όπως θα τη γράφατε συνήθως, π.χ. 12,50 ή 12.50.',
        'payment_mode' => 'Τρόπος πληρωμής',
        'save' => 'Αποθήκευση',
        'saving' => 'Γίνεται αποθήκευση',
        'needs_name' => 'Μια υπηρεσία χρειάζεται όνομα για να αποθηκευτεί.',
    ],
    'staff' => [
        'title' => 'Μέλη της ομάδας που την παρέχουν',
        'ticked' => '{1} Επιλεγμένα: :ticked από :count|[2,*] Επιλεγμένα: :ticked από :count',
        'inactive' => ':staff (ανενεργό μέλος)',
        'window' => ':weekday :time-:end',
        'no_hours' => 'Χωρίς εβδομαδιαίο ωράριο',
        'read_only' => 'Η λειτουργία «Ομάδα» δεν περιλαμβάνεται στο πακέτο σας, οπότε εδώ μπορείτε μόνο να δείτε ποιος παρέχει αυτήν την υπηρεσία.',
        'edit_hours' => 'Επεξεργασία ωραρίου στην οθόνη «Βάρδιες»',
        'see_hours' => 'Προβολή ωραρίου στην οθόνη «Βάρδιες»',
    ],
    'danger' => [
        'title' => 'Ζώνη κινδύνου',
        'delete' => 'Διαγραφή αυτής της υπηρεσίας',
        'deleting' => 'Γίνεται διαγραφή',
        'deactivate' => 'Απενεργοποίηση αντί για διαγραφή',
        'deactivating' => 'Γίνεται απενεργοποίηση',
        'ask' => 'Να διαγραφεί η υπηρεσία «:name»;',
        'warning' => 'Φεύγει από τη σελίδα κρατήσεων και από όλες τις λίστες. Η διαγραφή δεν αναιρείται.',
        'pending' => 'Η διαγραφή στάλθηκε. Το παράθυρο θα κλείσει μόλις ολοκληρωθεί.',
    ],
    'validation' => [
        'name' => 'Γράψτε το όνομα της υπηρεσίας.',
        'description' => 'Γράψτε την περιγραφή με λέξεις.',
        'duration' => 'Γράψτε τη διάρκεια σε λεπτά, π.χ. 30.',
        'duration_grid' => 'Η διάρκεια πρέπει να πηγαίνει ανά :n λεπτά.',
        'processing_gap' => 'Γράψτε τον χρόνο αναμονής σε λεπτά ή 0.',
        'buffer_before' => 'Γράψτε τον χρόνο πριν σε λεπτά ή 0.',
        'buffer_after' => 'Γράψτε τον χρόνο μετά σε λεπτά ή 0.',
        'price' => 'Γράψτε μια τιμή, π.χ. 12,50, ή 0.',
        'currency' => 'Οι νέες υπηρεσίες έχουν το νόμισμα της επιχείρησης, :currency.',
        'currency_fixed' => 'Το νόμισμα μιας υπηρεσίας δεν μπορεί να αλλάξει.',
        'payment_mode' => 'Επιλέξτε τρόπο πληρωμής από τη λίστα.',
        'requires_approval' => 'Επιλέξτε αν η υπηρεσία χρειάζεται έγκριση.',
        'approval_hold' => 'Γράψτε την προθεσμία έγκρισης σε ώρες ή αφήστε την κενή.',
        'timeout' => 'Επιλέξτε τι γίνεται όταν λήξει η προθεσμία έγκρισης.',
        'cancel_window' => 'Γράψτε την προθεσμία ακύρωσης σε ώρες ή 0.',
        'reschedule_window' => 'Γράψτε την προθεσμία αλλαγής ραντεβού σε ώρες ή 0.',
        'lead_time' => 'Γράψτε την ελάχιστη προειδοποίηση σε λεπτά ή 0.',
        'horizon' => 'Γράψτε πόσες ημέρες πριν μπορεί να γίνει κράτηση, ή 0.',
        'horizon_max' => 'Το χρονικό πλαίσιο κράτησης μπορεί να είναι έως :n ημέρες.',
        'status' => 'Επιλέξτε αν η υπηρεσία είναι ενεργή ή ανενεργή.',
        'status_new' => 'Μια νέα υπηρεσία ξεκινά ενεργή. Η κατάστασή της ορίζεται στη σελίδα της.',
        'category_text' => 'Γράψτε την κατηγορία με λίγες λέξεις ή αφήστε την κενή.',
        'category_length' => 'Η κατηγορία μπορεί να έχει έως :n χαρακτήρες.',
        'online' => 'Επιλέξτε αν η υπηρεσία είναι διαθέσιμη online.',
    ],
    'refusals' => [
        'referenced' => 'Η υπηρεσία έχει κρατήσεις και δεν διαγράφεται. Απενεργοποιήστε την για να μην κλείνεται πια.',
    ],
    'flashes' => [
        'created' => 'Η υπηρεσία δημιουργήθηκε.',
        'saved' => 'Η υπηρεσία αποθηκεύτηκε.',
        'deactivated' => 'Η υπηρεσία απενεργοποιήθηκε.',
        'reactivated' => 'Η υπηρεσία ενεργοποιήθηκε ξανά.',
        'deleted' => 'Η υπηρεσία διαγράφηκε.',
    ],
];
