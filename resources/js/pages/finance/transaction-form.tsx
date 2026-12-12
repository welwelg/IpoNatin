import { Form } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store, update } from '@/routes/workspaces/transactions';
import { accountName, moneyInput, transactionLabels } from './format';
import SelectField from './select-field';
import type { Account, Category, Transaction, TransactionKind } from './types';

export default function TransactionForm({
    workspaceId,
    accounts,
    categories,
    transaction,
    today,
    onSaved,
}: {
    workspaceId: number;
    accounts: Account[];
    categories: Category[];
    transaction: Transaction | null;
    today: string;
    onSaved: () => void;
}) {
    const [kind, setKind] = useState<TransactionKind>(
        transaction?.kind ?? 'expense',
    );
    const [fee, setFee] = useState(moneyInput(transaction?.fee_minor ?? 0));
    const accountOptions = accounts.map((account) => ({
        value: String(account.id),
        label: accountName(accounts, account.id),
    }));
    const categoryOptions = categories
        .filter(
            (category) =>
                category.kind === (kind === 'income' ? 'income' : 'expense'),
        )
        .map((category) => ({
            value: String(category.id),
            label: category.name,
        }));
    const action = transaction
        ? update.form([workspaceId, transaction.id])
        : store.form(workspaceId);

    return (
        <Form {...action} onSuccess={onSaved} className="space-y-4">
            {({ errors, processing }) => (
                <>
                    <SelectField
                        name="kind"
                        label="Type"
                        options={Object.entries(transactionLabels)
                            .map(([value, label]) => ({ value, label }))
                            .filter(({ value }) =>
                                ['income', 'expense', 'transfer'].includes(
                                    value,
                                ),
                            )}
                        value={kind}
                        onValueChange={(value) =>
                            setKind(value as TransactionKind)
                        }
                        error={errors.kind}
                        required
                    />
                    <div className="grid min-w-0 gap-4 sm:grid-cols-2">
                        <SelectField
                            name="account_id"
                            label={
                                kind === 'transfer' ? 'From account' : 'Account'
                            }
                            options={accountOptions}
                            defaultValue={
                                transaction
                                    ? String(transaction.account_id)
                                    : undefined
                            }
                            error={errors.account_id}
                            required
                        />
                        {kind === 'transfer' ? (
                            <SelectField
                                name="destination_account_id"
                                label="To account"
                                options={accountOptions}
                                defaultValue={
                                    transaction?.destination_account_id
                                        ? String(
                                              transaction.destination_account_id,
                                          )
                                        : undefined
                                }
                                error={errors.destination_account_id}
                                required
                            />
                        ) : (
                            <SelectField
                                key={kind}
                                name="category_id"
                                label="Category"
                                options={categoryOptions}
                                defaultValue={
                                    transaction?.kind === kind &&
                                    transaction.category_id
                                        ? String(transaction.category_id)
                                        : undefined
                                }
                                error={errors.category_id}
                                required
                            />
                        )}
                        <div className="grid gap-2">
                            <Label htmlFor="amount">Amount (PHP)</Label>
                            <Input
                                id="amount"
                                name="amount"
                                type="number"
                                min="0.01"
                                max="999999999.99"
                                step="0.01"
                                defaultValue={
                                    transaction
                                        ? moneyInput(transaction.amount_minor)
                                        : undefined
                                }
                                required
                                aria-invalid={Boolean(errors.amount)}
                                aria-describedby="amount-error"
                            />
                            <InputError
                                id="amount-error"
                                message={errors.amount}
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="occurred_on">
                                Date (Asia/Manila)
                            </Label>
                            <Input
                                id="occurred_on"
                                name="occurred_on"
                                type="date"
                                defaultValue={transaction?.occurred_on ?? today}
                                required
                                aria-invalid={Boolean(errors.occurred_on)}
                                aria-describedby="date-error"
                            />
                            <InputError
                                id="date-error"
                                message={errors.occurred_on}
                            />
                        </div>
                        {kind === 'transfer' && (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="fee">
                                        Fee from source (PHP, optional)
                                    </Label>
                                    <Input
                                        id="fee"
                                        name="fee"
                                        type="number"
                                        min="0"
                                        max="999999999.99"
                                        step="0.01"
                                        value={fee}
                                        onChange={(event) =>
                                            setFee(event.target.value)
                                        }
                                        aria-invalid={Boolean(errors.fee)}
                                        aria-describedby="fee-error"
                                    />
                                    <InputError
                                        id="fee-error"
                                        message={errors.fee}
                                    />
                                </div>
                                <SelectField
                                    name="fee_category_id"
                                    label="Fee expense category"
                                    options={categoryOptions}
                                    defaultValue={
                                        transaction?.fee_category_id
                                            ? String(
                                                  transaction.fee_category_id,
                                              )
                                            : undefined
                                    }
                                    error={errors.fee_category_id}
                                    required={Number(fee) > 0}
                                />
                            </>
                        )}
                    </div>
                    {categoryOptions.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            Add a {kind === 'income' ? 'income' : 'expense'}{' '}
                            category before recording{' '}
                            {kind === 'transfer' ? 'a fee' : 'this transaction'}
                            .
                        </p>
                    )}
                    <div className="grid gap-2">
                        <Label htmlFor="note">Note (optional)</Label>
                        <Input
                            id="note"
                            name="note"
                            defaultValue={transaction?.note ?? ''}
                            maxLength={1000}
                            aria-invalid={Boolean(errors.note)}
                            aria-describedby="note-error"
                        />
                        <InputError id="note-error" message={errors.note} />
                    </div>
                    <p className="text-sm text-muted-foreground">
                        Manual tracking only. Transfers do not move real money.
                        Only a transfer fee counts as an expense.
                    </p>
                    <Button type="submit" disabled={processing}>
                        {transaction ? 'Save changes' : 'Record transaction'}
                    </Button>
                </>
            )}
        </Form>
    );
}
