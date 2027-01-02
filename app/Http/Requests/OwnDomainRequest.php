<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\AdminLines;
use App\OwnDomain\HostName;
use App\Tenancy\TenantUrls;
use Closure;
use LogicException;

/**
 * The body of POST /admin/settings/domain: the domain as the owner typed it, read by
 * HostName::typed, which refuses what names no domain a business may connect.
 */
final class OwnDomainRequest extends AdminWriteRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['host' => ['bail', 'required', 'string', 'max:300', function (string $attribute, mixed $value, Closure $fail): void {
            if ($this->typed() === null) {
                $fail(AdminLines::line('admin/domain.validation.host'));
            }
        }]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['host.*' => AdminLines::line('admin/domain.validation.host')];
    }

    public function named(): HostName
    {
        return $this->typed() ?? throw new LogicException('A domain was read from a body the rules refuse.');
    }

    private function typed(): ?HostName
    {
        return HostName::typed($this->string('host')->toString(), app(TenantUrls::class), config('own_domains.provider') === 'local');
    }
}
