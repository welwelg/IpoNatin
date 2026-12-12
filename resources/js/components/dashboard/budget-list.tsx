import { formatMoney } from '@/pages/finance/format';
import type { Category } from '@/pages/finance/types';
import BudgetDonut from './budget-donut';
import { budgetUsage, formatBudgetPercentage } from './budget-usage';
import EditIconButton from './edit-icon-button';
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
        <ul className="min-w-0 divide-y divide-border">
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
                        className="min-w-0 space-y-2 py-3 first:pt-0 last:pb-0"
                    >
                        <div className="flex min-w-0 items-center justify-between gap-2 rounded-lg border bg-muted px-2 py-1">
                            <h3 className="min-w-0 flex-1 text-sm font-semibold">
                                {name}
                            </h3>
                            <EditIconButton
                                label={'Edit budget for ' + name}
                                onClick={() => onEdit(budget)}
                            />
                        </div>
                        <div className="flex min-w-0 items-center justify-between gap-3 py-2">
                            <div className="min-w-0 flex-1 space-y-1">
                                <p className="text-3xl leading-tight font-bold">
                                    {usage.percentage === null
                                        ? '—'
                                        : formatBudgetPercentage(
                                              usage.percentage,
                                          ) + '%'}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {usage.percentage === null
                                        ? 'Percentage unavailable for a zero budget'
                                        : 'of budget used'}
                                </p>
                                <p className="pt-1 text-xs">
                                    {formatMoney(budget.spent_minor)} of{' '}
                                    {formatMoney(budget.limit_minor)} spent
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {budget.over_minor > 0
                                        ? formatMoney(budget.over_minor) +
                                          ' over budget'
                                        : formatMoney(budget.remaining_minor) +
                                          ' left'}
                                </p>
                            </div>
                            <BudgetDonut fill={usage.fill} />
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}
