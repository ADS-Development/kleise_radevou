<?php

declare(strict_types=1);

namespace App\Tenancy;

/**
 * What the owner chose for the business page beyond the profile: its layout, which parts show,
 * and the texts only this page carries, the line under the name, an offer, reviews, questions
 * with their answers, the terms, which have a page of their own, and the optional details under
 * DETAILS: what a search engine shows, the links beyond the profile's, and the owner's own
 * Google codes.
 *
 * It is two columns of the settings row: settings.page_design, and settings.page, one JSON object
 * read here key by key, a missing or misshapen key reading as empty, so a page saved by an older
 * or a newer build still opens.
 *
 * A part with no content renders nothing whether it is on or off. A tenant that never saved its
 * choice has the parts its layout starts with: everything the page always showed, and the menu
 * and the price list on the photo and side layouts, so an existing page gains the share
 * button alone until its owner acts. The contact form starts off everywhere, since it sends mail.
 *
 * Three of the parts are how another one behaves: share is the button beside the name, card keeps
 * the side layout's card in view while the page scrolls, and buttons draws a button on each row of
 * the price list. Each says nothing where what it belongs to is not on the page.
 */
final readonly class ShopPage
{
    /** The parts an owner turns on and off, in the order the admin lists them. */
    public const array PARTS = ['menu', 'share', 'card', 'offer', 'prices', 'buttons', 'team', 'about', 'photos', 'reviews', 'faq', 'hours', 'contact', 'form'];

    public const int TAGLINE_MAX = 140;

    public const int OFFER_TITLE_MAX = 80;

    public const int OFFER_TEXT_MAX = 300;

    public const int REVIEWS = 6;

    public const int REVIEW_MAX = 500;

    public const int REVIEWER_MAX = 60;

    public const int QUESTIONS = 12;

    public const int QUESTION_MAX = 150;

    public const int ANSWER_MAX = 1000;

    public const int TERMS_MAX = 20000;

    /**
     * The optional details by key, each the longest it may be: the title and the sentence a search
     * engine shows, Search Console's verification code, the owner's Google Analytics id, and the
     * links beside the profile's, the map's longer, as Google Maps' own addresses are.
     */
    public const array DETAILS = [
        'seo_title' => 70, 'seo_description' => 200, 'search_console' => 100, 'analytics' => 24,
        'tiktok' => 500, 'youtube' => 500, 'linkedin' => 500, 'maps' => 2000,
    ];

    /** The details that are links, each over HTTPS. */
    public const array LINKS = ['tiktok', 'youtube', 'linkedin', 'maps'];

    /** Search Console's code as its meta tag carries it, and a GA4 measurement id. */
    public const string SEARCH_CONSOLE_PATTERN = '/\A[A-Za-z0-9_-]{20,100}\z/';

    public const string ANALYTICS_PATTERN = '/\AG-[A-Z0-9]{4,20}\z/';

    /**
     * @param  array<string, bool>  $parts  every one of PARTS
     * @param  string|null  $offerUntil  the offer's last day, YYYY-MM-DD, null for one with no end
     * @param  list<array{text: string, name: string}>  $reviews
     * @param  list<array{question: string, answer: string}>  $faq
     * @param  array<string, string>  $details  the ones of DETAILS the owner filled in, by key
     */
    public function __construct(
        public PageDesign $design,
        public array $parts,
        public ?string $tagline = null,
        public ?string $offerTitle = null,
        public ?string $offerText = null,
        public ?string $offerUntil = null,
        public array $reviews = [],
        public array $faq = [],
        public ?string $terms = null,
        public array $details = [],
    ) {}

    /**
     * The parts a layout starts with.
     *
     * @return array<string, bool>
     */
    public static function startingParts(PageDesign $design): array
    {
        $parts = array_fill_keys(self::PARTS, true);
        $parts['menu'] = $parts['prices'] = in_array($design, [PageDesign::Photo, PageDesign::Side], true);
        $parts['form'] = false;

        return $parts;
    }

    /**
     * The page a row's two columns hold.
     *
     * @param  array<array-key, mixed>  $stored
     */
    public static function of(PageDesign $design, array $stored): self
    {
        $parts = self::startingParts($design);
        $saved = is_array($stored['parts'] ?? null) ? $stored['parts'] : [];

        foreach (self::PARTS as $part) {
            if (is_bool($saved[$part] ?? null)) {
                $parts[$part] = $saved[$part];
            }
        }

        $until = self::text($stored['offer_until'] ?? null);

        return new self(
            $design,
            $parts,
            self::text($stored['tagline'] ?? null),
            self::text($stored['offer_title'] ?? null),
            self::text($stored['offer_text'] ?? null),
            $until !== null && preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $until) === 1 ? $until : null,
            array_map(fn (array $pair): array => ['text' => $pair[0], 'name' => $pair[1]], self::pairs($stored['reviews'] ?? null, 'text', 'name')),
            array_map(fn (array $pair): array => ['question' => $pair[0], 'answer' => $pair[1]], self::pairs($stored['faq'] ?? null, 'question', 'answer')),
            self::text($stored['terms'] ?? null),
            self::detailsOf($stored),
        );
    }

    /**
     * This page under another layout, as the admin's screen changes it: a part still standing where
     * its own layout starts it stands where the other one starts it, and the rest stay as chosen.
     */
    public function under(PageDesign $design): self
    {
        $from = self::startingParts($this->design);
        $to = self::startingParts($design);
        $parts = [];

        foreach ($this->parts as $part => $on) {
            $parts[$part] = $on === $from[$part] ? $to[$part] : $on;
        }

        return new self($design, $parts, $this->tagline, $this->offerTitle, $this->offerText, $this->offerUntil, $this->reviews, $this->faq, $this->terms, $this->details);
    }

    /**
     * The JSON object settings.page holds for this page.
     *
     * @return array<string, mixed>
     */
    public function stored(): array
    {
        return [
            'parts' => $this->parts,
            'tagline' => $this->tagline,
            'offer_title' => $this->offerTitle,
            'offer_text' => $this->offerText,
            'offer_until' => $this->offerUntil,
            'reviews' => $this->reviews,
            'faq' => $this->faq,
            'terms' => $this->terms,
            ...array_map($this->detail(...), array_combine(array_keys(self::DETAILS), array_keys(self::DETAILS))),
        ];
    }

    /** One of DETAILS as the owner wrote it, or null. */
    public function detail(string $key): ?string
    {
        return $this->details[$key] ?? null;
    }

    public function shows(string $part): bool
    {
        return $this->parts[$part] ?? false;
    }

    /** Whether the offer stands on a day of the tenant's clock, YYYY-MM-DD: its last day is a day of it. */
    public function offers(string $today): bool
    {
        return $this->offerTitle !== null && $this->shows('offer') && ($this->offerUntil === null || $this->offerUntil >= $today);
    }

    /**
     * The details a stored page holds, a code or a link of another shape left out, since each is
     * printed where its shape is what makes it safe.
     *
     * @param  array<array-key, mixed>  $stored
     * @return array<string, string>
     */
    private static function detailsOf(array $stored): array
    {
        $details = [];

        foreach (array_keys(self::DETAILS) as $key) {
            $value = self::text($stored[$key] ?? null);
            $shaped = match (true) {
                $value === null => false,
                $key === 'search_console' => preg_match(self::SEARCH_CONSOLE_PATTERN, $value) === 1,
                $key === 'analytics' => preg_match(self::ANALYTICS_PATTERN, $value) === 1,
                in_array($key, self::LINKS, true) => str_starts_with($value, 'https://'),
                default => true,
            };

            if ($value !== null && $shaped) {
                $details[$key] = $value;
            }
        }

        return $details;
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * The rows of a list holding both of two texts, every other row left out.
     *
     * @return list<array{0: string, 1: string}>
     */
    private static function pairs(mixed $rows, string $first, string $second): array
    {
        $pairs = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $one = is_array($row) ? self::text($row[$first] ?? null) : null;
            $other = is_array($row) ? self::text($row[$second] ?? null) : null;

            if ($one !== null && $other !== null) {
                $pairs[] = [$one, $other];
            }
        }

        return $pairs;
    }
}
