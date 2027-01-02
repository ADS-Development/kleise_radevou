<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\AdminLines;
use App\Tenancy\PageDesign;
use App\Tenancy\ShopPage;

/**
 * The body of PUT /admin/settings/page, the whole of the business page's choice at once: the
 * layout, every part on or off, and the texts only that page carries, each within ShopPage's
 * lengths. An offer's text or last day asks for its title, and a review or a question for both
 * its halves; the screen leaves a wholly empty row out before it sends. Every refusal is a line
 * of admin/page.php in the request's language.
 *
 * The contact fields are the profile's own, held to Settings' rules, and only the ones moved since
 * the screen was opened are written. A link may come without its
 * https:// and a Search Console code inside the whole tag Google hands out: both are read before
 * they are judged, as pasting them is how they arrive.
 */
final class ShopPageRequest extends AdminWriteRequest
{
    private const string LINES = 'admin/page.validation.';

    /** The profile's columns this save carries beside the page. */
    public const array CONTACT = ['phone', 'public_email', 'website', 'instagram', 'facebook', 'google_reviews_url'];

    /** The contact fields that are links. */
    private const array CONTACT_LINKS = ['website', 'instagram', 'facebook', 'google_reviews_url'];

    protected function prepareForValidation(): void
    {
        $read = [];

        foreach ([...self::CONTACT_LINKS, ...ShopPage::LINKS] as $field) {
            $read[$field] = self::link($this->input($field), $field !== 'website');
        }

        $code = $this->input('search_console');
        $id = $this->input('analytics');

        if (is_string($code) && preg_match('/(?:content=["\']?|google-site-verification=)([A-Za-z0-9_-]+)/', $code, $found) === 1) {
            $code = $found[1];
        }

        $this->merge([...$read, 'search_console' => $code, 'analytics' => is_string($id) ? strtoupper(trim($id)) : $id]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $text = fn (int $max): array => ['present', 'nullable', 'string', 'max:'.$max];
        $half = fn (int $max): array => ['required', 'string', 'max:'.$max];

        return [
            'design' => ['required', 'string', 'in:'.implode(',', PageDesign::words())],
            'parts' => ['required', 'array:'.implode(',', ShopPage::PARTS)],
            ...array_fill_keys(array_map(fn (string $part): string => 'parts.'.$part, ShopPage::PARTS), ['required', 'boolean']),
            'tagline' => $text(ShopPage::TAGLINE_MAX),
            'offer_title' => ['required_with:offer_text,offer_until', ...$text(ShopPage::OFFER_TITLE_MAX)],
            'offer_text' => $text(ShopPage::OFFER_TEXT_MAX),
            'offer_until' => ['present', 'nullable', 'date_format:Y-m-d'],
            'reviews' => ['present', 'array', 'max:'.ShopPage::REVIEWS],
            'reviews.*.text' => $half(ShopPage::REVIEW_MAX),
            'reviews.*.name' => $half(ShopPage::REVIEWER_MAX),
            'faq' => ['present', 'array', 'max:'.ShopPage::QUESTIONS],
            'faq.*.question' => $half(ShopPage::QUESTION_MAX),
            'faq.*.answer' => $half(ShopPage::ANSWER_MAX),
            'terms' => $text(ShopPage::TERMS_MAX),
            'seo_title' => $text(ShopPage::DETAILS['seo_title']),
            'seo_description' => $text(ShopPage::DETAILS['seo_description']),
            'search_console' => ['present', 'nullable', 'string', 'regex:'.ShopPage::SEARCH_CONSOLE_PATTERN],
            'analytics' => ['present', 'nullable', 'string', 'regex:'.ShopPage::ANALYTICS_PATTERN],
            ...array_fill_keys(ShopPage::LINKS, [...$text(ShopPage::DETAILS['tiktok']), 'url:https']),
            'maps' => [...$text(ShopPage::DETAILS['maps']), 'url:https'],
            'was' => ['sometimes', 'array'],
            ...SettingsRequest::profileRulesOf(self::CONTACT),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $line = fn (string $key, ?int $max = null): string => AdminLines::line(self::LINES.$key, $max === null ? [] : ['max' => (string) $max]);

        return [
            'design.*' => $line('design'),
            'parts.*' => $line('parts'),
            'tagline.*' => $line('long', ShopPage::TAGLINE_MAX),
            'offer_title.required_with' => $line('offer_title'),
            'offer_title.*' => $line('long', ShopPage::OFFER_TITLE_MAX),
            'offer_text.*' => $line('long', ShopPage::OFFER_TEXT_MAX),
            'offer_until.*' => $line('offer_until'),
            'reviews.*.text.max' => $line('long', ShopPage::REVIEW_MAX),
            'reviews.*.name.max' => $line('long', ShopPage::REVIEWER_MAX),
            'reviews.*.text.*' => $line('review'),
            'reviews.*.name.*' => $line('review'),
            'reviews.*' => $line('reviews', ShopPage::REVIEWS),
            'faq.*.question.max' => $line('long', ShopPage::QUESTION_MAX),
            'faq.*.answer.max' => $line('long', ShopPage::ANSWER_MAX),
            'faq.*.question.*' => $line('question'),
            'faq.*.answer.*' => $line('question'),
            'faq.*' => $line('faq', ShopPage::QUESTIONS),
            'terms.*' => $line('long', ShopPage::TERMS_MAX),
            'seo_title.*' => $line('long', ShopPage::DETAILS['seo_title']),
            'seo_description.*' => $line('long', ShopPage::DETAILS['seo_description']),
            'search_console.*' => $line('search_console'),
            'analytics.*' => $line('analytics'),
            'tiktok.*' => $line('tiktok'),
            'youtube.*' => $line('youtube'),
            'linkedin.*' => $line('linkedin'),
            'maps.max' => $line('long', ShopPage::DETAILS['maps']),
            'maps.*' => $line('maps'),
            ...SettingsRequest::profileRefusalsOf(self::CONTACT),
        ];
    }

    /**
     * The profile's columns the save moved, as it writes them.
     *
     * @return array<string, string|null>
     */
    public function contact(): array
    {
        $body = $this->validated();

        return SettingsRequest::changedSince(SettingsRequest::profileOf($body, self::CONTACT), $body['was'] ?? null);
    }

    /**
     * A link with https:// in front where an address was typed without one, and its https:// in
     * small letters where a phone's keyboard wrote a capital. An http:// becomes https:// where the
     * service is known to answer it, every link but the shop's own website. A handle or an email
     * is no address and stays as it came, to be refused.
     */
    private static function link(mixed $value, bool $secured): mixed
    {
        $typed = is_string($value) ? trim($value) : '';

        return match (true) {
            preg_match($secured ? '~^https?://~i' : '~^https://~i', $typed, $scheme) === 1 => 'https://'.substr($typed, strlen($scheme[0])),
            preg_match('~^[^\s/@?#:]+\.[^\s/@?#:.]+([/?#].*)?$~', $typed) === 1 => 'https://'.$typed,
            default => $value,
        };
    }

    /** The page the body describes, read as a stored one is, so what is saved is what will be read. */
    public function page(): ShopPage
    {
        $body = $this->validated();

        return ShopPage::of(PageDesign::read($body['design'] ?? null), [
            ...$body,
            'parts' => array_map(fn (mixed $on): bool => filter_var($on, FILTER_VALIDATE_BOOLEAN), is_array($body['parts'] ?? null) ? $body['parts'] : []),
        ]);
    }
}
