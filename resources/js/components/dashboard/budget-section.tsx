import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { Category } from '@/pages/finance/types';
import BudgetList from './budget-list';
import type { Budget } from './types';

export default function BudgetSection({
    budgets,
    categories,
    onCreate,
    onEdit,
}: {
    budgets: Budget[];
    categories: Category[];
    onCreate: () => void;
    onEdit: (budget: Budget) => void;
}) {
    return (
        <Card aria-labelledby="budgets-heading" className="gap-3">
            <CardHeader className="flex-row flex-wrap items-center justify-between gap-2">
                <CardTitle className="min-w-0 text-lg font-bold sm:text-xl">
                    <h2 id="budgets-heading">Monthly budgets</h2>
                </CardTitle>
                <Button
                    size="sm"
                    variant="outline"
                    disabled={categories.length === 0}
                    onClick={onCreate}
                >
                    Set budget
                </Button>
            </CardHeader>
            <CardContent className="min-w-0">
                <BudgetList
                    budgets={budgets}
                    categories={categories}
                    onEdit={onEdit}
                />
            </CardContent>
        </Card>
    );
}
