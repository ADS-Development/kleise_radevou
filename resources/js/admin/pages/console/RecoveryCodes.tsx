import { Head, router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { ConsoleWordmark } from '@/shell/Wordmark';
import type { Brand } from '@/types';
import { Door } from '../auth/Door';

/*
 * The recovery codes, shown once, right after an operator's authenticator app was set up: the
 * operator is signed in already, and Continue goes where the sign-in was headed.
 */

export default function RecoveryCodes({ codes, next, brand }: { codes: string[]; next: string; brand: Brand }) {
    return (
        <>
            <Head title="Your recovery codes" />
            <Door
                className="admin-console-recovery"
                mark={
                    <p className="admin-console-login-name font-semibold">
                        <ConsoleWordmark name={brand.name} />
                    </p>
                }
            >
                <h1 className="text-dialog-title">Save your recovery codes</h1>
                <p className="text-sm text-muted-foreground">If you lose your phone, each of these signs you in once. Keep them somewhere safe. They are not shown again.</p>
                <ul className="admin-console-recovery-codes grid grid-cols-2 gap-2 font-mono text-sm">
                    {codes.map((code) => (
                        <li key={code}>{code}</li>
                    ))}
                </ul>
                <Button variant="primary" size="large" className="admin-console-recovery-continue w-full" onClick={() => router.visit(next)}>
                    I saved them, continue
                </Button>
            </Door>
        </>
    );
}
