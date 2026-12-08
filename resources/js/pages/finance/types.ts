export type Account = {
    id: number;
    provider: string;
    nickname: string;
    opening_balance_minor: number;
    balance_minor: number;
};

export type Category = { id: number; name: string; kind: 'income' | 'expense' };
export type TransactionKind = 'income' | 'expense' | 'transfer';
export type Transaction = {
    id: number;
    kind: TransactionKind;
    account_id: number;
    destination_account_id: number | null;
    category_id: number | null;
    fee_category_id: number | null;
    amount_minor: number;
    fee_minor: number;
    occurred_on: string;
    note: string | null;
    creator: string;
};

export type Filters = {
    kind?: TransactionKind | '';
    account_id?: string;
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
