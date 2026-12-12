import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { formatMoney } from './format';
import type { Account } from './types';

export default function AccountCard({
    account,
    onEdit,
    compact = false,
}: {
    account: Account;
    onEdit?: () => void;
    compact?: boolean;
}) {
    return (
        <Card
            className={cn(
                'virtual-account-card relative isolate h-full min-w-0 gap-5 overflow-hidden border-0 p-5 [overflow-wrap:anywhere] text-account-foreground shadow-none',
                compact ? 'min-h-48' : 'min-h-60',
            )}
            data-provider={account.provider}
        >
            <svg
                viewBox="0 0 400 240"
                preserveAspectRatio="none"
                className="pointer-events-none absolute inset-0 -z-10 h-full w-full fill-account-pattern"
                aria-hidden="true"
                focusable="false"
            >
                <path d="M0 0H252C248 28 223 38 191 49L55 94C31 102 12 94 0 81Z" />
                <path d="M205 240L195 212C187 182 202 159 231 153L357 128C380 123 397 139 400 148V240Z" />
            </svg>
            <div className="flex min-w-0 items-start gap-3">
                <svg
                    viewBox="0 0 32 24"
                    className="mt-0.5 h-6 w-8 shrink-0 fill-account-chip stroke-overlay"
                    strokeWidth="1"
                    aria-hidden="true"
                    focusable="false"
                >
                    <rect x="1" y="1" width="30" height="22" rx="4" />
                    <path
                        d="M11 1V23M21 1V23M1 8H11M21 8H31M1 16H11M21 16H31M11 12H21"
                        fill="none"
                    />
                </svg>
                <p className="min-w-0 flex-1 pt-1 text-xs font-semibold">
                    {account.provider}
                </p>
                {onEdit && (
                    <Button
                        variant="outline"
                        size="sm"
                        className="shrink-0 border-current/40 bg-transparent text-inherit hover:bg-account-on-strong/15 hover:text-inherit focus-visible:ring-current dark:border-current/40 dark:bg-transparent dark:hover:bg-account-on-strong/15"
                        onClick={onEdit}
                        aria-label={`Edit account ${account.nickname}`}
                    >
                        Edit
                    </Button>
                )}
            </div>
            <h3 className="min-w-0 text-xl leading-snug font-semibold tracking-tight sm:text-2xl">
                {account.nickname}
            </h3>
            <div className="mt-auto min-w-0 space-y-1">
                <p className="text-xs">Tracked balance</p>
                <p className="text-xl leading-tight font-semibold tracking-tight">
                    {formatMoney(account.balance_minor)}
                </p>
                {!compact && (
                    <div className="space-y-1 text-xs">
                        <p>
                            Available to spend:{' '}
                            {formatMoney(account.available_minor)}
                        </p>
                        {account.reserved_minor > 0 && (
                            <p>
                                Set aside: {formatMoney(account.reserved_minor)}
                            </p>
                        )}
                    </div>
                )}
            </div>
        </Card>
    );
}
