<?php

declare(strict_types=1);

namespace App\Application\Dto;

use InvalidArgumentException;

/**
 * Who the booking is for. Guests only: a name, and an address and a phone where they gave one.
 * The public page asks for an address; the business may book somebody who has none, and nothing is
 * mailed to them. Shape is checked here; whether the address is deliverable is the HTTP boundary's
 * question, asked before this is built.
 *
 * Which of the business's customers they are: id names one the business picked; separate asks for
 * a new one whatever address or phone another customer has, for a mother and a child who share
 * them; and with neither, the address finds the customer, a new one where nobody has it or none
 * was given.
 */
final readonly class Customer
{
    public function __construct(
        public string $name,
        public ?string $email = null,
        public ?string $phone = null,
        public ?int $id = null,
        public bool $separate = false,
    ) {
        if (trim($name) === '') {
            throw new InvalidArgumentException('A customer has a name.');
        }

        if ($email !== null && trim($email) === '') {
            throw new InvalidArgumentException('A customer with no email address has null, never a blank one.');
        }

        if ($id !== null && $separate) {
            throw new InvalidArgumentException('A customer is one the business has or a new one, never both.');
        }
    }
}
