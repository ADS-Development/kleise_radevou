<?php

use App\Application\Clock;
use App\Application\Registry\RegistryAnswer;
use App\Infrastructure\Registry\AadeRegistry;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Support\FixedClock;

/*
 * AADE's registry over a faked transport: the envelope it is sent, a business read from its
 * answer, the answer that there is none, and everything else answered null with a log line that
 * names no number and no code of the platform's.
 */

beforeEach(function () {
    config(['services.aade' => ['username' => 'USER&1', 'password' => 'pa<ss', 'called_by' => null]]);
    app()->instance(Clock::class, FixedClock::at('2027-01-01 23:30'));
});

function aadeAnswer(string $inside): string
{
    return '<?xml version="1.0" encoding="UTF-8"?><env:Envelope xmlns:env="http://www.w3.org/2003/05/soap-envelope"><env:Body><srvc:rgWsPublic2AfmMethodResponse xmlns:srvc="http://rgwspublic2/RgWsPublic2Service" xmlns="http://rgwspublic2/RgWsPublic2"><srvc:result><rg_ws_public2_result_rtType>'.$inside.'</rg_ws_public2_result_rtType></srvc:result></srvc:rgWsPublic2AfmMethodResponse></env:Body></env:Envelope>';
}

function aadeError(string $code): string
{
    return aadeAnswer('<error_rec><error_code>'.$code.'</error_code><error_descr>x</error_descr></error_rec>');
}

function aadeBusiness(string $flag = '1'): string
{
    return aadeAnswer('<error_rec><error_code/><error_descr/></error_rec>
        <basic_rec><afm>094014201 </afm><doy>1190</doy><doy_descr>CHALANDRIOU</doy_descr><deactivation_flag>'.$flag.'</deactivation_flag>
        <onomasia>PAPADOPOULOU   MARIA</onomasia><postal_address>AG PARASKEVIS</postal_address><postal_address_no>12</postal_address_no>
        <postal_zip_code>15234</postal_zip_code><postal_area_description>'."\u{3A7}\u{391}\u{39B}\u{391}\u{39D}\u{394}\u{3A1}\u{399}".'</postal_area_description></basic_rec>
        <firm_act_tab><item><firm_act_code>47750000</firm_act_code><firm_act_descr>RETAIL</firm_act_descr><firm_act_kind>2</firm_act_kind></item>
        <item><firm_act_code>96211000</firm_act_code><firm_act_descr>HAIRDRESSER</firm_act_descr><firm_act_kind>1</firm_act_kind></item>
        <item><firm_act_code>1110000</firm_act_code><firm_act_descr>WHEAT</firm_act_descr><firm_act_kind>2</firm_act_kind></item></firm_act_tab>');
}

it('is off while either code is unset and asks nothing then', function (array $unset) {
    config(['services.aade' => [...(array) config('services.aade'), ...$unset]]);
    Http::fake();

    expect(app(AadeRegistry::class)->on())->toBeFalse()->and(app(AadeRegistry::class)->ask('094014201'))->toBeNull();
    Http::assertNothingSent();
})->with([[['username' => null]], [['password' => '']]]);

it('sends the codes escaped, the number and the Athens day, and reads the business with its main activity first', function () {
    Http::fake([AadeRegistry::ENDPOINT => Http::response(aadeBusiness())]);
    $business = app(AadeRegistry::class)->ask('094014201')?->business;

    expect($business?->active)->toBeTrue()
        ->and($business?->legalName)->toBe('PAPADOPOULOU MARIA')
        ->and($business?->taxOffice)->toBe('CHALANDRIOU')
        ->and($business?->activity)->toBe('HAIRDRESSER')
        ->and($business?->addressLine)->toBe('AG PARASKEVIS 12')
        ->and($business?->postalCode)->toBe('15234')
        ->and($business?->city)->toBe("\u{3A7}\u{391}\u{39B}\u{391}\u{39D}\u{394}\u{3A1}\u{399}")
        ->and($business?->activityCodes)->toBe(['96211000', '47750000', '01110000']);

    Http::assertSent(function (Request $request): bool {
        $sent = new DOMDocument;

        return $request->url() === AadeRegistry::ENDPOINT
            && $request->hasHeader('Content-Type', 'application/soap+xml; charset=utf-8')
            && $sent->loadXML($request->body())
            && str_contains($request->body(), '<ns1:Username>USER&amp;1</ns1:Username><ns1:Password>pa&lt;ss</ns1:Password>')
            && str_contains($request->body(), '<ns3:afm_called_for>094014201</ns3:afm_called_for><ns3:as_on_date>2027-01-02</ns3:as_on_date>');
    });
});

it('reads a number that stopped its business as not active', function () {
    Http::fake([AadeRegistry::ENDPOINT => Http::response(aadeBusiness('2'))]);

    expect(app(AadeRegistry::class)->ask('094014201')?->business?->active)->toBeFalse();
});

it('answers that there is no such business on {code}', function (string $code) {
    Http::fake([AadeRegistry::ENDPOINT => Http::response(aadeError($code))]);

    expect(app(AadeRegistry::class)->ask('094014201'))->toEqual(new RegistryAnswer(null));
})->with(['RG_WS_PUBLIC_TAXPAYER_NF', 'RG_WS_PUBLIC_EPIT_NF', 'RG_WS_PUBLIC_WRONG_AFM', 'RG_WS_PUBLIC_AFM_CALLED_FOR_NOT_FOUND']);

it('answers nothing and logs no number and no credential on {answer}', function (string $body, int $status, ?string $code) {
    $log = Log::spy();
    Http::fake([AadeRegistry::ENDPOINT => Http::response($body, $status)]);

    expect(app(AadeRegistry::class)->ask('094014201'))->toBeNull();
    $log->shouldHaveReceived('warning')->once()->with(AadeRegistry::REFUSED, ['status' => $status, 'code' => $code]);
})->with([
    'a refusal of the platform\'s codes' => [fn () => aadeError('RG_WS_PUBLIC_TOKEN_USERNAME_NOT_AUTHENTICATED'), 200, 'RG_WS_PUBLIC_TOKEN_USERNAME_NOT_AUTHENTICATED'],
    'a refusal of the platform\'s own number' => [fn () => aadeError('RG_WS_PUBLIC_WRONG_AFM_CALLED_BY'), 200, 'RG_WS_PUBLIC_WRONG_AFM_CALLED_BY'],
    'the monthly limit' => [fn () => aadeError('RG_WS_PUBLIC_MONTHLY_LIMIT_EXCEEDED'), 200, 'RG_WS_PUBLIC_MONTHLY_LIMIT_EXCEEDED'],
    'a code with words in it' => [fn () => aadeError('094014201 is wrong'), 200, null],
    'a server error' => ['<html>down</html>', 503, null],
    'an empty body' => ['', 200, null],
    'another business' => [fn () => str_replace('094014201', '090000045', aadeBusiness()), 200, null],
    'a document type' => [fn () => str_replace('<env:Envelope', '<!DOCTYPE x [<!ENTITY a "b">]><env:Envelope', aadeBusiness()), 200, null],
]);

it('answers nothing when the registry cannot be reached, and logs nothing of the failure', function () {
    $log = Log::spy();
    Http::fake(fn () => throw new ConnectionException('secret text'));

    expect(app(AadeRegistry::class)->ask('094014201'))->toBeNull();
    $log->shouldHaveReceived('warning')->once()->with(AadeRegistry::UNREACHABLE);
});
