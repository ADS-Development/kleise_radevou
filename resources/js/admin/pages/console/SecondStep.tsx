import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Field, useFocusFirstFailing } from '@/components/ui/field';
import { TextInput } from '@/components/ui/input';
import { Notice } from '@/components/ui/notice';
import { ConsoleWordmark } from '@/shell/Wordmark';
import type { Brand } from '@/types';
import { Door } from '../auth/Door';

/*
 * The console's second sign-in step, in the door's frame: the code an authenticator app shows, or
 * a recovery code. An operator with no app yet is handed the setup, the QR code with the key under
 * it for a phone that cannot read one, and the same field takes the first code the app shows. The
 * refusal prop is the sentence past the limit; a code refused comes back as the field's error.
 */

const CODE_URL = '/login/code';

type Props = { refusal: string | null; setup: { qr: string; key: string } | null; brand: Brand };

export default function SecondStep({ refusal, setup, brand }: Props) {
    const form = useForm({ code: '' });
    const fields = useFocusFirstFailing(form.errors);
    const title = setup === null ? 'Enter your code' : 'Set up your second step';

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(CODE_URL, { onError: () => form.reset('code') });
    };

    return (
        <>
            <Head title={title} />
            <Door
                className="admin-console-code"
                mark={
                    <p className="admin-console-login-name font-semibold">
                        <ConsoleWordmark name={brand.name} />
                    </p>
                }
            >
                <h1 className="text-dialog-title">{title}</h1>
                {setup === null ? (
                    <p className="text-sm text-muted-foreground">Open your authenticator app and type the 6 digits it shows. Lost your phone? Type one of your recovery codes.</p>
                ) : (
                    <div className="admin-console-code-setup flex flex-col gap-3 text-sm">
                        <p>Scan this with an authenticator app, such as Google Authenticator or Microsoft Authenticator, then type the 6 digits it shows.</p>
                        <img src={setup.qr} alt="QR code for your authenticator app" width={200} height={200} className="self-center" />
                        <p className="text-muted-foreground">
                            Cannot scan it? Type this key in the app: <span className="admin-console-code-key font-mono text-foreground">{setup.key}</span>
                        </p>
                    </div>
                )}
                <form ref={fields} className="flex flex-col gap-4" onSubmit={submit} noValidate>
                    <Field id="console-code" label="Code" error={form.errors.code}>
                        {(control) => <TextInput {...control} name="code" autoComplete="one-time-code" autoCapitalize="characters" value={form.data.code} onChange={(event) => form.setData('code', event.target.value)} />}
                    </Field>
                    {refusal !== null && (
                        <Notice kind="warning" className="admin-login-problem">
                            {refusal}
                        </Notice>
                    )}
                    <Button type="submit" variant="primary" size="large" className="admin-console-code-submit w-full" busy={form.processing} busyLabel="Checking">
                        Continue
                    </Button>
                </form>
            </Door>
        </>
    );
}
