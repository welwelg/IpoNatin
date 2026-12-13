import { PolarAngleAxis, RadialBar, RadialBarChart } from 'recharts';
import { ChartContainer } from '@/components/ui/chart';
import { formatMoney } from '@/pages/finance/format';
import type { SavingsGoal } from './types';

const config = { saved: { label: 'Saved', color: 'var(--accent)' } };

export default function SavingsProgressRing({ goal }: { goal: SavingsGoal }) {
    const percentage = Math.min(100, Math.max(0, goal.progress_percent));

    return (
        <div className="grid min-w-0 justify-items-center gap-1 text-center">
            <div
                className="relative size-28 sm:size-32"
                role="progressbar"
                aria-label={`${goal.name} savings progress`}
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={percentage}
                aria-valuetext={`${percentage}% · ${formatMoney(goal.saved_minor)} of ${formatMoney(goal.target_minor)} saved`}
            >
                <ChartContainer
                    config={config}
                    className="aspect-square size-full"
                    initialDimension={{ width: 128, height: 128 }}
                    aria-hidden="true"
                >
                    <RadialBarChart
                        data={[
                            { saved: percentage, fill: 'var(--color-saved)' },
                        ]}
                        startAngle={90}
                        endAngle={-270}
                        innerRadius="78%"
                        outerRadius="100%"
                        barSize={12}
                        accessibilityLayer={false}
                    >
                        <PolarAngleAxis
                            type="number"
                            domain={[0, 100]}
                            tick={false}
                        />
                        <RadialBar
                            dataKey="saved"
                            background={{ fill: 'var(--border)' }}
                            isAnimationActive={false}
                        />
                    </RadialBarChart>
                </ChartContainer>
                <span
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 flex items-center justify-center text-3xl font-bold"
                >
                    {percentage}%
                </span>
            </div>
            <p className="max-w-full text-xs font-semibold wrap-anywhere sm:text-sm">
                <span className="sr-only">Saved / target: </span>
                {formatMoney(goal.saved_minor)} /{' '}
                {formatMoney(goal.target_minor)}
            </p>
        </div>
    );
}
