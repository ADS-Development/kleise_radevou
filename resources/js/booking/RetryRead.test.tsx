import { QueryClientProvider, useQuery } from '@tanstack/react-query';
import { act, type ReactNode } from 'react';
import { createRoot, type Root } from 'react-dom/client';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { ApiError, classifyRead, createQueryClient, TRANSPORT_SENTENCE, UNREAD_SENTENCE } from './api';
import { RetryRead } from './RetryRead';

/* The way back from a list that never came, over a real query client. */

let container: HTMLDivElement;
let root: Root;

beforeEach(() => {
    container = document.createElement('div');
    document.body.append(container);
    root = createRoot(container);
});

afterEach(() => {
    act(() => root.unmount());
    container.remove();
});

function List({ read }: { readonly read: () => Promise<string> }): ReactNode {
    const { data, error } = useQuery({ queryKey: ['times'], queryFn: read, retry: false });

    return (
        <>
            <p>{data}</p>
            <RetryRead data={data} error={error} />
        </>
    );
}

async function show(read: () => Promise<string>): Promise<void> {
    await act(async () => {
        root.render(
            <QueryClientProvider client={createQueryClient()}>
                <List read={read} />
            </QueryClientProvider>,
        );
    });
    await vi.waitFor(() => expect(read).toHaveBeenCalled());
    await act(async () => {
        await new Promise((resolve) => setTimeout(resolve, 0));
    });
}

const retry = (): HTMLButtonElement | null => container.querySelector('.kr-booking__retry');

describe('RetryRead', () => {
    it.each([['a dropped connection', new TypeError('Failed to fetch')], ['a server that broke', new ApiError(503, null, null)]])('asks again after %s, and leaves once the list came', async (_name, failure) => {
        const read = vi.fn<() => Promise<string>>().mockRejectedValueOnce(failure).mockResolvedValue('10:00');
        await show(read);

        expect(retry()).not.toBeNull();

        await act(async () => {
            retry()?.click();
            await new Promise((resolve) => setTimeout(resolve, 0));
        });

        expect(read).toHaveBeenCalledTimes(2);
        expect(container.textContent).toBe('10:00');
        expect(retry()).toBeNull();
    });

    it('offers nothing after a refusal, which would be the same answer again', async () => {
        await show(vi.fn<() => Promise<string>>().mockRejectedValue(new ApiError(422, 'Not that one.', 'invalid')));

        expect(retry()).toBeNull();
    });
});

describe('classifyRead', () => {
    it('says that a list did not load rather than that something was not done, and keeps every other sentence', () => {
        expect(classifyRead(new ApiError(503, null, null))).toEqual({ key: UNREAD_SENTENCE, tone: 'alert' });
        expect(classifyRead(new TypeError('Failed to fetch'))).toEqual({ key: TRANSPORT_SENTENCE, tone: 'alert' });
        expect(classifyRead(new ApiError(409, 'The time is gone.', 'conflict'))).toEqual({ text: 'The time is gone.', tone: 'polite' });
    });
});
