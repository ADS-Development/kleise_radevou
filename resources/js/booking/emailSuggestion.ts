/*
 * The address a customer probably meant where its domain is one keystroke away from a mailbox
 * provider most people here use, or lacks its ending: a suggestion to press, never a correction,
 * since the address typed may be right. A real provider whose name is that close to another's is
 * on the second list and is suggested nothing.
 */

const PROVIDERS = ['gmail.com', 'yahoo.gr', 'yahoo.com', 'hotmail.com', 'hotmail.gr', 'outlook.com', 'outlook.com.gr', 'icloud.com', 'windowslive.com', 'otenet.gr', 'forthnet.gr'];

const NEIGHBOURS = ['mail.com', 'ymail.com', 'email.com', 'yahoo.fr', 'hotmail.fr'];

/** The address with the provider's domain, or null where nothing is worth asking. */
export function emailSuggestion(typed: string): string | null {
    const email = typed.trim();
    const at = email.lastIndexOf('@');
    const domain = email.slice(at + 1).toLowerCase();

    if (at < 1 || domain === '' || PROVIDERS.includes(domain) || NEIGHBOURS.includes(domain)) {
        return null;
    }

    // Gmail has the one ending, whatever country's was typed.
    const meant = (domain.startsWith('gmail.') ? 'gmail.com' : undefined) ?? PROVIDERS.find((provider) => provider.split('.')[0] === domain) ?? PROVIDERS.find((provider) => isOneSlipFrom(domain, provider));

    return meant === undefined ? null : `${email.slice(0, at)}@${meant}`;
}

/** Whether one letter added, left out, mistyped or swapped with its neighbour turns one into the other. */
function isOneSlipFrom(typed: string, meant: string): boolean {
    let start = 0;

    while (start < typed.length && typed[start] === meant[start]) {
        start += 1;
    }

    const left = typed.slice(start);
    const right = meant.slice(start);

    return left.slice(1) === right || left === right.slice(1) || left.slice(1) === right.slice(1) || (left.slice(2) === right.slice(2) && left[0] === right[1] && left[1] === right[0]);
}
