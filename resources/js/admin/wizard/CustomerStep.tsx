import { useState } from 'react';
import { UserRound } from 'lucide-react';
import { Initials } from '@/components/initials';
import { Button } from '@/components/ui/button';
import { CHOICE_CARD } from '@/components/ui/check-card';
import { Field, HelpLine } from '@/components/ui/field';
import { TextInput } from '@/components/ui/input';
import { Notice } from '@/components/ui/notice';
import { SearchField } from '@/components/ui/search-field';
import { type Offered, searchQueryOf, useOffered } from '@/customers/offered';
import type { WizardKey, WizardWords } from '@/customers/words';
import { formatInstantDay, type TenantClock } from '@/lib/format';
import { useShell } from '@/lib/strings';
import { cn } from '@/lib/utils';
import { answerWho, editCustomer, pickCustomer, startable, startCustomer, type State, unpickCustomer, type WhoIs, whoOf } from './model';

/*
 * The wizard's last step: who the booking is for. First a search of the customers the business has,
 * by name or by phone, the last four digits enough, each answer a button that picks them; beneath,
 * the name, the phone and the email, filled by the pick or written for somebody new. Only the name
 * is asked for: a customer on the phone may have no email, and a line then says what they will not
 * receive, so the time is said aloud.
 *
 * A picked customer is named above the fields, which stay editable: what is written there goes on
 * this booking, and the booking goes to that customer. Where a new customer's phone or email is
 * already somebody's, the step asks who they are and never joins two people on its own: a shared
 * phone starts at another customer, a parent and a child often having one, and a shared email at
 * the customer who has it, as the booking page takes it. The answers stand as cards on the check
 * card's look, each a native radio, so the arrow keys move the choice.
 */

type Props = {
    state: State;
    /** The customers who already have the phone or the email written, for a new customer. */
    alike: readonly Offered[];
    clock: TenantClock;
    onChange: (state: State) => void;
    words: WizardWords;
};

const FIELDS: readonly [keyof State['customer'], WizardKey, string, string][] = [
    ['name', 'fields.name', 'text', '@sm/customer:col-span-2'],
    ['phone', 'fields.phone', 'tel', ''],
    ['email', 'fields.email', 'email', ''],
];

/** A customer offered by the search, a button the whole row wide. */
const HIT = 'admin-wizard-hit focus-ring flex w-full min-w-0 items-center gap-3 rounded-notice px-3 py-2.5 text-start hover:bg-muted';

/** What tells a customer from another of the same name: the phone, or the email where there is none, and the last visit. */
function factsOf(customer: Offered, clock: TenantClock, words: WizardWords): string {
    const visit = customer.last_visit === null ? null : words.text('find.last_visit', { date: formatInstantDay(customer.last_visit, clock) });

    return [customer.phone ?? customer.email, visit].filter((fact) => fact !== null).join(', ');
}

