<?php

/*
 * The Staff screen in English: the list, the floor's closures, the member's form and read-only
 * page, the closures card and the server's sentences about them, shared as the strings prop's staff
 * section, which StaffController names on the list, the create route and a member's page, in the
 * language of the request, the user's. Staff names, titles, bios and closure reasons are the
 * tenant's own text and never pass through here. Its Greek twin is lang/el/admin/staff.php.
 *
 * page is the screen: the list's title and heading, the floor's heading (the screen with the
 * closures card alone), the Shifts button, New staff member, the inactive toggle with the count of
 * inactive members (:count), the empty list's two lines, a persisted row's title, the loading
 * label, the list that did not load, an id the list does not hold with its link back to the list,
 * the floor's closures card's title (closed_days), the list's (closures) and a member's exceptions
 * card's title, the lead line under the title, the Search field's label and placeholder and the
 * line where it matches nobody, the four writes that did not reach the server, the three sentences
 * that hold the other controls while a write is in flight (wait_*), and the staff photo's four
 * words (photo_*).
 *
 * table is the list card: its title, the count of the rows shown (:count), the six column heads
 * (job_title is the Title column), and Hours this week's line, one whole line per case the column
 * shows, :hours the figure, which the screen sets as its link to Shifts: every week where the week
 * is the pattern's own (hours_weekly), this week otherwise (hours_this_week), and each with the
 * week's closures (hours_weekly_closed, hours_this_week_closed), :closures the closures as a list
 * in the language, each closed_window (:day the weekday's short name, :time to :end) or the weekday
 * alone. business is the line under the name of the business's own row.
 *
 * figure is a count of hours with minutes, :hours and :minutes each a figure with its unit as ICU
 * spells it in the language (lib/names.ts unitFigure); a whole figure of hours is ICU's alone, as
 * the Shifts screen spells its own (admin/shifts.php page.hours_minutes).
 *
 * pattern is Weekly availability's read-only line: no pattern, a pattern every week, one every
 * :weeks weeks from :date (the pattern's start in the tenant's date format), :hours the usual
 * week's figure, and the link to Shifts beside the line, where the pattern is edited.
 *
 * statuses are the Status select's options, by the value sent, and aside, the list's word for the
 * business's own row while the team has an active member. form.first is the new member's form's line
 * while it has none.
 *
 * form is the member's page: the breadcrumb's label and its link back, the three sections' titles,
 * every field's label and help, a linked user as the combobox lists them (:user the name, :address
 * the email), the bio's count (:count of :max characters), the photo's help (:n the largest file's
 * megabytes in words, by StaffPhotoRequest::MAX_KILOBYTES), an empty catalog, an inactive service
 * (:service), Save, its busy word and why it is disabled.
 *
 * danger is the Danger zone: its title, the delete with its busy word and the remedy with its, and
 * the confirm a delete asks first, its question, its warning and its line while it is in flight; the
 * implicit member's zone reads refusals.implicit.
 *
 * view is the read-only page without the staff feature: the facts' labels and the words for a fact
 * with no value, plus the empty exceptions.
 *
 * closures is the closures card: the empty list, a partial closure's date and window (:date, :time
 * to :end, each in the tenant's formats), Delete with its busy word, the two sentences that hold
 * the other controls while a write is in flight, and the add form's fields and Add with its busy
 * word. Date, Reason (optional), Closed all day, Start and End repeat the Calendar's closure
 * dialog (admin/calendar.php closure.*) for this screen; the reason's help is the shell's shared
 * closure.reason_help, read by both. Who with Whole business, Until
 * (optional) with its help, a folded run's dates (:date to :until) and the line under the dates,
 * :who the member's name or Whole business and :reason the tenant's own note. reason_column heads
 * the list's column of reasons, beside the dates.
 *
 * colours is the Calendar colours card: its title, Colour bookings by with its three choices (the
 * Calendar's filters.colour_by_choices repeated for this screen) and its help, the line over the
 * members' choices, Automatic and the palette's colours by the word stored, and the sentences while
 * a write is in flight and where one did not reach the server.
 *
 * validation is StaffRequest's, BlackoutRequest's, StaffColourRequest's and StaffServicesRequest's
 * (:n the title's or the bio's longest, from the columns; the colour's :count the palette's
 * colours, StaffColour's cases spelled in words by ICU, and its :automatic colours.automatic);
 * refusals are the links route's unknown service, which StaffRequest adds to the errors bag too,
 * the delete's two 409s, and the closure add's 409 over bookings inside it, bookings_inside when
 * the add carried no choice and bookings_changed when the bookings found differ from those seen;
 * flashes are the ten writes' answers: five of the member, two of a closure, two of the photo and
 * the member's colour, and the closure add's bulk cancel, closure_cancelled with how many went and
 * closure_skipped naming those left as they were (:bookings, each its customer and its start in
 * the tenant's clock).
 *
 * Three keys are read as choices, by the admin's mirror of the translator's choice, choose(), on
 * the client, and their Greek keeps the choice syntax: table.count by the rows shown,
 * form.bio_count by the characters written, and form.photo_help by the megabytes. Three more are
 * read as choices on the server, by the count of bookings: refusals.bookings_inside,
 * refusals.holds_bookings, flashes.deactivated_cancelled,
 * flashes.closure_cancelled and flashes.closure_skipped. Every other key is read as plain text.
 */

