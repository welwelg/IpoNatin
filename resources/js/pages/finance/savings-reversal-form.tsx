import { Form } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store } from '@/routes/workspaces/transactions/reversals';
import { formatMoney, transactionLabels } from './format';
import { operationKey } from './savings';
import type { Transaction } from './types';

export default function SavingsReversalForm({
    workspaceId,
    transaction,
    onSaved,
}: {
    workspaceId: number;
    transaction: Transaction;
    onSaved: () => void;
}) {
    const [key] = useState(operationKey);
    return (
        <Form
            {...store.form([workspaceId, transaction.id])}
            onSuccess={onSaved}
            className="space-y-3"
        >
            {({ errors, processing }) => (
                <>
                    <input type="hidden" name="operation_key" value={key} />
                    <p className="text-sm">
                        Reverse {transactionLabels[transaction.kind]} ·{' '}
                        {formatMoney(transaction.amount_minor)}. The original
                        record stays in history. A purchase refund updates
                        expenses in the current Manila month.
                    </p>
                    <div className="grid gap-2">
                        <Label htmlFor="reversal-reason">Reason</Label>
                        <Input
                            id="reversal-reason"
                            name="reason"
                            required
                            maxLength={1000}
                            aria-invalid={Boolean(errors.reason)}
                        />
                        <InputError message={errors.reason} />
                    </div>
                    <InputError message={errors.operation_key} />
                    <Button type="submit" disabled={processing}>
                        Record reversal
                    </Button>
                </>
            )}
        </Form>
    );
}
