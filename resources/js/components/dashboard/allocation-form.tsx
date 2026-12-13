import type { Page } from '@inertiajs/core';
import { Form } from '@inertiajs/react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { accountName } from '@/pages/finance/format';
import { operationKey, savingsResult } from '@/pages/finance/savings';
import SelectField from '@/pages/finance/select-field';
import type { Account, Category } from '@/pages/finance/types';
import { store } from '@/routes/workspaces/savings-goals/movements';
import SavingsAccountOptions from './savings-account-options';
import { depositPreview } from './savings-deposit';
import SavingsDepositPreview from './savings-deposit-preview';
import SavingsJarProgress from './savings-jar-progress';
import SavingsMovementOptions from './savings-movement-options';
import SavingsProgressRing from './savings-progress-ring';
import type { SavingsGoal } from './types';

export default function AllocationForm({
    workspaceId,
    accounts,
    categories,
    goal,
    nowManila,
    onSaved,
    onCancel,
    onProcessingChange,
}: {
    workspaceId: number;
    accounts: Account[];
    categories: Category[];
    goal: SavingsGoal;
    nowManila: string;
    onSaved: (page: Page) => void;
    onCancel?: () => void;
    onProcessingChange?: (processing: boolean) => void;
}) {
    const [kind, setKind] = useState('savings_in');
    const [key, setKey] = useState(operationKey);
    const [accountId, setAccountId] = useState(String(accounts[0]?.id ?? ''));
    const [amount, setAmount] = useState('');
    const [celebration, setCelebration] = useState(0);
    const [savedMessage, setSavedMessage] = useState('');
    const [saveError, setSaveError] = useState('');
    const submitting = useRef(false);
    const scrollBody = useRef<HTMLDivElement>(null);
    const account = accounts.find((item) => String(item.id) === accountId);
    const funding = kind === 'savings_in';
    const purchase = kind === 'savings_purchase';
    const label = purchase ? 'Use savings' : funding ? 'Ipon' : 'Withdraw';
    const preview = depositPreview(amount, account, goal.saved_minor);

    return (
        <Form
            {...store.form([workspaceId, goal.id])}
            className="flex min-h-0 flex-1 flex-col overflow-hidden"
            disableWhileProcessing
            onBefore={() => {
                if (submitting.current || (funding && preview.error)) {
                    return false;
                }
                submitting.current = true;
                setSavedMessage('');
                setSaveError('');
                onProcessingChange?.(true);
            }}
            onFinish={() => {
                submitting.current = false;
                onProcessingChange?.(false);
            }}
            onSuccess={(page) => {
                if (savingsResult(page).increased) {
                    if (scrollBody.current) {
                        scrollBody.current.scrollTop = 0;
                    }
                    setCelebration((count) => count + 1);
                }
                setAmount('');
                setKey(operationKey());
                setSavedMessage('Savings updated.');
                onSaved(page);
            }}
            onNetworkError={() => {
                setSaveError(
                    'Could not confirm the save. Try again without changing the details.',
                );
                return false;
            }}
        >
            {({ errors, processing }) => (
                <>
                    <div
                        ref={scrollBody}
                        className="min-h-0 space-y-3 overflow-y-auto overscroll-y-contain px-4 pb-4 sm:px-6"
                    >
                        <input type="hidden" name="operation_key" value={key} />
                        <input type="hidden" name="kind" value={kind} />
                        <div className="grid min-w-0 grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)] items-center gap-2 rounded-lg bg-muted p-3">
                            <div className="flex min-w-0 justify-center border-r border-border pr-2 [&>svg]:h-auto [&>svg]:w-full [&>svg]:max-w-36">
                                <SavingsJarProgress
                                    label={`${goal.name} savings jar`}
                                    progress={goal.progress_percent}
                                    saved={goal.saved_minor}
                                    target={goal.target_minor}
                                    jarOnly
                                    celebration={celebration}
                                />
                            </div>
                            <SavingsProgressRing goal={goal} />
                        </div>
                        {goal.achievement_id && (
                            <p className="text-sm font-semibold">
                                ✓ Goal reached
                            </p>
                        )}
                        {funding ? (
                            <SavingsAccountOptions
                                accounts={accounts}
                                value={accountId}
                                onValueChange={setAccountId}
                                disabled={processing}
                                error={errors.account_id}
                            />
                        ) : purchase ? (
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
                                label="To account"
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
                        <div className="grid gap-2">
                            <Label htmlFor="allocation-amount">
                                Amount (PHP)
                            </Label>
                            <Input
                                id="allocation-amount"
                                name="amount"
                                type="number"
                                inputMode="decimal"
                                min="0.01"
                                max="999999999.99"
                                step="0.01"
                                required
                                value={amount}
                                onChange={(event) => {
                                    setAmount(event.target.value);
                                    setSavedMessage('');
                                }}
                                aria-invalid={Boolean(
                                    errors.amount ||
                                    (funding && amount !== '' && preview.error),
                                )}
                                aria-describedby={
                                    funding
                                        ? 'allocation-hint allocation-error savings-preview'
                                        : 'allocation-hint allocation-error'
                                }
                            />
                            <p
                                id="allocation-hint"
                                className="text-xs text-muted-foreground"
                            >
                                {funding
                                    ? 'Additional deposit into this goal.'
                                    : purchase
                                      ? 'Spend directly from this goal; the purchase counts once as an expense.'
                                      : 'Return savings to the selected account.'}
                            </p>
                            <InputError
                                id="allocation-error"
                                message={errors.amount}
                            />
                        </div>
                        {funding && (
                            <SavingsDepositPreview
                                preview={preview}
                                account={account}
                                goal={goal}
                            />
                        )}
                        <SavingsMovementOptions
                            workspaceId={workspaceId}
                            goalId={goal.id}
                            kind={kind}
                            onKindChange={(value) => {
                                setKind(value);
                                setAmount('');
                                setSavedMessage('');
                            }}
                            nowManila={nowManila}
                            errors={errors}
                        />
                        <InputError
                            message={errors.kind || errors.operation_key}
                        />
                        {saveError && (
                            <p
                                role="alert"
                                className="text-sm text-destructive"
                            >
                                {saveError}
                            </p>
                        )}
                        {errors.effective_at && (
                            <InputError
                                message={`Date and time: ${errors.effective_at} Open More options to correct it.`}
                            />
                        )}
                        {errors.note && (
                            <InputError
                                message={`Note: ${errors.note} Open More options to correct it.`}
                            />
                        )}
                        {purchase && categories.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                Add an expense category in Accounts &amp;
                                transactions first.
                            </p>
                        )}
                        <p
                            role="status"
                            className={
                                savedMessage ? 'text-sm font-medium' : 'sr-only'
                            }
                        >
                            {savedMessage}
                        </p>
                    </div>
                    <div className="grid shrink-0 grid-cols-2 gap-2 border-t bg-background px-4 py-3 sm:px-6">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onCancel}
                            disabled={processing}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            disabled={
                                processing ||
                                (funding
                                    ? Boolean(preview.error)
                                    : purchase
                                      ? categories.length === 0
                                      : !account)
                            }
                        >
                            {processing ? 'Saving…' : label}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
