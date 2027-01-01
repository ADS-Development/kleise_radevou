<?php

/*
 * The Payments section of the Settings screen in Greek: the twin of lang/en/admin/payments.php key
 * for key, in the polite plural throughout; the keys, the groups and the placeholders are that
 * file's, and its header says which code reads which group. The reader is the business's owner or
 * manager. The connection, the credentials, the onboarding, the provider's transaction charges and
 * its dashboard take the nouns legal/terms.php and legal/dpa.php use for them, and the test is the
 * connection test; a button is a noun, and an internet connection is named as one, apart from the
 * payment connection.
 *
 * :provider is a provider's name, a proper noun that does not decline, so it always follows the
 * noun for the provider in apposition and never takes an article or a case of its own. Stripe in
 * the reasons group and the fields' help is the feminine the site's Greek gives it. :rate opens
 * with its article, the subject of the verb before it; :fee, :percent and :fixed, :when, :status,
 * :field, :class and :reason stand where the English has them, and reasons.answered_message ends
 * on :reason with no full stop, the provider's own words carrying theirs. What a provider says or
 * shows is the provider's and never passes through here. fields.stripe's two labels are Greek,
 * each with the name the provider's dashboard gives that value beside it in brackets, for the
 * owner who copies it from that page.
 */

return [
    // What a viewer who is not the owner reads over the section.
    'owner_only' => 'Μόνο ένας κάτοχος μπορεί να αλλάξει τη σύνδεση πληρωμών.',
    'waits' => [
        'connect' => 'Περιμένετε μέχρι να αποθηκευτούν και να δοκιμαστούν τα διαπιστευτήρια πληρωμών.',
        'platform' => 'Περιμένετε μέχρι να ανοίξει η διαδικασία ένταξης του παρόχου.',
        'resume' => 'Περιμένετε μέχρι να ανοίξει ξανά η διαδικασία ένταξης του παρόχου.',
        'test' => 'Περιμένετε μέχρι να ολοκληρωθεί η δοκιμή σύνδεσης.',
        'rotate' => 'Περιμένετε μέχρι να αλλάξει η διεύθυνση URL του webhook.',
        'disable' => 'Περιμένετε μέχρι να απενεργοποιηθούν οι online πληρωμές.',
        'enable' => 'Περιμένετε μέχρι να ενεργοποιηθούν ξανά οι online πληρωμές.',
        'disconnect' => 'Περιμένετε μέχρι να αποσυνδεθεί ο πάροχος πληρωμών.',
    ],
    'degrade' => 'Οι υπηρεσίες με online πληρωμή δέχονται κρατήσεις και η πληρωμή τους γίνεται επί τόπου, μέχρι να συνδεθεί ένας πάροχος πληρωμών.',
    'cash' => 'Η πληρωμή επί τόπου δεν χρειάζεται σύνδεση: μια υπηρεσία που πληρώνεται επί τόπου λειτουργεί το ίδιο, ό,τι κι αν ορίσετε εδώ, οπότε η σύνδεση ενός παρόχου δεν είναι ποτέ υποχρεωτική.',
    'not_offered' => 'Δεν προσφέρεται ακόμη.',
    'gone' => 'Δεν υπάρχει πια σύνδεση πληρωμών. Ανανεώστε τη σελίδα για να δείτε τι ισχύει τώρα.',
    'error' => 'Οι ρυθμίσεις πληρωμών δεν άλλαξαν. Ελέγξτε το ίντερνετ σας και δοκιμάστε ξανά.',
    'modes' => [
        'platform' => 'Σύνδεση μέσω της πλατφόρμας μας',
        'own' => 'Χρήση των δικών σας διαπιστευτηρίων',
    ],
    'cost' => [
        'own' => 'Χωρίς κόστος από εμάς: ισχύουν :rate.',
        'nothing' => 'Ένα κουμπί και τελειώσατε. Δεν κρατάμε τίποτα από καμία συναλλαγή. Ισχύουν :rate.',
        'figure' => 'Ένα κουμπί και τελειώσατε. Κρατάμε :fee από κάθε συναλλαγή. Ισχύουν επίσης :rate.',
        'unstated' => 'Ένα κουμπί και τελειώσατε. Ισχύουν :rate.',
        'in_force' => 'Δεν κρατάμε τίποτα από καμία συναλλαγή. Ισχύουν :rate.',
        'in_force_figure' => 'Κρατάμε :fee από κάθε συναλλαγή. Ισχύουν επίσης :rate.',
        'rate' => 'οι χρεώσεις συναλλαγών του ίδιου του παρόχου :provider',
        'fee' => ':percent συν :fixed',
    ],
    'connected' => [
        'own' => 'Η σύνδεση έγινε με τα δικά σας διαπιστευτήρια.',
        'platform' => 'Η σύνδεση έγινε μέσω της πλατφόρμας μας.',
    ],
    'states' => [
        'pending' => 'Η διαδικασία ένταξης στον πάροχο :provider δεν έχει ολοκληρωθεί. Μέχρι να ολοκληρωθεί, οι υπηρεσίες με online πληρωμή πληρώνονται επί τόπου.',
        'active' => 'Η σύνδεση με τον πάροχο :provider είναι ενεργή και δέχεται πληρωμές.',
        'restricted' => 'Ο πάροχος :provider χρειάζεται κάτι από εσάς για να μπορεί να δέχεται πληρωμές. Μέχρι τότε, οι υπηρεσίες με online πληρωμή πληρώνονται επί τόπου.',
        'disabled' => 'Η σύνδεση απενεργοποιήθηκε εδώ. Μέχρι να την ενεργοποιήσετε ξανά, οι υπηρεσίες με online πληρωμή πληρώνονται επί τόπου.',
    ],
    'information' => 'Ο πάροχος :provider δέχεται πληρωμές, αλλά χρειάζεται ακόμη κάποιες πληροφορίες από εσάς.',
    'give' => 'Συμπλήρωση πληροφοριών για τον πάροχο :provider',
    'checked' => [
        'never' => 'Δεν έχει δοκιμαστεί ακόμη.',
        'passed' => 'Η τελευταία δοκιμή έγινε στις :when και πέτυχε.',
        'failed' => 'Η τελευταία δοκιμή έγινε στις :when και απέτυχε.',
        'unknown' => 'Η τελευταία δοκιμή έγινε στις :when.',
    ],
    'reasons' => [
        'unexpected' => 'Η δοκιμή σταμάτησε από δικό μας λάθος. Πείτε στην υποστήριξη: :class.',
        'no_secret_key' => 'Λείπει το μυστικό κλειδί. Συμπληρώστε ξανά τα στοιχεία σύνδεσης.',
        'unreachable' => 'Η Stripe δεν απάντησε. Δοκιμάστε ξανά σε λίγο.',
        'answered_status' => 'Η Stripe δεν δέχτηκε τη δοκιμή. Ελέγξτε τα στοιχεία σύνδεσης (κωδικός :status).',
        'answered_message' => 'Η Stripe δεν δέχτηκε τη δοκιμή. Η απάντησή της: :reason',
    ],
    'standing' => [
        'never' => 'Δεν έχουμε λάβει ακόμη ενημέρωση από τον πάροχο :provider.',
        'taking' => 'Στην τελευταία ενημέρωση από τον πάροχο :provider (στις :when), η σύνδεση δεχόταν πληρωμές.',
        'outstanding' => 'Στην τελευταία ενημέρωση από τον πάροχο :provider (στις :when), κάτι εκκρεμούσε.',
        'unfinished' => 'Στην τελευταία ενημέρωση από τον πάροχο :provider (στις :when), η διαδικασία ένταξης δεν είχε ολοκληρωθεί.',
    ],
    'buttons' => [
        'own' => 'Εισαγωγή διαπιστευτηρίων για τον πάροχο :provider',
        'platform' => 'Σύνδεση του παρόχου :provider μέσω της πλατφόρμας μας',
        'opening' => 'Γίνεται άνοιγμα της διαδικασίας ένταξης',
        'save' => 'Αποθήκευση και δοκιμή',
        'saving' => 'Γίνεται αποθήκευση και δοκιμή',
        'cancel' => 'Ακύρωση',
        'resume' => 'Συνέχιση της διαδικασίας ένταξης',
        'test' => 'Δοκιμή σύνδεσης',
        'testing' => 'Γίνεται δοκιμή',
        'replace' => 'Αντικατάσταση διαπιστευτηρίων',
        'enable' => 'Επανενεργοποίηση',
        'enabling' => 'Γίνεται επανενεργοποίηση',
        'disable' => 'Απενεργοποίηση',
        'disabling' => 'Γίνεται απενεργοποίηση',
    ],
    'credentials' => [
        'title' => 'Τα διαπιστευτήριά σας για τον πάροχο :provider',
        'replace_title' => 'Αντικατάσταση των διαπιστευτηρίων σας για τον πάροχο :provider',
        'replace' => 'Συμπληρώστε ξανά όλα τα πεδία: η αποθήκευση αντικαθιστά ολόκληρο το σύνολο και οι αποθηκευμένες τιμές δεν εμφανίζονται ποτέ.',
        'stored' => 'Αποθηκευμένα, δεν εμφανίζονται ποτέ ξανά:',
    ],
    'disconnect' => [
        'button' => 'Αποσύνδεση παρόχου',
        'title' => 'Να αποσυνδεθεί ο πάροχος :provider;',
        'body' => 'Οι υπηρεσίες με online πληρωμή πληρώνονται ξανά επί τόπου, οι κρατήσεις που ήδη περιμένουν πληρωμή δεν μπορούν πια να πληρωθούν online και η διεύθυνση URL του webhook σταματά να λειτουργεί. Τα αποθηκευμένα διαπιστευτήρια αφαιρούνται, οπότε για μια νέα σύνδεση θα πρέπει να τα συμπληρώσετε ξανά.',
        'busy' => 'Γίνεται αποσύνδεση',
    ],
    'webhook' => [
        'title' => 'Διεύθυνση URL του webhook',
        'help' => 'Επικολλήστε τη στον πίνακα ελέγχου του παρόχου :provider, ώστε οι πληρωμές να επιβεβαιώνονται εδώ. Η αλλαγή της δεν αγγίζει τα διαπιστευτήρια. Μετά την αλλαγή, επικολλήστε τη νέα διεύθυνση.',
        'copy' => 'Αντιγραφή URL',
        'copy_failed' => 'Δεν αντιγράφηκε. Επιλέξτε τη διεύθυνση και αντιγράψτε τη μόνοι σας.',
        'change' => 'Αλλαγή URL',
        'changing' => 'Γίνεται αλλαγή',
        'confirm_title' => 'Να αλλάξει η διεύθυνση URL του webhook;',
        'confirm_body' => 'Η τρέχουσα διεύθυνση σταματά αμέσως να λειτουργεί, οπότε ο πάροχος :provider δεν μπορεί να επιβεβαιώνει πληρωμές εδώ μέχρι να επικολλήσετε τη νέα στον πίνακα ελέγχου του. Τα διαπιστευτήρια, η κατάσταση και η τελευταία δοκιμή μένουν ως έχουν.',
    ],
    'validation' => [
        'no_provider' => 'Επιλέξτε τον πάροχο πληρωμών που θα συνδέσετε.',
        'not_own' => 'Ο πάροχος αυτός δεν συνδέεται με δικά σας στοιχεία. Επιλέξτε άλλον τρόπο σύνδεσης.',
        'not_platform' => 'Ο πάροχος αυτός δεν συνδέεται μέσω της πλατφόρμας μας. Επιλέξτε άλλον τρόπο σύνδεσης.',
        'missing' => 'Συμπληρώστε το πεδίο «:field».',
        'too_long' => 'Το πεδίο «:field» είναι πολύ μεγάλο. Αντιγράψτε το ξανά από τον πάροχο.',
        'unreadable' => 'Το πεδίο «:field» δεν διαβάζεται. Αντιγράψτε το ξανά από τον πάροχο.',
    ],
    'refusals' => [
        'contended' => 'Κάποιος άλλος άλλαξε τη σύνδεση πληρωμών. Ανανεώστε τη σελίδα και ελέγξτε την πριν αποθηκεύσετε ξανά.',
        'taken_own' => 'Ο πάροχος :provider είναι συνδεδεμένος με τα δικά σας διαπιστευτήρια. Αποσυνδέστε τον πρώτα και μετά συνδέστε τον μέσω της πλατφόρμας μας.',
        'taken_platform' => 'Ο πάροχος :provider είναι συνδεδεμένος μέσω της πλατφόρμας μας. Αποσυνδέστε τον πρώτα και μετά συμπληρώστε τα δικά σας διαπιστευτήρια.',
        'unavailable' => 'Η σύνδεση δεν γίνεται τώρα. Το λάθος είναι δικό μας και δεν άλλαξε τίποτα, επικοινωνήστε με την υποστήριξη.',
    ],
    'flashes' => [
        'saved' => 'Τα διαπιστευτήρια πληρωμών αποθηκεύτηκαν. Η δοκιμή σύνδεσης πέτυχε.',
        'saved_unchecked' => 'Τα διαπιστευτήρια πληρωμών αποθηκεύτηκαν, αλλά η δοκιμή σύνδεσης απέτυχε.',
        'test_passed' => 'Η δοκιμή σύνδεσης πέτυχε.',
        'test_failed' => 'Η δοκιμή σύνδεσης απέτυχε. Δείτε τον λόγο στη σελίδα.',
        'rotated' => 'Η διεύθυνση URL του webhook άλλαξε. Επικολλήστε τη νέα στον πίνακα ελέγχου του παρόχου σας.',
        'disabled' => 'Οι online πληρωμές απενεργοποιήθηκαν.',
        'enabled' => 'Οι online πληρωμές ενεργοποιήθηκαν ξανά.',
        'disconnected' => 'Ο πάροχος πληρωμών αποσυνδέθηκε.',
        'onboarding_failed' => 'Η σύνδεση με τον πάροχο δεν ξεκίνησε. Δεν έγινε καμία χρέωση, δοκιμάστε ξανά σε λίγο.',
    ],
    'fields' => [
        'stripe' => [
            'secret_key' => [
                'label' => 'Μυστικό κλειδί (Secret key)',
                'help' => 'Το μυστικό κλειδί API του λογαριασμού σας στη Stripe, από τη σελίδα Developers. Ένα περιορισμένο κλειδί (restricted key) αρκεί, εφόσον έχει δικαίωμα εγγραφής (Write) σε Checkout Sessions και PaymentIntents.',
            ],
            'webhook_secret' => [
                'label' => 'Μυστικό υπογραφής webhook (Signing secret)',
                'help' => 'Το μυστικό υπογραφής που δείχνει η Stripe για το endpoint του webhook που προσθέτετε με την παρακάτω διεύθυνση, με αποστολή των συμβάντων checkout.session.completed και checkout.session.async_payment_succeeded.',
            ],
        ],
    ],
];
