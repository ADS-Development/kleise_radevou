import { Head, router, usePage } from '@inertiajs/react';
import { Check, Minus } from 'lucide-react';
import { type ReactNode, useState } from 'react';
import { DomainOffer, type DomainOfferProps } from '@/components/DomainOffer';
import { Breadcrumb } from '@/components/ui/breadcrumb';
import { Button, buttonLook } from '@/components/ui/button';
import { CheckField } from '@/components/ui/check-field';
import { DateField } from '@/components/ui/date-field';
import { Field, HelpLine } from '@/components/ui/field';
import { TextInput, Textarea } from '@/components/ui/input';
import { PageHeader } from '@/components/ui/page-header';
import { SaveBar } from '@/components/ui/save-bar';
import { Section } from '@/components/ui/section';
import { clockOf } from '@/lib/format';
import { useOneWrite } from '@/lib/one-write';
import { type KeysOf, type Strings, stringsOf, useShell } from '@/lib/strings';
import { cn } from '@/lib/utils';
import type { DomainStrings, PageStrings, SharedProps } from '@/types';

/*
 * The Page look screen, under Settings: the business page's layout as four cards, each with a
 * small drawing of where its parts stand, where it opens on the services, as Google asks of a
 * page its booking button opens, and a link that opens the business's own page under it without
 * saving; the parts the page shows, one checkbox each, the staying card's under the side
 * layout alone; and the texts only the page
 * carries, the line under the name, the offer, the reviews, the questions and the terms; the
 * contact details and links; and what Google reads, the search result's title and sentence, the
 * Search Console code and the owner's own Analytics id. All of it is optional.
 *
 * Save sends the whole choice at once. A change of layout moves each part still standing where
 * the old layout starts it to where the new one does, and leaves every part the owner set. A
 * review or a question left wholly empty is not sent; one half filled says so under itself and
 * holds Save, as an offer with no title does.
 */

const PATH = '/admin/settings/page';

const DESIGNS = ['classic', 'photo', 'side', 'booking'] as const;

const PARTS = ['menu', 'share', 'card', 'offer', 'prices', 'buttons', 'team', 'about', 'photos', 'reviews', 'faq', 'hours', 'contact', 'form'] as const;

/** The parts whose name needs a word more. */
const EXPLAINED = { share: 'parts.share_help', card: 'parts.card_help', buttons: 'parts.buttons_help', form: 'parts.form_help' } as const;

/** The contact fields in the screen's order: the phone and the address, then the links, the map's last. */
const LINKS = ['website', 'instagram', 'facebook', 'google_reviews_url', 'tiktok', 'youtube', 'linkedin', 'maps'] as const;

/** The optional one-line texts, which the form holds as strings and the save sends as null when blank. */
const OPTIONAL = ['tagline', 'offer_title', 'offer_text', 'offer_until', 'terms', 'phone', 'public_email', ...LINKS, 'seo_title', 'seo_description', 'search_console', 'analytics'] as const;

/** The contact fields the Settings screen writes too: a save names what each was when the screen opened. */
const SHARED = ['phone', 'public_email', 'website', 'instagram', 'facebook', 'google_reviews_url'] as const;

type Optional = (typeof OPTIONAL)[number];

/** About the most of a description a search result shows, and the most its sample here does. */
const SHOWN = 155;

export type Design = (typeof DESIGNS)[number];

export type Parts = Record<(typeof PARTS)[number], boolean>;

type Review = { text: string; name: string };

type Question = { question: string; answer: string };

export type Stored = {
    design: Design;
    parts: Parts;
    reviews: Review[];
    faq: Question[];
} & Record<Optional, string | null>;

type Form = { [K in keyof Stored]: NonNullable<Stored[K]> };

export type DesignChoice = { value: Design; parts: Parts; opens_on_services: 'always' | 'computer' | 'never'; href: string };

type Limits = Record<'tagline' | 'offer_title' | 'offer_text' | 'reviews' | 'review' | 'reviewer' | 'questions' | 'question' | 'answer' | 'terms' | 'seo_title' | 'seo_description' | 'link' | 'maps' | 'phone', number>;

type Props = SharedProps & {
    strings: SharedProps['strings'] & { page: PageStrings; domain?: DomainStrings };
    page: Stored;
    hosted: string;
    /** The description a search engine gets where neither it nor the line under the name is written. */
    described: string;
    designs: DesignChoice[];
    limits: Limits;
    /** The own-domain add-on's price, where the viewer is offered it. */
    domain_offer?: DomainOfferProps['price'];
};

type PageWords = Strings<KeysOf<PageStrings>>;

