import { describe, expect, it } from 'vitest';
import { headlineOf, TITLE_MAX } from './headline';

describe('headlineOf', () => {
    it('parts the first sentence from the rest', () => {
        expect(headlineOf('The settings were not saved. Check your connection and try again.')).toEqual({
            title: 'The settings were not saved.',
            rest: 'Check your connection and try again.',
        });
    });

    it('parts a Greek sentence at a capital letter', () => {
        expect(headlineOf('\u0397 \u03ce\u03c1\u03b1 \u03ba\u03bb\u03b5\u03af\u03c3\u03c4\u03b7\u03ba\u03b5. \u0395\u03c0\u03b9\u03bb\u03ad\u03be\u03c4\u03b5 \u03ac\u03bb\u03bb\u03b7.')).toEqual({
            title: '\u0397 \u03ce\u03c1\u03b1 \u03ba\u03bb\u03b5\u03af\u03c3\u03c4\u03b7\u03ba\u03b5.',
            rest: '\u0395\u03c0\u03b9\u03bb\u03ad\u03be\u03c4\u03b5 \u03ac\u03bb\u03bb\u03b7.',
        });
    });

    it.each(['Saved.', 'Write a title, e.g. Senior stylist.', `${'a'.repeat(TITLE_MAX)}. Then more.`, ''])('gives no title to %j', (text) => {
        expect(headlineOf(text)).toBeNull();
    });
});
