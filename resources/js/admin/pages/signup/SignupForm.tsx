import { type FormEvent, Fragment, useState } from 'react';
import { fill } from '../../../booking/placeholders';
import { tagged } from '../../../booking/tagged';
import { Button } from '@/components/ui/button';
import { CHECK_BOX } from '@/components/ui/check-field';
import { ErrorLine, Field, HelpLine, useFocusFirstFailing } from '@/components/ui/field';
import { TextInput } from '@/components/ui/input';
import { Notice } from '@/components/ui/notice';
import { Select } from '@/components/ui/select';
import { upperCurrency } from '@/settings/model';
import type { SignupStrings } from '@/types';
import { addressFrom } from './address';
import { Turnstile, type TurnstileWidget } from './Turnstile';

/*
 * The signup form as it renders, in two groups. The business: its name, the address its page takes,
 * suggested from the name until the person writes another, its kind and its tax number, with the
 * time zone and the currency, both already chosen, folded under one line that says them and open
 * where either is refused. Then the owner's account. No plan and no card: the
 * signup starts a trial once the owner's email is confirmed. The currency is upper-cased on every
 * keystroke and holds three characters, as the Settings screen's is, so the server's rule, which
 * folds no case, never refuses three typed letters. Every label, placeholder, help line, group
 * name and button is a string of signup.php the server handed the page in the request's language;
 * the form holds no sentence of its own. Every refusal is the server's sentence on its field, and
 * focus moves to the first field so marked once the answer lands; the limit and an expired link
 * name no field and are a polite notice above the button, leaving focus where it was. The button
 * is busy while the answer is on its way.
 *
 * While the server hands the form Cloudflare Turnstile's widget, the anti-spam check sits above
 * the button and its token is the form's turnstile_token field, its refusal named under the
 * widget as any field's is; `attempt` is the count of refused answers, and each one mounts the
 * widget anew for a fresh token. Without the widget there is no check and no such field.
 *
 * The widget draws a fixed 300px box. Where the form card leaves less room than that inside its
 * padding, on the narrowest phones, the widget's row runs out across the card's side padding,
 * 20px each side in the compact layout, and centres the box in the card, so it fits down to a
 * 348px window. Its refusal stays inside the padding with every other field's.
 *
 * The terms' box sits after the password and above the anti-spam check: one required checkbox
 * labelled by one sentence of signup.php, whose two link texts sit between the named tags <terms>
 * and <privacy>; tagged() turns each pair into a link to the legal page the server named in the
 * form's language, opening in a new tab so the form keeps what was typed, and nothing of the
 * sentence is read as markup. The box has no help line of its own; its refusal shows under it as
 * every field's does, and the box announces it as the field shell marks a control, so the focus
 * move finds it. Ticked, the field posts TERMS_TICKED, one value of the server's accepted rule;
 * unticked, it posts nothing the rule accepts.
 *
 * The tax number's help is the shape it is typed in. The news' box follows the terms': a consent of its own, optional, unticked at the start, and refused never.
 */

/** What the terms box posts once ticked, one value of the server's accepted rule. */
export const TERMS_TICKED = '1';

/** A group of the form and its name. */
const GROUP = 'flex min-w-0 flex-col gap-4';
const LEGEND = 'mb-4 font-display text-lg font-semibold';

export type SignupCategory = { value: string; label: string };

export type SignupData = {
    slug: string;
    name: string;
    tax_id: string;
    category: string;
    timezone: string;
    currency: string;
    owner_name: string;
    owner_email: string;
    password: string;
    terms: string;
    marketing: string;
    turnstile_token: string;
};

export type SignupErrors = Partial<Record<keyof SignupData, string>>;

/** The two legal pages the terms box links, in the form's language. */
export type SignupLegal = { terms: string; privacy: string };

