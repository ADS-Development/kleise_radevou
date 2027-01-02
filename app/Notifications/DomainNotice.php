<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Application\Notification\PlatformMessage;
use App\Application\Notification\PlatformMessageKind;
use App\Application\Notification\PlatformMessenger;
use App\OwnDomain\HostName;
use App\Platform\AccountOwners;
use App\Tenancy\TenantUrls;

/**
 * The platform's two messages about a business's own domain, to every owner in their language: it
 * opens the booking page now, or it stopped answering, with the booking page's other address, which
 * keeps working, and the admin screen that says what to do. Branded as TenantResumed's is.
 */
final readonly class DomainNotice
{
    public function __construct(
        private PlatformMessenger $platform,
        private TenantUrls $urls,
        private BrandedMails $mails,
    ) {}

    public function send(AccountOwners $account, HostName $host, bool $ready): void
    {
        $kind = $ready ? PlatformMessageKind::DomainReady : PlatformMessageKind::DomainStopped;
        $words = $ready ? 'domain_ready' : 'domain_stopped';

        foreach ($account->owners as $owner) {
            $this->platform->send($kind, $account->id, function () use ($account, $host, $ready, $kind, $words, $owner): PlatformMessage {
                $mail = $this->mails->to($account->tenant, $owner['locale']);
                $named = ['domain' => $host->shown(), 'business' => $account->name];
                $subject = $mail->line($words.'.subject', $named);
                $paragraphs = [
                    $mail->line('greeting', ['owner' => $owner['name']]),
                    $mail->line($words.'.what', $named),
                    new MailLink($ready ? $this->urls->ownDomain($host->value) : $this->urls->hostedPage($account->slug)),
                    $mail->line($words.'.next'),
                    ...($ready ? [] : [new MailLink($this->urls->origin($account->slug).'/admin/settings/domain')]),
                ];

                return new PlatformMessage(
                    $kind,
                    $account->id,
                    $owner['address'],
                    $owner['name'],
                    $subject,
                    BrandedMail::text($paragraphs),
                    html: $mail->html($subject, $paragraphs, $mail->line($words.'.reason', $named)),
                );
            });
        }
    }
}
