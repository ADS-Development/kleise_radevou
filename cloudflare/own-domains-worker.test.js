import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import worker from './own-domains-worker.js';

const ENV = { PLATFORM_HOST: 'kleise.test', ORIGIN_HOST: 'connect.kleise.test', OWN_DOMAINS_WORKER_SECRET: 'the-secret' };

const sent = () => vi.mocked(fetch).mock.calls[0]?.[0];

describe('the own domains Worker', () => {
    beforeEach(() => vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(new Response('ok')))));

    afterEach(() => vi.unstubAllGlobals());

    it('asks the platform for the page, naming the domain and the visitor over anything they sent', async () => {
        await worker.fetch(new Request('https://www.oldowl.gr/el?service=3', { headers: { 'CF-Connecting-IP': '203.0.113.9', 'X-Kleise-Host': 'www.other.gr', 'X-Kleise-Visitor': '1.1.1.1', Accept: 'text/html' } }), ENV);

        expect(sent().url).toBe('https://connect.kleise.test/el?service=3');
        expect(sent().redirect).toBe('manual');
        expect(Object.fromEntries(sent().headers)).toMatchObject({ 'x-kleise-host': 'www.oldowl.gr', 'x-kleise-visitor': '203.0.113.9', 'x-kleise-secret': 'the-secret', accept: 'text/html' });
    });

    it('carries a form as it was sent', async () => {
        await worker.fetch(new Request('https://www.oldowl.gr/message', { method: 'POST', body: 'name=Ana' }), ENV);

        expect(sent().method).toBe('POST');
        expect(await sent().text()).toBe('name=Ana');
    });

    it('sends http to https, and leaves the certificate\'s own check alone', async () => {
        const answer = await worker.fetch(new Request('http://www.oldowl.gr/el'), ENV);
        expect([answer.status, answer.headers.get('Location')]).toEqual([301, 'https://www.oldowl.gr/el']);
        expect(fetch).not.toHaveBeenCalled();

        await worker.fetch(new Request('http://www.oldowl.gr/.well-known/acme-challenge/x'), ENV);
        expect(sent().url).toBe('http://www.oldowl.gr/.well-known/acme-challenge/x');
    });

    it('never touches the platform\'s own hosts', async () => {
        const own = new Request('https://luna.kleise.test/admin');
        await worker.fetch(own, ENV);
        expect(sent()).toBe(own);
    });

    it('answers nothing where the secret is missing', async () => {
        const answer = await worker.fetch(new Request('https://www.oldowl.gr/'), { ...ENV, OWN_DOMAINS_WORKER_SECRET: undefined });
        expect(answer.status).toBe(503);
    });
});
