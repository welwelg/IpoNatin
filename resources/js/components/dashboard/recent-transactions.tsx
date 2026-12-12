import { ArrowDown, ArrowLeftRight, ArrowUp } from 'lucide-react';
import {
    accountName,
    formatMoney,
    transactionLabels,
} from '@/pages/finance/format';
import type { Account, Transaction } from '@/pages/finance/types';

const transactionIcons = {
    income: ArrowDown,
    expense: ArrowUp,
    transfer: ArrowLeftRight,
    savings_in: ArrowLeftRight,
    savings_out: ArrowLeftRight,
    savings_purchase: ArrowUp,
    savings_opening: ArrowLeftRight,
    savings_reversal: ArrowLeftRight,
};

export default function RecentTransactions({
    transactions,
    accounts,
}: {
    transactions: Transaction[];
    accounts: Account[];
}) {
    if (transactions.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                No transactions recorded yet.
            </p>
        );
    }
    return (
        <ul className="min-w-0 divide-y divide-border">
            {transactions.map((transaction) => {
                const Icon = transactionIcons[transaction.kind];
                return (
                    <li
                        key={transaction.id}
                        className="grid min-w-0 gap-2 py-3 first:pt-0 last:pb-0 sm:grid-cols-[minmax(0,1fr)_auto_minmax(8rem,auto)] sm:items-center sm:gap-4"
                    >
                        <div className="flex min-w-0 items-start gap-3">
                            <span className="shrink-0 rounded-md bg-muted p-2">
                                <Icon className="size-4" aria-hidden="true" />
                            </span>
                            <div className="min-w-0 space-y-1">
                                <p className="text-sm font-semibold">
                                    {transactionLabels[transaction.kind]}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {transaction.source ??
                                        accountName(
                                            accounts,
                                            transaction.account_id,
                                        )}
                                    {transaction.destination &&
                                        ' → ' + transaction.destination}
                                    {!transaction.destination &&
                                        transaction.destination_account_id !==
                                            null &&
                                        ' → ' +
                                            accountName(
                                                accounts,
                                                transaction.destination_account_id,
                                            )}
                                </p>
                                {transaction.note && (
                                    <p className="text-sm text-muted-foreground">
                                        {transaction.note}
                                    </p>
                                )}
                            </div>
                        </div>
                        <time
                            className="pl-11 text-xs text-muted-foreground sm:pl-0"
                            dateTime={transaction.occurred_on}
                        >
                            {transaction.effective_at
                                ? transaction.effective_at + ' Manila'
                                : transaction.occurred_on + ' · time unknown'}
                        </time>
                        <div className="min-w-0 space-y-1 pl-11 text-sm sm:pl-0 sm:text-right">
                            <p className="font-semibold">
                                {transaction.kind === 'income'
                                    ? '+'
                                    : transaction.kind === 'expense'
                                      ? '−'
                                      : ''}
                                {formatMoney(transaction.amount_minor)}
                            </p>
                            {transaction.fee_minor > 0 && (
                                <p className="text-xs text-muted-foreground">
                                    Fee: {formatMoney(transaction.fee_minor)}
                                </p>
                            )}
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}
