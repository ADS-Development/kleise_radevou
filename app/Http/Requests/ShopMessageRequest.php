<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Tenancy\TenantPages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

/**
 * The business page's contact form: who writes, a phone or an address to answer them at, as they
 * like, and the message. Every refusal is a sentence of pages.php in the page's language under
 * its field, and a refused form goes back to the page it was sent from with what was typed.
 *
 * The trap, TRAP, is the controller's to read before this request is resolved.
 */
final class ShopMessageRequest extends FormRequest
{
    /** The field a person never fills, hidden by style and from assistive technology. */
    public const string TRAP = 'website';

    public const int LINE_MAX = 200;

    public const int MESSAGE_MAX = 3000;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.self::LINE_MAX],
            'contact' => ['required', 'string', 'max:'.self::LINE_MAX],
            'message' => ['required', 'string', 'max:'.self::MESSAGE_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];

        foreach (['name', 'contact', 'message'] as $field) {
            $messages[$field.'.max'] = self::line('long', ['max' => (string) ($field === 'message' ? self::MESSAGE_MAX : self::LINE_MAX)]);
            $messages[$field.'.required'] = $messages[$field.'.string'] = self::line($field);
        }

        return $messages;
    }

    /** The form on the page a request to it came from: the page's path under its prefix and the form's anchor. */
    public static function formOn(Request $request): string
    {
        return TenantPages::uri('/', TenantPages::prefixOf($request->path())).'#message';
    }

    protected function getRedirectUrl(): string
    {
        return url(self::formOn($this));
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function line(string $key, array $replace = []): string
    {
        $line = __('pages.business.form.errors.'.$key, $replace);

        return is_string($line) ? $line : $key;
    }
}
