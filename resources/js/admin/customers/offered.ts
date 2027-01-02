import { useEffect, useState } from 'react';

/*
 * The customers a few letters or digits could mean, and the ones who already have a phone or an
 * email: GET /admin/api/customers, JSON over the session, asked while the business types. The
 * question is held a moment, so a word typed is one request and not one a letter, and an answer to
 * a question no longer asked is dropped. An answer of another shape, or none, is an error the place
 * words for itself.
 */

/** A customer as offered: what tells one from another. */
export type Offered = { id: number; name: string; email: string | null; phone: string | null; last_visit: string | null; blocked: boolean };

type Answer = { kind: 'idle' | 'loading' | 'error' | 'ready'; customers: Offered[] };

const OFFERED_URL = '/admin/api/customers';

/** How long the typing rests before the question is asked. */
export const REST_MS = 250;

/** The fewest digits a phone is looked up by once it is written whole, the server's own floor. */
export const WHOLE_PHONE = 8;

/** The fewest characters a search is asked from, the server's own floor. */
const SEARCHED_FROM = 2;

const IDLE: Answer = { kind: 'idle', customers: [] };

export function digitsOf(text: string): number {
    return text.replace(/\D/g, '').length;
}

/** The question a search asks, or null where too little is typed to ask. */
export function searchQueryOf(search: string): string | null {
    return search.trim().length < SEARCHED_FROM ? null : new URLSearchParams({ search: search.trim() }).toString();
}

/** The question who already has a phone or an email, or null while neither is whole. */
export function alikeQueryOf({ phone, email }: { phone: string; email: string }, except?: number): string | null {
    const query = new URLSearchParams();

    if (digitsOf(phone) >= WHOLE_PHONE) {
        query.set('phone', phone.trim());
    }

    if (/^\S+@\S+\.\S+$/.test(email.trim())) {
        query.set('email', email.trim());
    }

    if (query.size === 0) {
        return null;
    }

    if (except !== undefined) {
        query.set('except', String(except));
    }

    return query.toString();
}

function offeredOf(answer: unknown): Offered[] | null {
    const customers: unknown = typeof answer === 'object' && answer !== null ? (answer as { customers?: unknown }).customers : undefined;

    return Array.isArray(customers) ? (customers as Offered[]) : null;
}

export function useOffered(query: string | null): Answer {
    const [answer, setAnswer] = useState<Answer>(IDLE);

    useEffect(() => {
        if (query === null) {
            setAnswer(IDLE);

            return undefined;
        }

        let current = true;
        setAnswer({ kind: 'loading', customers: [] });

        const rest = setTimeout(() => {
            fetch(`${OFFERED_URL}?${query}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                .then(async (response): Promise<Offered[] | null> => (response.ok ? offeredOf(await response.json()) : null))
                .catch(() => null)
                .then((customers) => {
                    if (current) {
                        setAnswer(customers === null ? { kind: 'error', customers: [] } : { kind: 'ready', customers });
                    }
                });
        }, REST_MS);

        return () => {
            current = false;
            clearTimeout(rest);
        };
    }, [query]);

    return answer;
}
