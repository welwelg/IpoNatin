import { Form, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { show } from '@/routes/finance';
import { accountName, transactionLabels } from './format';
import SelectField from './select-field';
import type { Account, Category, Filters } from './types';

export default function HistoryFilters({
    workspaceId,
    accounts,
    categories,
    goals,
    filters,
    month,
}: {
    workspaceId: number;
    accounts: Account[];
    categories: Category[];
    goals: { id: number; name: string }[];
    filters: Filters;
    month: string;
}) {
    return (
        <Form
            {...show.form(workspaceId)}
            transform={(data) =>
                Object.fromEntries(
                    Object.entries(data).map(([key, value]) => [
                        key,
                        value === 'all' ? '' : value,
                    ]),
                )
            }
            className="space-y-3"
        >
            {({ errors, processing }) => (
                <>
                    <input type="hidden" name="page" value="1" />
                    <div className="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <SelectField
                            name="kind"
                            label="Transaction type"
                            options={Object.entries(transactionLabels).map(
                                ([value, label]) => ({ value, label }),
                            )}
                            defaultValue={filters.kind}
                            allLabel="All types"
                            error={errors.kind}
                        />
                        <SelectField
                            name="account_id"
                            label="Account"
                            options={accounts.map((account) => ({
                                value: String(account.id),
                                label: accountName(accounts, account.id),
                            }))}
                            defaultValue={
                                filters.account_id
                                    ? String(filters.account_id)
                                    : undefined
                            }
                            allLabel="All accounts"
                            error={errors.account_id}
                        />
                        <SelectField
                            name="savings_goal_id"
                            label="Savings goal"
                            options={goals.map((goal) => ({
                                value: String(goal.id),
                                label: goal.name,
                            }))}
                            defaultValue={
                                filters.savings_goal_id
                                    ? String(filters.savings_goal_id)
                                    : undefined
                            }
                            allLabel="All goals"
                            error={errors.savings_goal_id}
                        />
                        <SelectField
                            name="category_id"
                            label="Category"
                            options={categories.map((category) => ({
                                value: String(category.id),
                                label: `${category.name} (${category.kind})`,
                            }))}
                            defaultValue={
                                filters.category_id
                                    ? String(filters.category_id)
                                    : undefined
                            }
                            allLabel="All categories"
                            error={errors.category_id}
                        />
                        <div className="grid min-w-0 gap-2">
                            <Label htmlFor="from">From date</Label>
                            <Input
                                id="from"
                                name="from"
                                type="date"
                                defaultValue={filters.from}
                            />
                            <InputError message={errors.from} />
                        </div>
                        <div className="grid min-w-0 gap-2">
                            <Label htmlFor="to">To date</Label>
                            <Input
                                id="to"
                                name="to"
                                type="date"
                                defaultValue={filters.to}
                            />
                            <InputError message={errors.to} />
                        </div>
                        <div className="grid min-w-0 gap-2">
                            <Label htmlFor="month">Summary month</Label>
                            <Input
                                id="month"
                                name="month"
                                type="month"
                                defaultValue={month}
                            />
                            <InputError message={errors.month} />
                        </div>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Button type="submit" size="sm" disabled={processing}>
                            Apply filters
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <Link href={show(workspaceId)}>Reset</Link>
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
