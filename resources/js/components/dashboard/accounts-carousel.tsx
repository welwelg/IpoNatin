import { Link } from '@inertiajs/react';
import { useEffect, useId, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import AccountCard from '@/pages/finance/account-card';
import type { Account } from '@/pages/finance/types';
import { index as finance } from '@/routes/finance';
import { scrollToAccount, setupAccountCarousel } from './account-carousel';
import type { CarouselPagination } from './account-carousel';

export default function AccountsCarousel({
    accounts,
}: {
    accounts: Account[];
}) {
    const id = useId();
    const viewportRef = useRef<HTMLUListElement>(null);
    const [pagination, setPagination] = useState<CarouselPagination>({
        positions: [0],
        activeIndex: 0,
    });

    useEffect(() => {
        if (viewportRef.current) {
            return setupAccountCarousel(viewportRef.current, setPagination);
        }
    }, [accounts.length]);

    function scroll(position: number): void {
        if (viewportRef.current) {
            scrollToAccount(viewportRef.current, position);
        }
    }

    return (
        <section
            className="max-w-full min-w-0 space-y-2"
            aria-labelledby={`${id}-heading`}
            aria-roledescription="carousel"
        >
            <h2 id={`${id}-heading`} className="font-semibold">
                Accounts
            </h2>
            {accounts.length === 0 ? (
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-4">
                    <p className="text-sm text-muted-foreground">
                        No accounts yet. Add your first account to start
                        tracking.
                    </p>
                    <Button asChild size="sm" variant="outline">
                        <Link href={finance()}>Add an account</Link>
                    </Button>
                </div>
            ) : (
                <>
                    <ul
                        id={`${id}-cards`}
                        ref={viewportRef}
                        tabIndex={0}
                        aria-label="Account cards"
                        aria-describedby={
                            accounts.length > 1 ? `${id}-hint` : undefined
                        }
                        className="accounts-carousel-viewport relative flex w-full max-w-full min-w-0 snap-x snap-mandatory gap-3 overflow-x-auto overscroll-x-contain rounded-lg p-1 outline-none focus-visible:ring-2 focus-visible:ring-ring data-[dragging=true]:cursor-grabbing data-[dragging=true]:snap-none data-[dragging=true]:select-none"
                    >
                        {accounts.map((account, index) => (
                            <li
                                key={account.id}
                                aria-label={`Account ${index + 1} of ${accounts.length}`}
                                className={cn(
                                    'min-w-0 shrink-0 snap-start sm:basis-[calc((100%_-_0.75rem)/2)] lg:basis-[calc((100%_-_1.5rem)/3)]',
                                    accounts.length === 1
                                        ? 'basis-full'
                                        : 'basis-[88%]',
                                )}
                            >
                                <AccountCard account={account} compact />
                            </li>
                        ))}
                    </ul>
                    {accounts.length > 1 && (
                        <>
                            <div
                                role="group"
                                aria-label="Account pages"
                                className="flex flex-wrap justify-center gap-1"
                            >
                                {pagination.positions.map((position, index) => (
                                    <Button
                                        key={position}
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        className="size-6 rounded-full p-0"
                                        aria-label={`Go to account page ${index + 1} of ${pagination.positions.length}`}
                                        aria-controls={`${id}-cards`}
                                        aria-current={
                                            index === pagination.activeIndex
                                                ? 'page'
                                                : undefined
                                        }
                                        onClick={() => scroll(position)}
                                    >
                                        <span
                                            aria-hidden="true"
                                            className={cn(
                                                'size-2 rounded-full',
                                                index === pagination.activeIndex
                                                    ? 'bg-accent ring-1 ring-foreground/50'
                                                    : 'bg-muted-foreground/40',
                                            )}
                                        />
                                    </Button>
                                ))}
                            </div>
                            <p id={`${id}-hint`} className="sr-only">
                                Swipe or drag, or select a dot to browse
                                accounts. Keyboard: use Left and Right arrows,
                                Home, or End to browse accounts.
                            </p>
                        </>
                    )}
                </>
            )}
        </section>
    );
}
