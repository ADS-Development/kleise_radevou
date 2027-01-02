<?php

declare(strict_types=1);

namespace App\OwnDomain;

use Illuminate\Http\Client\Factory;
use Throwable;

/**
 * The DNS record of a host, read over HTTPS at a public resolver. Each business is given a value of
 * its own to write, so the record says which business the domain's owner chose.
 */
final readonly class DomainRecord
{
    public const string RESOLVER = 'https://cloudflare-dns.com/dns-query';

    private const int TIMEOUT = 8;

    /** The record type's number in a DNS answer. */
    private const int CNAME = 5;

    public function __construct(private Factory $http) {}

    /** Whether the host's CNAME record names the target, or null where the resolver did not say. */
    public function names(HostName $host, string $target): ?bool
    {
        try {
            $response = $this->http->accept('application/dns-json')->timeout(self::TIMEOUT)->connectTimeout(self::TIMEOUT)
                ->get(self::RESOLVER, ['name' => $host->value, 'type' => 'CNAME']);
        } catch (Throwable) {
            return null;
        }

        // 0 is an answer and 3 a name that does not exist; anything else is a resolver's failure.
        if (! $response->successful() || ! in_array($response->json('Status'), [0, 3], true)) {
            return null;
        }

        $rows = $response->json('Answer');

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_array($row) && ($row['type'] ?? null) === self::CNAME && is_string($row['name'] ?? null) && is_string($row['data'] ?? null)
                && self::plain($row['name']) === $host->value && self::plain($row['data']) === strtolower($target)) {
                return true;
            }
        }

        return false;
    }

    private static function plain(string $name): string
    {
        return rtrim(strtolower($name), '.');
    }
}
