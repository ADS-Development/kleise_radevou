<?php

use App\Http\Requests\CustomerContact;
use Illuminate\Support\Facades\Validator;

/*
 * The spelling a customer's email and phone are held to, on the booking page and in the admin
 * alike.
 */

it('reads an email by its domain\'s ending', function (string $email, bool $passes) {
    expect(Validator::make(['email' => $email], ['email' => ['email', CustomerContact::email()]])->passes())->toBe($passes);
})->with([
    ['casey@example.com', true],
    ['casey@mail.example.gr', true],
    ['casey@example', false],
    ['casey@gmail', false],
    ['casey@example.c', false],
]);

it('reads a phone by its digits', function (string $phone, bool $passes) {
    expect(Validator::make(['phone' => $phone], ['phone' => [CustomerContact::phone()]])->passes())->toBe($passes);
})->with([
    ['6991112223', true],
    ['699 111 2223', true],
    ['210-1234567', true],
    ['+30 (210) 123.4567', true],
    ['0030 699 1112223', true],
    ['99123456', true],
    ['+357 22 123456', true],
    ['+44 20 7946 0000', true],
    ['12345', false],
    ['69911122', false],
    ['+30 699 111222', false],
    ['+357 1234567', false],
    ['+44 20', false],
    ['call me', false],
    ['699111222a', false],
]);
