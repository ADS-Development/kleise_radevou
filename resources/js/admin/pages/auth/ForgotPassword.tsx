import { Head, Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, buttonLook } from '@/components/ui/button';
import { Field, useFocusFirstFailing } from '@/components/ui/field';
import { TextInput } from '@/components/ui/input';
import { Notice } from '@/components/ui/notice';
import { useShell } from '@/lib/strings';
import { cn } from '@/lib/utils';
import { Mark } from '@/shell/Mark';
import type { GuestProps } from '@/types';
import { FORGOT_PASSWORD_URL, LOGIN_URL } from './addresses';
import { Door } from './Door';

/*
 * The forgotten password's page, outside the shell, in the sign-in page's door: one address and a
 * Send link button. Once the form is sent the same address answers with what to do next, look in
 * the mailbox, in place of the form, whatever address was typed: nothing here says whether anybody
 * signs in with it. An address that is not one comes back on the field, and the limit's refusal is
 * a notice above the button, as on the sign-in page. The way back to the sign-in page is under
 * both. Its words are the shell's forgot_password group, in the page's language.
 */

const TEXT_LINK = 'focus-ring self-center rounded-sm text-body-sm font-semibold text-primary-deep underline underline-offset-2';

export default function ForgotPassword({ refusal, sent = false }: { refusal: string | null; sent?: boolean }) {
    const page = usePage<Partial<GuestProps>>();
    const shell = useShell();
    const title = shell.text(sent ? 'forgot_password.sent_title' : 'forgot_password.title');

    return (
        <>
            <Head title={title} />
            <Door className="admin-forgot-password" mark={page.props.brand === undefined ? undefined : <Mark name={page.props.brand.name} />}>
                <div className="flex flex-col gap-1">
                    {page.props.tenant !== undefined && <p className="admin-forgot-password__business text-body-sm text-muted-foreground wrap-anywhere">{page.props.tenant.name}</p>}
                    <h1 className="text-dialog-title">{title}</h1>
                </div>
                {sent ? <Sent /> : <AskForLink refusal={refusal} />}
            </Door>
        </>
    );
}

function Sent() {
    const shell = useShell();

    return (
        <>
            <div role="status" className="admin-forgot-password__sent flex flex-col gap-3 text-body">
                <p>{shell.text('forgot_password.sent')}</p>
                <p className="text-body-sm text-muted-foreground">{shell.text('forgot_password.sent_help')}</p>
            </div>
            <Link href={LOGIN_URL} className={cn(buttonLook('primary', 'large'), 'admin-forgot-password__back w-full')}>
                {shell.text('forgot_password.back')}
            </Link>
            <Link href={FORGOT_PASSWORD_URL} className={cn('admin-forgot-password__again', TEXT_LINK)}>
                {shell.text('forgot_password.again')}
            </Link>
        </>
    );
}

function AskForLink({ refusal }: { refusal: string | null }) {
    const shell = useShell();
    const form = useForm({ email: '' });
    const ref = useFocusFirstFailing(form.errors);
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(FORGOT_PASSWORD_URL);
    };

    return (
        <>
            <p className="admin-forgot-password__lead text-body">{shell.text('forgot_password.lead')}</p>
            <form ref={ref} className="flex flex-col gap-4" onSubmit={submit} noValidate>
                <Field id="forgot-password-email" label={shell.text('forgot_password.email')} error={form.errors.email}>
                    {(control) => <TextInput {...control} name="email" type="email" autoComplete="username" value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} />}
                </Field>
                {refusal !== null && (
                    <Notice kind="warning" className="admin-forgot-password__problem">
                        {refusal}
                    </Notice>
                )}
                <Button type="submit" variant="primary" size="large" className="admin-forgot-password__submit w-full" busy={form.processing} busyLabel={shell.text('forgot_password.submitting')}>
                    {shell.text('forgot_password.submit')}
                </Button>
            </form>
            <Link href={LOGIN_URL} className={cn('admin-forgot-password__back', TEXT_LINK)}>
                {shell.text('forgot_password.back')}
            </Link>
        </>
    );
}
