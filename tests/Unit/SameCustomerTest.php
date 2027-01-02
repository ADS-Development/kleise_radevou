<?php

use App\Domain\Customer\SameCustomer;

/*
 * The two comparisons the block on online booking makes: an address as one mailbox receives it,
 * and a phone as its national digits.
 */

it('reads one mailbox from the ways its address is written', function (string $typed, string $mailbox) {
    expect(SameCustomer::mailbox($typed))->toBe($mailbox);
})->with([
    ['Casey@Example.com', 'casey@example.com'],
    ['casey+1@example.com', 'casey@example.com'],
    ['casey.customer@example.com', 'casey.customer@example.com'],
    ['Casey.Customer+hair@gmail.com', 'caseycustomer@gmail.com'],
    ['caseycustomer@googlemail.com', 'caseycustomer@gmail.com'],
    ['+casey@example.com', '+casey@example.com'],
    ['no address', 'no address'],
]);

it('reads one number from the ways a phone is written, and none from too few digits', function (?string $typed, ?string $digits) {
    expect(SameCustomer::phone($typed))->toBe($digits);
})->with([
    ['694 123 4567', '6941234567'],
    ['+30 694-123-4567', '6941234567'],
    ['00306941234567', '6941234567'],
    ['+357 99 123456', '99123456'],
    ['99123456', '99123456'],
    ['+44 20 7946 0958', '442079460958'],
    ['0044 20 7946 0958', '442079460958'],
    ['12', null],
    [null, null],
]);