/** The parts after a change of layout: one the owner left at the old layout's start follows to the new one's. */
export function partsUnder(parts: Parts, from: Parts, to: Parts): Parts {
    return Object.fromEntries(PARTS.map((part) => [part, parts[part] === from[part] ? to[part] : parts[part]])) as Parts;
}

/** The page as the form holds it: an unwritten text as an empty string. */
function formOf(page: Stored): Form {
    return { ...page, ...(Object.fromEntries(OPTIONAL.map((key) => [key, page[key] ?? ''])) as Record<Optional, string>) };
}

/** The form after a save: each text as the server kept it, but one typed in again since it was sent. */
function landed(held: Form, sent: Form, page: Stored): Form {
    const kept = formOf(page);

    return { ...held, ...(Object.fromEntries(OPTIONAL.map((key) => [key, held[key] === sent[key] ? kept[key] : held[key]])) as Record<Optional, string>) };
}

/** A text as typed, trimmed, or null while it is blank. */
function written(value: string): string | null {
    return value.trim() === '' ? null : value.trim();
}

/** A description cut about where a search result cuts it. */
function shortened(value: string): string {
    return value.length > SHOWN ? `${value.slice(0, SHOWN).trimEnd()}...` : value;
}

/** Whether exactly one of a row's two halves is written. */
function half(one: string, other: string): boolean {
    return (one.trim() === '') !== (other.trim() === '');
}

/** The body the save sends: blank texts as null and the wholly empty rows left out. */
export function bodyOf(form: Form) {
    return {
        ...form,
        ...(Object.fromEntries(OPTIONAL.map((key) => [key, form[key].trim() === '' ? null : form[key]])) as Record<Optional, string | null>),
        reviews: form.reviews.filter((review) => review.text.trim() !== '' || review.name.trim() !== ''),
        faq: form.faq.filter((item) => item.question.trim() !== '' || item.answer.trim() !== ''),
    };
}

const BAR = 'rounded-[3px] bg-muted-foreground/25';

const PICTURE = 'rounded-[3px] bg-muted-foreground/50';

const FLOW = 'rounded-[3px] bg-primary';

/** Each layout in small: the photo in grey, the booking in the primary, the rest as lines. */
const DRAWINGS: Record<Design, ReactNode> = {
    classic: (
        <>
            <span className={cn(BAR, 'h-1.5 w-1/3')} />
            <span className={cn(PICTURE, 'h-7')} />
            <span className={cn(FLOW, 'flex-1')} />
            <span className={cn(BAR, 'h-3')} />
        </>
    ),
    photo: (
        <>
            <span className={cn(PICTURE, 'h-10')} />
            <span className={cn(BAR, 'h-3')} />
            <span className={cn(BAR, 'h-3')} />
            <span className={cn(FLOW, 'flex-1')} />
        </>
    ),
    side: (
        <span className="flex flex-1 gap-1.5">
            <span className={cn(PICTURE, 'w-1/4')} />
            <span className="flex flex-1 flex-col gap-1.5">
                <span className={cn(FLOW, 'flex-1')} />
                <span className={cn(BAR, 'h-4')} />
            </span>
        </span>
    ),
    booking: (
        <>
            <span className="flex items-center gap-1.5">
                <span className={cn(PICTURE, 'h-4 w-6')} />
                <span className={cn(BAR, 'h-1.5 w-1/3')} />
            </span>
            <span className={cn(FLOW, 'flex-1')} />
            <span className={cn(PICTURE, 'h-4')} />
        </>
    ),
};