function Find({ state, clock, onChange, words }: Omit<Props, 'alike'>) {
    const [search, setSearch] = useState('');
    const found = useOffered(searchQueryOf(search));
    const typed = search.trim();

    return (
        <div className="admin-wizard-find flex flex-col gap-2">
            <SearchField id="wizard-customer-search" label={words.text('find.label')} className="admin-wizard-search" value={search} autoComplete="off" onChange={(event) => setSearch(event.target.value)} />
            <HelpLine role="status">{words.text(found.kind === 'error' ? 'find.error' : found.kind === 'ready' && found.customers.length === 0 ? 'find.none' : 'find.help')}</HelpLine>
            {found.customers.length > 0 && (
                <ul className="admin-wizard-hits flex flex-col rounded-notice p-1 ring-[1.5px] ring-border">
                    {found.customers.map((customer) => (
                        <li key={customer.id}>
                            <button type="button" className={HIT} value={customer.id} onClick={() => onChange(pickCustomer(state, customer))}>
                                <Initials name={customer.name} size="person" />
                                <span className="flex min-w-0 flex-1 flex-col">
                                    <span className="text-body font-semibold wrap-anywhere">{customer.name}</span>
                                    <span className="text-small wrap-anywhere text-muted-foreground tabular-nums">{factsOf(customer, clock, words)}</span>
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            {startable(search) && (
                <div>
                    <Button
                        className="admin-wizard-use h-auto min-h-11 whitespace-normal"
                        onClick={() => {
                            onChange(startCustomer(state, typed));
                            setSearch('');
                        }}
                    >
                        {words.text('find.use', { typed })}
                    </Button>
                </div>
            )}
        </div>
    );
}

function WhoIsIt({ state, alike, clock, onChange, words }: Props) {
    const who = whoOf(state, alike);
    const email = state.customer.email.trim().toLowerCase();
    const byEmail = alike.some((customer) => email !== '' && customer.email?.toLowerCase() === email);
    const answers: { value: WhoIs; name: string; line: string }[] = [
        { value: 'other', name: words.text('same.other'), line: words.text('same.other_help') },
        ...alike.map((customer) => ({ value: customer.id, name: words.text('same.is', { name: customer.name }), line: [factsOf(customer, clock, words), words.text('same.is_help')].filter((part) => part !== '').join('. ') })),
    ];

    return (
        <fieldset className="admin-wizard-same flex min-w-0 flex-col gap-2.5 rounded-notice border border-attention-line bg-attention-soft p-4">
            <legend className="contents">
                <span className="block font-display text-body font-semibold text-attention-ink">{words.text(byEmail ? 'same.email_title' : 'same.phone_title')}</span>
            </legend>
            <p className="text-body-sm text-attention-ink">{words.text('same.help')}</p>
            {answers.map(({ value, name, line }) => (
                <label key={value} className={cn(CHOICE_CARD, 'bg-card has-checked:bg-card has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary')}>
                    <input type="radio" name="wizard-customer-who" className="size-4.5 shrink-0 accent-primary" value={value} checked={who === value} onChange={() => onChange(answerWho(state, value))} />
                    <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                        <span className="text-body font-semibold wrap-anywhere">{name}</span>
                        <span className="text-small wrap-anywhere text-muted-foreground">{line}</span>
                    </span>
                </label>
            ))}
        </fieldset>
    );
}

export function CustomerStep({ state, alike, clock, onChange, words }: Props) {
    const shell = useShell();

    return (
        <div className="admin-wizard-customer @container/customer flex max-w-[36rem] min-w-0 flex-col gap-4">
            {state.picked === null ? (
                <Find state={state} clock={clock} onChange={onChange} words={words} />
            ) : (
                <div className="admin-wizard-picked flex flex-wrap items-center gap-3 rounded-notice bg-muted px-4 py-3">
                    <UserRound aria-hidden="true" className="size-4.5 shrink-0 text-primary-deep" />
                    <p className="min-w-0 flex-1 basis-48 text-body-sm font-semibold wrap-anywhere">{words.text('picked', { name: state.picked.name })}</p>
                    <Button size="small" className="admin-wizard-unpick" onClick={() => onChange(unpickCustomer(state))}>
                        {words.text('unpick')}
                    </Button>
                </div>
            )}
            <h3 className="font-display text-body font-semibold">{words.text('details')}</h3>
            <div className="grid min-w-0 grid-cols-1 gap-3 @sm/customer:grid-cols-2">
                {FIELDS.map(([field, label, type, span]) => (
                    <Field key={field} id={`wizard-customer-${field}`} label={words.text(label)} className={span}>
                        {(control) => (
                            <TextInput
                                {...control}
                                type={type}
                                className={`admin-wizard-${field}`}
                                value={state.customer[field]}
                                autoComplete="off"
                                aria-required={field === 'name' ? true : undefined}
                                onChange={(event) => onChange(editCustomer(state, field, event.target.value))}
                            />
                        )}
                    </Field>
                ))}
            </div>
            {alike.length > 0 && <WhoIsIt state={state} alike={alike} clock={clock} onChange={onChange} words={words} />}
            {state.customer.email.trim() === '' && (
                <Notice kind="info" className="admin-wizard-no-email">
                    {words.text('no_email')}
                </Notice>
            )}
            <HelpLine className="admin-wizard-source">{words.text('source_note', { source: shell.text('shared.sources.admin') })}</HelpLine>
        </div>
    );
}
