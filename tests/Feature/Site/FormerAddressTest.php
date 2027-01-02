<?php

/*
 * The Greek pages' addresses from when they lived under /el: each sends to its page at the root for
 * good, in one step, its query kept, with no session, and never to another host.
 */

it('sends a former Greek address to its page at the root for good, {from}', function (string $from, string $to) {
    $response = $this->get(centralUrl($from))->assertStatus(301)->assertRedirect(centralUrl($to));

    expect($response->headers->getCookies())->toBe([]);
})->with([
    'the home' => ['/el', '/'],
    'a page' => ['/el/pricing', '/pricing'],
    'a vertical' => ['/el/for/barbers', '/for/barbers'],
    'a query' => ['/el/sign-in?address=luna', '/sign-in?address=luna'],
    'a verification link' => ['/el/signup/verify/'.str_repeat('ab', 32), '/signup/verify/'.str_repeat('ab', 32)],
]);

it('stays on the central host whatever follows the prefix', function () {
    $this->get(centralUrl('/el//elsewhere.example/x'))->assertRedirect(centralUrl('/elsewhere.example/x'));
});
