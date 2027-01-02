<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\AdminLines;

/** The body of PUT /admin/settings/business/news: whether the owner wants the platform's news. */
final class NewsChoiceRequest extends AdminWriteRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['news' => ['required', 'boolean']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['news.*' => AdminLines::line('admin/business.validation.news')];
    }
}
