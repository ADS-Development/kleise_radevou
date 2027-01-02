import { describe, expect, it } from 'vitest';
import { type Checked, csvText, type Duplicate, peopleOf, type Person, sentOf, type Sheet } from './model';

/*
 * What the screen makes of a file: the customers its columns name, and the rows sent once each
 * possible duplicate is decided.
 */

const SHEET: Sheet = {
    name: 'pelates.xlsx',
    titles: 2,
    columns: ['surname', 'name', 'phone', 'phone', 'note', 'note', 'skip'],
    rows: [
        { line: 1, cells: ['My shop', '', '', '', '', '', ''] },
        { line: 2, cells: ['Surname', 'Name', 'Mobile', 'Home', 'Notes', 'Allergies', 'Code'] },
        { line: 3, cells: ['Pappas', 'Marios', '', '2100000000', 'Short', 'Ammonia', '00318'] },
        { line: 4, cells: ['', '', '', '', '', '', '00319'] },
    ],
};

const person = (line: number): Person => ({ line, name: `Customer ${String(line)}`, phone: '', email: '', note: '' });

const duplicate = (line: number, patch: Partial<Duplicate>): Duplicate => ({ line, customer: null, other_line: null, name: 'Anna', by: 'phone', same: false, ...patch });

describe('the customers of a file', () => {
    it('joins a name and a surname, takes the first phone that says something, and every note', () => {
        expect(peopleOf(SHEET)).toEqual([{ line: 3, name: 'Marios Pappas', phone: '2100000000', email: '', note: 'Short\nAmmonia' }]);
    });

    it('takes every row where none holds titles', () => {
        expect(peopleOf({ ...SHEET, titles: null }).map((one) => one.line)).toEqual([1, 2, 3]);
    });
});

describe('the rows sent', () => {
    const people = [person(2), person(3), person(4), person(5)];
    const checked: Checked = { ready: 1, errors: [{ line: 5, field: 'phone', code: 'phone' }], duplicates: [duplicate(3, { customer: 12, same: true }), duplicate(4, { other_line: 3 })] };

    it('leave a mistake out, take each suggestion, and never join where only a phone is shared', () => {
        expect(sentOf(people, checked, {})).toEqual([person(2), { ...person(3), customer: 12 }, person(4)]);
    });

    it('follow what was chosen, and keep a row whose other one is left out as a customer of its own', () => {
        expect(sentOf(people, checked, { 4: 'same' })[2]).toEqual({ ...person(4), same_line: 3 });
        expect(sentOf(people, checked, { 3: 'leave', 4: 'same' })).toEqual([person(2), person(4)]);
    });
});

it('writes a file Excel opens in columns, a phone with a plus kept as text', () => {
    expect(csvText([['Anna "A"', '+30 690']], 'el')).toBe('\u{FEFF}"Anna ""A""";\'+30 690\r\n');
    expect(csvText([['Anna "A"', '+30 690']], 'en')).toBe('\u{FEFF}"Anna ""A""",\'+30 690\r\n');
});