export default function ShopPage() {
    const { props } = usePage<Props>();
    const shell = useShell();
    const words: PageWords = stringsOf<PageStrings>(props.strings.page, shell.language);
    const { page, designs, limits } = props;
    const write = useOneWrite<'save'>({ save: words.text('save.wait') });
    const [form, setForm] = useState<Form>(() => formOf(page));
    // The page the fields were last seeded from, the saves landed, and the form the last one sent.
    const [opened, setOpened] = useState(page);
    const [saves, setSaves] = useState({ landed: 0, seeded: 0 });
    const [sent, setSent] = useState(form);

    if (saves.landed !== saves.seeded) {
        setSaves({ ...saves, seeded: saves.landed });
        setOpened(page);
        setForm(landed(form, sent, page));
    }
    const set = <K extends keyof Form>(key: K, value: Form[K]) => setForm({ ...form, [key]: value });

    const untitled = form.offer_title.trim() === '' && (form.offer_text.trim() !== '' || form.offer_until !== '') ? words.text('validation.offer_title') : null;
    const review = form.reviews.some((row) => half(row.text, row.name)) ? words.text('validation.review') : null;
    const question = form.faq.some((row) => half(row.question, row.answer)) ? words.text('validation.question') : null;
    const problem = untitled ?? review ?? question;

    const choose = (design: Design) => {
        const startOf = (value: Design) => designs.find((choice) => choice.value === value)?.parts ?? form.parts;

        setForm({ ...form, design, parts: partsUnder(form.parts, startOf(form.design), startOf(design)) });
    };

    const save = () => {
        if (problem === null) {
            setSent(form);
            write.visit(
                'save',
                (failure) => failure.sentence ?? words.text('save.error'),
                () => setSaves((held) => ({ ...held, landed: held.landed + 1 })),
                (options) => router.put(PATH, { ...bodyOf(form), was: Object.fromEntries(SHARED.map((key) => [key, opened[key]])) }, options),
            );
        }
    };

    return (
        <>
            <Head title={words.text('page.title')} />
            <PageHeader
                breadcrumb={<Breadcrumb label={words.text('page.back')} items={[{ label: words.text('page.back'), href: '/admin/settings', onClick: () => router.get('/admin/settings') }, { label: words.text('page.title') }]} />}
                title={words.text('page.title')}
                lead={words.text('page.lead')}
                actions={
                    <a href={props.hosted} target="_blank" rel="noopener noreferrer" className={cn('admin-shop-page__view', buttonLook())}>
                        {words.text('page.view')}
                    </a>
                }
            />
            <form
                className="admin-shop-page flex flex-col gap-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    save();
                }}
            >
                <Section id="design" title={words.text('designs.title')} wide>
                    <HelpLine>{words.text('designs.help')}</HelpLine>
                    <HelpLine>{words.text('designs.google')}</HelpLine>
                    <fieldset className="grid gap-3 @lg:grid-cols-2 @4xl:grid-cols-4">
                        <legend className="sr-only">{words.text('designs.label')}</legend>
                        {designs.map(({ value, opens_on_services: opens, href }) => {
                            const chosen = form.design === value;
                            const name = words.text(`designs.${value}`);

                            return (
                                <div key={value} className={cn('admin-design flex flex-col rounded-tile', chosen ? 'bg-muted inset-ring-[2.5px] inset-ring-primary' : 'bg-card inset-ring-[1.5px] inset-ring-border hover:inset-ring-ink-tertiary')}>
                                    <label className="flex flex-1 cursor-pointer flex-col gap-3 p-4">
                                        <span className="flex h-28 flex-col gap-1.5 rounded-inner border border-border bg-card p-2.5" aria-hidden="true">
                                            {DRAWINGS[value]}
                                        </span>
                                        <span className="flex items-center gap-2.5">
                                            <input type="radio" name="design" value={value} checked={chosen} className="size-4.5 shrink-0 accent-primary focus-ring-field" aria-describedby={`design-${value}-help design-${value}-google`} onChange={() => choose(value)} />
                                            <span className="text-body font-semibold">{name}</span>
                                        </span>
                                        <span id={`design-${value}-help`} className="text-label font-medium text-muted-foreground">
                                            {words.text(`designs.${value}_help`)}
                                        </span>
                                        <span id={`design-${value}-google`} className="admin-design__google mt-auto flex items-start gap-1.5 text-label font-medium">
                                            {opens === 'always' ? <Check className="mt-0.5 size-4 shrink-0" aria-hidden="true" /> : <Minus className="mt-0.5 size-4 shrink-0 text-muted-foreground" aria-hidden="true" />}
                                            {words.text(`designs.google_${opens}`)}
                                        </span>
                                    </label>
                                    <a href={href} target="_blank" rel="noopener noreferrer" aria-label={words.text('designs.preview', { design: name })} className="flex min-h-11 items-center px-4 pb-2 text-body-sm font-semibold underline underline-offset-4">
                                        {words.text('page.view')}
                                    </a>
                                </div>
                            );
                        })}
                    </fieldset>
                </Section>

                <DomainOffer price={props.domain_offer} strings={props.strings.domain} size="card" />

                <Section id="parts" title={words.text('parts.title')}>
                    <HelpLine className="@xl:col-span-2">{words.text('parts.help')}</HelpLine>
                    {PARTS.filter((part) => part !== 'card' || form.design === 'side').map((part) => (
                        <CheckField key={part} id={`part-${part}`} label={words.text(`parts.${part}`)} help={part in EXPLAINED ? words.text(EXPLAINED[part as keyof typeof EXPLAINED]) : undefined} checked={form.parts[part]} onChange={(on) => set('parts', { ...form.parts, [part]: on })} />
                    ))}
                </Section>

                <Section id="texts" title={words.text('texts.title')} wide>
                    <Field id="page-tagline" label={words.text('texts.tagline')} help={words.text('texts.tagline_help')}>
                        {(control) => <TextInput {...control} value={form.tagline} maxLength={limits.tagline} autoComplete="off" onChange={(event) => set('tagline', event.target.value)} />}
                    </Field>
                </Section>

                <Section id="contact" title={words.text('contact.title')}>
                    <HelpLine className="@xl:col-span-2">{words.text('contact.help')}</HelpLine>
                    <Field id="page-phone" label={words.text('contact.phone')}>
                        {(control) => <TextInput {...control} type="tel" value={form.phone} maxLength={limits.phone} autoComplete="off" onChange={(event) => set('phone', event.target.value)} />}
                    </Field>
                    <Field id="page-public_email" label={words.text('contact.public_email')}>
                        {(control) => <TextInput {...control} inputMode="email" value={form.public_email} maxLength={255} autoComplete="off" onChange={(event) => set('public_email', event.target.value)} />}
                    </Field>
                    {LINKS.map((link) => (
                        <Field key={link} id={`page-${link}`} label={words.text(`contact.${link}`)} help={link === 'maps' ? words.text('contact.maps_help') : undefined}>
                            {(control) => <TextInput {...control} inputMode="url" placeholder="https://" value={form[link]} maxLength={link === 'maps' ? limits.maps : limits.link} autoComplete="off" onChange={(event) => set(link, event.target.value)} />}
                        </Field>
                    ))}
                </Section>

                <Section id="offer" title={words.text('offer.title')}>
                    <Field id="page-offer-title" label={words.text('offer.name')} error={untitled}>
                        {(control) => <TextInput {...control} value={form.offer_title} maxLength={limits.offer_title} autoComplete="off" onChange={(event) => set('offer_title', event.target.value)} />}
                    </Field>
                    <Field id="page-offer-until" label={words.text('offer.until')} help={words.text('offer.until_help')}>
                        {(control) => <DateField {...control} value={form.offer_until} clock={clockOf(props)} weekStart={props.settings.week_start} onChange={(value) => set('offer_until', value)} />}
                    </Field>
                    <Field id="page-offer-text" label={words.text('offer.text')} className="@xl:col-span-2">
                        {(control) => <Textarea {...control} rows={2} value={form.offer_text} maxLength={limits.offer_text} onChange={(event) => set('offer_text', event.target.value)} />}
                    </Field>
                </Section>

                <Section id="reviews" title={words.text('reviews.title')} wide>
                    <HelpLine>{words.text('reviews.help')}</HelpLine>
                    <Rows
                        rows={form.reviews}
                        max={limits.reviews}
                        blank={{ text: '', name: '' }}
                        add={words.text('reviews.add')}
                        remove={words.text('reviews.remove')}
                        removeOf={(n) => words.text('reviews.remove_of', { n })}
                        onChange={(rows) => set('reviews', rows)}
                    >
                        {(row, index, change) => (
                            <>
                                <Field id={`review-${String(index)}-text`} label={words.text('reviews.text')} error={half(row.text, row.name) ? review : null}>
                                    {(control) => <Textarea {...control} rows={2} value={row.text} maxLength={limits.review} onChange={(event) => change({ ...row, text: event.target.value })} />}
                                </Field>
                                <Field id={`review-${String(index)}-name`} label={words.text('reviews.name')}>
                                    {(control) => <TextInput {...control} value={row.name} maxLength={limits.reviewer} autoComplete="off" onChange={(event) => change({ ...row, name: event.target.value })} />}
                                </Field>
                            </>
                        )}
                    </Rows>
                </Section>

                <Section id="faq" title={words.text('faq.title')} wide>
                    <HelpLine>{words.text('faq.help')}</HelpLine>
                    <Rows
                        rows={form.faq}
                        max={limits.questions}
                        blank={{ question: '', answer: '' }}
                        add={words.text('faq.add')}
                        remove={words.text('faq.remove')}
                        removeOf={(n) => words.text('faq.remove_of', { n })}
                        onChange={(rows) => set('faq', rows)}
                    >
                        {(row, index, change) => (
                            <>
                                <Field id={`faq-${String(index)}-question`} label={words.text('faq.question')} error={half(row.question, row.answer) ? question : null}>
                                    {(control) => <TextInput {...control} value={row.question} maxLength={limits.question} autoComplete="off" onChange={(event) => change({ ...row, question: event.target.value })} />}
                                </Field>
                                <Field id={`faq-${String(index)}-answer`} label={words.text('faq.answer')}>
                                    {(control) => <Textarea {...control} rows={2} value={row.answer} maxLength={limits.answer} onChange={(event) => change({ ...row, answer: event.target.value })} />}
                                </Field>
                            </>
                        )}
                    </Rows>
                </Section>

                <Section id="google" title={words.text('google.title')} wide>
                    <HelpLine>{words.text('google.help')}</HelpLine>
                    <Field id="page-seo_title" label={words.text('google.seo_title')} help={words.text('google.seo_title_help')}>
                        {(control) => <TextInput {...control} value={form.seo_title} maxLength={limits.seo_title} autoComplete="off" onChange={(event) => set('seo_title', event.target.value)} />}
                    </Field>
                    <Field id="page-seo_description" label={words.text('google.seo_description')} help={words.text('google.seo_description_help')}>
                        {(control) => <Textarea {...control} rows={2} value={form.seo_description} maxLength={limits.seo_description} onChange={(event) => set('seo_description', event.target.value)} />}
                    </Field>
                    <figure className="admin-sample flex flex-col gap-1 rounded-inner border border-border bg-card p-4">
                        <figcaption className="text-label font-medium text-muted-foreground">{words.text('google.sample')}</figcaption>
                        <span className="truncate text-body-sm">{props.hosted}</span>
                        <span className="text-body font-semibold break-words">{written(form.seo_title) ?? props.tenant.name}</span>
                        <span className="text-body-sm break-words text-muted-foreground">{shortened(written(form.seo_description) ?? written(form.tagline) ?? props.described)}</span>
                    </figure>
                    <Field id="page-search_console" label={words.text('google.search_console')} help={words.text('google.search_console_help')}>
                        {(control) => <TextInput {...control} value={form.search_console} maxLength={300} autoComplete="off" spellCheck={false} onChange={(event) => set('search_console', event.target.value)} />}
                    </Field>
                </Section>

                <Section id="analytics" title={words.text('analytics.title')} wide>
                    <Field id="page-analytics" label={words.text('analytics.label')} help={words.text('analytics.help')}>
                        {(control) => <TextInput {...control} value={form.analytics} placeholder="G-" maxLength={40} autoComplete="off" spellCheck={false} onChange={(event) => set('analytics', event.target.value)} />}
                    </Field>
                </Section>

                <Section id="terms" title={words.text('terms.title')} wide>
                    <Field id="page-terms" label={words.text('terms.label')} help={words.text('terms.help')}>
                        {(control) => <Textarea {...control} rows={8} value={form.terms} maxLength={limits.terms} onChange={(event) => set('terms', event.target.value)} />}
                    </Field>
                </Section>

                <SaveBar reason={problem}>
                    <Button type="submit" variant="primary" className="admin-shop-page__save" disabled={problem !== null} busy={write.inFlight === 'save'} busyLabel={words.text('save.saving')}>
                        {words.text('save.save')}
                    </Button>
                </SaveBar>
            </form>
        </>
    );
}

