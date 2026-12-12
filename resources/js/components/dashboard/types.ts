import type { Account, Category, Transaction } from '@/pages/finance/types';

export type Budget = {
    id: number;
    category_id: number;
    limit_minor: number;
    spent_minor: number;
    remaining_minor: number;
    over_minor: number;
};

export type SavingsGoal = {
    id: number;
    name: string;
    target_minor: number;
    saved_minor: number;
    remaining_minor: number;
    progress_percent: number;
    achievement_id?: string | null;
    achieved_at?: string | null;
    achievement_source?: string | null;
    allocations: { id: number; account_id: number; amount_minor: number }[];
};

export type DashboardProps = {
    workspace: { id: number; name: string; savings_version?: number };
    nowManila: string;
    accounts: Account[];
    categories: Category[];
    month: string;
    budgets: Budget[];
    goals: SavingsGoal[];
    recentTransactions: Transaction[];
    summary: {
        balance_minor: number;
        available_minor: number;
        reserved_minor: number;
        income_minor: number;
        expense_minor: number;
        budget_limit_minor: number;
        budget_spent_minor: number;
        savings_target_minor: number;
        savings_saved_minor: number;
    };
};
