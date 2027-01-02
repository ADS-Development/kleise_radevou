import { describe, expect, it } from 'vitest';
import { addressFrom } from './address';

describe('addressFrom', () => {
    it.each([
        ['Luna Studio', 'luna-studio'],
        ["Nick's Barber & Co.", 'nicks-barber-co'],
        // Koureio Gonia, with its accents; Bampis; Kommotirio tou Psychari, with a final sigma's word.
        ['\u039a\u03bf\u03c5\u03c1\u03b5\u03af\u03bf \u0393\u03c9\u03bd\u03af\u03b1', 'koureio-gonia'],
        ['\u039c\u03c0\u03ac\u03bc\u03c0\u03b7\u03c2', 'bampis'],
        ['\u03a8\u03c5\u03c7\u03ae', 'psychi'],
        ['  --  ', ''],
        ['', ''],
        ['a'.repeat(39) + ' bc', 'a'.repeat(39)],
    ])('reads %s as %s', (name, address) => {
        expect(addressFrom(name)).toBe(address);
    });
});
