import { type DragEvent, useRef, useState } from 'react';
import { Download, FileSpreadsheet } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { save } from '@/lib/download';
import { useShell } from '@/lib/strings';
import { cn } from '@/lib/utils';
import { useCustomers } from '../words';
import { csvOf } from './model';

/*
 * The first step: a file dropped or chosen, which is read at once, and for who has none a blank
 * one to fill in, made here with the four titles the import knows.
 */

const TYPES = '.xlsx,.csv,.txt,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

export function FileStep({ most, busy, onFile }: { most: string; busy: boolean; onFile: (file: File) => void }) {
    const words = useCustomers();
    const language = useShell().language;
    const chooser = useRef<HTMLInputElement>(null);
    const [over, setOver] = useState(false);

    const dropped = (event: DragEvent) => {
        event.preventDefault();
        setOver(false);
        const file = event.dataTransfer.files[0];

        if (file !== undefined && !busy) {
            onFile(file);
        }
    };

    const blank = () =>
        save(csvOf([[words.text('import.columns.name'), words.text('import.columns.phone'), words.text('import.columns.email'), words.text('import.columns.note')]], language), words.text('import.file.blank_name'));

    return (
        <Card className="admin-card admin-import-file flex flex-col gap-4.5">
            <div
                className={cn(
                    'admin-import-drop flex flex-col items-center gap-3 rounded-inner border-2 border-dashed px-6 py-14 text-center max-wide:px-4 max-wide:py-9',
                    over ? 'border-primary bg-primary/5' : 'border-primary/40 bg-muted/60',
                )}
                onDragOver={(event) => {
                    event.preventDefault();
                    setOver(true);
                }}
                onDragLeave={() => setOver(false)}
                onDrop={dropped}
            >
                <FileSpreadsheet aria-hidden="true" className="size-10 text-primary-deep" />
                <h2 className="text-card-title">{words.text('import.file.drop')}</h2>
                <p className="text-body-sm text-muted-foreground">{words.text('import.file.limit', { most })}</p>
                <input
                    ref={chooser}
                    type="file"
                    hidden
                    className="admin-import-drop__file"
                    accept={TYPES}
                    onChange={(event) => {
                        const file = event.target.files?.[0];
                        event.target.value = '';

                        if (file !== undefined) {
                            onFile(file);
                        }
                    }}
                />
                <Button variant="primary" size="large" className="admin-import-drop__choose" busy={busy} busyLabel={words.text('import.file.reading')} onClick={() => chooser.current?.click()}>
                    {words.text('import.file.choose')}
                </Button>
            </div>
            <div className="grid grid-cols-[repeat(auto-fit,minmax(min(16rem,100%),1fr))] gap-x-6 gap-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="min-w-0 flex-1 basis-44 text-body-sm">
                        <strong className="block font-semibold">{words.text('import.file.blank_title')}</strong>
                        <span className="text-muted-foreground">{words.text('import.file.blank_help')}</span>
                    </p>
                    <Button className="admin-import-blank" icon={<Download />} onClick={blank}>
                        {words.text('import.file.blank')}
                    </Button>
                </div>
                <p className="text-body-sm">
                    <strong className="block font-semibold">{words.text('import.file.from_title')}</strong>
                    <span className="text-muted-foreground">{words.text('import.file.from_help')}</span>
                </p>
            </div>
        </Card>
    );
}
