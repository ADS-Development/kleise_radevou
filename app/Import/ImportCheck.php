<?php

declare(strict_types=1);

namespace App\Import;

use App\Domain\Customer\PhoneNumber;
use App\Http\Requests\CustomerNoteRequest;
use App\Http\Requests\HoldBody;
use App\Infrastructure\Db\RowShape;
use App\Tenancy\Tenant;
use Egulias\EmailValidator\EmailValidator;
use Egulias\EmailValidator\Validation\RFCValidation;
use Illuminate\Database\DatabaseManager;

/**
 * What is wrong with a file's customers and who the business may already have, asked before
 * anything is written and again as it is.
 *
 * An error is a field the business's own form would refuse, a name missing or too long, an email
 * that is not one, and a phone that could be nobody's, which a file typed by hand is full of. Each
 * is a code the screen words, with the field and what it held.
 *
 * A possible duplicate is a customer with the same phone, by its last ten digits, or the same
 * email as one the business has, on their own row or on a booking, or as an earlier row of the
 * file. Nobody is joined here: the answer carries a suggestion, the same customer where the email
 * or the name is the same too, and two customers where only the phone is, since a parent and a
 * child often share one.
 */
final readonly class ImportCheck
{
    /** The fewest digits of a phone two customers are called alike by, CustomerRecords' own. */
    private const int ALIKE_FROM = 8;

    public function __construct(private DatabaseManager $db) {}

    /**
     * @return ?array{field: 'name'|'phone'|'email'|'note', code: string}
     */
    public static function error(ImportRow $row): ?array
    {
        return match (true) {
            $row->name === '' => ['field' => 'name', 'code' => 'name_missing'],
            mb_strlen($row->name) > HoldBody::NAME_MAX => ['field' => 'name', 'code' => 'name_long'],
            $row->phone !== '' && (mb_strlen($row->phone) > HoldBody::PHONE_MAX || ! PhoneNumber::plausible($row->phone)) => ['field' => 'phone', 'code' => 'phone'],
            $row->email !== '' && (mb_strlen($row->email) > HoldBody::EMAIL_MAX || ! (new EmailValidator)->isValid($row->email, new RFCValidation)) => ['field' => 'email', 'code' => 'email'],
            mb_strlen($row->note) > CustomerNoteRequest::MOST => ['field' => 'note', 'code' => 'note_long'],
            default => null,
        };
    }

    /**
     * The rows that may be somebody already, by line: who, by the phone or the email, and what is suggested.
     *
     * @param  list<ImportRow>  $rows  with no error
     * @return array<int, array{customer: ?int, other_line: ?int, name: string, by: 'phone'|'email', same: bool}>
     */
    public function duplicates(Tenant $tenant, array $rows): array
    {
        $known = $this->known($tenant, $rows);
        $seen = [];
        $found = [];

        foreach ($rows as $row) {
            $keys = self::keys($row);
            $candidates = [];

            foreach ($keys as $by => $key) {
                foreach ([...($known[$by][$key] ?? []), ...($seen[$by][$key] ?? [])] as $one) {
                    $candidates[] = [...$one, 'by' => $by, 'same' => $by === 'email' || self::folded($one['name']) === self::folded($row->name)];
                }
            }

            // The likeliest first: the same customer before one who shares a phone alone.
            usort($candidates, fn (array $one, array $two): int => $two['same'] <=> $one['same']);

            if ($candidates !== []) {
                $found[$row->line] = $candidates[0];
            }

            foreach ($keys as $by => $key) {
                $seen[$by][$key][] = ['customer' => null, 'other_line' => $row->line, 'name' => $row->name];
            }
        }

        return $found;
    }

    /**
     * @return array{phone?: string, email?: string}
     */
    private static function keys(ImportRow $row): array
    {
        $tail = $row->phone === '' ? null : PhoneNumber::tail($row->phone);

        return [
            ...($row->email === '' ? [] : ['email' => mb_strtolower($row->email)]),
            ...($tail === null || strlen($tail) < self::ALIKE_FROM ? [] : ['phone' => $tail]),
        ];
    }

    /**
     * The customers the business has under any phone or email of the rows, in one read.
     *
     * @param  list<ImportRow>  $rows
     * @return array{phone: array<array-key, list<array{customer: int, other_line: null, name: string}>>, email: array<array-key, list<array{customer: int, other_line: null, name: string}>>}
     */
    private function known(Tenant $tenant, array $rows): array
    {
        $keys = array_map(self::keys(...), $rows);
        $list = fn (string $by): string => json_encode(array_values(array_unique(array_column($keys, $by))), JSON_THROW_ON_ERROR);
        $shape = RowShape::of('customers alike', $tenant);
        $known = ['phone' => [], 'email' => []];

        foreach ($this->db->connection()->select(sprintf(
            'with phones as materialized (select jsonb_array_elements_text(?::jsonb) as value), emails as materialized (select jsonb_array_elements_text(?::jsonb)::citext as value),'
            .' every as (select id, name, phone_tail as tail, email from %1$s.customers'
            .' union select id, name, null, unnest(other_emails) from %1$s.customers'
            .' union select customer.id, customer.name, right(regexp_replace(booking.customer_phone, \'[^0-9]\', \'\', \'g\'), %2$d), booking.customer_email'
            .' from %1$s.bookings booking join %1$s.customers customer on customer.id = booking.customer_id)'
            .' select distinct id, name, \'phone\' as by, tail as value from every where tail in (select value from phones)'
            .' union select distinct id, name, \'email\', lower(email::text) from every where email in (select value from emails) order by id',
            $tenant->schema_name,
            PhoneNumber::TAIL,
        ), [$list('phone'), $list('email')]) as $row) {
            $row = $shape->row($row);
            $known[$shape->string($row->by) === 'phone' ? 'phone' : 'email'][$shape->string($row->value)][] = ['customer' => $shape->int($row->id), 'other_line' => null, 'name' => $shape->string($row->name)];
        }

        return $known;
    }

    /** A name as two spellings of it compare: lower case, no accents, one space between words. */
    private static function folded(string $name): string
    {
        $plain = preg_replace('/\p{M}/u', '', ColumnGuess::decomposed(trim($name))) ?? '';

        return strtr(preg_replace('/\s+/u', ' ', $plain) ?? '', ["\u{03C2}" => "\u{03C3}"]);
    }
}
