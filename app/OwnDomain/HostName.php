<?php

declare(strict_types=1);

namespace App\OwnDomain;

use App\Tenancy\TenantUrls;

/**
 * A host a business may connect, as DNS spells it: lower case, punycode, and never the bare
 * domain, which most registrars cannot point with a CNAME record. What the owner types is read
 * generously: a whole address is cut to its host, and a bare domain becomes its www.
 */
final readonly class HostName
{
    /** The second-level endings under which a domain is three labels. */
    private const array ENDINGS = [
        'com.gr', 'net.gr', 'org.gr', 'edu.gr', 'gov.gr', 'com.cy', 'net.cy', 'org.cy', 'ltd.cy', 'biz.cy', 'info.cy',
        'co.uk', 'org.uk', 'me.uk', 'com.au', 'com.tr', 'com.al', 'com.mt', 'co.il',
    ];

    private const int LONGEST = 253;

    private function __construct(public string $value) {}

    /** The host as the row stores it. */
    public static function stored(string $value): self
    {
        return new self($value);
    }

    /**
     * The host the owner's words name, or null where they name none a business may connect.
     */
    public static function typed(string $words, TenantUrls $urls, bool $local): ?self
    {
        $words = preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', trim($words)) ?? '';
        $host = rtrim(preg_split('#[/?\#:]#', $words, 2)[0] ?? '', '.');

        if ($host === '' || ! mb_check_encoding($host, 'UTF-8')) {
            return null;
        }

        $ascii = idn_to_ascii(mb_strtolower($host), IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46);

        if ($ascii === false) {
            return null;
        }

        $labels = explode('.', $ascii);

        foreach ($labels as $label) {
            if (preg_match('/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/D', $label) !== 1) {
                return null;
            }
        }

        $last = $labels[count($labels) - 1];

        if (count($labels) < 2 || preg_match('/^([a-z]{2,}|xn--[a-z0-9-]+)$/D', $last) !== 1 || in_array($ascii, self::ENDINGS, true)) {
            return null;
        }

        $named = new self($ascii);
        $named = $named->label() === '@' ? new self('www.'.$ascii) : $named;

        if (strlen($named->value) > self::LONGEST) {
            return null;
        }

        $central = $urls->centralHost();
        $ours = $named->value === 'www.'.$central || str_ends_with($named->value, '.'.$central);

        // A copy on one computer has no domain but localhost, whose every name a browser opens there.
        if ($ours) {
            return $local && $central === 'localhost' && $urls->labelOf($named->value) === null ? $named : null;
        }

        return in_array($last, ['localhost', 'local', 'internal', 'test', 'example', 'invalid', 'onion', 'arpa'], true) ? null : $named;
    }

    /** The domain as it is bought, without what stands before it: oldowl.gr of www.oldowl.gr. */
    public function domain(): string
    {
        $labels = explode('.', $this->value);
        $length = in_array(implode('.', array_slice($labels, -2)), self::ENDINGS, true) ? 3 : 2;

        return implode('.', array_slice($labels, -$length));
    }

    /** What the DNS record is called at the registrar: www of www.oldowl.gr, and @ of the bare domain. */
    public function label(): string
    {
        $domain = $this->domain();

        return $this->value === $domain ? '@' : substr($this->value, 0, -strlen($domain) - 1);
    }

    /** The host as a person reads it, a Greek one in Greek. */
    public function shown(): string
    {
        return self::read($this->value);
    }

    /** The bought domain as a person reads it. */
    public function shownDomain(): string
    {
        return self::read($this->domain());
    }

    private static function read(string $ascii): string
    {
        $shown = idn_to_utf8($ascii, IDNA_NONTRANSITIONAL_TO_UNICODE, INTL_IDNA_VARIANT_UTS46);

        return $shown === false ? $ascii : $shown;
    }
}
