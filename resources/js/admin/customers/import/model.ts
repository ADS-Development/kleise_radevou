/*
 * An import of customers as the screen holds it, CustomerImportController's answers and what is
 * made of them. The file's rows stay here until the last press: the server keeps nothing of a file
 * that was not brought in.
 */

/** What a column of the file comes in as. */
export type Column = 'name' | 'surname' | 'phone' | 'email' | 'note' | 'skip';

export const COLUMNS: readonly Column[] = ['name', 'surname', 'phone', 'email', 'note', 'skip'];

export type SheetRow = { line: number; cells: string[] };

/** The file as read: its rows with their number in it, the titles' row or null, and each column's guess. */
export type Sheet = { name: string; titles: number | null; columns: Column[]; rows: SheetRow[] };

export type Person = { line: number; name: string; phone: string; email: string; note: string };

export type PersonField = Exclude<keyof Person, 'line'>;

export type RowError = { line: number; field: PersonField; code: 'name_missing' | 'name_long' | 'phone' | 'email' | 'note_long' };

/** A row who may be somebody already: a customer the business has, or an earlier row of the file. */
export type Duplicate = { line: number; customer: number | null; other_line: number | null; name: string; by: 'phone' | 'email'; same: boolean };

export type Checked = { ready: number; errors: RowError[]; duplicates: Duplicate[] };

/** What the business says of a possible duplicate. */
export type Decision = 'same' | 'two' | 'leave';

export type Decisions = Readonly<Record<number, Decision>>;

export type Brought = { id: number; added: number; matched: number; until: string | null };

export type RecentImport = { id: number; file: string; added: number; matched: number; author: string; created_at: string; until: string };

/** A row as it is sent to be written: itself, and who it is where the business said so. */
export type SentRow = Person & { customer?: number; same_line?: number };

/** The longest name and note the server takes, for their sentences: HoldBody's and CustomerNoteRequest's. */
export const MOST_OF: Partial<Record<RowError['code'], number>> = { name_long: 120, note_long: 2000 };

/** The rows that hold customers: the ones under the titles, or every one where there are none. */
export function customerRows(sheet: Sheet): SheetRow[] {
    const titles = sheet.titles;

    return titles === null ? sheet.rows : sheet.rows.filter((row) => row.line > titles);
}

export function named(columns: readonly Column[]): boolean {
    return columns.includes('name') || columns.includes('surname');
}

/** The customers the rows make under the columns chosen, a row that says nothing in them left out. */
export function peopleOf(sheet: Sheet): Person[] {
    return customerRows(sheet).flatMap((row) => {
        const cells = (column: Column) => row.cells.filter((cell, at) => sheet.columns[at] === column && cell !== '');
        const person: Person = { line: row.line, name: [...cells('name'), ...cells('surname')].join(' '), phone: cells('phone')[0] ?? '', email: cells('email')[0] ?? '', note: cells('note').join('\n') };

        return person.name + person.phone + person.email + person.note === '' ? [] : [person];
    });
}

/** What stands for a duplicate: the business's own choice, else what the check suggested. */
export function decisionOf(duplicate: Duplicate, decisions: Decisions): Decision {
    return decisions[duplicate.line] ?? (duplicate.same ? 'same' : 'two');
}

/**
 * The rows to write: those with no mistake and not left out, each the customer it was said to be.
 * A row said to be an earlier one that stays out is a customer of its own.
 */
export function sentOf(people: readonly Person[], checked: Checked, decisions: Decisions): SentRow[] {
    const wrong = new Set(checked.errors.map((error) => error.line));
    const found = new Map(checked.duplicates.map((duplicate) => [duplicate.line, duplicate]));
    const sent: SentRow[] = [];
    const lines = new Set<number>();

    for (const person of people) {
        const duplicate = found.get(person.line);
        const decision = duplicate === undefined ? 'two' : decisionOf(duplicate, decisions);

        if (wrong.has(person.line) || decision === 'leave') {
            continue;
        }

        const row: SentRow = { ...person };

        if (decision === 'same' && duplicate !== undefined) {
            if (duplicate.customer !== null) {
                row.customer = duplicate.customer;
            } else if (duplicate.other_line !== null && lines.has(duplicate.other_line)) {
                row.same_line = duplicate.other_line;
            }
        }

        lines.add(person.line);
        sent.push(row);
    }

    return sent;
}

/** A cell a spreadsheet would read as a formula is kept as text behind an apostrophe, as the server's own files are. */
function cell(text: string): string {
    const safe = /^[=+\-@\t\r]/.test(text) ? `'${text}` : text;

    return /["\n\r;,]/.test(safe) ? `"${safe.replaceAll('"', '""')}"` : safe;
}

/** Rows as a CSV's text, which Excel opens in columns: behind a byte order mark, with the separator it uses in the language. */
export function csvText(rows: readonly (readonly string[])[], language: string): string {
    const separator = language === 'el' ? ';' : ',';

    return `\u{FEFF}${rows.map((row) => row.map(cell).join(separator)).join('\r\n')}\r\n`;
}

/** The same as a file to save. */
export function csvOf(rows: readonly (readonly string[])[], language: string): Blob {
    return new Blob([csvText(rows, language)], { type: 'text/csv;charset=utf-8' });
}
