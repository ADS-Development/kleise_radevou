<?php

/*
 * The Customers screens and the manual booking wizard in English: the Customers list, a customer's
 * page with its tiles, its Export and its Danger zone, shared as the strings prop's customers
 * section, which CustomerController names, and the wizard's group, which the shared props hand
 * beside the wizard's catalog to every page of a user who may book by hand, in the language of the
 * request, the user's. The wizard sits here and not in bookings.php so that its Greek is written
 * with this file's. Its Greek twin is lang/el/admin/customers.php.
 *
 * page is the list's title and heading, the search's label and its hint by whether it reads the
 * email, the empty list's two lines, the search that matches nothing, a list that did not load
 * and a customer that could not be opened.
 *
 * table is the list's card: the count of the rows shown (:count) out of every match (:total), the
 * column heads, the other names an address booked under (:names, the names as the customers typed
 * them), a last visit where none is yet and the chip of an address blocked from booking online.
 *
 * csv is the list's Download CSV: the button, its busy word and its failure, and the file's own
 * words beside the table's: its title where a search narrows it (:search, as typed), the other
 * names' column head and the Blocked column's two answers.
 *
 * customer is a customer's page: the breadcrumb's name, the bookings that did not load, a page of
 * no bookings, Book now and a list that could not be reached again. tiles is its card At a glance:
 * the five figures, the Spent line (:amount, the sums in each currency) or its line where nothing
 * is spent, and the sentence saying what Book now fills in. profile is its Profile card: the
 * title, the three fields with the tags' help and the language's three choices, Save and its busy
 * word, and the failure. notes is its Notes card: the title, the New note field and its help, Add
 * note and its busy word, a note's byline (:author the name it was written under, :when its day
 * and time), Remove with its confirm, and the two failures. block is its Online booking card: the
 * title, the open state's sentence, the blocked state's (:when the block's day and time) and its
 * line where no reason was given, the Reason field and its help, Block online booking with its
 * confirm, Unblock, and the failure.
 *
 * contact is a customer's name, phone and email as the business writes them: the card on the page,
 * the New customer dialog, and the notice naming who else has the phone or the email (:names).
 *
 * export is the Export button, its busy word and its failure; erasure is the Danger zone: its
 * title, what an erasure takes and keeps, the button, the confirm's title, button, busy word and
 * pending line, its body as a choice by how many bookings lose the person (:count), the failure,
 * and the dialog that refuses while a booking is live, its title and Close.
 *
 * wizard is the manual booking wizard: the title, the footer's buttons, the three steps and a
 * step's place in the strip (:n the step's figure, :step its name), the strip's first answer where
 * the chain holds more than one service (:service the first, :count the rest), a day and a time
 * together (:date, :time), the services step, the clock the times are in (:zone), the times' three
 * periods, which stay identifiers in code, the summary with a time span (:time to :end) and a
 * service with its member (:service, :staff), the search for a customer with its answers, the
 * customer's fields, whose booking it is (:name), the choice where the phone or the email is
 * already somebody's, and the create's refusal
 * where the server worded none, or with the segment it named (:sentence the server's, :n the
 * segment's figure, :service its service).
 *
 * validation, refusals and flashes are the server's: the Profile card's three refusals (the tags'
 * read as a choice by the most tags, :count, with :n the most characters of one; the birthday's
 * :year the earliest birthday's year, CustomerProfileRequest::EARLIEST; the language's naming no
 * option), the note's and the reason's (each a choice by its bound, :count), the erasure refused
 * while bookings are live (:count), and the erasure's, the manual booking's, the profile's, the
 * notes' and the block's flashes.
 *
 * Three keys are read as choices, by trans_choice on the server and by the admin's mirror of it,
 * choose(), on the client, and their Greek keeps the choice syntax: erasure.count and
 * refusals.live by the bookings counted, and wizard.first_more by the services after the first;
 * three more on the server alone, validation.tags, validation.note and validation.reason, by
 * their bounds. Every other key is read as plain text.
 */

