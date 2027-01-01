import { Check } from 'lucide-react';
import { cn } from '@/lib/utils';
import { useCustomers } from '../words';

/*
 * Where the import stands: its four steps in a row, the one on screen in bold and marked current,
 * the ones behind it ticked.
 */

export const STEPS = ['file', 'columns', 'check', 'done'] as const;

export type Step = (typeof STEPS)[number];

export function Steps({ step }: { step: Step }) {
    const words = useCustomers();
    const on = STEPS.indexOf(step);

    return (
        <ol className="admin-import-steps flex flex-wrap gap-x-6 gap-y-2" aria-label={words.text('import.steps.label')}>
            {STEPS.map((name, at) => (
                <li key={name} className={cn('flex items-center gap-2.5 text-body-sm', at === on ? 'font-bold' : 'font-medium text-muted-foreground')} aria-current={at === on ? 'step' : undefined}>
                    <span aria-hidden="true" className={cn('grid size-7.5 shrink-0 place-items-center rounded-full text-sm font-bold', at <= on ? 'bg-primary text-primary-foreground' : 'bg-muted text-foreground')}>
                        {at < on ? <Check className="size-4" /> : at + 1}
                    </span>
                    {words.text(`import.steps.${name}`)}
                </li>
            ))}
        </ol>
    );
}
