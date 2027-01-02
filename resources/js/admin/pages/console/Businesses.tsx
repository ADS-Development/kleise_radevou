import { Head, Link, router, usePage } from '@inertiajs/react';
import { Building2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { firstNumber, Pagination } from '@/components/pagination';
import { Button, buttonLook } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { EmptyState } from '@/components/ui/empty-state';
import { Field, useFocusFirstFailing } from '@/components/ui/field';
import { TextInput } from '@/components/ui/input';
import { Notice } from '@/components/ui/notice';
import { PageHeader } from '@/components/ui/page-header';
import { Table, TableBody, TableHead, TableRow, Td, Th } from '@/components/ui/table';
import { useOneWrite } from '@/lib/one-write';
import { useShell } from '@/lib/strings';
import { NOT_DONE } from '@/lib/visits';
import type { ConsoleProps } from '@/types';
import { REASON_WORDS, type ReviewReason } from './vocabulary';

/*
 * The console's Businesses screen: the businesses worth a look with why, the activities the
 * platform is for, and the owners who asked for its news.
 *
 * Nothing on the first list is closed or held back: it says what the registry or the number
 * itself shows, and the operator opens the business, suspends it from its own page, or lets it be,
 * which takes it off the list. The second list is what the first judges an activity by, each row
 * the first digits of a code, so a change to it changes the first at once. The news' readers are a
 * count and a file, which holds every owner's own unsubscribe link for the mailing to carry.
 *
 * One write runs at a time, its button busy until the server's answer lands with the lists read
 * again and the flash; a refused code or label shows under its field.
 */

type BusinessRow = { slug: string; name: string; tax_id: string; legal_name: string | null; activity: string | null; reasons: ReviewReason[] };

type RelevantActivity = { id: number; code: string; label: string };

type Props = ConsoleProps & {
    registry_on: boolean;
    businesses: { rows: BusinessRow[]; total: number; page: number; page_size: number };
    /** How many open businesses have given no tax number. */
    missing: number;
    activities: RelevantActivity[];
    subscribers: number;
};

const BUSINESSES = '/businesses';

const TITLE = 'Businesses';

export const NONE_TO_REVIEW = 'No business needs a look.';

export const REGISTRY_OFF = 'The AADE registry is off: the server has no codes for it yet. Until then only the digits of a tax number are checked.';

const WAIT = 'Wait for the other change to finish.';

/** An activity code with the dots it is printed with. */
export function dotted(code: string): string {
    return (code.match(/.{1,2}/g) ?? []).join('.');
}

/** How many businesses gave no tax number, as a sentence. */
export function missingSentence(count: number): string {
    return count === 1 ? '1 open business has given no tax number yet.' : `${count} open businesses have given no tax number yet.`;
}

export default function Businesses() {
    const { props } = usePage<Props>();
    const shell = useShell();
    const [pressed, setPressed] = useState<string | null>(null);
    const [draft, setDraft] = useState({ code: '', label: '' });
    const [errors, setErrors] = useState<Record<string, string>>({});
    const form = useFocusFirstFailing(errors);
    const write = useOneWrite<'write'>({ write: WAIT });
    const { rows, total, page, page_size: pageSize } = props.businesses;

    const post = (path: string, body: Record<string, string> = {}, landed: () => void = () => undefined) => {
        if (write.inFlight !== null) {
            return;
        }

        setPressed(path);
        write.visit(
            'write',
            (failure) => failure.sentence ?? shell.text(NOT_DONE),
            landed,
            (options) =>
                router.post(path, body, {
                    ...options,
                    onError: (refused: Record<string, string>) => {
                        (options['onError'] as () => void)();
                        setErrors(refused);
                    },
                }),
        );
    };
    const busy = (path: string) => write.inFlight !== null && pressed === path;

    const add = (event: FormEvent) => {
        event.preventDefault();
        post(`${BUSINESSES}/activities`, draft, () => {
            setErrors({});
            setDraft({ code: '', label: '' });
        });
    };

    return (
        <>
            <Head title={TITLE} />
            <div className="admin-businesses-screen flex flex-col gap-4">
                <PageHeader title={TITLE} />
                {!props.registry_on && (
                    <Notice kind="info" className="admin-businesses__registry-off">
                        {REGISTRY_OFF}
                    </Notice>
                )}
                <Card flush className="admin-card admin-businesses" aria-labelledby="businesses-head">
                    <header className="flex flex-wrap items-baseline justify-between gap-2 px-6.5 py-4">
                        <h2 id="businesses-head" className="font-semibold">
                            Worth a look
                        </h2>
                        {props.missing > 0 && <p className="admin-businesses__missing text-sm text-muted-foreground">{missingSentence(props.missing)}</p>}
                    </header>
                    {rows.length === 0 ? (
                        <EmptyState className="admin-businesses-empty" icon={<Building2 />}>
                            {NONE_TO_REVIEW}
                        </EmptyState>
                    ) : (
                        <>
                            <Table numberedFrom={firstNumber(page, pageSize)}>
                                <TableHead>
                                    <TableRow>
                                        <Th>Business</Th>
                                        <Th>Tax number</Th>
                                        <Th>Activity</Th>
                                        <Th>Why</Th>
                                        <Th>Decision</Th>
                                    </TableRow>
                                </TableHead>
                                <TableBody>
                                    {rows.map((row) => (
                                        <TableRow key={row.slug} className="admin-businesses__row">
                                            <Td label="Business" header>
                                                <span className="flex flex-col">
                                                    <Link id={`business-${row.slug}`} href={`/tenants/${encodeURIComponent(row.slug)}`} className="admin-businesses__name underline">
                                                        {row.name}
                                                    </Link>
                                                    {row.legal_name !== null && <span className="text-sm text-muted-foreground">{row.legal_name}</span>}
                                                </span>
                                            </Td>
                                            <Td label="Tax number" className="admin-businesses__tax-id">
                                                {row.tax_id}
                                            </Td>
                                            <Td label="Activity">{row.activity ?? 'Not known'}</Td>
                                            <Td label="Why" className="admin-businesses__reasons">
                                                {row.reasons.map((reason) => REASON_WORDS[reason]).join(' ')}
                                            </Td>
                                            <Td label="Decision">
                                                <Button
                                                    className="admin-businesses__let-be"
                                                    aria-describedby={`business-${row.slug}`}
                                                    busy={busy(`${BUSINESSES}/${encodeURIComponent(row.slug)}/review`)}
                                                    busyLabel="Saving"
                                                    onClick={() => post(`${BUSINESSES}/${encodeURIComponent(row.slug)}/review`)}
                                                >
                                                    It is fine
                                                </Button>
                                            </Td>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                            <Pagination page={page} total={total} pageSize={pageSize} onPage={(next) => router.get(BUSINESSES, next > 1 ? { page: String(next) } : {}, { preserveScroll: true })} />
                        </>
                    )}
                </Card>
                <Card flush className="admin-card admin-activities" aria-labelledby="activities-head">
                    <header className="px-6.5 py-4">
                        <h2 id="activities-head" className="font-semibold">
                            Activities the platform is for
                        </h2>
                        <p className="text-sm text-muted-foreground">A business with none of these shows above. It is never blocked.</p>
                    </header>
                    <Table numberedFrom={1} compact="rows-below-wide">
                        <TableHead>
                            <TableRow>
                                <Th>Code starts with</Th>
                                <Th>What it is</Th>
                                <Th>Change</Th>
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {props.activities.map((activity) => (
                                <TableRow key={activity.id} className="admin-activities__row">
                                    <Td label="Code starts with" header>
                                        {dotted(activity.code)}
                                    </Td>
                                    <Td label="What it is">
                                        <span id={`activity-${activity.id}`}>{activity.label}</span>
                                    </Td>
                                    <Td label="Change">
                                        <Button
                                            className="admin-activities__remove"
                                            aria-describedby={`activity-${activity.id}`}
                                            busy={busy(`${BUSINESSES}/activities/${activity.id}/remove`)}
                                            busyLabel="Removing"
                                            onClick={() => post(`${BUSINESSES}/activities/${activity.id}/remove`)}
                                        >
                                            Remove
                                        </Button>
                                    </Td>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                    <form ref={form} className="admin-activities__add grid gap-4 border-t px-6.5 py-5 desktop:grid-cols-2" onSubmit={add} noValidate>
                        <Field id="activity-code" label="Code" help="The first 2 to 8 digits, such as 96.21." error={errors['code'] ?? null}>
                            {(control) => <TextInput {...control} name="code" autoComplete="off" value={draft.code} onChange={(event) => setDraft({ ...draft, code: event.target.value })} />}
                        </Field>
                        <Field id="activity-label" label="What it is" error={errors['label'] ?? null}>
                            {(control) => <TextInput {...control} name="label" autoComplete="off" maxLength={100} value={draft.label} onChange={(event) => setDraft({ ...draft, label: event.target.value })} />}
                        </Field>
                        <div>
                            <Button type="submit" variant="primary" busy={busy(`${BUSINESSES}/activities`)} busyLabel="Adding">
                                Add activity
                            </Button>
                        </div>
                    </form>
                </Card>
                <Card flush className="admin-card admin-news-readers" aria-labelledby="news-head">
                    <div className="flex flex-col items-start gap-3 px-6.5 py-5">
                        <h2 id="news-head" className="font-semibold">
                            News by email
                        </h2>
                        <p className="admin-news-readers__count text-sm">
                            {props.subscribers === 1 ? '1 owner has' : `${props.subscribers} owners have`} asked for news and offers. Download the list again before every mailing, and put each owner's unsubscribe link in their email.
                        </p>
                        {props.subscribers > 0 && (
                            <a href={`${BUSINESSES}/news.csv`} className={buttonLook()}>
                                Download CSV
                            </a>
                        )}
                    </div>
                </Card>
            </div>
        </>
    );
}
