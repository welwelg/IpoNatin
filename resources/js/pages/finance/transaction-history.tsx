import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
} from '@/components/ui/dialog';
import SavingsReversalForm from './savings-reversal-form';
import { accountName, formatMoney, transactionLabels } from './format';
import type { Account, Category, FinanceProps, Transaction } from './types';

export default function TransactionHistory({
    transactions,
    accounts,
    categories,
    onEdit,
    workspaceId,
}: {
    transactions: FinanceProps['transactions'];
    accounts: Account[];
    categories: Category[];
    onEdit: (transaction: Transaction) => void;
    workspaceId: number;
}) {
    const [reversing, setReversing] = useState<Transaction | null>(null);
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
                            id={'transaction-' + transaction.id}
                            className="flex min-w-0 flex-col gap-2 py-3 first:pt-0 sm:flex-row sm:items-start sm:justify-between"
                        >
                            <div className="min-w-0 flex-1 space-y-1 [overflow-wrap:anywhere]">
                                <p className="text-sm font-medium">
                                    {transactionLabels[transaction.kind]} ·{' '}
                                    <time dateTime={transaction.occurred_on}>
                                        {transaction.effective_at
                                            ? transaction.effective_at +
                                              ' Manila'
                                            : transaction.occurred_on +
                                              ' · date only, time unknown'}
                                    </time>
                                </p>
                                <p className="text-sm">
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
                                {transaction.goal_name && (
                                    <p className="text-xs text-muted-foreground">
                                        Goal: {transaction.goal_name}
                                    </p>
                                )}
                                {transaction.recorded_at && (
                                    <p className="text-xs text-muted-foreground">
                                        Recorded:{' '}
                                        {new Intl.DateTimeFormat('en-PH', {
                                            dateStyle: 'medium',
                                            timeStyle: 'short',
                                            timeZone: 'Asia/Manila',
                                        }).format(
                                            new Date(transaction.recorded_at),
                                        )}{' '}
                                        Manila
                                    </p>
                                )}
                                {transaction.reversal_of_id && (
                                    <p className="text-xs">
                                        Reverses transaction #
                                        {transaction.reversal_of_id}
                                    </p>
                                )}
                                {transaction.reversed_by_id && (
                                    <p className="text-xs">
                                        Reversed by transaction #
                                        {transaction.reversed_by_id}
                                    </p>
                                )}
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
                                {['income', 'expense', 'transfer'].includes(
                                    transaction.kind,
                                ) && (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => onEdit(transaction)}
                                        aria-label={`Edit ${transactionLabels[transaction.kind].toLowerCase()} on ${transaction.occurred_on}`}
                                    >
                                        Edit
                                    </Button>
                                )}
                                {[
                                    'savings_in',
                                    'savings_out',
                                    'savings_purchase',
                                ].includes(transaction.kind) &&
                                    !transaction.reversed_by_id && (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                setReversing(transaction)
                                            }
                                        >
                                            Reverse
                                        </Button>
                                    )}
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
            <Dialog
                open={reversing !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setReversing(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Reverse savings movement</DialogTitle>
                        <DialogDescription>
                            Record a linked correction with your name and
                            reason. Sufficient funds are required.
                        </DialogDescription>
                    </DialogHeader>
                    {reversing && (
                        <SavingsReversalForm
                            workspaceId={workspaceId}
                            transaction={reversing}
                            onSaved={() => setReversing(null)}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </div>
    );
}
