import { Head, router, usePage } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import { Breadcrumb } from '@/components/ui/breadcrumb';
import { Button } from '@/components/ui/button';
import { CheckField } from '@/components/ui/check-field';
import { Field, useFocusFirstFailing } from '@/components/ui/field';
import { TextInput } from '@/components/ui/input';
import { Notice, type NoticeKind } from '@/components/ui/notice';
import { PageHeader } from '@/components/ui/page-header';
import { Section } from '@/components/ui/section';
import { useOneWrite } from '@/lib/one-write';
import { stringsOf, useShell } from '@/lib/strings';
import type { BusinessStrings, SharedProps } from '@/types';

/*
 * The Business details screen, under Settings and the owner's alone: the tax number with the
 * details beside it, all but the number optional, and the box that asks for the platform's news
 * or stops it. The two save apart, each by its own button, so a no to the news never waits on a
 * tax number. A line over the fields says where the registry's check of the number stands.
 *
 * A refusal the server puts on a field shows under it and takes the focus; any other is a toast.
 * After a save the fields read what the server kept, which may be less than what was typed: the
 * details of a former number go when a new one is saved.
 */

const PATH = '/admin/settings/business';

const SETTINGS = '/admin/settings';

/** The details beside the number, in the screen's order. */
const DETAILS = ['legal_name', 'tax_office', 'activity', 'address_line', 'postal_code', 'city', 'invoice_email'] as const;

const FIELDS = ['tax_id', ...DETAILS] as const;

type FieldName = (typeof FIELDS)[number];

type State = 'waiting' | 'found' | 'not_found' | 'inactive';

export type BusinessDetailsPage = {
    details: Record<FieldName, string | null>;
    /** Where the registry's check stands, or null for nothing to say. */
    state: State | null;
    news: boolean;
    limits: { tax_id: number; text: number };
};

type Props = SharedProps & BusinessDetailsPage & { strings: SharedProps['strings'] & { business: BusinessStrings } };

const STATE_KINDS: Record<State, NoticeKind> = { waiting: 'info', found: 'success', not_found: 'warning', inactive: 'warning' };

const AUTOCOMPLETE: Partial<Record<FieldName, string>> = { legal_name: 'organization', address_line: 'street-address', postal_code: 'postal-code', city: 'address-level2', invoice_email: 'email' };

function formOf(details: BusinessDetailsPage['details']): Record<FieldName, string> {
    return Object.fromEntries(FIELDS.map((field) => [field, details[field] ?? ''])) as Record<FieldName, string>;
}

export default function BusinessDetails() {
    const { props } = usePage<Props>();
    const shell = useShell();
    const words = stringsOf<BusinessStrings>(props.strings.business, shell.language);
    const write = useOneWrite<'details' | 'news'>({ details: words.text('save.wait'), news: words.text('save.wait') });
    const [form, setForm] = useState(() => formOf(props.details));
    const [seeded, setSeeded] = useState(props.details);
    const [news, setNews] = useState(props.news);
    const [errors, setErrors] = useState<Partial<Record<FieldName, string>>>({});
    const container = useFocusFirstFailing(errors);

    // The server hands new details on a landed save alone; a save of the news hands the same again.
    if (seeded !== props.details) {
        setSeeded(props.details);

        if (FIELDS.some((field) => seeded[field] !== props.details[field])) {
            setForm(formOf(props.details));
        }
    }

    const save = (event: FormEvent) => {
        event.preventDefault();
        write.visit(
            'details',
            (failure) => {
                const field = FIELDS.find((name) => name === failure.field);

                if (field === undefined || failure.sentence === null) {
                    return failure.sentence ?? words.text('save.error');
                }

                setErrors({ [field]: failure.sentence });

                return null;
            },
            () => setErrors({}),
            (options) => router.put(PATH, form, options),
        );
    };

    const choose = (event: FormEvent) => {
        event.preventDefault();
        write.visit(
            'news',
            (failure) => failure.sentence ?? words.text('save.error'),
            () => undefined,
            (options) => router.put(`${PATH}/news`, { news }, options),
        );
    };

    const text = (field: FieldName, help?: string) => (
        <Field id={`business-${field}`} label={words.text(`details.${field}`)} help={help} error={errors[field] ?? null}>
            {(control) => (
                <TextInput
                    {...control}
                    name={field}
                    type={field === 'invoice_email' ? 'email' : 'text'}
                    autoComplete={AUTOCOMPLETE[field] ?? 'off'}
                    maxLength={field === 'tax_id' ? props.limits.tax_id : props.limits.text}
                    value={form[field]}
                    onChange={(event) => setForm({ ...form, [field]: event.target.value })}
                />
            )}
        </Field>
    );

    const button = (action: 'details' | 'news') => (
        <div className="@xl:col-span-2">
            <Button type="submit" variant="primary" className={`admin-business__save-${action}`} busy={write.inFlight === action} busyLabel={words.text('save.saving')} disabled={write.waitFor(action) !== null}>
                {words.text('save.save')}
            </Button>
        </div>
    );

    return (
        <>
            <Head title={words.text('page.title')} />
            <PageHeader
                breadcrumb={<Breadcrumb label={words.text('page.back')} items={[{ label: words.text('page.back'), href: SETTINGS, onClick: () => router.get(SETTINGS) }, { label: words.text('page.title') }]} />}
                title={words.text('page.title')}
                lead={words.text('page.lead')}
            />
            <div className="admin-business flex flex-col gap-4">
                <form ref={container} onSubmit={save} noValidate>
                    <Section id="business-details" title={words.text('details.title')}>
                        {props.state !== null && (
                            <div className="@xl:col-span-2">
                                <Notice kind={STATE_KINDS[props.state]} className="admin-business__state">
                                    {words.text(`state.${props.state}`)}
                                </Notice>
                            </div>
                        )}
                        {text('tax_id', words.text('details.tax_id_help'))}
                        {DETAILS.map((field) => (
                            <div key={field}>{text(field, field === 'invoice_email' ? words.text('details.invoice_email_help') : undefined)}</div>
                        ))}
                        {button('details')}
                    </Section>
                </form>
                <form onSubmit={choose}>
                    <Section id="business-news" title={words.text('news.title')} wide>
                        <CheckField id="business-news" label={words.text('news.label')} checked={news} onChange={setNews} />
                        {button('news')}
                    </Section>
                </form>
            </div>
        </>
    );
}
