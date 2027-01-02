import { Initials } from '@/components/initials';
import type { Offered } from './offered';

/*
 * The customers a search offers, each a button the whole row wide that picks them: the initials,
 * the name, and the facts that tell one from another of the same name, which the place words.
 */

type Props = {
    customers: readonly Offered[];
    factsOf: (customer: Offered) => string;
    onPick: (customer: Offered) => void;
};

export function Hits({ customers, factsOf, onPick }: Props) {
    return (
        <ul className="admin-wizard-hits flex flex-col rounded-notice p-1 ring-[1.5px] ring-border">
            {customers.map((customer) => (
                <li key={customer.id}>
                    <button
                        type="button"
                        className="admin-wizard-hit focus-ring flex w-full min-w-0 items-center gap-3 rounded-notice px-3 py-2.5 text-start hover:bg-muted"
                        value={customer.id}
                        onClick={() => onPick(customer)}
                    >
                        <Initials name={customer.name} size="person" />
                        <span className="flex min-w-0 flex-1 flex-col">
                            <span className="text-body font-semibold wrap-anywhere">{customer.name}</span>
                            <span className="text-small wrap-anywhere text-muted-foreground tabular-nums">{factsOf(customer)}</span>
                        </span>
                    </button>
                </li>
            ))}
        </ul>
    );
}
