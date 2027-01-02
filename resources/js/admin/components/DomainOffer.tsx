import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Cross } from '@/components/glyphs';
import { Button, buttonLook } from '@/components/ui/button';
import { formatAmount } from '@/lib/format';
import { stringsOf, useShell } from '@/lib/strings';
import { cn } from '@/lib/utils';
import type { DomainStrings } from '@/types';

/*
 * The offer of the own-domain add-on, in the two sizes the admin has room for: the strip, one line
 * over Home, and the card under Page look's layouts, with a small drawing of the page under a
 * domain. Both lead to the Own domain screen, where the add-on is explained and bought, and both
 * close with one press, for good and for the business; the server sends the price only where the
 * offer stands, so nothing is drawn without it.
 */

const SCREEN = '/admin/settings/domain';

const CLOSE = '/admin/settings/domain/offer/close';

export type DomainOfferProps = {
    /** What the add-on costs a month, or absent where no offer is made. */
    price: { amount: number; currency: string } | undefined;
    strings: DomainStrings | undefined;
    size: 'strip' | 'card';
};

export function DomainOffer({ price, strings, size }: DomainOfferProps) {
    const language = useShell().language;
    const [closing, setClosing] = useState(false);

    if (price === undefined || strings === undefined) {
        return null;
    }

    const words = stringsOf<DomainStrings>(strings, language);
    const amount = formatAmount(price.amount, price.currency, words.locale);
    const card = size === 'card';
    const close = () => router.post(CLOSE, {}, { preserveScroll: true, preserveState: true, onStart: () => setClosing(true), onFinish: () => setClosing(false) });

    return (
        <aside
            className={cn('admin-domain-offer @container relative overflow-clip rounded-tile bg-spark text-spark-foreground max-wide:rounded-tile-compact', `admin-domain-offer--${size}`)}
            aria-label={words.text('page.title')}
        >
            <div className={card ? 'grid @2xl:grid-cols-2' : 'flex flex-wrap items-center gap-x-5 gap-y-3 py-3.5 pr-16 pl-6 max-wide:pl-5'}>
                {card ? (
                    <div className="flex flex-col items-start gap-3 p-6.5 pr-16 max-wide:p-5 max-wide:pr-16">
                        <h2 className="font-display text-2xl leading-tight font-semibold">{words.text('offer.title')}</h2>
                        <p className="text-body">{words.text('offer.body', { amount })}</p>
                        <Link href={SCREEN} className={cn(buttonLook(), 'admin-domain-offer__open mt-1')}>
                            {words.text('offer.action')}
                        </Link>
                    </div>
                ) : (
                    <>
                        <p className="min-w-0 flex-1 basis-56 text-body font-semibold">{words.text('offer.short', { amount })}</p>
                        <Link href={SCREEN} className={cn(buttonLook(), 'admin-domain-offer__open')}>
                            {words.text('offer.action')}
                        </Link>
                    </>
                )}
                {card && <Drawing address={words.text('offer.example')} />}
            </div>
            <Button variant="tertiary" iconOnly icon={<Cross />} disabled={closing} className={cn('admin-domain-offer__close absolute right-2.5', card ? 'top-2.5' : 'top-3.5')} onClick={close}>
                {words.text('offer.close')}
            </Button>
        </aside>
    );
}

/** The page under a domain: an address bar over the blocks Page look draws a layout with. */
function Drawing({ address }: { address: string }) {
    return (
        <div aria-hidden="true" className="relative min-h-36 @max-2xl:hidden">
            <div className="absolute top-8 right-16 left-2 flex h-full flex-col gap-2 rounded-inner bg-card p-3 text-foreground shadow-card">
                <span className="rounded-full bg-muted px-3 py-1 text-small font-semibold">{address}</span>
                <span className="h-20 rounded-md bg-primary" />
                <span className="h-3 w-2/3 rounded-full bg-border" />
            </div>
        </div>
    );
}
