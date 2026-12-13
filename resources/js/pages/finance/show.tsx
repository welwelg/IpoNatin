import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { dashboard } from '@/routes';
import AccountCard from './account-card';
import AccountForm from './account-form';
import CategoryForm from './category-form';
import { formatMoney } from './format';
import HistoryFilters from './history-filters';
import TransactionForm from './transaction-form';
import TransactionHistory from './transaction-history';
import type { Account, FinanceProps, Transaction } from './types';

export default function Finance({
    workspace,
    accounts,
    categories,
    providers,
    goals,
    transactions,
    filters,
    summary,
    today,
}: FinanceProps) {
    const [accountOpen, setAccountOpen] = useState(false);
    const [editingAccount, setEditingAccount] = useState<Account | null>(null);
    const [transactionOpen, setTransactionOpen] = useState(false);
    const [editingTransaction, setEditingTransaction] =
        useState<Transaction | null>(null);
    const [categoryOpen, setCategoryOpen] = useState(false);

    return (
        <>
            <Head title="Accounts & transactions" />
            <div className="mx-auto w-full max-w-7xl space-y-4 p-4 [overflow-wrap:anywhere] md:p-6">
                <Button asChild variant="ghost" size="sm">
                    <Link href={dashboard()}>Back to Dashboard</Link>
                </Button>
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title="Accounts & transactions"
                        description={`${workspace.name} · Manually tracked in PHP`}
                    />
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setCategoryOpen(true)}
                        >
                            Add category
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => {
                                setEditingAccount(null);
                                setAccountOpen(true);
                            }}
                        >
                            Add account
                        </Button>
                        <Button
                            size="sm"
                            disabled={accounts.length === 0}
                            onClick={() => {
                                setEditingTransaction(null);
                                setTransactionOpen(true);
                            }}
                        >
                            Record transaction
                        </Button>
                    </div>
                </div>
                <dl className="grid min-w-0 gap-3 sm:grid-cols-3">
                    <div className="rounded-lg border p-3">
                        <dt className="text-sm text-muted-foreground">
                            Total funds
                        </dt>
                        <dd className="text-xl font-semibold">
                            {formatMoney(summary.balance_minor)}
                        </dd>
                    </div>
                    <div className="rounded-lg border p-3">
                        <dt className="text-sm text-muted-foreground">
                            Income · {summary.month}
                        </dt>
                        <dd className="text-xl font-semibold">
                            {formatMoney(summary.income_minor)}
                        </dd>
                    </div>
                    <div className="rounded-lg border p-3">
                        <dt className="text-sm text-muted-foreground">
                            Expenses · {summary.month}
                        </dt>
                        <dd className="text-xl font-semibold">
                            {formatMoney(summary.expense_minor)}
                        </dd>
                    </div>
                </dl>
                <section
                    aria-labelledby="accounts-heading"
                    className="space-y-3"
                >
                    <h2 id="accounts-heading" className="font-semibold">
                        Accounts
                    </h2>
                    {accounts.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Add your first account with its opening balance to
                            start tracking.
                        </p>
                    ) : (
                        <div className="grid min-w-0 grid-cols-2 gap-2 lg:grid-cols-3 lg:gap-3">
                            {accounts.map((account) => (
                                <AccountCard
                                    key={account.id}
                                    account={account}
                                    onEdit={() => {
                                        setEditingAccount(account);
                                        setAccountOpen(true);
                                    }}
                                />
                            ))}
                        </div>
                    )}
                </section>
                <Card>
                    <CardHeader>
                        <CardTitle>
                            <h2>Transaction history</h2>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="min-w-0 space-y-4">
                        <HistoryFilters
                            key={JSON.stringify(filters)}
                            workspaceId={workspace.id}
                            accounts={accounts}
                            categories={categories}
                            goals={goals}
                            filters={filters}
                            month={summary.month}
                        />
                        <p className="text-xs text-muted-foreground">
                            Monthly totals include all workspace transactions in
                            the summary month. History filters do not change
                            balances or monthly totals. Transfers are excluded;
                            fees count once as expenses.
                        </p>
                        <TransactionHistory
                            workspaceId={workspace.id}
                            transactions={transactions}
                            accounts={accounts}
                            categories={categories}
                            onEdit={(transaction) => {
                                setEditingTransaction(transaction);
                                setTransactionOpen(true);
                            }}
                        />
                    </CardContent>
                </Card>
            </div>
            <Dialog open={accountOpen} onOpenChange={setAccountOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {editingAccount ? 'Edit account' : 'Add account'}
                        </DialogTitle>
                        <DialogDescription>
                            Track a balance manually. Negative balances are
                            allowed.
                        </DialogDescription>
                    </DialogHeader>
                    <AccountForm
                        workspaceId={workspace.id}
                        providers={providers}
                        account={editingAccount}
                        onSaved={() => setAccountOpen(false)}
                    />
                </DialogContent>
            </Dialog>
            <Dialog open={transactionOpen} onOpenChange={setTransactionOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {editingTransaction
                                ? 'Edit transaction'
                                : 'Record transaction'}
                        </DialogTitle>
                        <DialogDescription>
                            Both partners can record and edit shared
                            transactions.
                        </DialogDescription>
                    </DialogHeader>
                    <TransactionForm
                        workspaceId={workspace.id}
                        accounts={accounts}
                        categories={categories}
                        transaction={editingTransaction}
                        today={today}
                        onSaved={() => setTransactionOpen(false)}
                    />
                </DialogContent>
            </Dialog>
            <Dialog open={categoryOpen} onOpenChange={setCategoryOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Add category</DialogTitle>
                        <DialogDescription>
                            Shared categories for income, expenses, and transfer
                            fees.
                        </DialogDescription>
                    </DialogHeader>
                    <CategoryForm
                        workspaceId={workspace.id}
                        onSaved={() => setCategoryOpen(false)}
                    />
                </DialogContent>
            </Dialog>
        </>
    );
}
