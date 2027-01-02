import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { CheckField } from '@/components/ui/check-field';
import { ErrorLine } from '@/components/ui/field';
import { Notice } from '@/components/ui/notice';
import { Select } from '@/components/ui/select';
import { Table, TableBody, TableHead, TableRow, Td, Th } from '@/components/ui/table';
import { useCustomers } from '../words';
import { type Column, COLUMNS, customerRows, named, type Sheet } from './model';

/*
 * The second step: what each column of the file is, guessed and open to correction, with its title
 * and the first cell that says something, and the word that the customers know their details are
 * kept. Check is pressed whatever is missing, and says what is.
 */

type Props = { sheet: Sheet; consent: boolean; busy: boolean; onSheet: (sheet: Sheet) => void; onConsent: (consent: boolean) => void; onBack: () => void; onCheck: () => void };

export function ColumnsStep({ sheet, consent, busy, onSheet, onConsent, onBack, onCheck }: Props) {
    const words = useCustomers();
    const [tried, setTried] = useState(false);
    const rows = customerRows(sheet);
    const titles = sheet.rows.find((row) => row.line === sheet.titles);
    const hasName = named(sheet.columns);
    const title = (at: number) => titles?.cells[at] || words.text('import.columns.numbered', { n: String(at + 1) });
    const options = COLUMNS.map((column) => ({ value: column, label: words.text(`import.columns.${column}`) }));

    const check = () => {
        setTried(true);

        if (hasName && consent) {
            onCheck();
        }
    };

    return (
        <div className="admin-import-columns flex flex-col gap-4">
            <Notice kind={hasName ? 'success' : 'warning'}>{words.text(hasName ? 'import.columns.known' : 'import.columns.unknown')}</Notice>
            <Card flush className="admin-card @container" aria-labelledby="import-columns-head">
                <div className="flex flex-col gap-3 px-6.5 pt-6 pb-3.5 max-wide:px-4.5">
                    <h2 id="import-columns-head" className="text-card-title wrap-anywhere">
                        {words.text('import.columns.heading', { file: sheet.name, rows: String(rows.length) })}
                    </h2>
                    <CheckField
                        id="import-titles"
                        label={words.text('import.columns.titles')}
                        checked={sheet.titles !== null}
                        onChange={(ticked) => onSheet({ ...sheet, titles: ticked ? (sheet.rows[0]?.line ?? null) : null })}
                    />
                </div>
                <Table>
                    <TableHead>
                        <TableRow>
                            <Th>{words.text('import.columns.column')}</Th>
                            <Th>{words.text('import.columns.example')}</Th>
                            <Th>{words.text('import.columns.as')}</Th>
                        </TableRow>
                    </TableHead>
                    <TableBody>
                        {sheet.columns.map((column, at) => (
                            <TableRow key={at}>
                                <Td label={words.text('import.columns.column')} className="font-semibold wrap-anywhere">
                                    {title(at)}
                                </Td>
                                <Td label={words.text('import.columns.example')} className="text-muted-foreground wrap-anywhere">
                                    {(rows.find((row) => (row.cells[at] ?? '') !== '')?.cells[at] ?? '').slice(0, 80)}
                                </Td>
                                <Td label={words.text('import.columns.as')}>
                                    <Select
                                        className="admin-import-column min-w-44"
                                        aria-label={words.text('import.columns.choose', { column: title(at) })}
                                        options={options}
                                        value={column}
                                        onChange={(value) => onSheet({ ...sheet, columns: sheet.columns.map((was, each) => (each === at ? (value as Column) : was)) })}
                                    />
                                </Td>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </Card>
            <CheckField id="import-consent" label={words.text('import.columns.consent')} help={words.text('import.columns.consent_help')} checked={consent} onChange={onConsent} />
            {tried && !hasName && (
                <ErrorLine id="import-name-needed" role="alert">
                    {words.text('import.columns.name_needed')}
                </ErrorLine>
            )}
            {tried && !consent && (
                <ErrorLine id="import-consent-needed" role="alert">
                    {words.text('import.columns.consent_needed')}
                </ErrorLine>
            )}
            <div className="flex flex-wrap gap-2">
                <Button disabled={busy} onClick={onBack}>
                    {words.text('import.columns.back')}
                </Button>
                <Button variant="primary" className="admin-import-check" busy={busy} busyLabel={words.text('import.columns.checking')} onClick={check}>
                    {words.text('import.columns.check')}
                </Button>
            </div>
        </div>
    );
}
