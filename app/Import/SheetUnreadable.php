<?php

declare(strict_types=1);

namespace App\Import;

use RuntimeException;

/**
 * A file the import cannot read, with the sentence to show as a key of lang/{locale}/admin/customers.php.
 */
final class SheetUnreadable extends RuntimeException
{
    public const string TYPE = 'admin/customers.import.refusals.type';

    public const string OLD_EXCEL = 'admin/customers.import.refusals.old_excel';

    public const string BROKEN = 'admin/customers.import.refusals.broken';

    public const string EMPTY = 'admin/customers.import.refusals.empty';

    public const string TOO_MANY = 'admin/customers.import.refusals.too_many';

    public function __construct(public readonly string $key)
    {
        parent::__construct($key);
    }
}
