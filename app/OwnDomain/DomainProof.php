<?php

declare(strict_types=1);

namespace App\OwnDomain;

use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\Factory;
use Throwable;

/**
 * The proof that a host reaches this application: a fixed path answers a word only this deployment
 * can compute for that host, and the check opens it from outside as a visitor would. A redirect is
 * no proof, and neither is any other answer.
 */
final readonly class DomainProof
{
    public const string PATH = '/.well-known/kleise-radevou';

    private const int TIMEOUT = 8;

    public function __construct(private Factory $http, #[Config('app.key')] private string $key) {}

    public function word(HostName $host): string
    {
        return hash_hmac('sha256', 'own-domain|'.$host->value, $this->key);
    }

    public function holds(HostName $host): bool
    {
        try {
            $response = $this->http->timeout(self::TIMEOUT)->connectTimeout(self::TIMEOUT)->withoutRedirecting()->get('https://'.$host->value.self::PATH);
        } catch (Throwable) {
            // A name that does not resolve, a certificate that is not its own, a closed port: no proof.
            return false;
        }

        return $response->status() === 200 && hash_equals($this->word($host), trim($response->body()));
    }
}
