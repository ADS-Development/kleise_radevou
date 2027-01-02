<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Platform\PaymentListQuery;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The payments list's query, the screen's and its file's alike: search, from, to and page. Read
 * tolerantly through TolerantQuery, as the tenant list's is: a value of the wrong shape reads as
 * unset rather than a 422, and a pair whose From falls after its To reads as no dates at all.
 */
final class ConsolePaymentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function filter(): PaymentListQuery
    {
        $from = TolerantQuery::day($this, 'from');
        $to = TolerantQuery::day($this, 'to');

        if ($from !== null && $to !== null && $from > $to) {
            $from = $to = null;
        }

        return new PaymentListQuery(TolerantQuery::text($this, 'search'), $from, $to, TolerantQuery::page($this));
    }
}
