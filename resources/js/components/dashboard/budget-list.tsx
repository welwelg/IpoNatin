import { formatMoney } from '@/pages/finance/format';
import type { Category } from '@/pages/finance/types';
import { budgetUsage, formatBudgetPercentage } from './budget-usage';
import EditIconButton from './edit-icon-button';
import ProgressMeter from './progress-meter';
import type { Budget } from './types';

export default function BudgetList({
    budgets,
    categories,
    onEdit,
}: {
    budgets: Budget[];
    categories: Category[];
    onEdit: (budget: Budget) => void;
}) {
    if (budgets.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                No budgets for this month. Add an expense category in Accounts
                &amp; transactions, then set its limit.
            </p>
        );
    }
    return (
        <ul className="min-w-0 divide-y divide-border rounded-lg border px-3 py-2">
            {budgets.map((budget) => {
                const name =
                    categories.find(
                        (category) => category.id === budget.category_id,
                    )?.name ?? 'Expense category';
                const usage = budgetUsage(
                    budget.spent_minor,
                    budget.limit_minor,
                );
                return (
                    <li
                        key={budget.id}
                        className="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1 py-2 first:pt-0 last:pb-0"
                    >
                        <div className="grid min-w-0 gap-1">
                            <div className="flex min-w-0 items-center justify-between gap-2">
                                <h3 className="min-w-0 flex-1 text-sm font-semibold wrap-anywhere">
                                    {name}
                                </h3>
                                <EditIconButton
                                    label={'Edit budget for ' + name}
                                    onClick={() => onEdit(budget)}
                                />
                            </div>
                            <ProgressMeter
                                label={`${name} budget usage`}
                                value={usage.fill}
                                max={100}
                            />
                            <p className="text-xs wrap-anywhere">
                                {formatMoney(budget.spent_minor)} of{' '}
                                {formatMoney(budget.limit_minor)} spent,{' '}
                                <span className="text-muted-foreground">
                                    {budget.over_minor > 0
                                        ? formatMoney(budget.over_minor) +
                                          ' over budget'
                                        : formatMoney(budget.remaining_minor) +
                                          ' left'}
                                </span>
                            </p>
                            {usage.percentage === null && (
                                <p className="text-xs text-muted-foreground">
                                    Percentage unavailable for a zero budget
                                </p>
                            )}
                        </div>
                        <p className="text-xl leading-tight font-bold tabular-nums">
                            {usage.percentage === null
                                ? '—'
                                : formatBudgetPercentage(usage.percentage) +
                                  '%'}
                        </p>
                    </li>
                );
            })}
        </ul>
    );
}
