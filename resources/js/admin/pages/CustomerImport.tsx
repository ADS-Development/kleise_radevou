import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { Check } from 'lucide-react';
import { Breadcrumb } from '@/components/ui/breadcrumb';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Notice } from '@/components/ui/notice';
import { PageHeader } from '@/components/ui/page-header';
import { ask, IMPORT_URL } from '@/customers/import/ask';
import { CheckStep } from '@/customers/import/CheckStep';
import { ColumnsStep } from '@/customers/import/ColumnsStep';
import { FileStep } from '@/customers/import/FileStep';
import { type Brought, type Checked, type Decision, type Decisions, peopleOf, type Person, type RecentImport, sentOf, type Sheet } from '@/customers/import/model';
import { type Step, Steps } from '@/customers/import/Steps';
import { UndoImport } from '@/customers/import/UndoImport';
import { CUSTOMERS_TITLE } from '@/customers/model';
import { CustomersProvider, customersWordsOf } from '@/customers/words';
import { clockOf, formatCount, formatInstantDay } from '@/lib/format';
import { useShell } from '@/lib/strings';
import type { CustomersStrings, SharedProps } from '@/types';

/*
 * Customers brought in from a file, in four steps: the file, its columns, what the check found and
 * the end. The file's rows live here alone until the last press, so leaving or going back loses
 * nothing that was saved, since nothing was. A failure is its sentence over the step it happened
 * in, with everything chosen kept. The first step also lists the imports that can still be taken
 * back.
 */

type Props = SharedProps & {
    /** The most customers one file brings. */
    most: number;
    recent: RecentImport[];
    strings: SharedProps['strings'] & { customers?: CustomersStrings };
};

const LIST = '/admin/customers';

