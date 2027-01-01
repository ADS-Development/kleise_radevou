import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useOneWrite } from '@/lib/one-write';
import { type Contact, ContactFields } from './ContactFields';
import type { Customer } from './model';
import { useCustomers } from './words';

/*
 * A customer's Contact card: the name, the phone and the email as the business knows them, and
 * Save, held until there is a name, which puts the three whole to the customer's contact route,
 * PUT {page}/contact. An address learned later goes here and the history stays. A refusal is the
 * server's sentence in an error toast with what was typed kept. Nothing is optimistic: the page's
 * head reads the server's answer, which the page mounts this card afresh on.
 */

/** What the card's fields start from. */
export function contactOf(customer: Customer): Contact {
    return { name: customer.name, phone: customer.phones?.[0] ?? '', email: customer.email ?? '' };
}

export function CustomerContactCard({ customer }: { customer: Customer }) {
    const words = useCustomers();
    const write = useOneWrite({ save: words.text('contact.saving') });
    const [contact, setContact] = useState(() => contactOf(customer));

    const save = () =>
        write.visit(
            'save',
            (failure) => failure.sentence ?? words.text('contact.error'),
            () => undefined,
            (options) => router.put(`${customer.url}/contact`, { customer_name: contact.name, customer_email: contact.email, customer_phone: contact.phone }, options),
        );

    return (
        <Card className="admin-card admin-customer-contact flex flex-col gap-3" aria-labelledby="customer-contact-head">
            <h2 id="customer-contact-head" className="text-card-title">
                {words.text('contact.title')}
            </h2>
            <ContactFields id="customer-contact" contact={contact} onChange={setContact} customer={customer.id} />
            <div>
                <Button variant="primary" className="admin-customer-contact__save" disabled={contact.name.trim() === ''} busy={write.inFlight === 'save'} busyLabel={words.text('contact.saving')} onClick={save}>
                    {words.text('contact.save')}
                </Button>
            </div>
        </Card>
    );
}
