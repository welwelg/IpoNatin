import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { formatMoney } from '@/pages/finance/format';
import type { Account } from '@/pages/finance/types';

export default function SavingsAccountOptions({
    accounts,
    value,
    onValueChange,
    disabled,
    error,
}: {
    accounts: Account[];
    value: string;
    onValueChange: (value: string) => void;
    disabled: boolean;
    error?: string;
}) {
    return (
        <div className="grid min-w-0 gap-2">
            <div className="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                <span
                    id="savings-account-label"
                    className="text-sm font-semibold"
                >
                    From account
                </span>
                <span
                    id="savings-account-hint"
                    className="text-xs text-muted-foreground"
                >
                    Available balance
                </span>
            </div>
            {accounts.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Add an account in Accounts &amp; transactions before saving.
                </p>
            ) : (
                <RadioGroup
                    name="account_id"
                    value={value}
                    onValueChange={onValueChange}
                    disabled={disabled}
                    required
                    orientation="vertical"
                    aria-labelledby="savings-account-label"
                    aria-describedby={
                        error
                            ? 'savings-account-hint savings-account-error'
                            : 'savings-account-hint'
                    }
                    aria-invalid={Boolean(error)}
                    className="max-h-42 touch-pan-y gap-2 overflow-y-auto overscroll-y-contain rounded-lg p-1"
                    onFocusCapture={(event) => {
                        if (event.target.getAttribute('role') === 'radio') {
                            event.target.closest('label')?.scrollIntoView({
                                block: 'nearest',
                                inline: 'nearest',
                            });
                        }
                    }}
                >
                    {accounts.map((account) => (
                        <Label
                            key={account.id}
                            htmlFor={`savings-account-${account.id}`}
                            className="grid h-12 min-w-0 cursor-pointer grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-2 rounded-lg border border-border px-3 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring has-[[data-state=checked]]:border-accent has-[[data-state=checked]]:bg-accent/20"
                        >
                            <RadioGroupItem
                                id={`savings-account-${account.id}`}
                                value={String(account.id)}
                                aria-describedby={`savings-account-${account.id}-balance`}
                            />
                            <span
                                className="min-w-0 truncate"
                                title={`${account.provider} · ${account.nickname}`}
                            >
                                {account.provider} · {account.nickname}
                            </span>
                            <span
                                id={`savings-account-${account.id}-balance`}
                                className="text-xs tabular-nums sm:text-sm"
                            >
                                {formatMoney(account.available_minor)}
                            </span>
                        </Label>
                    ))}
                </RadioGroup>
            )}
            {error && (
                <p
                    id="savings-account-error"
                    role="alert"
                    className="text-sm text-destructive"
                >
                    Error: {error}
                </p>
            )}
        </div>
    );
}