type Props = {
    data: SignupData;
    strings: SignupStrings;
    categories: SignupCategory[];
    timezones: string[];
    centralHost: string;
    legal: SignupLegal;
    /** Whether the business registry will be asked about the tax number, which its help then says. */
    taxCheck: boolean;
    refusal: string | null;
    turnstile: TurnstileWidget | null;
    attempt: number;
    errors: SignupErrors;
    processing: boolean;
    onChange: (field: keyof SignupData, value: string) => void;
    onSubmit: () => void;
};

export function SignupForm({ data, strings, categories, timezones, centralHost, legal, taxCheck, refusal, turnstile, attempt, errors, processing, onChange, onSubmit }: Props) {
    const form = useFocusFirstFailing(errors);
    const labels = strings.form;
    const [more, setMore] = useState(false);
    const unfolded = more || errors.timezone !== undefined || errors.currency !== undefined;
    // Read beside a refusal too, where a field's own help gives way: the address is chosen once.
    const address = `${data.slug.trim().toLowerCase() || labels.slug_example}.${centralHost}. ${labels.slug_final}`;
    // The address follows the name until the person writes one of their own.
    const rename = (name: string) => {
        if (data.slug === addressFrom(data.name)) {
            onChange('slug', addressFrom(name));
        }

        onChange('name', name);
    };
    const submit = (event: FormEvent) => {
        event.preventDefault();
        onSubmit();
    };
    const text = (field: keyof SignupData, label: string, type = 'text', autoComplete = 'off') => (
        <Field id={`signup-${field}`} label={label} error={errors[field]}>
            {(control) => <TextInput {...control} name={field} type={type} autoComplete={autoComplete} value={data[field]} onChange={(event) => onChange(field, event.target.value)} />}
        </Field>
    );
    const notice = refusal;
    const check = errors.turnstile_token ?? '';
    const terms = errors.terms ?? '';
    const link = (href: string) => (linkText: string) => (
        <a href={href} target="_blank" rel="noopener noreferrer" className="admin-signup-terms__link underline">
            {linkText}
        </a>
    );

    return (
        <form ref={form} className="flex flex-col gap-6" onSubmit={submit} noValidate>
            <fieldset className={GROUP}>
                <legend className={LEGEND}>{labels.business_group}</legend>
                <Field id="signup-name" label={labels.name} error={errors.name}>
                    {(control) => <TextInput {...control} name="name" autoComplete="organization" value={data.name} onChange={(event) => rename(event.target.value)} />}
                </Field>
                <Field id="signup-slug" label={labels.slug} help={address} error={errors.slug}>
                    {(control) => (
                        <>
                            <TextInput {...control} name="slug" autoComplete="off" value={data.slug} autoCapitalize="none" spellCheck={false} onChange={(event) => onChange('slug', event.target.value)} />
                            {errors.slug !== undefined && <HelpLine>{address}</HelpLine>}
                        </>
                    )}
                </Field>
                <Field id="signup-category" label={labels.category} error={errors.category}>
                    {(control) => (
                        <Select
                            {...control}
                            name="category"
                            value={data.category}
                            onChange={(value) => onChange('category', value)}
                            options={[{ value: '', label: labels.category_placeholder }, ...categories]}
                        />
                    )}
                </Field>
                <Field id="signup-tax_id" label={labels.tax_id} help={taxCheck ? `${labels.tax_id_help} ${labels.tax_id_check}` : labels.tax_id_help} error={errors.tax_id}>
                    {(control) => <TextInput {...control} name="tax_id" autoComplete="off" value={data.tax_id} maxLength={30} onChange={(event) => onChange('tax_id', event.target.value)} />}
                </Field>
                <details className="admin-signup-more" open={unfolded} onToggle={(event) => setMore(event.currentTarget.open)}>
                    <summary className="focus-ring min-h-11 cursor-pointer content-center rounded-md text-body-sm text-muted-foreground">{fill(labels.more, { timezone: data.timezone, currency: data.currency })}</summary>
                    <div className="flex flex-col gap-4 pt-2">
                        <Field id="signup-timezone" label={labels.timezone} error={errors.timezone}>
                            {(control) => (
                                <Select
                                    {...control}
                                    name="timezone"
                                    value={data.timezone}
                                    onChange={(value) => onChange('timezone', value)}
                                    options={[{ value: '', label: labels.timezone_placeholder }, ...timezones.map((zone) => ({ value: zone, label: zone }))]}
                                />
                            )}
                        </Field>
                        <Field id="signup-currency" label={labels.currency} help={labels.currency_help} error={errors.currency}>
                            {(control) => <TextInput {...control} name="currency" value={data.currency} maxLength={3} autoComplete="off" onChange={(event) => onChange('currency', upperCurrency(event.target.value))} />}
                        </Field>
                    </div>
                </details>
            </fieldset>
            <fieldset className={GROUP}>
                <legend className={LEGEND}>{labels.owner_group}</legend>
                {text('owner_name', labels.owner_name, 'text', 'name')}
                {text('owner_email', labels.owner_email, 'email', 'email')}
                <Field id="signup-password" label={labels.password} help={labels.password_help} error={errors.password}>
                    {(control) => <TextInput {...control} name="password" type="password" autoComplete="new-password" value={data.password} onChange={(event) => onChange('password', event.target.value)} />}
                </Field>
            </fieldset>
            <div className="admin-field admin-signup-terms flex flex-col gap-1">
                <div className="flex items-start gap-2">
                    <input
                        type="checkbox"
                        id="signup-terms"
                        name="terms"
                        className={`admin-check-field__tick ${CHECK_BOX}`}
                        checked={data.terms === TERMS_TICKED}
                        aria-invalid={terms === '' ? undefined : true}
                        aria-describedby={terms === '' ? undefined : 'signup-terms-error'}
                        onChange={(event) => onChange('terms', event.target.checked ? TERMS_TICKED : '')}
                    />
                    <label htmlFor="signup-terms" className="admin-check-field__label text-sm">
                        {tagged(labels.terms, { terms: link(legal.terms), privacy: link(legal.privacy) }).map((part, index) => (
                            <Fragment key={index}>{part}</Fragment>
                        ))}
                    </label>
                </div>
                {terms !== '' && <ErrorLine id="signup-terms-error">{terms}</ErrorLine>}
            </div>
            <div className="admin-field admin-signup-marketing flex items-start gap-2">
                <input
                    type="checkbox"
                    id="signup-marketing"
                    name="marketing"
                    className={`admin-check-field__tick ${CHECK_BOX}`}
                    checked={data.marketing === TERMS_TICKED}
                    onChange={(event) => onChange('marketing', event.target.checked ? TERMS_TICKED : '')}
                />
                <label htmlFor="signup-marketing" className="admin-check-field__label text-sm">
                    {labels.marketing}
                </label>
            </div>
            {turnstile !== null && (
                <div
                    id="signup-turnstile_token"
                    className="admin-field admin-signup-check @container flex flex-col gap-1"
                    role="group"
                    aria-label={labels.check}
                    tabIndex={-1}
                    aria-invalid={check === '' ? undefined : true}
                    aria-describedby={check === '' ? undefined : 'signup-turnstile_token-error'}
                >
                    <div className="@max-[300px]:-mx-5 @max-[300px]:flex @max-[300px]:justify-center">
                        <Turnstile key={attempt} siteKey={turnstile.siteKey} script={turnstile.script} onToken={(token) => onChange('turnstile_token', token)} />
                    </div>
                    {check !== '' && <ErrorLine id="signup-turnstile_token-error">{check}</ErrorLine>}
                </div>
            )}
            {notice !== null && (
                <Notice kind="warning" className="admin-signup-problem">
                    {notice}
                </Notice>
            )}
            <Button type="submit" variant="primary" className="admin-signup-submit" busy={processing} busyLabel={labels.submitting}>
                {labels.submit}
            </Button>
        </form>
    );
}
