import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { mount, type Mounted } from '@/components/ui/harness';
import RecoveryCodes from './RecoveryCodes';
import SecondStep from './SecondStep';

/*
 * The console's second sign-in step and the recovery codes after an app is first set up, as they
 * render. The round trips are the feature suite's.
 */

const inertia = vi.hoisted(() => ({ visit: vi.fn() }));

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    router: { visit: inertia.visit },
    useForm: () => ({ data: { code: '' }, errors: {}, processing: false, setData: () => {}, post: () => {}, reset: () => {} }),
}));

let mounted: Mounted;

beforeEach(() => {
    mounted = mount();
});

afterEach(() => mounted.unmount());

const BRAND = { name: 'Example Bookings' };

describe('the second step', () => {
    it('asks for the code alone of an operator who has an app', () => {
        mounted.render(<SecondStep refusal={null} setup={null} brand={BRAND} />);

        expect(mounted.host.querySelector('h1')?.textContent).toBe('Enter your code');
        expect(mounted.host.querySelector('.admin-console-code-setup')).toBeNull();
        expect(mounted.host.querySelector('input[name="code"]')?.getAttribute('autocomplete')).toBe('one-time-code');
    });

    it('hands the QR code and the key to one who has none, and the refusal past the limit', () => {
        mounted.render(<SecondStep refusal="Too many." setup={{ qr: 'data:image/svg+xml;base64,AA', key: 'ABCD EFGH' }} brand={BRAND} />);

        expect(mounted.host.querySelector('.admin-console-code-setup img')?.getAttribute('src')).toBe('data:image/svg+xml;base64,AA');
        expect(mounted.host.querySelector('.admin-console-code-key')?.textContent).toBe('ABCD EFGH');
        expect(mounted.host.querySelector('.admin-login-problem')?.textContent).toBe('Too many.');
    });
});

describe('the recovery codes', () => {
    it('lists them and goes on to where the sign-in was headed', () => {
        mounted.render(<RecoveryCodes codes={['AAAAA-BBBBB', 'CCCCC-DDDDD']} next="http://console.example/audit" brand={BRAND} />);

        expect([...mounted.host.querySelectorAll('.admin-console-recovery-codes li')].map((code) => code.textContent)).toEqual(['AAAAA-BBBBB', 'CCCCC-DDDDD']);
        mounted.host.querySelector<HTMLButtonElement>('.admin-console-recovery-continue')?.click();
        expect(inertia.visit).toHaveBeenCalledWith('http://console.example/audit');
    });
});
