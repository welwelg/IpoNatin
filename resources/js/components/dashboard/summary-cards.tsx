import { Card, CardContent } from '@/components/ui/card';
import { formatMoney } from '@/pages/finance/format';
import type { DashboardProps } from './types';

export default function SummaryCards({
    summary,
}: {
    summary: DashboardProps['summary'];
}) {
    return (
        <div className="grid min-w-0 flex-1 grid-cols-2 gap-2 sm:grid-cols-4">
            <Card className="border-accent/30 bg-accent/20">
                <CardContent>
                    <dl className="space-y-1">
                        <dt className="text-xs">Available to spend</dt>
                        <dd className="text-lg leading-tight font-semibold tracking-tight">
                            {formatMoney(summary.available_minor)}
                        </dd>
                    </dl>
                </CardContent>
            </Card>
            <Card>
                <CardContent>
                    <dl className="space-y-1">
                        <dt className="text-xs text-muted-foreground">
                            Total funds
                        </dt>
                        <dd className="text-lg leading-tight font-semibold tracking-tight">
                            {formatMoney(summary.balance_minor)}
                        </dd>
                    </dl>
                </CardContent>
            </Card>
            <Card>
                <CardContent>
                    <dl className="space-y-1">
                        <dt className="text-xs text-muted-foreground">
                            Income
                        </dt>
                        <dd className="text-lg leading-tight font-semibold tracking-tight">
                            {formatMoney(summary.income_minor)}
                        </dd>
                    </dl>
                </CardContent>
            </Card>
            <Card>
                <CardContent>
                    <dl className="space-y-1">
                        <dt className="text-xs text-muted-foreground">
                            Expenses
                        </dt>
                        <dd className="text-lg leading-tight font-semibold tracking-tight">
                            {formatMoney(summary.expense_minor)}
                        </dd>
                    </dl>
                </CardContent>
            </Card>
        </div>
    );
}
