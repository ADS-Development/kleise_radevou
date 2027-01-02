<?php

declare(strict_types=1);

namespace App\OwnDomain;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;

/**
 * Cloudflare for SaaS: a custom hostname on the platform's own zone for each connected host. The
 * certificate is validated over HTTP, which needs nothing of the business but its CNAME record. The
 * zone and the token are read from configuration at the call, and the token is never logged.
 */
final readonly class CloudflareHostnames implements HostnameProvider
{
    public const string API = 'https://api.cloudflare.com/client/v4';

    private const int TIMEOUT = 8;

    /** How the certificate is validated and the oldest TLS a visitor may use. */
    private const array CERTIFICATE = ['method' => 'http', 'type' => 'dv', 'settings' => ['min_tls_version' => '1.2']];

    public function __construct(private Factory $http, private Repository $config) {}

    public function open(): bool
    {
        return $this->setting('zone') !== null && $this->setting('token') !== null;
    }

    public function probed(): bool
    {
        return true;
    }

    public function register(HostName $host): string
    {
        $held = $this->held($host);

        if ($held !== null) {
            return $held;
        }

        $id = $this->ask('post', '', ['hostname' => $host->value, 'ssl' => self::CERTIFICATE])->json('result.id');

        return is_string($id) && $id !== '' ? $id : throw new ProviderFailed('Cloudflare named no custom hostname after creating one.');
    }

    /** The name Cloudflare has for the host already, after a registration whose answer was lost. */
    private function held(HostName $host): ?string
    {
        $rows = $this->ask('get', '', ['hostname' => $host->value])->json('result');

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_array($row) && ($row['hostname'] ?? null) === $host->value && is_string($row['id'] ?? null)) {
                return $row['id'];
            }
        }

        return null;
    }

    public function state(string $ref, bool $again = false): HostnameState
    {
        $answer = $this->ask('get', '/'.rawurlencode($ref));
        $status = $answer->json('result.status');
        $certificate = $answer->json('result.ssl.status');

        if (! is_string($status)) {
            throw new ProviderFailed('Cloudflare answered a custom hostname with no status.');
        }

        if ($status === 'active' && $certificate === 'active') {
            return HostnameState::ready();
        }

        if ($again || (is_string($certificate) && str_ends_with($certificate, 'timed_out'))) {
            // Cloudflare tries less and less often and then stops: the same settings sent again
            // start it over.
            $this->ask('patch', '/'.rawurlencode($ref), ['ssl' => self::CERTIFICATE]);
        }

        $errors = json_encode([$answer->json('result.ssl.validation_errors'), $answer->json('result.verification_errors')]);

        return HostnameState::waiting(match (true) {
            in_array($status, ['blocked', 'pending_blocked', 'test_blocked'], true) => DomainProblem::Refused,
            is_string($errors) && preg_match('/\bcaa\b/i', $errors) === 1 => DomainProblem::Forbidden,
            $status === 'active' => DomainProblem::Certificate,
            default => DomainProblem::Record,
        });
    }

    public function release(HostName $host, ?string $ref): void
    {
        $ref ??= $this->held($host);

        if ($ref === null) {
            return;
        }

        try {
            $this->ask('delete', '/'.rawurlencode($ref));
        } catch (ProviderFailed $failure) {
            if (! $failure->gone) {
                throw $failure;
            }
        }
    }

    /**
     * @param  'get'|'post'|'patch'|'delete'  $method
     * @param  array<string, mixed>  $data
     */
    private function ask(string $method, string $path, array $data = []): Response
    {
        $zone = $this->setting('zone');
        $token = $this->setting('token');

        if ($zone === null || $token === null) {
            throw new ProviderFailed('Cloudflare\'s zone or token is not set.');
        }

        try {
            $response = $this->http->withToken($token)->acceptJson()->asJson()
                ->timeout(self::TIMEOUT)->connectTimeout(self::TIMEOUT)
                ->send(strtoupper($method), self::API.'/zones/'.rawurlencode($zone).'/custom_hostnames'.$path, match (true) {
                    $data === [] => [],
                    $method === 'get' => ['query' => $data],
                    default => ['json' => $data],
                });
        } catch (ConnectionException) {
            throw new ProviderFailed(sprintf('Cloudflare could not be reached (%s).', $method));
        }

        if (! $response->successful()) {
            throw new ProviderFailed(sprintf('Cloudflare answered %d (%s).', $response->status(), $method), $response->status() === 404);
        }

        return $response;
    }

    private function setting(string $key): ?string
    {
        $value = $this->config->get('own_domains.cloudflare.'.$key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
