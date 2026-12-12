import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { moneyInput } from '@/pages/finance/format';
import SelectField from '@/pages/finance/select-field';
import type { Category } from '@/pages/finance/types';
import { store } from '@/routes/workspaces/budgets';
import type { Budget } from './types';

export default function BudgetForm({
    workspaceId,
    month,
    categories,
    budget,
    onSaved,
}: {
    workspaceId: number;
    month: string;
    categories: Category[];
    budget: Budget | null;
    onSaved: () => void;
}) {
    return (
        <Form
            {...store.form(workspaceId)}
            onSuccess={onSaved}
            className="space-y-4"
        >
            {({ errors, processing }) => (
                <>
                    <SelectField
                        name="category_id"
                        label="Expense category"
                        required
                        options={categories.map((category) => ({
                            value: String(category.id),
                            label: category.name,
                        }))}
                        defaultValue={
                            budget ? String(budget.category_id) : undefined
                        }
                        error={errors.category_id}
                    />
                    <div className="grid min-w-0 gap-2">
                        <Label htmlFor="budget-month">
                            Month (Asia/Manila)
                        </Label>
                        <Input
                            id="budget-month"
                            name="month"
                            type="month"
                            defaultValue={month}
                            required
                            aria-invalid={Boolean(errors.month)}
                            aria-describedby="budget-month-error"
                        />
                        <InputError
                            id="budget-month-error"
                            message={errors.month}
                        />
                    </div>
                    <div className="grid min-w-0 gap-2">
                        <Label htmlFor="budget-limit">Limit (PHP)</Label>
                        <Input
                            id="budget-limit"
                            name="limit"
                            type="number"
                            min="0"
                            max="999999999.99"
                            step="0.01"
                            defaultValue={
                                budget
                                    ? moneyInput(budget.limit_minor)
                                    : undefined
                            }
                            required
                            aria-invalid={Boolean(errors.limit)}
                            aria-describedby="budget-limit-error"
                        />
                        <InputError
                            id="budget-limit-error"
                            message={errors.limit}
                        />
                    </div>
                    <p className="text-sm text-muted-foreground">
                        Saving replaces the limit for this category and month.
                        Unused limits do not roll over.
                    </p>
                    <Button type="submit" disabled={processing}>
                        Save budget
                    </Button>
                </>
            )}
        </Form>
    );
}
