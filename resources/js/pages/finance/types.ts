export type Account = {
    id: number;
    provider: string;
    nickname: string;
    opening_balance_minor: number;
    balance_minor: number;
    reserved_minor: number;
    available_minor: number;
};

export type Category = { id: number; name: string; kind: 'income' | 'expense' };
export type OrdinaryTransactionKind = 'income' | 'expense' | 'transfer';
export type TransactionKind =
    | OrdinaryTransactionKind
    | 'savings_in'
    | 'savings_out'
    | 'savings_purchase'
    | 'savings_opening'
    | 'savings_reversal';
export type Transaction = {
    id: number;
    kind: TransactionKind;
    account_id: number | null;
    destination_account_id: number | null;
    category_id: number | null;
    fee_category_id: number | null;
    amount_minor: number;
    fee_minor: number;
    occurred_on: string;
    note: string | null;
    creator: string;
    savings_goal_id?: number | null;
    effective_at?: string | null;
    recorded_at?: string | null;
    source?: string | null;
    destination?: string | null;
    goal_name?: string | null;
    reversal_of_id?: number | null;
    reversed_by_id?: number | null;
};

export type Filters = {
    kind?: TransactionKind | '';
    account_id?: string;
    savings_goal_id?: string;
    category_id?: string;
    from?: string;
    to?: string;
    month?: string;
};

export type FinanceProps = {
    workspace: { id: number; name: string };
    accounts: Account[];
    categories: Category[];
    providers: string[];
    goals: { id: number; name: string }[];
    transactions: {
        data: Transaction[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: Filters;
    summary: {
        month: string;
        income_minor: number;
        expense_minor: number;
        balance_minor: number;
    };
    today: string;
};
