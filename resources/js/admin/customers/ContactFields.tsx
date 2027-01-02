import { Fragment } from 'react';
import { Field, useFocusFirstFailing } from '@/components/ui/field';
import { TextInput } from '@/components/ui/input';
import { Notice } from '@/components/ui/notice';
import { placed } from '@/lib/strings';
import type { Customer } from './model';
import { alikeQueryOf, useOffered } from './offered';
import { type Refused, useShortPhone } from './refused';
import { useCustomers } from './words';

/*
 * The fields a customer is written down with, in the New customer dialog and on the page's Contact
 * card: a name, and a phone and an email that are each optional, the email's help saying what goes
 * unsent without one. Beneath, where somebody else has the phone or the email, a notice naming
 * them, each name a link to their page. It asks nothing and refuses nothing: two people may share
 * both, and the business knows who is who.
 */

export type Contact = { name: string; phone: string; email: string };

/** What a customer's fields start from. */
export function contactOf(customer: Customer): Contact {
    return { name: customer.name, phone: customer.phones?.[0] ?? '', email: customer.email ?? '' };
}

type Props = {
    /** What the fields' ids are spelled from, one per place. */
    id: string;
    contact: Contact;
    onChange: (contact: Contact) => void;
    /** The customer the fields are of, left out of the ones who share them; none for a new one. */
    customer?: number;
    /** The field the server refused, until it is edited. */
    refused?: Refused;
};

export function ContactFields({ id, contact, onChange, customer, refused = null }: Props) {
    const words = useCustomers();
    const alike = useOffered(alikeQueryOf(contact, customer)).customers;
    const fields = useFocusFirstFailing<HTMLDivElement>(refused);
    const phone = useShortPhone(contact.phone);
    const errorOf = (field: keyof Contact) => (refused?.field === field ? refused.sentence : null);
    const edit = (field: keyof Contact) => (event: { target: { value: string } }) => onChange({ ...contact, [field]: event.target.value });

    return (
        <div ref={fields} className="contents">
            <Field id={`${id}-name`} label={words.text('contact.name')} error={errorOf('name')}>
                {(control) => <TextInput {...control} autoComplete="off" aria-required value={contact.name} onChange={edit('name')} />}
            </Field>
            <Field id={`${id}-phone`} label={words.text('contact.phone')} error={errorOf('phone')} help={phone.short ? words.text('contact.phone_short') : undefined}>
                {(control) => <TextInput {...control} {...phone.watch} type="tel" autoComplete="off" value={contact.phone} onChange={edit('phone')} />}
            </Field>
            <Field id={`${id}-email`} label={words.text('contact.email')} error={errorOf('email')} help={contact.email.trim() === '' ? words.text('contact.email_help') : undefined}>
                {(control) => <TextInput {...control} type="email" autoComplete="off" value={contact.email} onChange={edit('email')} />}
            </Field>
            {alike.length > 0 && (
                <Notice kind={customer === undefined ? 'warning' : 'info'} className="admin-customer-alike">
                    {customer === undefined && <p>{words.text('contact.alike_title')}</p>}
                    <p className="font-medium">
                        {placed(words.text('contact.alike'), {
                            names: alike.map((each, at) => (
                                <Fragment key={each.id}>
                                    {at > 0 && ', '}
                                    <a href={`/admin/customers/${each.id}`} className="focus-ring rounded-sm font-semibold underline underline-offset-4">
                                        {each.name}
                                    </a>
                                </Fragment>
                            )),
                        })}{' '}
                        {words.text(customer === undefined ? 'contact.alike_new' : 'contact.alike_kept')}
                    </p>
                </Notice>
            )}
        </div>
    );
}