return [
    'page' => [
        'new' => 'New customer',
        'import' => 'Import from a file',
        'title' => 'Customers',
        'search' => 'Search',
        'hint_contact' => 'Name, phone or email',
        'hint_name' => 'Name',
        'none' => 'No customers yet',
        'none_sentence' => 'Add the first one, a name is enough. Anyone who books appears here on their own.',
        'no_match' => 'No customers match this search.',
        'list_error' => 'The customers could not be loaded. Check your connection and change the search to try again.',
        'open_error' => 'The customer could not be opened. Check your connection and press their name again.',
    ],
    'table' => [
        'count' => ':count of :total',
        'name' => 'Name',
        'email' => 'Email',
        'phone' => 'Phone',
        'first_visit' => 'First visit',
        'last_visit' => 'Last visit',
        'bookings' => 'Bookings',
        'also_booked_as' => 'Also booked as :names',
        'no_visit' => 'No visit yet',
        'blocked' => 'Blocked',
        'no_email' => 'No email',
        'no_booking' => 'None yet',
    ],
    'csv' => [
        'download' => 'Download CSV',
        'downloading' => 'Downloading',
        'download_error' => 'The customers could not be downloaded. Check your connection and try again.',
        'searched' => 'Customers matching :search',
        'also_booked_as' => 'Also booked as',
        'yes' => 'Yes',
        'no' => 'No',
    ],
    'customer' => [
        'breadcrumb' => 'Breadcrumb',
        'bookings_error' => 'The bookings could not be loaded. Check your connection and change the page to try again.',
        'bookings_empty' => 'No bookings on this page.',
        'no_bookings' => 'No bookings yet. Press Book now for the first one.',
        'book_now' => 'Book now',
        'leave_error' => 'The customers could not be loaded. Check your connection and press Customers again.',
    ],
    'tiles' => [
        'title' => 'At a glance',
        'upcoming' => 'Upcoming',
        'completed' => 'Completed',
        'no_shows' => 'No-shows',
        'cancelled' => 'Cancelled',
        'last_visit' => 'Last visit',
        'spent' => 'Spent :amount.',
        'spent_none' => 'Nothing spent yet.',
        'book_now_help' => 'Book now opens the wizard with this customer\'s name, email and phone filled in.',
    ],
    'profile' => [
        'title' => 'Profile',
        'tags' => 'Tags',
        'tags_help' => 'A few words, with a comma between: VIP, regular, colour.',
        'birthday' => 'Birthday',
        'language' => 'Preferred language',
        'not_recorded' => 'Not recorded',
        'greek' => 'Greek',
        'english' => 'English',
        'save' => 'Save',
        'saving' => 'Saving',
        'error' => 'The profile could not be saved. Check your connection and press Save again.',
    ],
    'contact' => [
        'title' => 'Contact details',
        'new_title' => 'New customer',
        'name' => 'Name',
        'phone' => 'Phone (optional)',
        'email' => 'Email (optional)',
        'email_help' => 'Without an email they get no confirmations or reminders.',
        'save' => 'Save',
        'saving' => 'Saving',
        'add' => 'Add customer',
        'adding' => 'Adding',
        'cancel' => 'Cancel',
        'alike_title' => 'You may already have them',
        'alike' => 'The same phone or email belongs to: :names.',
        'alike_new' => 'If it is the same person, open their page. If not, carry on and both are kept.',
        'alike_kept' => 'If they are the same person, press Join with another card. If not, both are kept.',
        'phone_short' => 'This phone has few digits. Check it.',
        'error' => 'The details were not saved. Check your connection and try again.',
    ],
    'merge' => [
        'open' => 'Join with another card',
        'title' => 'Join two customers',
        'search' => 'Which is the other customer?',
        'help' => 'A name or a phone. The last 4 digits are enough.',
        'none' => 'No other customer found. Try their phone.',
        'search_error' => 'The search did not run. Check your connection and try again.',
        'picked' => 'The other customer: :name',
        'change' => 'Change',
        'details' => 'Which details stay?',
        'no_contact' => 'No phone and no email',
        'what' => 'The bookings, the notes and the tags go to one customer. What one lacks is filled from the other, and what does not stay is written in a note.',
        'blocked' => 'One of the two is blocked from online booking. The block stays after you join them.',
        'undone' => 'This cannot be undone. Join them only if they are the same person.',
        'confirm' => 'Join',
        'merging' => 'Joining',
        'cancel' => 'Cancel',
        'error' => 'We do not know whether they were joined. Refresh the page and look before you try again.',
        'note' => 'Joined with the customer ":name".',
        'note_with' => 'Joined with the customer ":name". Other details: :details.',
    ],
    'import' => [
        'title' => 'Import customers',
        'steps' => [
            'label' => 'Import steps',
            'file' => 'File',
            'columns' => 'Columns',
            'check' => 'Check',
            'done' => 'Done',
        ],
        'file' => [
            'drop' => 'Drop your file here',
            'limit' => 'Excel or CSV, up to :most customers.',
            'choose' => 'Choose a file',
            'reading' => 'Reading the file',
            'blank_title' => 'No file yet?',
            'blank_help' => 'Download a ready one and fill it in.',
            'blank' => 'Blank file',
            'blank_name' => 'customers-blank.csv',
            'from_title' => 'Coming from another program?',
            'from_help' => 'Export your customers to Excel and upload the file as it is.',
            'error' => 'The file was not uploaded. Check your connection and try again.',
        ],
        'recent' => [
            'title' => 'Recent imports',
            'line' => 'New customers: :added. Filled in: :matched.',
            'when' => ':when by :author',
        ],
        'columns' => [
            'known' => 'We recognised them for you. Have a look.',
            'unknown' => 'We could not tell which column holds the name. Choose it below.',
            'heading' => ':file, rows with customers: :rows',
            'titles' => 'The first row holds titles, not a customer',
            'column' => 'Column in your file',
            'example' => 'Example',
            'as' => 'Comes in as',
            'numbered' => 'Column :n',
            'choose' => 'Comes in as: :column',
            'name' => 'Name',
            'surname' => 'Surname',
            'phone' => 'Phone',
            'email' => 'Email',
            'note' => 'Note',
            'skip' => 'Leave out',
            'name_needed' => 'Choose which column holds the name.',
            'consent' => 'I have told my customers that I keep their details',
            'consent_help' => 'Data protection law asks for this.',
            'consent_needed' => 'Tick that you have told your customers.',
            'back' => 'Back',
            'check' => 'Check',
            'checking' => 'Checking',
        ],
        'check' => [
            'counts' => 'Result of the check',
            'ready' => 'ready',
            'duplicates' => 'possible duplicates',
            'errors' => 'with a mistake',
            'duplicates_title' => 'Possible duplicates',
            'duplicates_help' => 'You choose for each one.',
            'has_phone' => 'You already have ":name" with the same phone.',
            'has_email' => 'You already have ":name" with the same email.',
            'line_phone' => 'Same phone as ":name", row :line.',
            'line_email' => 'Same email as ":name", row :line.',
            'decision' => 'Decision: :name',
            'same' => 'Same customer',
            'two' => 'Two customers',
            'leave' => 'Leave out',
            'errors_title' => 'With a mistake',
            'errors_help' => 'Correct them here, or leave them out.',
            'line' => 'Row :line',
            'line_name' => 'Row :line, :name',
            'name_missing' => 'The name is missing.',
            'name_long' => 'The name is too long. It can have up to :most characters.',
            'phone' => 'The phone ":value" is not right. Write all of it, like 6900000000, or clear it.',
            'email' => 'The email ":value" is not right. Correct it or clear it.',
            'note_long' => 'The note is too long. It can have up to :most characters.',
            'fix' => 'Correction: :line',
            'more' => 'Show :count more',
            'download' => 'Download the ones with a mistake',
            'download_name' => 'customers-with-mistakes.csv',
            'reason' => 'What is wrong',
            'bring' => 'Import customers (:count)',
            'bringing' => 'Importing',
            'none' => 'There is no customer left to import.',
            'sum' => 'The ready ones come in, and the duplicates as you chose.',
            'out' => 'The ones with a mistake stay out.',
            'error' => 'The check did not run. Check your connection and try again.',
            'bring_error' => 'We cannot tell if the customers came in. Open your customers and look before you try again.',
        ],
        'done' => [
            'title' => 'Your customers are in',
            'added' => 'New customers: :count',
            'matched' => 'Cards you had, filled in: :count',
            'next' => 'You can book them from now on. We sent no message to anyone.',
            'list' => 'To the customers',
            'undo' => 'Undo import',
            'undo_label' => 'Undo import: :file',
            'undoing' => 'Undoing',
            'undo_until' => 'You can undo it until :when. Anyone who has booked already stays.',
            'undo_title' => 'Undo the import?',
            'undo_body' => 'The new customers the file brought in are removed. Anyone with a booking, a profile or a new note stays, and so does anyone you edited by hand. What was filled in on cards you had stays.',
            'undo_error' => 'The import was not undone. Check your connection and try again.',
        ],
        'refusals' => [
            'missing' => 'Choose an Excel or CSV file.',
            'size' => 'The file is too large. It can be up to 5 MB. Split it in two and upload them one by one.',
            'type' => 'This is not an Excel or CSV file. Save your customers as .xlsx or .csv and try again.',
            'old_excel' => 'The file is an old Excel (.xls) or has a password. Open it, save it as .xlsx without a password and try again.',
            'broken' => 'The file does not open. Open it in Excel, save it again as .xlsx and try once more.',
            'empty' => 'The file is empty. Put one customer on each row and try again.',
            'too_many' => 'The file has more than 5,000 customers. Split it in two and upload them one by one.',
            'stale' => 'Something changed since the check. No customer came in. Press "Back" and run the check again.',
            'consent' => 'Tick first that you have told your customers.',
            'undo_gone' => 'This import can no longer be undone. It was undone already, or 7 days have passed.',
        ],
    ],
    'notes' => [
        'title' => 'Notes',
        'new' => 'New note',
        'help' => 'Seen by the staff only.',
        'add' => 'Add note',
        'adding' => 'Adding',
        'byline' => ':author, :when',
        'remove' => 'Remove',
        'remove_label' => 'Remove the note by :author, :when',
        'confirm_title' => 'Remove this note?',
        'confirm_body' => 'The note is removed for the whole staff. This cannot be undone.',
        'confirm' => 'Remove note',
        'removing' => 'Removing',
        'pending' => 'The note is being removed.',
        'add_error' => 'We do not know whether the note was added. Refresh the page and look before you try again.',
        'remove_error' => 'The note could not be removed. Check your connection and try again.',
    ],
    'block' => [
        'title' => 'Online booking',
        'open' => 'This address can book online.',
        'since' => 'Online booking blocked since :when.',
        'reason' => 'Reason',
        'reason_help' => 'For the staff; the customer sees only that booking online is not available.',
        'no_reason' => 'No reason recorded.',
        'block' => 'Block online booking',
        'confirm_title' => 'Block online booking?',
        'confirm_body' => 'This address can no longer book on the booking page; it is told only that booking online is not available. Book now still books it.',
        'upcoming' => '{1} There is 1 upcoming appointment. Blocking does not cancel it; you can cancel it from the booking.|[2,*] There are :count upcoming appointments. Blocking does not cancel them; you can cancel each from its booking.',
        'confirm' => 'Block',
        'blocking' => 'Blocking',
        'pending' => 'Online booking is being blocked.',
        'unblock' => 'Unblock',
        'unblocking' => 'Unblocking',
        'error' => 'Online booking could not be changed. Check your connection and try again.',
    ],
    'export' => [
        'label' => 'Export',
        'busy' => 'Exporting',
        'error' => 'The customer\'s data could not be exported. Check your connection and try again.',
    ],
    'erasure' => [
        'title' => 'Danger zone',
        'what' => 'Erasing takes the customer\'s name, email address, phone and anything typed into the booking form off every booking they made, and keeps the bookings as records with their services and times.',
        'erase' => 'Erase this customer',
        'confirm_title' => 'Erase this customer?',
        'confirm' => 'Erase customer',
        'busy' => 'Erasing',
        'pending' => 'The customer is being erased.',
        'count' => '{0} This customer has no bookings. Their details, profile and notes are deleted. This cannot be undone.|{1} 1 booking will lose this customer\'s name, email address, phone and anything typed into the booking form. It stays as a record with its services and times. This cannot be undone.|[2,*] :count bookings will lose this customer\'s name, email address, phone and anything typed into the booking form. They stay as records with their services and times. This cannot be undone.',
        'error' => 'The customer could not be erased. Check your connection and try again.',
        'refused_title' => 'This customer cannot be erased yet',
        'close' => 'Close',
    ],
    'wizard' => [
        'title' => 'New booking',
        'back' => 'Back',
        'cancel' => 'Cancel',
        'continue' => 'Continue',
        'create' => 'Create',
        'creating' => 'Creating...',
        'steps' => [
            'services' => 'Services',
            'when' => 'Date and time',
            'customer' => 'Customer',
        ],
        'step' => ':n. :step',
        'first_more' => '{1} :service + 1 more|[2,*] :service + :count more',
        'when' => ':date :time',
        'segment' => 'Segment :n',
        'service' => 'Service',
        'choose_service' => 'Choose a service',
        'staff' => 'Staff',
        'any_staff' => 'Any staff',
        'remove' => 'Remove',
        'add_segment' => 'Add segment',
        'same_staff' => 'Prefer the same staff member for the whole chain',
        'zone' => 'Times in :zone',
        'loading' => 'Loading times...',
        'no_times' => 'No open times on this day. Pick another day.',
        'unreadable' => 'The open times could not be read. Reload the page and try again.',
        'periods' => [
            'morning' => 'Morning',
            'afternoon' => 'Afternoon',
            'evening' => 'Evening',
        ],
        'summary' => [
            'title' => 'Booking summary',
            'span' => ':time - :end',
            'duration' => 'Duration',
            'total' => 'Total',
        ],
        'length' => [
            'minutes' => ':count min',
            'hours' => ':count h',
            'hours_minutes' => ':count h :minutes min',
        ],
        'week' => [
            'previous' => 'Previous week',
            'next' => 'Next week',
        ],
        'date_field' => 'Date',
        'available' => 'Available times',
        'time_hint' => 'Choose a time to continue.',
        'source_note' => 'The source is recorded as ":source".',
        'joined' => ':first, :second',
        'fields' => [
            'name' => 'Name',
            'phone' => 'Phone (optional)',
            'email' => 'Email (optional)',
        ],
        'find' => [
            'use' => 'New customer: :typed',
            'label' => 'Search your customers',
            'help' => 'Name or phone. The last 4 digits are enough.',
            'none' => 'No customer found. Write their details below.',
            'error' => 'The search did not work. Check your connection, or write the details below.',
            'last_visit' => 'last visit :date',
        ],
        'details' => 'Customer details',
        'picked' => 'The booking goes to the customer: :name',
        'unpick' => 'Another customer',
        'no_email' => 'Without an email they get no confirmation or reminder. Tell them the time on the phone.',
        'same' => [
            'phone_title' => 'This phone is already here',
            'email_title' => 'This email is already here',
            'help' => 'Who is the customer?',
            'other' => 'Another customer',
            'other_help' => 'A parent and a child, for example. Both are kept.',
            'is' => 'It is this one: :name',
            'is_help' => 'The booking goes to the customer you have.',
        ],
        'phone_short' => 'This phone has few digits. Check it.',
        'done' => [
            'title' => 'The booking is made',
            'say_title' => 'Say on the phone',
            'say' => 'We will see you on :day at :time, for :services. It takes about :length.',
            'say_staff' => 'We will see you on :day at :time, for :services with :staff. It takes about :length.',
            'message' => ':shop. :say',
            'written' => 'If they want it in writing, copy the message and send it yourself by Viber or SMS.',
            'no_email' => 'No email',
            'copy' => 'Copy message',
            'copied' => 'Copied.',
            'copy_failed' => 'The message was not copied. Select it and copy it by hand.',
            'another' => 'Another booking',
            'close' => 'Close',
        ],
        'create_failed' => 'We do not know if the booking was made. Check your connection and look in the calendar before you press Create again.',
        'refused_segment' => ':sentence (segment :n)',
        'refused_segment_service' => ':sentence (segment :n, :service)',
    ],
    'validation' => [
        'tags' => '{1} Write at most :count tag of at most :n characters, with a comma between.|[2,*] Write at most :count tags of at most :n characters each, with a comma between.',
        'birthday' => 'Choose a birthday between :year and today, or leave it empty.',
        'language' => 'Choose a language from the list.',
        'note' => '{1} Write a note of at most :count character.|[2,*] Write a note of at most :count characters.',
        'reason' => '{1} Write a reason of at most :count character, or leave it empty.|[2,*] Write a reason of at most :count characters, or leave it empty.',
        'merge' => 'Choose the other customer and which details stay.',
    ],
    'refusals' => [
        'unknown' => 'This customer is no longer here. Choose another or write their details.',
        'live' => '{1} This customer has 1 booking that is not over yet. Cancel it first, then erase the customer.|[2,*] This customer has :count bookings that are not over yet. Cancel them first, then erase the customer.',
        'merge_gone' => 'The other customer is no longer here. Nothing changed. Refresh the page and try again.',
    ],
    'flashes' => [
        'added' => 'The customer was added.',
        'contact_saved' => 'The details were saved.',
        'erased' => 'The customer has been erased.',
        'import_undone' => 'The import was undone.',
        'import_undone_kept' => 'The import was undone. Anyone with a booking, a new note or a change stayed.',
        'booked' => 'Booking created.',
        'profile_saved' => 'Profile saved.',
        'note_added' => 'Note added.',
        'note_removed' => 'Note removed.',
        'blocked' => 'Online booking blocked.',
        'unblocked' => 'Online booking unblocked.',
        'merged' => 'The two customers are now one.',
    ],
];