export default function CustomerImport() {
    const { props } = usePage<Props>();
    const clock = clockOf(props);
    const language = useShell().language;
    const words = customersWordsOf(props.strings, language);
    const [step, setStep] = useState<Step>('file');
    const [busy, setBusy] = useState<'read' | 'check' | 'bring' | null>(null);
    const [failure, setFailure] = useState<string | null>(null);
    const [sheet, setSheet] = useState<Sheet | null>(null);
    const [consent, setConsent] = useState(false);
    const [people, setPeople] = useState<Person[]>([]);
    const [checked, setChecked] = useState<Checked | null>(null);
    const [decisions, setDecisions] = useState<Decisions>({});
    const [brought, setBrought] = useState<Brought | null>(null);
    const body = useRef<HTMLDivElement>(null);
    const seen = useRef<Step>('file');

    // Each step starts where the last one's button was: the reader is taken to its start.
    useEffect(() => {
        if (seen.current !== step) {
            seen.current = step;
            body.current?.focus();
        }
    }, [step]);

    const to = (next: Step) => {
        setFailure(null);
        setStep(next);
    };

    const read = async (file: File) => {
        const form = new FormData();
        form.append('file', file);
        setBusy('read');
        setFailure(null);
        const answer = await ask<Sheet>(`${IMPORT_URL}/read`, form, words.text('import.file.error'));
        setBusy(null);

        if (answer.ok) {
            setSheet(answer.value);
            setDecisions({});
            to('columns');
        } else {
            setFailure(answer.sentence);
        }
    };

    const check = async (rows: Person[]) => {
        setBusy('check');
        setFailure(null);
        const answer = await ask<Checked>(`${IMPORT_URL}/check`, { rows }, words.text('import.check.error'));
        setBusy(null);

        if (answer.ok) {
            setPeople(rows);
            setChecked(answer.value);
            to('check');
        } else {
            setFailure(answer.sentence);
        }
    };

    const sent = checked === null ? [] : sentOf(people, checked, decisions);

    const bring = async () => {
        setBusy('bring');
        setFailure(null);
        const answer = await ask<Brought>(IMPORT_URL, { file: sheet?.name ?? '', rows: sent, consent }, words.text('import.check.bring_error'));
        setBusy(null);

        if (answer.ok) {
            setBrought(answer.value);
            to('done');
        } else {
            setFailure(answer.sentence);
        }
    };

    const title = words.text('import.title');

    return (
        <CustomersProvider words={words}>
            <Head title={title} />
            <div className="admin-import-screen flex flex-col gap-4">
                <PageHeader
                    breadcrumb={<Breadcrumb label={words.text('customer.breadcrumb')} items={[{ label: words.text(CUSTOMERS_TITLE), href: LIST, onClick: () => router.get(LIST) }, { label: title }]} />}
                    title={title}
                />
                <Steps step={step} />
                {failure !== null && (
                    <Notice kind="error" className="admin-import-failure">
                        {failure}
                    </Notice>
                )}
                <div ref={body} tabIndex={-1} className="flex flex-col gap-4 outline-none">
                    {step === 'file' && (
                        <>
                            <FileStep most={formatCount(props.most, words.locale)} busy={busy === 'read'} onFile={(file) => void read(file)} />
                            {props.recent.length > 0 && (
                                <Card className="admin-card admin-import-recent" aria-labelledby="import-recent-head">
                                    <h2 id="import-recent-head" className="text-card-title">
                                        {words.text('import.recent.title')}
                                    </h2>
                                    <ul className="mt-2 divide-y">
                                        {props.recent.map((one) => (
                                            <li key={one.id} className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3">
                                                <p className="min-w-0 flex-1 basis-52 text-body-sm wrap-anywhere">
                                                    <strong className="block font-semibold">{one.file}</strong>
                                                    <span className="text-muted-foreground">
                                                        {words.text('import.recent.line', { added: String(one.added), matched: String(one.matched) })}{' '}
                                                        {words.text('import.recent.when', { when: formatInstantDay(one.created_at, clock), author: one.author })}
                                                    </span>
                                                </p>
                                                <UndoImport id={one.id} file={one.file} />
                                            </li>
                                        ))}
                                    </ul>
                                </Card>
                            )}
                        </>
                    )}
                    {step === 'columns' && sheet !== null && (
                        <ColumnsStep sheet={sheet} consent={consent} busy={busy === 'check'} onSheet={setSheet} onConsent={setConsent} onBack={() => to('file')} onCheck={() => void check(peopleOf(sheet))} />
                    )}
                    {step === 'check' && checked !== null && (
                        <CheckStep
                            people={people}
                            checked={checked}
                            decisions={decisions}
                            count={sent.length}
                            busy={busy === 'read' ? null : busy}
                            onDecide={(line: number, decision: Decision) => setDecisions({ ...decisions, [line]: decision })}
                            onFix={(line, field, value) => void check(people.map((person) => (person.line === line ? { ...person, [field]: value } : person)))}
                            onBack={() => to('columns')}
                            onBring={() => void bring()}
                        />
                    )}
                    {step === 'done' && brought !== null && (
                        <Card className="admin-card admin-import-done flex flex-col items-start gap-4">
                            <span aria-hidden="true" className="grid size-16 place-items-center rounded-full bg-positive-soft text-positive-ink">
                                <Check className="size-8" />
                            </span>
                            <h2 className="text-page">{words.text('import.done.title')}</h2>
                            <ul className="text-body font-semibold">
                                <li>{words.text('import.done.added', { count: formatCount(brought.added, words.locale) })}</li>
                                {brought.matched > 0 && <li>{words.text('import.done.matched', { count: formatCount(brought.matched, words.locale) })}</li>}
                            </ul>
                            <p className="text-body-sm text-muted-foreground">{words.text('import.done.next')}</p>
                            <div className="flex flex-wrap gap-2">
                                <Button variant="primary" className="admin-import-list" onClick={() => router.get(LIST)}>
                                    {words.text('import.done.list')}
                                </Button>
                                <UndoImport id={brought.id} file={sheet?.name ?? ''} />
                            </div>
                            {brought.until !== null && <p className="text-sm text-muted-foreground">{words.text('import.done.undo_until', { when: formatInstantDay(brought.until, clock) })}</p>}
                        </Card>
                    )}
                </div>
            </div>
        </CustomersProvider>
    );
}