return [
    'page' => [
        'title' => 'Staff',
        'floor_title' => 'Closures',
        'shifts' => 'Shifts',
        'new' => 'New staff member',
        'show_inactive' => 'Show inactive staff (:count)',
        'none' => 'No active staff',
        'none_sentence' => 'Every staff member is deactivated. Tick Show inactive staff above to see them.',
        'detail_title' => 'Staff member',
        'loading' => 'Loading the staff',
        'list_error' => 'The staff could not be loaded. Check your connection and try again.',
        'not_found' => 'The staff member was not found. They may have been deleted.',
        'back' => 'Back to the list',
        'closed_days' => 'Closed days',
        'closures' => 'Closures',
        'lead' => 'A member\'s hours are set on the Shifts screen, week by week; their page here holds who they are and what they do.',
        'search' => 'Search',
        'search_placeholder' => 'Name, email or title',
        'no_match' => 'No staff member matches the search.',
        'exceptions' => 'Exceptions for this staff member',
        'save_error' => 'We do not know whether the staff member was saved. Look at the staff list before you try again.',
        'delete_error' => 'The staff member could not be deleted. Check your connection and try again.',
        'closure_error' => 'We do not know whether the closure was changed. Refresh the page and look before you try again.',
        'photo_error' => 'The photo could not be changed. Check your connection and try again.',
        'wait_save' => 'Please wait until the staff member has been saved.',
        'wait_photo_upload' => 'Please wait until the photo has been uploaded.',
        'wait_photo_remove' => 'Please wait until the photo has been removed.',
        'photo_none' => 'No photo yet. The booking page shows their initials instead.',
        'photo_upload' => 'Upload photo',
        'photo_replace' => 'Replace photo',
        'photo_remove' => 'Remove photo',
    ],
    'table' => [
        'title' => 'Staff',
        'count' => '{1} :count shown|[2,*] :count shown',
        'id' => 'ID',
        'name' => 'Name',
        'email' => 'Email',
        'status' => 'Status',
        'job_title' => 'Title',
        'hours' => 'Hours this week',
        'hours_weekly' => ':hours, every week',
        'hours_this_week' => ':hours, this week',
        'hours_weekly_closed' => ':hours, every week, closed :closures',
        'hours_this_week_closed' => ':hours, this week, closed :closures',
        'business' => 'The business itself. It takes bookings only while no member is active.',
        'closed_window' => ':day :time-:end',
    ],
    'figure' => ':hours :minutes',
    'pattern' => [
        'none' => 'No repeating pattern.',
        'weekly' => ':hours a week, every week.',
        'cadence' => ':hours a week, every :weeks weeks from :date.',
        'link' => 'Set on Shifts',
    ],
    'statuses' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'aside' => 'Takes no bookings',
    ],
    'form' => [
        'breadcrumb' => 'Breadcrumb',
        'list' => 'Staff',
        'basics' => 'Basics',
        'services' => 'Services performed',
        'weekly' => 'Weekly availability',
        'name' => 'Name',
        'email' => 'Email',
        'email_help' => 'Where this person\'s own notifications go. Not a login.',
        'user' => 'Linked user',
        'user_help' => 'A user of this business who signs in as this person. Most staff need none.',
        'user_option' => ':user (:address)',
        'status' => 'Status',
        'online' => 'Offered online',
        'online_help' => 'Customers can choose this person online. Untick to keep them for bookings you add yourself.',
        'implicit_aside' => 'While the team has an active member, this row, which stands for the business, takes no bookings. If you serve customers too, add yourself as a staff member.',
        'first' => 'The first member starts with the business\'s hours and takes over its coming bookings.',
        'me_ask' => 'Do you serve customers too? Add yourself, with the account you already have. Your rights stay as they are.',
        'me_add' => 'Add myself',
        'implicit_online_help' => 'Untick to keep this member, who stands for the business, for bookings you add yourself. Customers then cannot book them online, and a service only they perform shows no times on the booking page.',
        'title' => 'Title',
        'title_help' => 'A short line shown under their name on the booking page, such as Senior stylist.',
        'bio' => 'Bio',
        'bio_help' => 'A few sentences about this person, which customers open with View profile on the booking page.',
        'bio_count' => '{1} :count of :max characters|[2,*] :count of :max characters',
        'photo' => 'Photo',
        'photo_help' => '{1} A PNG, JPEG or WebP up to :n megabyte, shown beside their name on the booking page and the business page.|[2,*] A PNG, JPEG or WebP up to :n megabytes, shown beside their name on the booking page and the business page.',
        'no_services' => 'No services yet.',
        'inactive_service' => ':service (inactive)',
        'save' => 'Save',
        'saving' => 'Saving',
        'needs_name' => 'A staff member needs a name before they can be saved.',
    ],
    'danger' => [
        'title' => 'Danger zone',
        'delete' => 'Delete this staff member',
        'deleting' => 'Deleting',
        'deactivate' => 'Deactivate them instead',
        'deactivating' => 'Deactivating',
        'ask' => 'Delete :name?',
        'warning' => 'Their hours and closures are deleted with them. This cannot be undone.',
        'pending' => 'The deletion is on its way. This closes once it is done.',
    ],
    'view' => [
        'email' => 'Email',
        'user' => 'Linked user',
        'online' => 'Offered online',
        'title' => 'Title',
        'bio' => 'Bio',
        'photo' => 'Photo',
        'yes' => 'Yes',
        'no' => 'No',
        'none' => 'None',
        'no_closures' => 'No closures on record.',
    ],
    'closures' => [
        'none' => 'No closures on record.',
        'window' => ':date :time-:end',
        'delete' => 'Delete',
        'delete_label' => 'Delete the closure of :when',
        'deleting' => 'Deleting',
        'wait_removing' => 'The other closures and Add wait until this one has been removed.',
        'wait_adding' => 'Delete waits until the closure has been added.',
        'date' => 'Date',
        'reason' => 'Reason (optional)',
        'reason_column' => 'Reason',
        'all_day' => 'Closed all day',
        'start' => 'Start',
        'end' => 'End',
        'add' => 'Add',
        'adding' => 'Adding',
        'who' => 'Who',
        'business' => 'Whole business',
        'until' => 'Until (optional)',
        'until_help' => 'The last day of a closure running more than one day. Leave it blank for one day.',
        'run' => ':date to :until',
        'who_reason' => ':who, :reason',
    ],
    'colours' => [
        'title' => 'Calendar colours',
        'by' => 'Colour bookings by',
        'by_choices' => [
            'staff' => 'Staff member',
            'category' => 'Service category',
            'status' => 'Status',
        ],
        'by_help' => 'The Day view puts each member in their own column, so a colour can say something else there: the service\'s category, or the booking\'s status. Week and Month keep the same choice.',
        'members_help' => 'By staff member: each picks a colour for their bookings. The automatic choice spreads the palette over the team.',
        'automatic' => 'Automatic',
        'names' => [
            'orange' => 'Orange',
            'sky_blue' => 'Sky blue',
            'green' => 'Green',
            'yellow' => 'Yellow',
            'blue' => 'Blue',
            'vermilion' => 'Vermilion',
            'purple' => 'Purple',
        ],
        'saving' => 'Saving the colours.',
        'error' => 'The colours could not be saved. Check your connection and try again.',
    ],
    'validation' => [
        'name' => 'Enter the staff member\'s name.',
        'email' => 'Write the email like name@example.com, or leave it empty.',
        'user_id' => 'Choose a user from the list, or leave it empty.',
        'user_exists' => 'That user is not at this business. Choose another from the list.',
        'status' => 'Choose whether the staff member is active or inactive.',
        'online' => 'Choose whether the staff member is offered online.',
        'title_text' => 'Write a short title, such as Senior stylist, or leave it empty.',
        'title_length' => 'The title is at most :n characters.',
        'bio_text' => 'Write a few words about the person, or leave it empty.',
        'bio_length' => 'The bio is at most :n characters.',
        'service_ids' => 'Choose services from the list.',
        'service_id' => 'Choose services from the list.',
        'rules_elsewhere' => 'A staff member\'s hours are set on Shifts, not on their page.',
        'closure_date' => 'Choose a date for the closure.',
        'closure_window' => 'Enter a start and an end time, such as 14:00 and 16:00.',
        'closure_order' => 'The start time must be before the end time.',
        'closure_reason' => 'Write the reason in words.',
        'closure_until_date' => 'Choose a date in Until, or leave it empty for one day.',
        'closure_until_order' => 'Until cannot be before the first day.',
        'closure_until_span' => 'A closure runs :n days at most. For longer, add a second one.',
        'closure_choice' => 'Choose what happens to the booking: keep, move or cancel it.',
        'closure_seen' => 'The bookings were not sent correctly. Refresh the page and try again.',
        'colour' => 'The colour is :automatic or one of the palette\'s :count.',
    ],
    'refusals' => [
        'unknown_service' => 'One of the services no longer exists. Refresh the page and choose again.',
        'referenced' => 'This staff member has bookings and cannot be deleted. Deactivate them to take no new ones.',
        'implicit' => 'This staff member is the business itself. It cannot be deleted.',
        'bookings_inside' => '{1} :count booking falls inside this closure.|[2,*] :count bookings fall inside this closure.',
        'holds_bookings' => '{1} :count coming booking is with this member. Choose what happens to it.|[2,*] :count coming bookings are with this member. Choose what happens to them.',
        'holds_changed' => 'This member\'s bookings changed meanwhile. Here they are as they stand now.',
        'bookings_changed' => 'The bookings changed meanwhile. Here they are as they stand now.',
    ],
    'flashes' => [
        'created' => 'Staff member added.',
        'saved' => 'Staff member saved.',
        'deactivated' => 'Staff member deactivated.',
        'deactivated_cancelled' => '{1} Staff member deactivated, and :count booking cancelled.|[2,*] Staff member deactivated, and :count bookings cancelled.',
        'reactivated' => 'Staff member reactivated.',
        'deleted' => 'Staff member deleted.',
        'closure_added' => 'Closure added.',
        'closure_removed' => 'Closure removed.',
        'closure_cancelled' => '{1} Closure added, and :count booking inside it cancelled.|[2,*] Closure added, and :count bookings inside it cancelled.',
        'closure_skipped' => '{1} :count booking changed meanwhile and was left as it is: :bookings.|[2,*] :count bookings changed meanwhile and were left as they are: :bookings.',
        'colour_saved' => 'Colour saved.',
        'photo_uploaded' => 'Photo uploaded.',
        'photo_removed' => 'Photo removed.',
    ],
];
