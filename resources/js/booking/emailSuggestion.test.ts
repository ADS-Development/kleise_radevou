import { describe, expect, it } from 'vitest';
import { emailSuggestion } from './emailSuggestion';

describe('emailSuggestion', () => {
    it.each([
        ['casey@gmial.com', 'casey@gmail.com'],
        ['casey@gmail.co', 'casey@gmail.com'],
        ['casey@gmail.con', 'casey@gmail.com'],
        ['casey@gmaill.com', 'casey@gmail.com'],
        ['casey@gmail', 'casey@gmail.com'],
        ['casey@gmail.gr', 'casey@gmail.com'],
        [' Casey@YAHO.GR ', 'Casey@yahoo.gr'],
        ['casey@hotmil.com', 'casey@hotmail.com'],
    ])('offers for %s the address %s', (typed, meant) => {
        expect(emailSuggestion(typed)).toBe(meant);
    });

    it.each(['', 'casey', 'casey@', '@gmail', 'casey@gmail.com', 'casey@yahoo.gr', 'casey@ymail.com', 'casey@mail.com', 'casey@example.com', 'casey@luna.gr'])('offers nothing for %j', (typed) => {
        expect(emailSuggestion(typed)).toBeNull();
    });
});
