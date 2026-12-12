import type { Page } from '@inertiajs/core';
import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { accountName, formatMoney } from '@/pages/finance/format';
import { operationKey } from '@/pages/finance/savings';
import SelectField from '@/pages/finance/select-field';
import type { Account, Category } from '@/pages/finance/types';
import { show } from '@/routes/finance';
import { store } from '@/routes/workspaces/savings-goals/movements';
import type { SavingsGoal } from './types';

export default function AllocationForm({
    workspaceId,
    accounts,
    categories,
    goal,
    nowManila,
    onSaved,
}: {
    workspaceId: number;
    accounts: Account[];
    categories: Category[];
    goal: SavingsGoal;
    nowManila: string;
    onSaved: (page: Page) => void;
}) {
    const [kind, setKind] = useState('savings_in');
    const [key] = useState(operationKey);
    const [accountId, setAccountId] = useState(String(accounts[0]?.id ?? ''));
    const account = accounts.find((item) => String(item.id) === accountId);
    const purchase = kind === 'savings_purchase';
    const label = purchase
        ? 'Gamitin ang ipon'
        : kind === 'savings_in'
          ? 'Ipon'
          : 'Bawi';

    return (
        <Form
            {...store.form([workspaceId, goal.id])}
            onSuccess={onSaved}
            className="space-y-3"
        >
            {({ errors, processing }) => (
                <>
                    <input type="hidden" name="operation_key" value={key} />
                    <p className="text-sm">
                        Goal balance:{' '}
                        <strong>{formatMoney(goal.saved_minor)}</strong>
                        {goal.achievement_id && ' · Goal reached'}
                    </p>
                    <SelectField
                        name="kind"
                        label="Action"
                        value={kind}
                        onValueChange={setKind}
                        required
                        options={[
                            { value: 'savings_in', label: 'Ipon' },
                            { value: 'savings_out', label: 'Bawi' },
                            {
                                value: 'savings_purchase',
                                label: 'Gamitin ang ipon',
                            },
                        ]}
                        error={errors.kind}
                    />
                    {purchase ? (
                        <SelectField
                            name="category_id"
                            label="Expense category"
                            required
                            options={categories.map((category) => ({
                                value: String(category.id),
                                label: category.name,
                            }))}
                            error={errors.category_id}
                        />
                    ) : (
                        <SelectField
                            name="account_id"
                            label={
                                kind === 'savings_in'
                                    ? 'From account'
                                    : 'To account'
                            }
                            required
                            options={accounts.map((item) => ({
                                value: String(item.id),
                                label: accountName(accounts, item.id),
                            }))}
                            value={accountId}
                            onValueChange={setAccountId}
                            error={errors.account_id}
                        />
                    )}
                    {!purchase && account && (
                        <p className="text-xs text-muted-foreground">
                            Account balance:{' '}
                            {formatMoney(account.balance_minor)}
                        </p>
                    )}
                    <div className="grid min-w-0 gap-3 sm:grid-cols-2">
                        <div className="grid min-w-0 gap-2">
                            <Label htmlFor="allocation-amount">
                                Amount (PHP)
                            </Label>
                            <Input
                                id="allocation-amount"
                                name="amount"
                                type="number"
                                min="0.01"
                                max="999999999.99"
                                step="0.01"
                                required
                                aria-invalid={Boolean(errors.amount)}
                                aria-describedby="allocation-error"
                            />
                            <InputError
                                id="allocation-error"
                                message={errors.amount}
                            />
                        </div>
                        <div className="grid min-w-0 gap-2">
                            <Label htmlFor="savings-time">
                                Date and time (Manila)
                            </Label>
                            <Input
                                id="savings-time"
                                name="effective_at"
                                type="datetime-local"
                                min="1900-01-01T00:00"
                                max="2099-12-31T23:59"
                                defaultValue={nowManila}
                                required
                                aria-invalid={Boolean(errors.effective_at)}
                            />
                            <InputError message={errors.effective_at} />
                        </div>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="savings-note">
                            {purchase
                                ? 'Purchase details / payee (optional)'
                                : 'Note (optional)'}
                        </Label>
                        <Input
                            id="savings-note"
                            name="note"
                            maxLength={1000}
                            aria-invalid={Boolean(errors.note)}
                        />
                        <InputError message={errors.note} />
                    </div>
                    <p className="text-xs text-muted-foreground">
                        {purchase
                            ? 'Spend directly from this goal. Unspent funds stay here; the purchase counts once as an expense.'
                            : kind === 'savings_in'
                              ? 'Move this amount from the account into the goal. Total funds stay the same.'
                              : 'Return this amount to the selected account. Total funds stay the same.'}
                    </p>
                    <InputError message={errors.operation_key} />
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <Button
                            type="submit"
                            disabled={
                                processing ||
                                (purchase ? categories.length === 0 : !account)
                            }
                        >
                            {label}
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <Link
                                href={show(workspaceId, {
                                    query: { savings_goal_id: goal.id },
                                })}
                            >
                                Goal history
                            </Link>
                        </Button>
                    </div>
                    {purchase && categories.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            Add an expense category in Accounts &amp;
                            transactions first.
                        </p>
                    )}
                </>
            )}
        </Form>
    );
}
