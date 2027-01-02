import { type ReactNode, useState } from 'react';
import { Download } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { TextInput } from '@/components/ui/input';
import { Select } from '@/components/ui/select';
import { save } from '@/lib/download';
import { useShell } from '@/lib/strings';
import { cn } from '@/lib/utils';
import { type CustomersWords, useCustomers } from '../words';
import { type Checked, csvOf, type Decision, decisionOf, type Decisions, type Duplicate, MOST_OF, type Person, type RowError } from './model';

/*
 * The third step: how many are ready, how many may be somebody already and how many have a mistake,
 * with a choice for each of the second and a field to correct each of the third. A correction is
 * checked as it is left, so the counts are always the server's. Nothing is saved yet; what has a
 * mistake stays out and can be downloaded with the reason beside it.
 */

const DECISIONS: readonly Decision[] = ['same', 'two', 'leave'];

/** How many of a list are shown before it is asked for whole. */
const SHOWN = 6;

type Props = {
    people: readonly Person[];
    checked: Checked;
    decisions: Decisions;
    /** How many rows the last press writes. */
    count: number;
    busy: 'check' | 'bring' | null;
    onDecide: (line: number, decision: Decision) => void;
    onFix: (line: number, field: RowError['field'], value: string) => void;
    onBack: () => void;
    onBring: () => void;
};

function reasonOf(words: CustomersWords, error: RowError, value: string): string {
    return words.text(`import.check.${error.code}`, { value: value.slice(0, 60), most: String(MOST_OF[error.code] ?? '') });
}

function foundOf(words: CustomersWords, duplicate: Duplicate): string {
    return duplicate.customer !== null
        ? words.text(`import.check.has_${duplicate.by}`, { name: duplicate.name })
        : words.text(`import.check.line_${duplicate.by}`, { name: duplicate.name, line: String(duplicate.other_line) });
}

function Count({ count, tone, children }: { count: number; tone: string; children: string }) {
    return (
        <p className={cn('rounded-inner p-5 max-wide:p-3.5', tone)}>
            <strong className="block font-display text-[2.75rem] leading-none font-semibold tracking-[-0.04em] tabular-nums max-wide:text-[2rem]">{count}</strong>
            <span className="text-sm font-semibold">{children}</span>
        </p>
    );
}

/** A list under its heading, its first few shown and the rest on a press. */
function Found({ id, title, help, count, foot, children }: { id: string; title: string; help: string; count: number; foot?: ReactNode; children: (shown: number) => ReactNode }) {
    const words = useCustomers();
    const [all, setAll] = useState(false);

    return (
        <Card className={`admin-card admin-import-${id}`} aria-labelledby={`import-${id}-head`}>
            <h2 id={`import-${id}-head`} className="text-card-title">
                {title}
            </h2>
            <p className="mt-1 mb-2.5 text-sm text-muted-foreground">{help}</p>
            <ul className="divide-y">{children(all ? count : SHOWN)}</ul>
            <div className="mt-3 flex flex-wrap gap-2 empty:hidden">
                {!all && count > SHOWN && (
                    <Button className="admin-import-more" onClick={() => setAll(true)}>
                        {words.text('import.check.more', { count: String(count - SHOWN) })}
                    </Button>
                )}
                {foot}
            </div>
        </Card>
    );
}

const ROW = 'flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3';

const WHO = 'min-w-0 flex-1 basis-52 text-body-sm wrap-anywhere';

const ANSWER = 'w-52 max-w-full max-wide:w-full';

function Fix({ error, person, disabled, onFix }: { error: RowError; person: Person; disabled: boolean; onFix: Props['onFix'] }) {
    const words = useCustomers();
    const was = person[error.field];
    const [value, setValue] = useState(was);
    const line = words.text('import.check.line', { line: String(error.line) });
    const leave = () => value.trim() !== was && onFix(error.line, error.field, value.trim());

    return (
        <li className={ROW}>
            <p className={WHO}>
                <strong className="block font-semibold">{person.name === '' ? line : words.text('import.check.line_name', { line: String(error.line), name: person.name.slice(0, 60) })}</strong>
                <span id={`import-fix-${String(error.line)}-why`} className="text-muted-foreground">
                    {reasonOf(words, error, was)}
                </span>
            </p>
            <div className={ANSWER}>
                <TextInput
                    className="admin-import-fix"
                    aria-label={words.text('import.check.fix', { line })}
                    aria-describedby={`import-fix-${String(error.line)}-why`}
                    aria-invalid
                    readOnly={disabled}
                    placeholder={words.text(`import.columns.${error.field}`)}
                    value={value}
                    onChange={(event) => setValue(event.target.value)}
                    onBlur={leave}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter') {
                            leave();
                        }
                    }}
                />
            </div>
        </li>
    );
}

