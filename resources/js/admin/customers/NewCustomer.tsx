import { router } from '@inertiajs/react';
import { useState } from 'react';
import { UserPlus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Modal } from '@/components/ui/modal';
import { useOneWrite } from '@/lib/one-write';
import { type Contact, ContactFields } from './ContactFields';
import { type Refused, refusedOf } from './refused';
import { useCustomers } from './words';

/*
 * The Customers list's New customer: a button and the dialog it opens, the contact fields and Add
 * customer, held until there is a name. It posts to the list's own route, and the server lands on
 * the new customer's page with its flash. A refusal is its sentence in an error toast with what was
 * typed kept. Each opening starts empty.
 */

const EMPTY: Contact = { name: '', phone: '', email: '' };

export function NewCustomer() {
    const words = useCustomers();
    const write = useOneWrite({ add: words.text('contact.adding') });
    const [contact, setContact] = useState<Contact | null>(null);
    const [refused, setRefused] = useState<Refused>(null);
    const edit = (next: Contact) => {
        setRefused(null);
        setContact(next);
    };
    const close = () => write.inFlight === null && setContact(null);

    const add = () =>
        contact !== null &&
        contact.name.trim() !== '' &&
        write.visit(
            'add',
            (failure) => {
                const at = refusedOf(failure);
                setRefused(at);

                return at === null ? (failure.sentence ?? words.text('contact.error')) : null;
            },
            () => setContact(null),
            (options) => router.post('/admin/customers', { customer_name: contact.name, customer_email: contact.email, customer_phone: contact.phone }, options),
        );

    return (
        <>
            <Button variant="primary" className="admin-customers-new" icon={<UserPlus />} onClick={() => edit(EMPTY)}>
                {words.text('page.new')}
            </Button>
            <Modal
                open={contact !== null}
                title={words.text('contact.new_title')}
                className="admin-new-customer max-w-[32rem]"
                onClose={close}
                busy={write.inFlight !== null}
                footer={
                    <>
                        <Button disabled={write.inFlight !== null} onClick={close}>
                            {words.text('contact.cancel')}
                        </Button>
                        <Button variant="primary" className="admin-new-customer__add" disabled={(contact?.name ?? '').trim() === ''} busy={write.inFlight === 'add'} busyLabel={words.text('contact.adding')} onClick={add}>
                            {words.text('contact.add')}
                        </Button>
                    </>
                }
            >
                <form
                    className="flex flex-col gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        add();
                    }}
                >
                    {contact !== null && <ContactFields id="new-customer" contact={contact} onChange={edit} refused={refused} />}
                    <button type="submit" hidden />
                </form>
            </Modal>
        </>
    );
}
