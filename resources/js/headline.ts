/*
 * A notice's short title apart from what follows it. Every notice in lang/ that says something did
 * not happen opens with a short sentence saying what, and goes on to what to do next, so the first
 * sentence is the title and no second key, and no second field on the wire, has to carry it. The
 * text is never changed, only parted: the title and the rest, with a space between, are the
 * sentence as it was written, which is what a screen reader hears.
 *
 * A notice of one sentence has no title, and neither has one whose first sentence is long. A full
 * stop inside an abbreviation, e.g. or its Greek twin, ends nothing.
 */

export interface Headline {
    readonly title: string;
    readonly rest: string;
}

/** The longest first sentence that still reads as a title, in characters. */
export const TITLE_MAX = 60;

const SENTENCE_END = /[.!?;](?=\s+\p{Lu})/gu;

const ABBREVIATION = /\.\p{L}+\.$/u;

export function headlineOf(text: string): Headline | null {
    for (const end of text.matchAll(SENTENCE_END)) {
        const title = text.slice(0, end.index + 1);

        if (title.length > TITLE_MAX) {
            return null;
        }

        if (!ABBREVIATION.test(title)) {
            return { title, rest: text.slice(title.length).trimStart() };
        }
    }

    return null;
}
