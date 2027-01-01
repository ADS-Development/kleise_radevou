import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Undo2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Confirm } from '@/components/ui/confirm';
import { useOneWrite } from '@/lib/one-write';
import { useCustomers } from '../words';
import { IMPORT_URL } from './ask';

/*
 * Takes an import back, after saying what goes and what stays; the server lands on the customers
 * with its flash.
 */
export function UndoImport({ id, file }: { id: number; file: string }) {
    const words = useCustomers();
    const write = useOneWrite({ undo: words.text('import.done.undoing') });
    const [asked, setAsked] = useState(false);
    const undo = () =>
        write.visit(
            'undo',
            (failure) => failure.sentence ?? words.text('import.done.undo_error'),
            () => setAsked(false),
            (options) => router.post(`${IMPORT_URL}/${String(id)}/undo`, {}, options),
        );

    return (
        <>
            <Button className="admin-import-undo" icon={<Undo2 />} aria-label={words.text('import.done.undo_label', { file })} onClick={() => setAsked(true)}>
                {words.text('import.done.undo')}
            </Button>
            <Confirm
                open={asked}
                title={words.text('import.done.undo_title')}
                name="admin-import-undo-confirm"
                confirmLabel={words.text('import.done.undo')}
                keepLabel={words.text('contact.cancel')}
                busyLabel={words.text('import.done.undoing')}
                pending={words.text('import.done.undoing')}
                busy={write.inFlight !== null}
                onConfirm={undo}
                onDismiss={() => setAsked(false)}
            >
                <p>{words.text('import.done.undo_body')}</p>
            </Confirm>
        </>
    );
}
