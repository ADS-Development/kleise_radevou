import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useShell } from '@/lib/strings';
import { owningFailure } from '@/lib/visits';
import { type ClosureAdd, useClosureAdd } from '@/staff/BookingsInside';
import { useToasts } from '@/toast/toasts';

/*
 * The one write of a Shifts modal, the day editor's and the pattern editor's: a write starts only
 * while none is in flight, and the action in flight is what the modal reads to mark its pressed
 * control busy and to hold the others, Cancel, Escape and a backdrop press among them. Nothing is
 * optimistic: the server's answer closes the modal, the redirect back redrawing the page from its
 * props, and a refusal is the envelope's sentence, else the modal's own, as an error toast, the
 * modal kept open with what was entered. Hours that would leave bookings outside them are refused
 * with the list, which the modal then shows in its place (asking, drawn by ChangeDialog): Back
 * returns to what was entered, and an answer saves the same hours again and closes the modal, once
 * the bookings to move are done with where that was the answer.
 */

/** What a write sends: one date's hours or a pattern put, or a date's own hours deleted. */
type Hours = { method: 'put' | 'delete'; path: string; body: Parameters<typeof router.put>[1] & Record<string, unknown> };

type ShiftWrite<A extends string> = {
    /** The action in flight, or null while none is. */
    pending: A | null;
    write: (action: A, hours: Hours) => void;
    /** The bookings the hours would leave outside them, as their dialog reads them. */
    asking: ClosureAdd;
};

/** The modal's write, its refusal worded `notSaved` where the server worded none, `onClose` run on success. */
export function useShiftWrite<A extends string>(notSaved: string, onClose: () => void): ShiftWrite<A> {
    const shell = useShell();
    const toasts = useToasts();
    const [pending, setPending] = useState<A | null>(null);

    const refused = (sentence: string | null) => toasts.push('error', sentence ?? notSaved);
    const answers = useClosureAdd((failure) => refused(failure.sentence), 'hours');
    const landed = (toMove: boolean) => {
        if (!toMove) {
            onClose();
        }
    };

    const write = (action: A, hours: Hours) => {
        if (pending !== null) {
            return;
        }

        const owned = owningFailure((failure, carried) => {
            if (!answers.take(failure, carried, { ...hours, onAdded: landed })) {
                refused(failure.sentence);
            }
        }, shell);
        const options = {
            preserveState: true,
            preserveScroll: true,
            onStart: () => {
                setPending(action);
                owned.onStart();
            },
            onSuccess: () => onClose(),
            onFinish: () => {
                setPending(null);
                owned.onFinish();
            },
        };

        if (hours.method === 'delete') {
            router.delete(hours.path, options);
        } else {
            router.put(hours.path, hours.body, options);
        }
    };

    const done = () => {
        answers.done();
        onClose();
    };

    return { pending, write, asking: { ...answers, done } };
}
