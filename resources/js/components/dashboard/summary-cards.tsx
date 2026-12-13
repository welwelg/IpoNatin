import { Card, CardContent } from '@/components/ui/card';
import { formatMoney } from '@/pages/finance/format';
import type { DashboardProps } from './types';

export default function SummaryCards({
    summary,
}: {
    summary: DashboardProps['summary'];
}) {
    return (
        <Card className="grid min-w-0 grid-cols-2 gap-0 overflow-hidden py-0 sm:grid-cols-4">
            <CardContent className="min-w-0 bg-accent/20 px-4 py-2">
                <dl className="space-y-1">
                    <dt className="text-xs">Available to spend</dt>
                    <dd className="text-lg leading-tight font-semibold tracking-tight wrap-anywhere tabular-nums">
                        {formatMoney(summary.available_minor)}
                    </dd>
                </dl>
            </CardContent>
            <CardContent className="min-w-0 border-l px-4 py-2">
                <dl className="space-y-1">
                    <dt className="text-xs text-muted-foreground">
                        Total money
                    </dt>
                    <dd className="text-lg leading-tight font-semibold tracking-tight wrap-anywhere tabular-nums">
                        {formatMoney(summary.balance_minor)}
                    </dd>
                </dl>
            </CardContent>
            <CardContent className="min-w-0 border-t px-4 py-2 sm:border-t-0 sm:border-l">
                <dl className="space-y-1">
                    <dt className="text-xs text-muted-foreground">Income</dt>
                    <dd className="text-lg leading-tight font-semibold tracking-tight wrap-anywhere tabular-nums">
                        {formatMoney(summary.income_minor)}
                    </dd>
                </dl>
            </CardContent>
            <CardContent className="min-w-0 border-t border-l px-4 py-2 sm:border-t-0">
                <dl className="space-y-1">
                    <dt className="text-xs text-muted-foreground">Expenses</dt>
                    <dd className="text-lg leading-tight font-semibold tracking-tight wrap-anywhere tabular-nums">
                        {formatMoney(summary.expense_minor)}
                    </dd>
                </dl>
            </CardContent>
        </Card>
    );
}
