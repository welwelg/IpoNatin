import { Head } from '@inertiajs/react';
import { useState } from 'react';
import AllocationForm from '@/components/dashboard/allocation-form';
import BudgetForm from '@/components/dashboard/budget-form';
import BudgetSection from '@/components/dashboard/budget-section';
import GoalForm from '@/components/dashboard/goal-form';
import DashboardHeader from '@/components/dashboard/page-header';
import RecentTransactions from '@/components/dashboard/recent-transactions';
import SavingsSection from '@/components/dashboard/savings-section';
import SummaryCards from '@/components/dashboard/summary-cards';
import type {
    Budget,
    DashboardProps,
    SavingsGoal,
} from '@/components/dashboard/types';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { dashboard } from '@/routes';
import { savingsResult } from '@/pages/finance/savings';

type Editor =
    | { kind: 'budget'; budget: Budget | null }
    | { kind: 'goal'; goal: SavingsGoal | null }
    | { kind: 'allocation'; goal: SavingsGoal };

export default function Dashboard({
    workspace,
    accounts,
    categories,
    month,
    budgets,
    goals,
    summary,
    nowManila,
    recentTransactions,
}: DashboardProps) {
    const [editor, setEditor] = useState<Editor | null>(null);
    const [savingsCelebration, setSavingsCelebration] = useState(0);
    const [achievement, setAchievement] = useState<string | null>(null);
    const [saving, setSaving] = useState(false);
    const closeEditor = () => setEditor(null);

    return (
        <>
            <Head title="Dashboard" />
            <div className="mx-auto w-full max-w-7xl space-y-4 p-4 [overflow-wrap:anywhere] md:p-6">
                <div className="flex min-w-0 flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <h1 className="min-w-0 text-2xl font-semibold tracking-tight">
                        {workspace.name}
                    </h1>
                    <DashboardHeader month={month} />
                </div>
                <section aria-label="Monthly overview">
                    <SummaryCards summary={summary} />
                </section>
                <SavingsSection
                    goals={goals}
                    accounts={accounts}
                    saved={summary.savings_saved_minor}
                    celebration={savingsCelebration}
                    onCreate={() => setEditor({ kind: 'goal', goal: null })}
                    onEdit={(goal) => setEditor({ kind: 'goal', goal })}
                    onAllocate={(goal) =>
                        setEditor({ kind: 'allocation', goal })
                    }
                />
                {achievement && (
                    <p
                        key={achievement}
                        role="status"
                        className="goal-reached text-sm font-semibold text-foreground"
                    >
                        ✓ Goal reached
                    </p>
                )}
                {workspace.savings_version !== 2 && (
                    <p role="status" className="text-sm text-muted-foreground">
                        Savings conversion is pending. Existing reservations
                        remain protected.
                    </p>
                )}
                <div className="grid min-w-0 items-start gap-4 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
                    <BudgetSection
                        budgets={budgets}
                        categories={categories}
                        onCreate={() =>
                            setEditor({ kind: 'budget', budget: null })
                        }
                        onEdit={(budget) =>
                            setEditor({ kind: 'budget', budget })
                        }
                    />
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                <h2>Recent transactions</h2>
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <RecentTransactions
                                transactions={recentTransactions}
                                accounts={accounts}
                            />
                        </CardContent>
                    </Card>
                </div>
                <p className="text-xs text-muted-foreground">
                    Balances and savings include all saved activity. Income,
                    expenses, and budgets use the selected month. Transfers
                    exclude principal from income and expenses; fees count once.
                </p>
            </div>
            <Dialog
                open={editor !== null}
                onOpenChange={(open) => {
                    if (!open && !saving) {
                        closeEditor();
                    }
                }}
            >
                <DialogContent
                    className={
                        editor?.kind === 'allocation'
                            ? 'flex flex-col gap-3 overflow-hidden p-0 sm:max-w-lg'
                            : undefined
                    }
                    onEscapeKeyDown={(event) => {
                        if (saving) {
                            event.preventDefault();
                        }
                    }}
                    onPointerDownOutside={(event) => {
                        if (saving) {
                            event.preventDefault();
                        }
                    }}
                >
                    <DialogHeader
                        className={
                            editor?.kind === 'allocation'
                                ? 'shrink-0 px-4 pt-4 text-left sm:px-6 sm:pt-6'
                                : undefined
                        }
                    >
                        <DialogTitle>
                            {editor?.kind === 'budget'
                                ? 'Set monthly budget'
                                : editor?.kind === 'allocation'
                                  ? 'Ipon · ' + editor.goal.name
                                  : 'Savings goal'}
                        </DialogTitle>
                        <DialogDescription
                            className={
                                editor?.kind === 'allocation'
                                    ? 'sr-only'
                                    : undefined
                            }
                        >
                            Shared with your partner. Amounts are in PHP.
                        </DialogDescription>
                    </DialogHeader>
                    {editor?.kind === 'budget' && (
                        <BudgetForm
                            workspaceId={workspace.id}
                            month={month}
                            categories={categories}
                            budget={editor.budget}
                            onSaved={closeEditor}
                        />
                    )}
                    {editor?.kind === 'goal' && (
                        <GoalForm
                            workspaceId={workspace.id}
                            goal={editor.goal}
                            onSaved={closeEditor}
                        />
                    )}
                    {editor?.kind === 'allocation' && (
                        <AllocationForm
                            workspaceId={workspace.id}
                            accounts={accounts}
                            categories={categories}
                            nowManila={nowManila}
                            goal={
                                goals.find(
                                    (goal) => goal.id === editor.goal.id,
                                ) ?? editor.goal
                            }
                            onCancel={closeEditor}
                            onProcessingChange={setSaving}
                            onSaved={(page) => {
                                const result = savingsResult(page);
                                if (result.increased) {
                                    setSavingsCelebration((count) => count + 1);
                                }
                                if (result.achievement) {
                                    setAchievement(result.achievement);
                                }

                                if (
                                    page.flash?.savings &&
                                    (page.flash.savings as { kind?: string })
                                        .kind !== 'savings_in'
                                ) {
                                    closeEditor();
                                }
                            }}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

Dashboard.layout = { breadcrumbs: [{ title: 'Dashboard', href: dashboard() }] };
