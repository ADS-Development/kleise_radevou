import { useState } from 'react';
import type { Failure } from '@/lib/visits';
import { digitsOf, WHOLE_PHONE } from './offered';

/*
 * What is wrong with a customer's fields, said beside the field it is about wherever they are
 * written: the server's refusal of one of them, and a phone too short to be whole, which is a
 * line to check and refuses nothing.
 */

/** A refusal one of the three fields answers, and its sentence. */
export type Refused = { field: 'name' | 'phone' | 'email'; sentence: string } | null;

const FIELDS = { customer_name: 'name', customer_phone: 'phone', customer_email: 'email' } as const;

/** The refusal beside its field, or null where it is about none of them and belongs in a toast. */
export function refusedOf({ field, sentence }: Failure): Refused {
    return sentence !== null && field !== null && field in FIELDS ? { field: FIELDS[field as keyof typeof FIELDS], sentence } : null;
}

/** Whether a phone stands too short, once the field is left, so nobody is told so while typing it. */
export function useShortPhone(phone: string): { short: boolean; watch: { onFocus: () => void; onBlur: () => void } } {
    const [typing, setTyping] = useState(false);

    return { short: !typing && phone.trim() !== '' && digitsOf(phone) < WHOLE_PHONE, watch: { onFocus: () => setTyping(true), onBlur: () => setTyping(false) } };
}
