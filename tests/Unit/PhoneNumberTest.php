<?php

use App\Domain\Customer\PhoneNumber;

/*
 * A phone read as its digits: the last ten tell one number from another however it is spelled,
 * with the country's code or without, and a search asks from three digits up, never from words.
 */

it('reads one number however it is spelled', function (string $spelled) {
    expect(PhoneNumber::tail($spelled))->toBe('6900004821');
})->with(['6900004821', '690 000 4821', '+30 690-000-4821', '0030 (690) 000 4821']);

it('searches by three digits or more, and by no words', function () {
    expect(PhoneNumber::searched('4821'))->toBe('4821')
        ->and(PhoneNumber::searched('48'))->toBeNull()
        ->and(PhoneNumber::searched("\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7}"))->toBeNull()
        ->and(PhoneNumber::searched('casey2024@example.com'))->toBeNull();
});
