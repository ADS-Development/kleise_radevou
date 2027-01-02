import { Head, router, usePage } from '@inertiajs/react';
import { type ReactNode, useState } from 'react';
import { Breadcrumb } from '@/components/ui/breadcrumb';
import { Button, buttonLook } from '@/components/ui/button';
import { Confirm } from '@/components/ui/confirm';
import { Field, HelpLine } from '@/components/ui/field';
import { TextInput } from '@/components/ui/input';
import { Notice, type NoticeKind } from '@/components/ui/notice';
import { PageHeader } from '@/components/ui/page-header';
import { Section } from '@/components/ui/section';
import { useCopy } from '@/lib/copy';
import { clockOf, formatAmount, formatInstant } from '@/lib/format';
import { useOneWrite } from '@/lib/one-write';
import { type KeysOf, type Strings, stringsOf, useShell } from '@/lib/strings';
import { NOT_DONE } from '@/lib/visits';
import type { DomainStrings, SharedProps } from '@/types';

/*
 * The Own domain screen, under Settings: the business's own subdomain, which is always there, and
 * beside it the domain it bought. Without the add-on the screen says what it is and how to ask for
 * it. With it, one field connects a domain; from then on the screen shows where the connection
 * stands, the one DNS record to add, which can be copied whole for whoever looks after the domain,
 * a check on demand and the way to disconnect, which asks first.
 */

const PATH = '/admin/settings/domain';

export type ConnectedDomain = {
    /** The address that opens the page, as a person reads it. */
    host: string;
    /** The domain as it was bought. */
    domain: string;
    url: string;
    /** Whether the add-on and the subscription stand. */
    paid: boolean;
    status: 'pending' | 'live' | 'failing';
    problem: keyof DomainStrings['problems'] | null;
    /** The last check's instant, in UTC. */
    checked: string | null;
    record: { name: string; target: string };
};

type Props = SharedProps & {
    strings: SharedProps['strings'] & { domain: DomainStrings };
    address: string;
    bought: boolean;
    /** Whether this platform can connect a domain at all. */
    open: boolean;
    /** What the add-on costs a month. */
    price: { amount: number; currency: string };
    domain: ConnectedDomain | null;
};

type Words = Strings<KeysOf<DomainStrings>>;

type Action = 'connect' | 'check' | 'remove';

const KINDS: Record<ConnectedDomain['status'], NoticeKind> = { live: 'success', pending: 'info', failing: 'warning' };

