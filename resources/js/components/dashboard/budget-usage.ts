export function budgetUsage(
    spent: number,
    limit: number,
): { percentage: number | null; fill: number } {
    if (limit === 0) {
        return { percentage: spent > 0 ? null : 0, fill: spent > 0 ? 100 : 0 };
    }

    const percentage = (spent / limit) * 100;

    return { percentage, fill: Math.min(100, Math.max(0, percentage)) };
}

export const formatBudgetPercentage = (percentage: number): string =>
    new Intl.NumberFormat('en-PH', { maximumFractionDigits: 1 }).format(
        percentage,
    );
