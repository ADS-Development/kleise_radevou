import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Merge } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { CHOICE_CARD } from '@/components/ui/check-card';
import { HelpLine } from '@/components/ui/field';
import { Modal } from '@/components/ui/modal';
import { Notice } from '@/components/ui/notice';
import { SearchField } from '@/components/ui/search-field';
import { useOneWrite } from '@/lib/one-write';
import { cn } from '@/lib/utils';
import { contactOf } from './ContactFields';
import { Hits } from './Hits';
import type { Customer } from './model';
import { alikeQueryOf, type Offered, searchQueryOf, useOffered } from './offered';
import { useCustomers } from './words';

/*
 * Joining another card of the same person to this one, from the Contact card. The dialog opens on
 * whoever already has this customer's phone or email, the ones most likely meant, and a search
 * finds any other. With one picked it asks the one thing only the business knows, whose name,
 * phone and email stay, and says what moves and that it cannot be undone. This page's customer is
 * the one that stays, so its address does not change. Nothing is optimistic: a refusal is its
 * sentence in an error toast with the dialog as it stood.
 */

type Details = 'this' | 'other';

function factsOf({ phone, email }: { phone: string | null; email: string | null }): string {
    return [phone, email].filter((fact) => fact !== null && fact !== '').join(', ');
}

export function CustomerMerge({ customer }: { customer: Customer }) {
    const words = useCustomers();
    const write = useOneWrite({ merge: words.text('merge.merging') });
    const [open, setOpen] = useState(false);
    const [search, setSearch] = useState('');
    const [other, setOther] = useState<Offered | null>(null);
    const [details, setDetails] = useState<Details>('this');
    const contact = contactOf(customer);
    const asked = search.trim() === '' ? alikeQueryOf(contact, customer.id) : searchQueryOf(search);
    const found = useOffered(open && other === null ? asked : null);
    const customers = found.customers.filter((each) => each.id !== customer.id);
    const none = search.trim() !== '' && found.kind === 'ready' && customers.length === 0;

    const start = () => {
        setSearch('');
        setOther(null);
        setDetails('this');
        setOpen(true);
    };

    const close = () => write.inFlight === null && setOpen(false);

    const merge = () =>
        other !== null &&
        write.visit(
            'merge',
            (failure) => failure.sentence ?? words.text('merge.error'),
            () => setOpen(false),
            (options) => router.post(`${customer.url}/merge`, { other: other.id, details }, options),
        );

    return (
        <>
            <Button className="admin-customer-merge__open" icon={<Merge />} onClick={start}>
                {words.text('merge.open')}
            </Button>
            <Modal
                open={open}
                title={words.text('merge.title')}
                className="admin-customer-merge max-w-[36rem]"
                onClose={close}
                busy={write.inFlight !== null}
                footer={
                    <>
                        <Button disabled={write.inFlight !== null} onClick={close}>
                            {words.text('merge.cancel')}
                        </Button>
                        <Button variant="primary" className="admin-customer-merge__confirm" disabled={other === null} busy={write.inFlight === 'merge'} busyLabel={words.text('merge.merging')} onClick={merge}>
                            {words.text('merge.confirm')}
                        </Button>
                    </>
                }
            >
                {other === null ? (
                    <div className="flex flex-col gap-2">
                        <SearchField id="customer-merge-search" label={words.text('merge.search')} value={search} autoComplete="off" onChange={(event) => setSearch(event.target.value)} />
                        <HelpLine role="status">{words.text(found.kind === 'error' ? 'merge.search_error' : none ? 'merge.none' : 'merge.help')}</HelpLine>
                        {customers.length > 0 && <Hits customers={customers} factsOf={(each) => factsOf(each) || words.text('merge.no_contact')} onPick={setOther} />}
                    </div>
                ) : (
                    <div className="flex flex-col gap-4">
                        <div className="flex flex-wrap items-center gap-3 rounded-notice bg-muted px-4 py-3">
                            <p className="min-w-0 flex-1 basis-48 text-body-sm font-semibold wrap-anywhere">{words.text('merge.picked', { name: other.name })}</p>
                            <Button size="small" className="admin-customer-merge__change" disabled={write.inFlight !== null} onClick={() => setOther(null)}>
                                {words.text('merge.change')}
                            </Button>
                        </div>
                        <fieldset className="flex min-w-0 flex-col gap-2.5" disabled={write.inFlight !== null}>
                            <legend className="mb-2.5 font-display text-body font-semibold">{words.text('merge.details')}</legend>
                            {(
                                [
                                    ['this', contact.name, factsOf(contact)],
                                    ['other', other.name, factsOf(other)],
                                ] as const
                            ).map(([value, name, facts]) => (
                                <label key={value} className={cn(CHOICE_CARD, 'has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary')}>
                                    <input type="radio" name="customer-merge-details" className="size-4.5 shrink-0 accent-primary" value={value} checked={details === value} onChange={() => setDetails(value)} />
                                    <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                                        <span className="text-body font-semibold wrap-anywhere">{name}</span>
                                        <span className="text-small wrap-anywhere text-muted-foreground">{facts === '' ? words.text('merge.no_contact') : facts}</span>
                                    </span>
                                </label>
                            ))}
                        </fieldset>
                        <p className="text-body-sm text-muted-foreground">{words.text('merge.what')}</p>
                        {(customer.blocked || other.blocked) && (
                            <Notice kind="warning" className="admin-customer-merge__blocked">
                                {words.text('merge.blocked')}
                            </Notice>
                        )}
                        <Notice kind="warning">{words.text('merge.undone')}</Notice>
                    </div>
                )}
            </Modal>
        </>
    );
}
