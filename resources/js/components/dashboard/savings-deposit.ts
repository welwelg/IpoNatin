import { parseMoneyInput } from '@/pages/finance/format';
import type { Account } from '@/pages/finance/types';

type DepositPreview =
    | { error: string; remaining: null; saved: null }
    | { error: null; remaining: number; saved: number };

export function depositPreview(
    amount: string,
    account: Account | undefined,
    saved: number,
): DepositPreview {
    const minor = parseMoneyInput(amount);
    const error =
        amount === ''
            ? 'Enter an additional deposit to see the preview.'
            : minor === null || minor <= 0
              ? 'Enter a positive amount with up to two decimal places.'
              : !account
                ? 'Select a source account.'
                : minor > account.available_minor
                  ? 'The source account has insufficient funds.'
                  : null;

    if (error || !account || minor === null) {
        return {
            error: error ?? 'Select a source account.',
            remaining: null,
            saved: null,
        };
    }

    return {
        error: null,
        remaining: account.balance_minor - minor,
        saved: saved + minor,
    };
}
