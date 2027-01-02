<?php

use App\Tenancy\TaxNumber;

/*
 * The tax number as it is typed: the country read from its shape, the Greek check digit, and what
 * is no number at all.
 */

it('reads {typed} as {country} {number}', function (string $typed, string $country, string $number) {
    $read = TaxNumber::tryFrom($typed);

    expect($read?->country)->toBe($country)->and($read?->number)->toBe($number);
})->with([
    'a Greek number' => ['094014201', 'GR', '094014201'],
    'one with its spaces' => [' 094 014 201 ', 'GR', '094014201'],
    'one under EL' => ['EL094014201', 'GR', '094014201'],
    'one under EL in Greek letters' => ["\u{3B5}\u{3BB} 094014201", 'GR', '094014201'],
    'one under GR' => ['gr094014201', 'GR', '094014201'],
    'a check digit of ten read as nought' => ['000000050', 'GR', '000000050'],
    'one under GR in Greek letters' => ["\u{393}\u{3A1}094014201", 'GR', '094014201'],
    'a Cypriot number' => ['10259033p', 'CY', '10259033P'],
    'one under CY in Greek letters' => ["\u{39A}\u{3A5}10259033\u{3A1}", 'CY', '10259033P'],
    'a German number' => ['DE123456789', 'DE', '123456789'],
    'a Dutch number' => ['NL 1234.56.789.B01', 'NL', '123456789B01'],
]);

it('reads {typed} as no number', function (string $typed) {
    expect(TaxNumber::tryFrom($typed))->toBeNull();
})->with([
    'nothing' => [''],
    'a wrong check digit' => ['094014202'],
    'nine noughts' => ['000000000'],
    'eight digits' => ['09401420'],
    'ten digits' => ['0940142011'],
    'a Greek prefix over a Cypriot shape' => ['EL10259033P'],
    'a Greek prefix over a wrong digit' => ['EL094014202'],
    'a Cypriot prefix over nine digits' => ['CY094014201'],
    'words' => ['not a number'],
    'a word' => ['BARBERSHOP'],
    'a paste' => [str_repeat('094014201 ', 4)],
]);

it('shows a Greek number bare and every other under its country', function () {
    expect(TaxNumber::shown('GR', '094014201'))->toBe('094014201')->and(TaxNumber::shown('CY', '10259033P'))->toBe('CY10259033P');
});
