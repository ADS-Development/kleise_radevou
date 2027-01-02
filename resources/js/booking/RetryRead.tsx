import { QueryClientContext } from '@tanstack/react-query';
import { useContext, type ReactNode } from 'react';
import { isRefusal } from './api';
import { useWords, type LineKey } from './words';

/*
 * Try again under a list that never came: the services, the professionals or the times of a step
 * whose read failed with nothing held to show. The notice above it says to try again, and without
 * this the only way was to reload the page and choose everything once more.
 *
 * A press asks again for every read on the page that failed, so the step needs to hand nothing
 * down. A refusal, a 4xx, was answered and would be answered the same, so it offers no button.
 */

/** The manage view's own word for the same press. */
const RETRY_LABEL: LineKey = 'manage.try_again';

interface RetryReadProps {
    /** What the step holds of its list, undefined until a first answer. */
    readonly data: unknown;
    readonly error: unknown;
}

export function RetryRead({ data, error }: RetryReadProps): ReactNode {
    const { text } = useWords();
    const client = useContext(QueryClientContext);

    if (client === undefined || data !== undefined || error === null || error === undefined || isRefusal(error)) {
        return null;
    }

    return (
        <button type="button" className="kr-booking__button kr-booking__retry" onClick={() => void client.refetchQueries({ type: 'active', predicate: (query) => query.state.status === 'error' })}>
            {text(RETRY_LABEL)}
        </button>
    );
}
