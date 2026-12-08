import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { accountName, formatMoney, transactionLabels } from './format';
import type { Account, Category, FinanceProps, Transaction } from './types';

export default function TransactionHistory({
    transactions,
    accounts,
    categories,
    onEdit,
}: {
    transactions: FinanceProps['transactions'];
    accounts: Account[];
    categories: Category[];
    onEdit: (transaction: Transaction) => void;
}) {
    return (
        <div className="min-w-0 space-y-3">
            {transactions.data.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    No transactions match these filters.
                </p>
            ) : (
                <ul className="divide-y divide-border">
                    {transactions.data.map((transaction) => (
                        <li
                            key={transaction.id}
                            className="flex min-w-0 flex-col gap-2 py-3 first:pt-0 sm:flex-row sm:items-start sm:justify-between"
                        >
                            <div className="min-w-0 flex-1 space-y-1 [overflow-wrap:anywhere]">
                                <p className="text-sm font-medium">
                                    {transactionLabels[transaction.kind]} ·{' '}
                                    <time dateTime={transaction.occurred_on}>
                                        {transaction.occurred_on}
                                    </time>
                                </p>
                                <p className="text-sm">
                                    {accountName(
                                        accounts,
                                        transaction.account_id,
                                    )}
                                    {transaction.destination_account_id !==
                                        null &&
                                        ` → ${accountName(accounts, transaction.destination_account_id)}`}
                                </p>
                                {transaction.category_id !== null && (
                                    <p className="text-xs text-muted-foreground">
                                        {
                                            categories.find(
                                                (category) =>
                                                    category.id ===
                                                    transaction.category_id,
                                            )?.name
                                        }
                                    </p>
                                )}
                                {transaction.fee_minor > 0 && (
                                    <p className="text-xs text-muted-foreground">
                                        Fee:{' '}
                                        {formatMoney(transaction.fee_minor)} ·{' '}
                                        {
                                            categories.find(
                                                (category) =>
                                                    category.id ===
                                                    transaction.fee_category_id,
                                            )?.name
                                        }
                                    </p>
                                )}
                                {transaction.note && (
                                    <p className="text-sm">
                                        {transaction.note}
                                    </p>
                                )}
                                <p className="text-xs text-muted-foreground">
                                    Recorded by {transaction.creator}
                                </p>
                            </div>
                            <div className="flex flex-wrap items-center justify-between gap-2 sm:justify-end">
                                <p className="text-sm font-semibold break-words">
                                    {transaction.kind === 'expense'
                                        ? '−'
                                        : transaction.kind === 'income'
                                          ? '+'
                                          : ''}
                                    {formatMoney(transaction.amount_minor)}
                                </p>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => onEdit(transaction)}
                                    aria-label={`Edit ${transactionLabels[transaction.kind].toLowerCase()} on ${transaction.occurred_on}`}
                                >
                                    Edit
                                </Button>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
            <nav
                aria-label="Transaction pages"
                className="flex flex-wrap items-center justify-between gap-2"
            >
                <p className="text-xs text-muted-foreground">
                    Page {transactions.current_page} of {transactions.last_page}{' '}
                    · {transactions.total} transactions
                </p>
                <div className="flex gap-2">
                    {transactions.prev_page_url && (
                        <Button variant="outline" size="sm" asChild>
                            <Link
                                href={transactions.prev_page_url}
                                preserveScroll
                            >
                                Previous
                            </Link>
                        </Button>
                    )}
                    {transactions.next_page_url && (
                        <Button variant="outline" size="sm" asChild>
                            <Link
                                href={transactions.next_page_url}
                                preserveScroll
                            >
                                Next
                            </Link>
                        </Button>
                    )}
                </div>
            </nav>
        </div>
    );
}
