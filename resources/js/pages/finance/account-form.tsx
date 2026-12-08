import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store, update } from '@/routes/workspaces/accounts';
import { moneyInput } from './format';
import SelectField from './select-field';
import type { Account } from './types';

export default function AccountForm({
    workspaceId,
    providers,
    account,
    onSaved,
}: {
    workspaceId: number;
    providers: string[];
    account: Account | null;
    onSaved: () => void;
}) {
    const action = account
        ? update.form([workspaceId, account.id])
        : store.form(workspaceId);
    return (
        <Form {...action} onSuccess={onSaved} className="space-y-4">
            {({ errors, processing }) => (
                <>
                    <SelectField
                        name="provider"
                        label="Provider"
                        options={providers.map((provider) => ({
                            value: provider,
                            label: provider,
                        }))}
                        defaultValue={account?.provider}
                        error={errors.provider}
                        required
                    />
                    <div className="grid gap-2">
                        <Label htmlFor="nickname">Nickname</Label>
                        <Input
                            id="nickname"
                            name="nickname"
                            defaultValue={account?.nickname}
                            maxLength={100}
                            required
                            aria-invalid={Boolean(errors.nickname)}
                            aria-describedby="nickname-error"
                        />
                        <InputError
                            id="nickname-error"
                            message={errors.nickname}
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="opening_balance">
                            Opening balance (PHP)
                        </Label>
                        <Input
                            id="opening_balance"
                            name="opening_balance"
                            type="number"
                            step="0.01"
                            min="-999999999.99"
                            max="999999999.99"
                            defaultValue={moneyInput(
                                account?.opening_balance_minor ?? 0,
                            )}
                            required
                            aria-invalid={Boolean(errors.opening_balance)}
                            aria-describedby="opening-balance-error"
                        />
                        <InputError
                            id="opening-balance-error"
                            message={errors.opening_balance}
                        />
                    </div>
                    <p className="text-sm text-muted-foreground">
                        Opening balances are not income. Changing this value
                        adjusts the tracked balance.
                    </p>
                    <Button type="submit" disabled={processing}>
                        {account ? 'Save account' : 'Add account'}
                    </Button>
                </>
            )}
        </Form>
    );
}
