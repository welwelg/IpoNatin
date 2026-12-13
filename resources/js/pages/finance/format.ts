import type { Account, TransactionKind } from './types';

const currency = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
});

export const formatMoney = (minor: number) => currency.format(minor / 100);

export function parseMoneyInput(value: string): number | null {
    if (!/^\d{1,9}(?:\.\d{1,2})?$/.test(value)) {
        return null;
    }

    const [pesos, centavos = ''] = value.split('.');
    return Number(pesos) * 100 + Number(centavos.padEnd(2, '0'));
}

export function moneyInput(minor: number): string {
    const absolute = Math.abs(minor);
    return `${minor < 0 ? '-' : ''}${Math.trunc(absolute / 100)}.${String(absolute % 100).padStart(2, '0')}`;
}

export function accountName(accounts: Account[], id: number | null): string {
    const account = accounts.find((item) => item.id === id);
    return account
        ? `${account.nickname} (${account.provider})`
        : 'Unknown account';
}

export const transactionLabels: Record<TransactionKind, string> = {
    income: 'Income',
    expense: 'Expense',
    transfer: 'Transfer',
    savings_in: 'Savings In',
    savings_out: 'Savings Out',
    savings_purchase: 'Savings Purchase',
    savings_opening: 'Migrated opening savings',
    savings_reversal: 'Savings reversal',
};
