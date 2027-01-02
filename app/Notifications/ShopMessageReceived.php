<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Application\Notification\PlatformMessage;
use App\Application\Notification\PlatformMessageKind;
use App\Application\Notification\PlatformMessenger;
use App\Infrastructure\Db\SettingsReader;
use App\Platform\AccountOwners;
use App\Site\SiteLanguage;
use App\Tenancy\Tenant;
use Illuminate\Database\DatabaseManager;

/**
 * The business page's contact form, mailed to the business through the platform's seam: to its
 * public email where it set one, else to every owner user, in the language each reads mails in.
 * Its reply-to is the visitor's address where the way to answer them is one, so the business
 * answers by replying; a phone stands in the body alone.
 *
 * What the visitor typed is theirs and untrusted: each of the two lines is kept on one line, the
 * message keeps its own breaks, and none of it reaches the subject. Sent at once and queued
 * nowhere, so no queue holds it; the seam never throws.
 */
final readonly class ShopMessageReceived
{
    private const string READER = 'the business page\'s contact form';

    public function __construct(
        private PlatformMessenger $platform,
        private BrandedMails $mails,
        private SettingsReader $settings,
        private DatabaseManager $db,
    ) {}

    public function send(Tenant $tenant, string $name, string $contact, string $message): void
    {
        $name = BrandedMail::oneLine($name);
        $contact = BrandedMail::oneLine($contact);
        $replyTo = filter_var($contact, FILTER_VALIDATE_EMAIL) === false ? null : $contact;

        foreach ($this->readers($tenant) as $reader) {
            $this->platform->send(PlatformMessageKind::ShopMessage, $tenant->id, function () use ($tenant, $reader, $name, $contact, $message, $replyTo): PlatformMessage {
                $mail = $this->mails->to($tenant, $reader['locale']);
                $subject = $mail->line('shop_message.subject');
                $paragraphs = [
                    $mail->line('shop_message.arrived', ['business' => $tenant->name]),
                    $mail->line('shop_message.from', ['visitor' => $name]),
                    $mail->line('shop_message.contact', ['contact' => $contact]),
                    new MailLines($message),
                    $mail->line($replyTo === null ? 'shop_message.answer' : 'shop_message.reply'),
                ];

                return new PlatformMessage(
                    PlatformMessageKind::ShopMessage,
                    $tenant->id,
                    $reader['address'],
                    $reader['name'],
                    $subject,
                    BrandedMail::text($paragraphs),
                    $replyTo,
                    $mail->html($subject, $paragraphs, $mail->line('shop_message.reason', ['business' => $tenant->name])),
                );
            });
        }
    }

    /**
     * @return list<array{address: string, name: string, locale: SiteLanguage|null}>
     */
    private function readers(Tenant $tenant): array
    {
        $public = $this->settings->read($tenant)->profile->publicEmail;

        if ($public !== null) {
            return [['address' => $public, 'name' => $tenant->name, 'locale' => null]];
        }

        $row = (object) ['slug' => $tenant->slug, 'name' => $tenant->name, 'timezone' => $tenant->timezone];

        return AccountOwners::read($this->db->connection(), $tenant, $row, self::READER)->owners;
    }
}
