import { Pie, PieChart } from 'recharts';
import { ChartContainer } from '@/components/ui/chart';
import type { ChartConfig } from '@/components/ui/chart';

const chartConfig = {
    spent: { label: 'Spent', color: 'var(--accent)' },
    remainder: { label: 'Remaining', color: 'var(--border)' },
} satisfies ChartConfig;

export default function BudgetDonut({ fill }: { fill: number }) {
    const data = [
        { name: 'spent', value: fill, fill: 'var(--color-spent)' },
        {
            name: 'remainder',
            value: 100 - fill,
            fill: 'var(--color-remainder)',
        },
    ];

    return (
        <ChartContainer
            config={chartConfig}
            className="aspect-square size-22 shrink-0"
            initialDimension={{ width: 88, height: 88 }}
            aria-hidden="true"
        >
            <PieChart
                accessibilityLayer={false}
                margin={{ top: 0, right: 0, bottom: 0, left: 0 }}
            >
                <Pie
                    data={data}
                    dataKey="value"
                    nameKey="name"
                    innerRadius={29}
                    outerRadius={43}
                    strokeWidth={0}
                    startAngle={90}
                    endAngle={-270}
                    isAnimationActive={false}
                />
            </PieChart>
        </ChartContainer>
    );
}
