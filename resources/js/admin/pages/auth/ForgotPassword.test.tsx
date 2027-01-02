import type { ReactNode } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { mount, type Mounted, press } from '@/components/ui/harness';
import { keyedShell } from '@/testing/keyed';
import ForgotPassword from './ForgotPassword';

/*
 * The forgotten password's page: one address posted to the page's own address, the refusals where
 * they belong, and the one answer every address gets once the form is sent. The round trip is the
 * feature suite's. The words are the shell's forgot_password group, rendered with the keyed table.
 */

const shell = keyedShell();

const inertia = vi.hoisted(() => ({ errors: {} as { email?: string }, processing: false, post: vi.fn() }));

vi.mock('@inertiajs/react', () => ({
    Head: ({ title }: { title: string }) => <title>{title}</title>,
    Link: ({ href, className, children }: { href: string; className?: string; children: ReactNode }) => (
        <a href={href} className={className}>
            {children}
        </a>
    ),
    usePage: () => ({ props: {} }),
    useForm: (data: { email: string }) => ({ data, errors: inertia.errors, processing: inertia.processing, setData: () => {}, post: inertia.post }),
}));

let view: Mounted;

function render(refusal: string | null = null, sent = false): void {
    view.render(<ForgotPassword refusal={refusal} sent={sent} />);
}

const input = () => view.host.querySelector<HTMLInputElement>('input[name="email"]');
const link = (hook: string) => view.host.querySelector<HTMLAnchorElement>(`.admin-forgot-password__${hook}`);

beforeEach(() => {
    view = mount();
    inertia.errors = {};
    inertia.processing = false;
    inertia.post.mockReset();
});

afterEach(() => view.unmount());

describe('the forgotten password page', () => {
    it('asks for the address and posts it to its own address, with the way back to the sign-in page', () => {
        render();

        expect(view.host.querySelector('h1')?.textContent).toBe(shell.text('forgot_password.title'));
        expect(link('back')?.getAttribute('href')).toBe('/admin/login');

        press(view.host.querySelector<HTMLButtonElement>('.admin-forgot-password__submit'));

        expect(inertia.post).toHaveBeenCalledWith('/admin/forgot-password');
    });

    it('shows a refused address on the field and the limit as a notice', () => {
        inertia.errors = { email: 'the field sentence' };
        render('the limit sentence');

        expect(input()?.getAttribute('aria-invalid')).toBe('true');
        expect(view.host.textContent).toContain('the field sentence');
        expect(link('problem')?.textContent).toContain('the limit sentence');
    });

    it('says to look in the mailbox once sent, with no form, and offers the sign-in page and another link', () => {
        render(null, true);

        expect(view.host.querySelector('form')).toBeNull();
        expect(view.host.querySelector('h1')?.textContent).toBe(shell.text('forgot_password.sent_title'));
        expect(view.host.querySelector('[role="status"]')?.textContent).toContain(shell.text('forgot_password.sent'));
        expect(link('back')?.getAttribute('href')).toBe('/admin/login');
        expect(link('again')?.getAttribute('href')).toBe('/admin/forgot-password');
    });
});
