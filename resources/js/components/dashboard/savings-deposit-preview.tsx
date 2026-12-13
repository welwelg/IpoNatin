import { formatMoney } from '@/pages/finance/format';
import type { Account } from '@/pages/finance/types';
import type { depositPreview } from './savings-deposit';
import type { SavingsGoal } from './types';

export default function SavingsDepositPreview({
    preview,
    account,
    goal,
}: {
    preview: ReturnType<typeof depositPreview>;
    account?: Account;
    goal: SavingsGoal;
}) {
    return (
        <section
            id="savings-preview"
            aria-labelledby="savings-preview-heading"
            aria-live="polite"
            className="space-y-2 rounded-lg bg-muted p-3"
        >
            <h3 id="savings-preview-heading" className="text-sm font-semibold">
                After saving
            </h3>
            {preview.error !== null ? (
                <p className="text-sm text-muted-foreground">{preview.error}</p>
            ) : (
                <dl className="divide-y divide-border text-sm">
                    <div className="flex flex-wrap justify-between gap-x-3 gap-y-1 pb-2">
                        <dt className="min-w-0 flex-1 basis-24 wrap-anywhere">
                            {account?.provider} · {account?.nickname} remaining
                        </dt>
                        <dd className="font-medium tabular-nums">
                            {formatMoney(preview.remaining)}
                        </dd>
                    </div>
                    <div className="flex flex-wrap justify-between gap-x-3 gap-y-1 pt-2">
                        <dt className="min-w-0 flex-1 basis-24 wrap-anywhere">
                            {goal.name} savings
                        </dt>
                        <dd className="font-medium tabular-nums">
                            {formatMoney(preview.saved)}
                        </dd>
                    </div>
                </dl>
            )}
        </section>
    );
}
