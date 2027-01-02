/*
 * The booking page's address a business's name suggests: lower case, Greek letters in the Latin
 * ones people type for them, accents dropped, anything else a single hyphen. The server's own
 * rules still judge what is sent; this only saves the typing.
 */

/** Latin for each Greek letter in code point order, alpha to omega, the final sigma in its place. */
const GREEK = ['a', 'v', 'g', 'd', 'e', 'z', 'i', 'th', 'i', 'k', 'l', 'm', 'n', 'x', 'o', 'p', 'r', 's', 's', 't', 'y', 'f', 'ch', 'ps', 'o'];

const ALPHA = 0x3b1;

/** The pairs read as one sound: omicron upsilon, and mu pi where a word starts with it. */
const OU = /\u03bf\u03c5/g;
const B = /(^|[^\u03b1-\u03c9])\u03bc\u03c0/g;

/** The longest suggestion; App\Tenancy\Slug takes longer ones, which nobody types on a phone. */
const LONGEST = 40;

export function addressFrom(name: string): string {
    return name
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(OU, 'ou')
        .replace(B, '$1b')
        .replace(/[\u03b1-\u03c9]/g, (letter) => GREEK[letter.charCodeAt(0) - ALPHA] ?? '')
        .replace(/['\u2019&.]+/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .slice(0, LONGEST)
        .replace(/^-+|-+$/g, '');
}
