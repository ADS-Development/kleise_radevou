<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Platform\RelevantActivities;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The console's new relevant activity: the first two to eight digits of an activity code, read
 * with or without the dots it is printed with, and what it stands for in a few words.
 */
final class RelevantActivityRequest extends FormRequest
{
    public const string BAD_CODE = 'Enter the first 2 to 8 digits of the activity code, such as 96.21.';

    public const string BAD_LABEL = 'Say in a few words what the code stands for.';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');

        if (is_string($code)) {
            $this->merge(['code' => str_replace(['.', ' '], '', $code)]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/\A[0-9]{2,8}\z/'],
            'label' => ['required', 'string', 'max:'.RelevantActivities::LABEL_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['code.*' => self::BAD_CODE, 'label.*' => self::BAD_LABEL];
    }
}
