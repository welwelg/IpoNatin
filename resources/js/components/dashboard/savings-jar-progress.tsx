import { useId } from 'react';
import { formatMoney } from '@/pages/finance/format';

const coinRows = [46, 67, 88, 109, 132];

export default function SavingsJarProgress({
    label,
    progress,
    saved,
    target,
    compact = false,
    jarOnly = false,
    celebration = 0,
}: {
    label: string;
    progress: number;
    saved: number;
    target: number;
    compact?: boolean;
    jarOnly?: boolean;
    celebration?: number;
}) {
    const id = useId();
    const percentage = Number.isFinite(progress)
        ? Math.min(100, Math.max(0, progress))
        : 0;

    const jar = (
        <svg
            xmlns="http://www.w3.org/2000/svg"
            width={compact ? 45 : 144}
            height={compact ? 50 : 160}
            viewBox="0 0 144 160"
            className={
                compact ? 'h-12.5 w-11.25 shrink-0' : 'h-40 w-36 shrink-0'
            }
            role="progressbar"
            aria-label={label}
            aria-valuemin={0}
            aria-valuemax={100}
            aria-valuenow={percentage}
            aria-valuetext={`${percentage}% · ${formatMoney(saved)} of ${formatMoney(target)} saved`}
        >
            <defs>
                <path
                    id={`${id}-body`}
                    d="M36 36H108V42C121 47 128 56 128 72V116Q128 142 102 142H42Q16 142 16 116V72C16 56 23 47 36 42Z"
                />
                <clipPath id={`${id}-interior`}>
                    <use href={`#${id}-body`} />
                </clipPath>
                <clipPath id={`${id}-fill`}>
                    <rect
                        x="0"
                        y="42"
                        width="144"
                        height="100"
                        style={{
                            transform: `translateY(${100 - percentage}px)`,
                        }}
                        className="motion-safe:transition-transform motion-safe:duration-700 motion-safe:ease-in-out"
                    />
                </clipPath>
            </defs>
            {celebration > 0 && (
                <g
                    key={celebration}
                    className="savings-deposit-coin"
                    aria-hidden="true"
                >
                    <circle
                        cx="72"
                        cy="-12"
                        r="10"
                        className="fill-savings-jar-coin stroke-savings-jar-outline"
                        strokeWidth="2"
                    />
                </g>
            )}
            <ellipse
                cx="72"
                cy="146"
                rx="65"
                ry="10"
                className="fill-accent/20"
            />
            <use href={`#${id}-body`} className="fill-savings-jar-glass" />
            <g clipPath={`url(#${id}-interior)`}>
                <g
                    clipPath={`url(#${id}-fill)`}
                    className="fill-savings-jar-coin stroke-savings-jar-outline"
                    strokeWidth="2.5"
                >
                    {coinRows.map((y, row) =>
                        (row % 2 === 0
                            ? [27, 57, 87, 117]
                            : [12, 42, 72, 102, 132]
                        ).map((x) => (
                            <ellipse
                                key={`${x}-${y}`}
                                cx={x}
                                cy={y}
                                rx="16"
                                ry="13"
                            />
                        )),
                    )}
                </g>
            </g>
            <g
                className="stroke-savings-jar-outline"
                strokeWidth="3"
                strokeLinejoin="round"
            >
                <use href={`#${id}-body`} fill="none" />
                <path
                    d="M37 44Q72 48 107 44"
                    fill="none"
                    strokeLinecap="round"
                />
                <path
                    d="M30 20C30 10 114 10 114 20V31C114 38 30 38 30 31Z"
                    className="fill-accent"
                />
            </g>
        </svg>
    );

    if (compact || jarOnly) {
        return jar;
    }

    return (
        <div className="flex min-w-0 flex-wrap items-center gap-3">
            {jar}
            <div className="min-w-0 flex-1 basis-32 space-y-1 [overflow-wrap:anywhere]">
                <p className="text-3xl leading-tight font-bold">
                    {percentage}%
                </p>
                <p className="text-sm">
                    Saved {formatMoney(saved)} of {formatMoney(target)}
                </p>
            </div>
        </div>
    );
}