export function CheckStep({ people, checked, decisions, count, busy, onDecide, onFix, onBack, onBring }: Props) {
    const words = useCustomers();
    const language = useShell().language;
    const of = new Map(people.map((person) => [person.line, person]));
    const { duplicates, errors } = checked;

    const download = () =>
        save(
            csvOf(
                [
                    [words.text('import.columns.name'), words.text('import.columns.phone'), words.text('import.columns.email'), words.text('import.columns.note'), words.text('import.check.reason')],
                    ...errors.flatMap((error) => {
                        const person = of.get(error.line);

                        return person === undefined ? [] : [[person.name, person.phone, person.email, person.note, reasonOf(words, error, person[error.field])]];
                    }),
                ],
                language,
            ),
            words.text('import.check.download_name'),
        );

    return (
        <div className="admin-import-checked flex flex-col gap-4">
            <div role="status" aria-label={words.text('import.check.counts')} className="admin-import-counts grid grid-cols-3 gap-3">
                <Count count={checked.ready} tone="bg-positive-soft text-positive-ink">
                    {words.text('import.check.ready')}
                </Count>
                <Count count={duplicates.length} tone="bg-attention-soft text-attention-ink">
                    {words.text('import.check.duplicates')}
                </Count>
                <Count count={errors.length} tone="bg-destructive-soft text-destructive">
                    {words.text('import.check.errors')}
                </Count>
            </div>
            {(duplicates.length > 0 || errors.length > 0) && (
                <div className="grid grid-cols-[repeat(auto-fit,minmax(min(26rem,100%),1fr))] items-start gap-5">
                    {duplicates.length > 0 && (
                        <Found id="duplicates" title={words.text('import.check.duplicates_title')} help={words.text('import.check.duplicates_help')} count={duplicates.length}>
                            {(shown) =>
                                duplicates.slice(0, shown).map((duplicate) => {
                                    const name = of.get(duplicate.line)?.name ?? '';

                                    return (
                                        <li key={duplicate.line} className={ROW}>
                                            <p className={WHO}>
                                                <strong className="block font-semibold">{words.text('import.check.line_name', { line: String(duplicate.line), name })}</strong>
                                                <span className="text-muted-foreground">{foundOf(words, duplicate)}</span>
                                            </p>
                                            <div className={ANSWER}>
                                                <Select
                                                    className="admin-import-decision w-full"
                                                    aria-label={words.text('import.check.decision', { name })}
                                                    disabled={busy !== null}
                                                    options={DECISIONS.map((decision) => ({ value: decision, label: words.text(`import.check.${decision}`) }))}
                                                    value={decisionOf(duplicate, decisions)}
                                                    onChange={(value) => onDecide(duplicate.line, value as Decision)}
                                                />
                                            </div>
                                        </li>
                                    );
                                })
                            }
                        </Found>
                    )}
                    {errors.length > 0 && (
                        <Found
                            id="errors"
                            title={words.text('import.check.errors_title')}
                            help={words.text('import.check.errors_help')}
                            count={errors.length}
                            foot={
                                <Button className="admin-import-errors-download" icon={<Download />} wrap onClick={download}>
                                    {words.text('import.check.download')}
                                </Button>
                            }
                        >
                            {(shown) =>
                                errors.slice(0, shown).flatMap((error) => {
                                    const person = of.get(error.line);

                                    return person === undefined ? [] : [<Fix key={`${String(error.line)} ${error.code} ${person[error.field]}`} error={error} person={person} disabled={busy !== null} onFix={onFix} />];
                                })
                            }
                        </Found>
                    )}
                </div>
            )}
            <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                <Button disabled={busy !== null} onClick={onBack}>
                    {words.text('import.columns.back')}
                </Button>
                <Button
                    variant="primary"
                    className="admin-import-bring"
                    wrap
                    disabled={count === 0}
                    busy={busy !== null}
                    busyLabel={words.text(busy === 'bring' ? 'import.check.bringing' : 'import.columns.checking')}
                    onClick={onBring}
                >
                    {words.text('import.check.bring', { count: String(count) })}
                </Button>
                <p className="min-w-0 flex-1 basis-64 text-sm text-muted-foreground">
                    {count === 0 ? words.text('import.check.none') : [words.text('import.check.sum'), ...(errors.length > 0 ? [words.text('import.check.out')] : [])].join(' ')}
                </p>
            </div>
        </div>
    );
}
