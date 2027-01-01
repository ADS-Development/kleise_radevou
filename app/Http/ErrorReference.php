<?php

declare(strict_types=1);

namespace App\Http;

/**
 * The short code one request's failure is known by: shown to the person who met it, and written
 * beside the exception in the log, so support finds the one from the other. One per request,
 * made when it is first asked for. It carries nothing: six letters and digits drawn at random,
 * none of them one a person reads as another over the telephone.
 */
final class ErrorReference
{
    public const string ALPHABET = '23456789ACDEFHJKMNPQRTUVWXYZ';

    public const int LENGTH = 6;

    private ?string $code = null;

    public function code(): string
    {
        if ($this->code === null) {
            $this->code = '';

            for ($drawn = 0; $drawn < self::LENGTH; $drawn++) {
                $this->code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        }

        return $this->code;
    }
}