/** An address without its scheme, as a person says it. */
function spoken(address: string): string {
    return address.replace(/^https?:\/\//, '');
}

/** A button that copies a text, with a line beside it saying what happened. */
function CopyText({ text, label, words, className }: { text: string; label: string; words: Words; className: string }) {
    const { said, failed, copy } = useCopy(words.text('record.copy_failed'), false);

    return (
        <span className="inline-flex flex-wrap items-center gap-2">
            <Button className={className} onClick={() => copy(text)}>
                {label}
            </Button>
            {said !== null && (
                <span className="text-sm text-muted-foreground" role="status">
                    {said}
                    {failed && <span className="ml-1 wrap-anywhere select-all">{text}</span>}
                </span>
            )}
        </span>
    );
}

/** One half of the DNS record: its label over its value, which a press selects whole. */
function Part({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex min-w-0 flex-col gap-0.5">
            <dt className="text-label text-muted-foreground">{label}</dt>
            <dd className="text-body font-semibold wrap-anywhere select-all">{children}</dd>
        </div>
    );
}

function Record({ domain, words }: { domain: ConnectedDomain; words: Words }) {
    const { name, target } = domain.record;
    const bare = name === 'www' ? words.text('record.bare', { domain: domain.domain, host: domain.host }) : null;
    const instructions = [words.text('record.instructions', { domain: domain.domain, name, target }), bare].filter((line) => line !== null).join('\n');

    return (
        <Section id="record" title={words.text('record.title')} wide>
            <HelpLine>{words.text('record.help', { domain: domain.domain })}</HelpLine>
            <dl className="admin-domain-record grid gap-x-6 gap-y-3 rounded-inner bg-muted px-4 py-3.5 @md:grid-cols-[auto_auto_1fr]">
                <Part label={words.text('record.type')}>CNAME</Part>
                <Part label={words.text('record.name')}>{name}</Part>
                <Part label={words.text('record.target')}>{target}</Part>
            </dl>
            <HelpLine>{words.text('record.cloudflare')}</HelpLine>
            {bare !== null && <HelpLine>{bare}</HelpLine>}
            <div className="flex flex-wrap gap-2">
                <CopyText className="admin-domain__copy-target" text={target} label={words.text('record.copy_target')} words={words} />
                <CopyText className="admin-domain__copy-all" text={instructions} label={words.text('record.share')} words={words} />
            </div>
        </Section>
    );
}

export default function OwnDomain() {
    const { props } = usePage<Props>();
    const { address, bought, open, price, domain } = props;
    const words = stringsOf(props.strings.domain, props.language === 'el' ? 'el' : 'en');
    const amount = formatAmount(price.amount, price.currency, words.locale);
    const shell = useShell();
    const writes = useOneWrite<Action>({ connect: words.text('form.wait'), check: words.text('status.check_wait'), remove: words.text('remove.wait') });
    const [typed, setTyped] = useState('');
    const [refused, setRefused] = useState<string | null>(null);
    const [asking, setAsking] = useState(false);
    const title = words.text('page.title');
    const here = spoken(address);
    const worded = (failure: { sentence: string | null }) => failure.sentence ?? shell.text(NOT_DONE);

    const connect = () => {
        setRefused(null);
        writes.visit(
            'connect',
            (failure) => {
                if (failure.field !== 'host') {
                    return worded(failure);
                }

                setRefused(failure.sentence);

                return null;
            },
            () => setTyped(''),
            (options) => router.post(PATH, { host: typed }, options),
        );
    };

    const check = () => writes.visit('check', worded, () => undefined, (options) => router.post(`${PATH}/check`, {}, options));

    const remove = () => writes.visit('remove', worded, () => setAsking(false), (options) => router.delete(PATH, options));

    return (
        <>
            <Head title={title} />
            <div className="admin-domain-page flex flex-col gap-4">
                <PageHeader title={title} lead={words.text('page.lead')} breadcrumb={<Breadcrumb label={title} items={[{ label: words.text('page.back'), href: '/admin/settings' }, { label: title }]} />} />

                <Section id="address" title={words.text('address.title')} wide>
                    <a href={address} target="_blank" rel="noopener noreferrer" className="admin-domain__address self-start justify-self-start text-body font-semibold wrap-anywhere underline underline-offset-4">
                        {here}
                    </a>
                    <HelpLine>{words.text('address.help')}</HelpLine>
                </Section>

                {domain === null && !bought && (
                    <Section id="off" title={words.text('off.title')} wide>
                        <p className="text-body">{words.text('off.what', { amount })}</p>
                        <p className="text-body">{words.text('off.next')}</p>
                    </Section>
                )}

                {domain === null && bought && !open && (
                    <Notice kind="info">
                        {words.text('closed.what')} {words.text('closed.next')}
                    </Notice>
                )}

                {domain === null && bought && open && (
                    <Section id="connect" title={words.text('form.title')} wide>
                        <form
                            className="flex flex-col gap-4"
                            noValidate
                            onSubmit={(event) => {
                                event.preventDefault();
                                connect();
                            }}
                        >
                            <Field id="domain-host" label={words.text('form.label')} help={words.text('form.help')} error={refused}>
                                {(control) => <TextInput {...control} inputMode="url" autoCapitalize="none" spellCheck={false} autoComplete="off" maxLength={300} value={typed} onChange={(event) => setTyped(event.target.value)} />}
                            </Field>
                            <HelpLine>{words.text('form.site')}</HelpLine>
                            <p className="admin-domain__price text-body">{words.text('form.price', { amount })}</p>
                            <div className="flex">
                                <Button type="submit" variant="primary" className="admin-domain__connect" busy={writes.inFlight === 'connect'} busyLabel={words.text('form.connecting')}>
                                    {words.text('form.connect')}
                                </Button>
                            </div>
                        </form>
                    </Section>
                )}

                {domain !== null && (
                    <>
                        <Section id="status" title={words.text('status.title')} wide>
                            <p className="admin-domain__host text-body font-semibold wrap-anywhere">{domain.host}</p>
                            {domain.paid ? (
                                <Notice kind={KINDS[domain.status]} className="admin-domain__status">
                                    <p>{words.text(`status.${domain.status}`, { host: domain.host, address: here })}</p>
                                    {domain.problem !== null && <p className="mt-1 font-medium">{words.text(`problems.${domain.problem}`)}</p>}
                                </Notice>
                            ) : (
                                <Notice kind="warning" className="admin-domain__status">
                                    <p>{words.text(bought ? 'off.inactive' : 'off.stopped', { host: domain.host, address: here })}</p>
                                    {!bought && <p className="mt-1 font-medium">{words.text('off.next')}</p>}
                                </Notice>
                            )}
                            {domain.checked !== null && <HelpLine>{words.text('status.checked', { time: formatInstant(domain.checked, clockOf(props)) })}</HelpLine>}
                            {domain.paid && (
                                <div className="flex flex-wrap gap-2">
                                    {domain.status === 'live' && (
                                        <a href={domain.url} target="_blank" rel="noopener noreferrer" className={buttonLook()}>
                                            {words.text('status.open')}
                                        </a>
                                    )}
                                    {open && (
                                        <Button className="admin-domain__check" busy={writes.inFlight === 'check'} busyLabel={words.text('status.checking')} disabled={writes.waitFor('check') !== null} onClick={check}>
                                            {words.text('status.check')}
                                        </Button>
                                    )}
                                </div>
                            )}
                        </Section>

                        <Record domain={domain} words={words} />

                        <Section id="remove" title={words.text('remove.title')} wide>
                            <HelpLine>{words.text('remove.help', { address: here })}</HelpLine>
                            <div className="flex">
                                <Button destructive className="admin-domain__remove" disabled={writes.waitFor('remove') !== null} onClick={() => setAsking(true)}>
                                    {words.text('remove.button')}
                                </Button>
                            </div>
                        </Section>

                        <Confirm
                            open={asking}
                            title={words.text('remove.ask', { host: domain.host })}
                            name="admin-domain-prompt"
                            confirmLabel={words.text('remove.button')}
                            busyLabel={words.text('remove.removing')}
                            pending={words.text('remove.wait')}
                            busy={writes.inFlight === 'remove'}
                            onConfirm={remove}
                            onDismiss={() => setAsking(false)}
                        >
                            <p className="text-sm">{words.text('remove.warning', { host: domain.host, address: here })}</p>
                        </Confirm>
                    </>
                )}
            </div>
        </>
    );
}
