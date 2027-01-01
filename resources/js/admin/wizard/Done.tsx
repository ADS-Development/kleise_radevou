import { useEffect, useRef } from 'react';
import { HelpLine } from '@/components/ui/field';
import type { WizardWords } from '@/customers/words';
import { formatAmount, type TenantClock } from '@/lib/format';
import { daySaid, listOf } from '@/lib/names';
import { parseDay } from '../../booking/time';
import { type Catalog, chosenServices, lengthLabel, spanMinutes, type State, timeLabel, totalOf } from './model';

/*
 * What the wizard shows once the booking is made: the sentence to say to the customer before the
 * phone goes down, the day, the time, the services, the member where one was chosen, and how long
 * to keep free; then who was booked, and for a customer with no email how to send it in writing.
 * It takes the focus as it lands, since the button that was pressed has gone.
 */

/** The sentence said on the phone. A member left to the application is not named, as the wizard is not told who. */
export function saidOf(state: State, catalog: Catalog, clock: TenantClock, granularity: number, words: WizardWords): string {
    const { year, month, day } = parseDay(state.day);
    const staff = [...new Set(state.segments.map((segment) => catalog.staff.find((member) => member.id === segment.staff)?.name ?? null))];
    const named = staff.filter((name) => name !== null);
    const slots = {
        day: daySaid(year, month, day, words.language),
        time: state.slot === null ? '' : timeLabel(state.slot, clock),
        services: listOf(
            chosenServices(state, catalog).map((service) => service.name),
            words.language,
        ),
        length: lengthLabel(spanMinutes(state, catalog, granularity), words),
    };

    return named.length === staff.length ? words.text('done.say_staff', { ...slots, staff: listOf(named, words.language) }) : words.text('done.say', slots);
}

type Props = { state: State; catalog: Catalog; said: string; copied: string | null; words: WizardWords };

export function Done({ state, catalog, said, copied, words }: Props) {
    const landed = useRef<HTMLDivElement>(null);
    const total = totalOf(state, catalog);
    const { name, phone, email } = state.customer;
    const bare = email.trim() === '';

    useEffect(() => landed.current?.focus(), []);

    return (
        <div ref={landed} tabIndex={-1} className="admin-wizard-done flex flex-col gap-4 outline-none">
            <section className="flex flex-col gap-2 rounded-inner bg-accent px-5.5 py-5" aria-labelledby="wizard-done-say">
                <h3 id="wizard-done-say" className="text-body font-bold">
                    {words.text('done.say_title')}
                </h3>
                <p className="admin-wizard-done__say font-display text-dialog-title wrap-anywhere select-text">{said}</p>
            </section>
            <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-1">
                <p className="admin-wizard-done__who min-w-0 text-body wrap-anywhere">
                    <b>{name.trim()}</b>
                    <span className="block text-small text-muted-foreground">{[phone.trim(), bare ? words.text('done.no_email') : email.trim()].filter((fact) => fact !== '').join(', ')}</span>
                </p>
                {total !== null && <b className="text-body tabular-nums">{formatAmount(total.minor, total.currency, words.locale)}</b>}
            </div>
            {bare && <HelpLine>{words.text('done.written')}</HelpLine>}
            <p role="status" className="admin-wizard-done__copied text-small text-muted-foreground empty:hidden">
                {copied}
            </p>
        </div>
    );
}
