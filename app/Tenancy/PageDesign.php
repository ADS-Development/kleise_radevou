<?php

declare(strict_types=1);

namespace App\Tenancy;

/**
 * The layout of a tenant's business page: one lowercase word on the settings row, the cases of
 * the column's CHECK in the same order, which TenantSchemaTest holds equal. Every layout is one
 * page of the same parts in the same type, buttons and theme; only their place differs.
 *
 * Classic is the page as it always was, the default: the title, the photo grid and the flow first.
 * Photo opens with the cover across the window and reads as a site, the flow further down. Side
 * keeps the business's details in a card beside the flow.
 */
enum PageDesign: string
{
    case Classic = 'classic';
    case Photo = 'photo';
    case Side = 'side';

    /** The layout every tenant starts on, the column's default. */
    public const self DEFAULT = self::Classic;

    /**
     * The three words, the CHECK's list in order.
     *
     * @return list<string>
     */
    public static function words(): array
    {
        return array_map(fn (self $design): string => $design->value, self::cases());
    }

    /** The layout a stored word names; a missing, unknown or misshapen word reads as classic. */
    public static function read(mixed $word): self
    {
        return (is_string($word) ? self::tryFrom($word) : null) ?? self::DEFAULT;
    }

    /**
     * The page's parts in the order this layout stacks them, each the name of its view under
     * booking/sections. The photo layout's opening and the side layout's card stand outside the
     * stack; the card holds the hours and the address, so its stack has no visit.
     *
     * @return list<string>
     */
    public function stack(): array
    {
        return match ($this) {
            self::Classic => ['intro', 'offer', 'flow', 'prices', 'team', 'about', 'photos', 'reviews', 'faq', 'visit', 'form'],
            self::Photo => ['about', 'offer', 'prices', 'team', 'photos', 'flow', 'reviews', 'faq', 'visit', 'form'],
            self::Side => ['offer', 'flow', 'prices', 'about', 'team', 'photos', 'reviews', 'faq', 'form'],
        };
    }
}
