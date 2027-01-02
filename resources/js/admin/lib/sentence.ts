import type { ShellWords } from './strings';

/*
 * The one sentence an admin screen shows for a refusal, resolved in one order: a non-blank
 * detail, otherwise the machine message, otherwise a plain error's own message, otherwise a fixed
 * fallback, the shell's, read from the strings the caller hands in. Every validation failure
 * carries the same machine code and puts the real per-field sentence in detail, so the machine
 * half alone would report invalid_request for every bad field on every form.
 *
 * A plain error's message is the same field as the machine message, read in the same place, so an
 * error object that also carries an envelope's detail still answers with the detail.
 *
 * A session that ended meanwhile is the one refusal the screen words itself: the envelope's own
 * sentence tells a stranger to sign in, and the person here has to hear that their typing is kept.
 * The other is no answer at all, which a fetch reports as a TypeError worded by the browser, in
 * English and for a developer.
 */

/** What a press that arrived signed out says, a key of the shell's section: the page stays as it is, so what was typed is kept. */
export const SIGNED_OUT_SENTENCE = 'toaster.signed_out';

/** What a request that got no answer says, a key of the shell's section. */
export const OFFLINE_SENTENCE = 'toaster.offline';

/** The fallback, a key of the shell's section. */
export const FALLBACK_SENTENCE = 'toaster.fallback';

function said(value: unknown): string | null {
    return typeof value === 'string' && value.trim() !== '' ? value : null;
}

function field(value: unknown, name: string): unknown {
    return typeof value === 'object' && value !== null ? (value as Record<string, unknown>)[name] : undefined;
}

/** Whether an error's envelope says that the caller is not signed in. */
export function isSignedOut(error: unknown): boolean {
    return field(error, 'code') === 'unauthenticated';
}

export function sentenceOf(error: unknown, shell: ShellWords): string {
    if (isSignedOut(error)) {
        return shell.text(SIGNED_OUT_SENTENCE);
    }

    if (error instanceof TypeError && field(error, 'data') === undefined) {
        return shell.text(OFFLINE_SENTENCE);
    }

    return said(field(field(error, 'data'), 'detail')) ?? said(field(error, 'message')) ?? shell.text(FALLBACK_SENTENCE);
}
