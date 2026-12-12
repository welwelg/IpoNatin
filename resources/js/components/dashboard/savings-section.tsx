import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatMoney } from '@/pages/finance/format';
import type { Account } from '@/pages/finance/types';
import AccountWallet from './account-wallet';
import GoalList from './goal-list';
import SavingsBanknotes from './savings-banknotes';
import type { SavingsGoal } from './types';

export default function SavingsSection({
    goals,
    accounts,
    saved,
    celebration = 0,
    onCreate,
    onEdit,
    onAllocate,
}: {
    goals: SavingsGoal[];
    accounts: Account[];
    saved: number;
    celebration?: number;
    onCreate: () => void;
    onEdit: (goal: SavingsGoal) => void;
    onAllocate: (goal: SavingsGoal) => void;
}) {
    return (
        <section
            aria-labelledby="savings-heading"
            className="grid min-w-0 gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]"
        >
            <Card>
                <CardHeader className="flex-row flex-wrap items-center justify-between gap-2">
                    <CardTitle className="min-w-0 text-lg font-bold sm:text-xl">
                        <h2 id="savings-heading">Savings goals</h2>
                    </CardTitle>
                    {goals.length > 0 && (
                        <Button size="sm" variant="outline" onClick={onCreate}>
                            Tara Ipon!
                        </Button>
                    )}
                </CardHeader>
                <CardContent
                    className={
                        goals.length === 0
                            ? 'flex min-w-0 flex-1 items-center justify-center'
                            : 'min-w-0 space-y-3'
                    }
                >
                    {goals.length === 0 ? (
                        <div className="flex max-w-full flex-wrap items-center justify-center gap-4 sm:gap-6">
                            <div className="relative isolate w-28 shrink-0 p-2 sm:w-40">
                                <span
                                    aria-hidden="true"
                                    className="pointer-events-none absolute inset-x-3 bottom-1 -z-10 h-4 rounded-[50%] bg-accent/25 sm:h-5"
                                />
                                <img
                                    src="/savings.png"
                                    alt=""
                                    width={919}
                                    height={768}
                                    className="h-auto w-full object-contain"
                                />
                            </div>
                            <div className="min-w-0 space-y-2">
                                <h3 className="text-lg leading-snug font-semibold sm:text-xl">
                                    No goals yet
                                </h3>
                                <p className="text-sm text-muted-foreground">
                                    {formatMoney(saved)} saved
                                </p>
                                <Button
                                    size="sm"
                                    className="w-full"
                                    onClick={onCreate}
                                >
                                    Tara Ipon!
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <GoalList
                            goals={goals}
                            accounts={accounts}
                            onEdit={onEdit}
                            onAllocate={onAllocate}
                        />
                    )}
                </CardContent>
                <CardContent className="flex min-w-0 flex-wrap items-center justify-between gap-2 border-t pt-3">
                    <dl className="min-w-0 space-y-1">
                        <dt className="sr-only">Total saved</dt>
                        <dd className="text-sm font-semibold">
                            {formatMoney(saved)} saved
                        </dd>
                        <dd className="text-xs text-muted-foreground">
                            Across {goals.length}{' '}
                            {goals.length === 1 ? 'goal' : 'goals'}
                        </dd>
                    </dl>
                    <div className="w-12 shrink-0" aria-hidden="true">
                        <SavingsBanknotes celebration={celebration} />
                    </div>
                </CardContent>
            </Card>
            <AccountWallet accounts={accounts} />
        </section>
    );
}
