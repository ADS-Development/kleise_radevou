import { detailOf } from '@/lib/download';

/*
 * The import's three questions to the server, JSON over the session: the file read, its rows
 * checked, and the rows written. An answer that is not one is the server's own sentence where it
 * worded one, else the caller's.
 */

export const IMPORT_URL = '/admin/customers/import';

export type Answer<T> = { ok: true; value: T } | { ok: false; sentence: string };

/** The session's token the framework hands in a cookie, which its router sends back by itself. */
function token(): string {
    const held = /(?:^|;\s*)XSRF-TOKEN=([^;]*)/.exec(document.cookie)?.[1];

    return held === undefined ? '' : decodeURIComponent(held);
}

export async function ask<T>(url: string, body: FormData | Record<string, unknown>, failure: string): Promise<Answer<T>> {
    const form = body instanceof FormData;

    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': token(), ...(form ? {} : { 'Content-Type': 'application/json' }) },
            credentials: 'same-origin',
            body: form ? body : JSON.stringify(body),
        });
        const answer: unknown = await response.json();

        return response.ok ? { ok: true, value: answer as T } : { ok: false, sentence: detailOf(answer) ?? failure };
    } catch {
        return { ok: false, sentence: failure };
    }
}
