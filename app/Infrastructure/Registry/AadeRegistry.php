<?php

declare(strict_types=1);

namespace App\Infrastructure\Registry;

use App\Application\Clock;
use App\Application\Registry\BusinessRegistry;
use App\Application\Registry\RegisteredBusiness;
use App\Application\Registry\RegistryAnswer;
use DateTimeZone;
use DOMDocument;
use DOMNode;
use DOMXPath;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Psr\Log\LoggerInterface;

/**
 * The registry over AADE's public service of basic business details, RgWsPublic2: one SOAP 1.2
 * POST per number, carrying the special codes the platform's own business made for the service,
 * and given up after TIMEOUT seconds. The codes are read from configuration at the call.
 *
 * The service answers 200 with an error_rec whose code is empty on success. A code that speaks of
 * the number asked about, one no business holds or a badly formed one, is the answer that there is
 * none. Every other code is about the platform, its codes, its limit or the service itself, and
 * is logged and answered null, as is anything that is not the XML expected. A log line holds the
 * HTTP status and the service's own code and never a number, a name or a credential.
 */
final readonly class AadeRegistry implements BusinessRegistry
{
    public const string ENDPOINT = 'https://www1.gsis.gr/wsaade/RgWsPublic2/RgWsPublic2';

    public const int TIMEOUT = 15;

    public const string UNREACHABLE = 'The business registry could not be reached; the business is asked about again later.';

    public const string REFUSED = 'The business registry gave no usable answer; the business is asked about again later.';

    /** An error code about the number asked for: nobody's, no business's, or malformed. */
    private const string NO_SUCH_BUSINESS = '/TAXPAYER_NF|EPIT_NF|WRONG_AFM|AFM_CALLED_FOR/';

    /** The deactivation flag of an active number; 2 is one that stopped. */
    private const string ACTIVE = '1';

    private const string MAIN_ACTIVITY = '1';

    public function __construct(private Factory $http, private Repository $config, private Clock $clock, private LoggerInterface $log) {}

    public function on(): bool
    {
        return $this->setting('username') !== '' && $this->setting('password') !== '';
    }

    public function ask(string $number): ?RegistryAnswer
    {
        if (! $this->on()) {
            return null;
        }

        try {
            $response = $this->http->timeout(self::TIMEOUT)
                ->connectTimeout(self::TIMEOUT)
                ->withBody($this->envelope($number), 'application/soap+xml; charset=utf-8')
                ->post(self::ENDPOINT);
        } catch (ConnectionException|TransferException) {
            $this->log->warning(self::UNREACHABLE);

            return null;
        }

        $answer = self::parse($response->body());
        $code = $answer === null ? null : self::text($answer, '//*[local-name()="error_rec"]/*[local-name()="error_code"]');

        if ($answer !== null && $response->successful()) {
            if ($code === null && self::text($answer, self::basic('afm')) === $number) {
                return new RegistryAnswer(self::business($answer));
            }

            if ($code !== null && ! str_contains($code, 'CALLED_BY') && preg_match(self::NO_SUCH_BUSINESS, $code) === 1) {
                return new RegistryAnswer(null);
            }
        }

        $this->log->warning(self::REFUSED, [
            'status' => $response->status(),
            'code' => $code !== null && preg_match('/\A[A-Z0-9_]{1,80}\z/', $code) === 1 ? $code : null,
        ]);

        return null;
    }

    private static function business(DOMXPath $answer): RegisteredBusiness
    {
        $main = [];
        $others = [];
        $activity = null;
        $items = $answer->query('//*[local-name()="firm_act_tab"]/*[local-name()="item"]');

        foreach ($items === false ? [] : $items as $item) {
            $code = $item instanceof DOMNode ? self::text($answer, '*[local-name()="firm_act_code"]', $item) : null;

            if (! $item instanceof DOMNode || $code === null || preg_match('/\A[0-9]{1,8}\z/', $code) !== 1) {
                continue;
            }

            // The code is a number on the wire, so the zero it may start with is lost.
            $code = str_pad($code, 8, '0', STR_PAD_LEFT);

            if (self::text($answer, '*[local-name()="firm_act_kind"]', $item) === self::MAIN_ACTIVITY) {
                $main[] = $code;
                $activity ??= self::text($answer, '*[local-name()="firm_act_descr"]', $item);
            } else {
                $others[] = $code;
            }
        }

        $address = trim(self::text($answer, self::basic('postal_address')).' '.self::text($answer, self::basic('postal_address_no')));

        return new RegisteredBusiness(
            active: self::text($answer, self::basic('deactivation_flag')) === self::ACTIVE,
            legalName: self::text($answer, self::basic('onomasia')),
            taxOffice: self::text($answer, self::basic('doy_descr')),
            activity: $activity,
            addressLine: $address === '' ? null : $address,
            postalCode: self::text($answer, self::basic('postal_zip_code')),
            city: self::text($answer, self::basic('postal_area_description')),
            activityCodes: array_values(array_unique([...$main, ...$others])),
        );
    }

    /** The path of a field of basic_rec. */
    private static function basic(string $field): string
    {
        return '//*[local-name()="basic_rec"]/*[local-name()="'.$field.'"]';
    }

    /** A path's first text, its runs of spaces one space, or null where it is absent or empty. */
    private static function text(DOMXPath $answer, string $path, ?DOMNode $within = null): ?string
    {
        $found = $answer->query($path, $within);
        $node = $found === false ? null : $found->item(0);
        $text = $node instanceof DOMNode ? trim((string) preg_replace('/\s+/u', ' ', $node->textContent)) : '';

        return $text === '' ? null : $text;
    }

    /** The answer read as XML, with no network and no document type, or null where it is none. */
    private static function parse(string $body): ?DOMXPath
    {
        if ($body === '' || stripos($body, '<!DOCTYPE') !== false) {
            return null;
        }

        $document = new DOMDocument;
        $before = libxml_use_internal_errors(true);

        try {
            return $document->loadXML($body, LIBXML_NONET) ? new DOMXPath($document) : null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($before);
        }
    }

    private function envelope(string $number): string
    {
        $day = $this->clock->now()->setTimezone(new DateTimeZone('Europe/Athens'))->format('Y-m-d');
        $xml = fn (string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<env:Envelope xmlns:env="http://www.w3.org/2003/05/soap-envelope"'
            .' xmlns:ns1="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-secext-1.0.xsd"'
            .' xmlns:ns2="http://rgwspublic2/RgWsPublic2Service" xmlns:ns3="http://rgwspublic2/RgWsPublic2">'
            .'<env:Header><ns1:Security><ns1:UsernameToken>'
            .'<ns1:Username>'.$xml($this->setting('username')).'</ns1:Username>'
            .'<ns1:Password>'.$xml($this->setting('password')).'</ns1:Password>'
            .'</ns1:UsernameToken></ns1:Security></env:Header>'
            .'<env:Body><ns2:rgWsPublic2AfmMethod><ns2:INPUT_REC>'
            .'<ns3:afm_called_by>'.$xml($this->setting('called_by')).'</ns3:afm_called_by>'
            .'<ns3:afm_called_for>'.$xml($number).'</ns3:afm_called_for>'
            .'<ns3:as_on_date>'.$day.'</ns3:as_on_date>'
            .'</ns2:INPUT_REC></ns2:rgWsPublic2AfmMethod></env:Body></env:Envelope>';
    }

    private function setting(string $name): string
    {
        $value = $this->config->get('services.aade.'.$name);

        return is_string($value) ? trim($value) : '';
    }
}
