import { act } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { type Mounted, mount, press } from '@/components/ui/harness';
import { KEYED_CUSTOMERS, keyedCustomers } from '@/testing/keyed';
import { ToastProvider } from '@/toast/toasts';
import CustomerImport from './CustomerImport';

/*
 * The import's four steps over a server that answers as CustomerImportController does: nothing is
 * written before the last press, what is missing is said, a correction is checked as it is left,
 * a failure keeps what was chosen, and an import is taken back after asking. Every word is keyed.
 */

const inertia = vi.hoisted(() => ({ props: {} as Record<string, unknown>, post: vi.fn(), get: vi.fn() }));

vi.mock('@inertiajs/react', () => ({ Head: () => null, usePage: () => ({ props: inertia.props }), router: { post: inertia.post, get: inertia.get, on: () => () => undefined } }));

const words = keyedCustomers();

const SHEET = {
    name: 'pelates.xlsx',
    titles: 1,
    columns: ['name', 'phone'],
    rows: [
        { line: 1, cells: ['Name', 'Mobile'] },
        { line: 2, cells: ['Anna', '6900004821'] },
        { line: 3, cells: ['Nikos', '69000048'] },
    ],
};

const WRONG = { ready: 1, errors: [{ line: 3, field: 'phone', code: 'phone' }], duplicates: [] };

let view: Mounted;
let answers: [number, unknown][];
let fetched: ReturnType<typeof vi.fn>;

const q = (selector: string) => view.host.querySelector(selector);
const settle = () => act(async () => await new Promise((resolve) => setTimeout(resolve, 0)));
const sent = (at: number) => JSON.parse((fetched.mock.calls[at]?.[1] as { body: string }).body) as Record<string, unknown>;

beforeEach(() => {
    answers = [];
    fetched = vi.fn(async () => {
        const [status, body] = answers.shift() ?? [500, {}];

        return new Response(JSON.stringify(body), { status });
    });
    vi.stubGlobal('fetch', fetched);
    inertia.post.mockReset();
    inertia.get.mockReset();
    inertia.props = {
        tenant: { name: 'Luna', slug: 'luna', timezone: 'Europe/Athens', currency: 'EUR' },
        permissions: ['manageBookings'],
        settings: { date_format: 'd/m/Y', time_format: 'H:i' },
        strings: { shell: {}, customers: KEYED_CUSTOMERS },
        most: 5000,
        recent: [],
    };
    view = mount();
});

afterEach(() => {
    view.unmount();
    vi.unstubAllGlobals();
});

function show(): void {
    view.render(
        <ToastProvider>
            <CustomerImport />
        </ToastProvider>,
    );
}

async function choose(answer: [number, unknown] = [200, SHEET]): Promise<void> {
    answers.push(answer);
    const input = q('.admin-import-drop__file') as HTMLInputElement;
    Object.defineProperty(input, 'files', { configurable: true, value: [new File(['x'], 'pelates.xlsx')] });
    act(() => input.dispatchEvent(new Event('change', { bubbles: true })));
    await settle();
}

async function check(answer: [number, unknown]): Promise<void> {
    answers.push(answer);
    press(q('#import-consent'));
    press(q('.admin-import-check'));
    await settle();
}

describe('the import', () => {
    it('reads the file at once and shows its columns as they were guessed', async () => {
        show();
        await choose();

        expect(fetched.mock.calls[0]?.[0]).toBe('/admin/customers/import/read');
        expect([...view.host.querySelectorAll<HTMLSelectElement>('.admin-import-column')].map((one) => one.value)).toEqual(['name', 'phone']);
        expect(q('[aria-current="step"]')?.textContent).toContain(words.text('import.steps.columns'));
    });

    it("shows the server's sentence for a file it cannot read, and stays", async () => {
        show();
        await choose([400, { data: { detail: 'This is an old Excel.' } }]);

        expect(q('.admin-import-failure')?.textContent).toContain('This is an old Excel.');
        expect(q('.admin-import-drop')).not.toBeNull();
    });

    it('asks for the consent before it checks', async () => {
        show();
        await choose();
        press(q('.admin-import-check'));

        expect(fetched).toHaveBeenCalledTimes(1);
        expect(view.host.textContent).toContain(words.text('import.columns.consent_needed'));
    });

    it('checks a correction as it is left, writes what stands, and ends with the undo', async () => {
        show();
        await choose();
        await check([200, WRONG]);
        expect(sent(1).rows).toHaveLength(2);

        const field = q('.admin-import-fix') as HTMLInputElement;
        answers.push([200, { ready: 2, errors: [], duplicates: [] }]);
        act(() => {
            Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')?.set?.call(field, '6900004822');
            field.dispatchEvent(new Event('input', { bubbles: true }));
        });
        act(() => field.dispatchEvent(new FocusEvent('focusout', { bubbles: true })));
        await settle();
        expect(q('.admin-import-fix')).toBeNull();

        answers.push([200, { id: 7, added: 2, matched: 0, until: '2026-11-09T06:00:00+00:00' }]);
        press(q('.admin-import-bring'));
        await settle();

        expect(sent(3)).toMatchObject({
            file: 'pelates.xlsx',
            consent: true,
            rows: [
                { line: 2, name: 'Anna' },
                { line: 3, phone: '6900004822' },
            ],
        });
        expect(q('.admin-import-done')?.textContent).toContain(words.text('import.done.undo_until', { when: '09/11/2026' }));

        press(q('.admin-import-undo'));
        press(document.querySelector('.admin-import-undo-confirm__confirm'));
        expect(inertia.post.mock.lastCall?.[0]).toBe('/admin/customers/import/7/undo');
    });

    it('keeps everything where the writing fails', async () => {
        show();
        await choose();
        await check([200, WRONG]);
        answers.push([400, { data: { detail: 'Something changed.' } }]);
        press(q('.admin-import-bring'));
        await settle();

        expect(q('.admin-import-failure')?.textContent).toContain('Something changed.');
        expect(q('.admin-import-fix')).not.toBeNull();
    });
});