type RowsProps<R> = {
    rows: R[];
    max: number;
    blank: R;
    add: string;
    remove: string;
    removeOf: (n: string) => string;
    onChange: (rows: R[]) => void;
    children: (row: R, index: number, change: (row: R) => void) => ReactNode;
};

/** A numbered list of two-field rows the owner adds to and removes from, up to the most the page takes. */
function Rows<R>({ rows, max, blank, add, remove, removeOf, onChange, children }: RowsProps<R>) {
    return (
        <>
            {rows.length > 0 && (
                <ol className="admin-rows flex flex-col divide-y divide-border">
                    {rows.map((row, index) => (
                        <li key={index} className="flex gap-3 px-3 py-4 odd:bg-muted/60">
                            <span className="text-body-sm font-semibold text-muted-foreground">{index + 1}</span>
                            <div className="flex min-w-0 flex-1 flex-col gap-3">
                                {children(row, index, (next) => onChange(rows.map((held, at) => (at === index ? next : held))))}
                                <Button variant="link" destructive className="admin-rows__remove min-h-11 self-start" aria-label={removeOf(String(index + 1))} onClick={() => onChange(rows.filter((_, at) => at !== index))}>
                                    {remove}
                                </Button>
                            </div>
                        </li>
                    ))}
                </ol>
            )}
            {rows.length < max && (
                <Button className="admin-rows__add self-start justify-self-start" onClick={() => onChange([...rows, blank])}>
                    {add}
                </Button>
            )}
        </>
    );
}
