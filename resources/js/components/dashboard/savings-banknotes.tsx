export default function SavingsBanknotes({
    celebration = 0,
}: {
    celebration?: number;
}) {
    return (
        <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 -12 200 144"
            width={200}
            height={144}
            aria-hidden="true"
            focusable="false"
            className="pointer-events-none h-auto w-40 max-w-full shrink-0 select-none"
        >
            <g
                key={celebration}
                className="savings-banknotes fill-accent stroke-accent-foreground"
                data-celebrate={celebration > 0}
                strokeWidth="2.5"
                strokeLinejoin="round"
            >
                <g className="savings-banknote savings-banknote-back">
                    <g transform="translate(23 31) rotate(-13 70 32)">
                        <rect
                            width="140"
                            height="64"
                            rx="8"
                            className="fill-savings-soft"
                        />
                        <path
                            d="M18 9H122Q122 18 131 18V46Q122 46 122 55H18Q18 46 9 46V18Q18 18 18 9Z"
                            fill="none"
                        />
                        <ellipse cx="70" cy="32" rx="19" ry="22" fill="none" />
                    </g>
                </g>
                <g className="savings-banknote savings-banknote-middle">
                    <g transform="translate(36 40) rotate(10 70 32)">
                        <rect width="140" height="64" rx="8" />
                        <path
                            d="M18 9H122Q122 18 131 18V46Q122 46 122 55H18Q18 46 9 46V18Q18 18 18 9Z"
                            fill="none"
                        />
                        <ellipse
                            cx="70"
                            cy="32"
                            rx="19"
                            ry="22"
                            className="fill-savings-soft"
                        />
                    </g>
                </g>
                <g className="savings-banknote savings-banknote-front">
                    <g transform="translate(22 56) rotate(-3 70 32)">
                        <rect
                            width="140"
                            height="64"
                            rx="8"
                            className="fill-savings-soft"
                        />
                        <path
                            d="M18 9H122Q122 18 131 18V46Q122 46 122 55H18Q18 46 9 46V18Q18 18 18 9Z"
                            fill="none"
                        />
                        <ellipse
                            cx="70"
                            cy="32"
                            rx="21"
                            ry="23"
                            className="fill-accent"
                        />
                        <text
                            x="70"
                            y="43"
                            textAnchor="middle"
                            className="fill-accent-foreground stroke-none text-3xl font-bold"
                        >
                            ₱
                        </text>
                        <path
                            d="M23 27H35M23 36H35M105 27H117M105 36H117"
                            strokeLinecap="round"
                        />
                    </g>
                </g>
            </g>
        </svg>
    );
}
