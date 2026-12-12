import { Button } from '@/components/ui/button';
import { formatMoney } from '@/pages/finance/format';
import type { Account } from '@/pages/finance/types';
import EditIconButton from './edit-icon-button';
import SavingsJarProgress from './savings-jar-progress';
import type { SavingsGoal } from './types';

export default function GoalList({
    goals,
    accounts,
    onEdit,
    onAllocate,
}: {
    goals: SavingsGoal[];
    accounts: Account[];
    onEdit: (goal: SavingsGoal) => void;
    onAllocate: (goal: SavingsGoal) => void;
}) {
    return (
        <div
            role="region"
            aria-label="Savings goal rows"
            tabIndex={goals.length > 3 ? 0 : undefined}
            className="savings-goals-scroll max-h-80 min-w-0 scroll-pt-8 scroll-pb-1 overflow-x-hidden overflow-y-auto overscroll-y-contain rounded-lg outline-none focus-visible:ring-2 focus-visible:ring-ring sm:max-h-62"
        >
            <table className="w-full table-fixed border-separate border-spacing-0 text-left text-xs [overflow-wrap:anywhere]">
                <caption className="sr-only">
                    Savings goals and progress
                </caption>
                <colgroup>
                    <col />
                    <col className="w-14 sm:w-16" />
                    <col className="w-24" />
                </colgroup>
                <thead className="sticky top-0 z-10 bg-muted text-muted-foreground">
                    <tr>
                        <th scope="col" className="h-8 px-2 font-medium">
                            Goal
                        </th>
                        <th
                            scope="col"
                            className="h-8 px-1 text-center font-medium"
                        >
                            Progress
                        </th>
                        <th
                            scope="col"
                            className="h-8 pl-1 text-right font-medium"
                        >
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {goals.map((goal) => (
                        <tr
                            key={goal.id}
                            className="[&:last-child>td]:border-b-0"
                        >
                            <td className="h-24 border-b border-border py-2 pr-2 sm:h-18">
                                <div className="flex min-w-0 items-center gap-1.5">
                                    <SavingsJarProgress
                                        compact
                                        label={goal.name + ' savings progress'}
                                        progress={goal.progress_percent}
                                        saved={goal.saved_minor}
                                        target={goal.target_minor}
                                    />
                                    <div className="min-w-0 space-y-0.5">
                                        <h3 className="font-semibold">
                                            {goal.name}
                                        </h3>
                                        {goal.achievement_id && (
                                            <p className="text-[10px] font-medium">
                                                ✓ Goal reached
                                            </p>
                                        )}
                                        <p className="text-[10px] leading-snug text-muted-foreground">
                                            {formatMoney(goal.saved_minor)} of{' '}
                                            {formatMoney(goal.target_minor)}{' '}
                                            saved
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td className="border-b border-border px-1 py-2 text-center font-semibold">
                                {goal.progress_percent}%
                            </td>
                            <td className="border-b border-border py-2 pl-1 text-right">
                                <div className="flex min-w-0 items-center justify-end gap-1">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        className="shrink-0 px-2 text-xs"
                                        disabled={
                                            accounts.length === 0 &&
                                            goal.saved_minor === 0
                                        }
                                        onClick={() => onAllocate(goal)}
                                        aria-label={'Ipon for ' + goal.name}
                                    >
                                        Ipon
                                    </Button>
                                    <EditIconButton
                                        label={'Edit goal ' + goal.name}
                                        onClick={() => onEdit(goal)}
                                    />
                                </div>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
