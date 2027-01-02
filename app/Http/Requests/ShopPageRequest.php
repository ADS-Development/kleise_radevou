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
 */
final class ShopPageRequest extends AdminWriteRequest
{
    private const string LINES = 'admin/page.validation.';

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
        ];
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
