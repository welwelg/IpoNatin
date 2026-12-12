import { Link } from '@inertiajs/react';
import { useEffect, useId, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import AccountCard from '@/pages/finance/account-card';
import type { Account } from '@/pages/finance/types';
import { index as finance } from '@/routes/finance';
import { setupAccountWallet, walletIndex } from './account-wallet-interactions';

export default function AccountWallet({ accounts }: { accounts: Account[] }) {
    const id = useId();
    const viewportRef = useRef<HTMLDivElement>(null);
    const [selectedId, setSelectedId] = useState<number | null>(null);
    const activeIndex = Math.max(
        0,
        accounts.findIndex((account) => account.id === selectedId),
    );
    const activeAccount = accounts[activeIndex];

    useEffect(() => {
        if (viewportRef.current && accounts.length > 1) {
            return setupAccountWallet(
                viewportRef.current,
                (direction) =>
                    setSelectedId(
                        accounts[
                            walletIndex(
                                activeIndex + direction,
                                accounts.length,
                            )
                        ].id,
                    ),
                (boundary) =>
                    setSelectedId(
                        accounts[boundary === 'first' ? 0 : accounts.length - 1]
                            .id,
                    ),
            );
        }
    }, [accounts, activeIndex]);

    return (
        <section
            className="w-full max-w-sm min-w-0 self-center justify-self-center"
            aria-label="Account wallet"
            aria-roledescription="carousel"
        >
            {accounts.length === 0 ? (
                <div className="flex flex-col items-start gap-3">
                    <h2 className="font-semibold">Account wallet</h2>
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
                    <div
                        id={`${id}-cards`}
                        ref={viewportRef}
                        role="group"
                        tabIndex={accounts.length > 1 ? 0 : undefined}
                        aria-label="Account cards"
                        aria-describedby={
                            accounts.length > 1 ? `${id}-hint` : undefined
                        }
                        className="account-wallet-viewport rounded-lg border-0 shadow-none ring-0 outline-none hover:outline-none focus-visible:outline-1 focus-visible:outline-offset-2 focus-visible:outline-accent/70 active:outline-none data-[dragging=true]:outline-none [&_.virtual-account-card]:shadow-none"
                        data-single={accounts.length === 1}
                        data-depth={Math.min(2, accounts.length - 1)}
                    >
                        {accounts.map((account, index) => {
                            const position = walletIndex(
                                index - activeIndex,
                                accounts.length,
                            );
                            return (
                                <div
                                    key={account.id}
                                    className="account-wallet-layer"
                                    data-position={Math.min(position, 3)}
                                    role="group"
                                    aria-roledescription="slide"
                                    aria-label={`Account ${index + 1} of ${accounts.length}`}
                                    aria-hidden={position !== 0}
                                    inert={position !== 0}
                                >
                                    <AccountCard account={account} compact />
                                </div>
                            );
                        })}
                    </div>
                    {accounts.length > 1 && (
                        <>
                            <div
                                role="group"
                                aria-label="Choose account"
                                className="flex flex-wrap justify-center gap-1 pt-2"
                            >
                                {accounts.map((account, index) => (
                                    <Button
                                        key={account.id}
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        className="size-8 rounded-full p-0"
                                        aria-label={`Show ${account.nickname} (${account.provider}), account ${index + 1} of ${accounts.length}`}
                                        aria-controls={`${id}-cards`}
                                        aria-current={
                                            index === activeIndex
                                                ? 'true'
                                                : undefined
                                        }
                                        onClick={() =>
                                            setSelectedId(account.id)
                                        }
                                    >
                                        <span
                                            aria-hidden="true"
                                            className={cn(
                                                'size-2 rounded-full',
                                                index === activeIndex
                                                    ? 'bg-accent ring-1 ring-foreground/50'
                                                    : 'bg-muted-foreground/40',
                                            )}
                                        />
                                    </Button>
                                ))}
                            </div>
                            <p id={`${id}-hint`} className="sr-only">
                                Swipe left or right, drag, or select a dot to
                                browse accounts. Keyboard: use Left and Right
                                arrows, Home, or End.
                            </p>
                        </>
                    )}
                    <p className="sr-only" role="status" aria-atomic="true">
                        Account {activeIndex + 1} of {accounts.length}:{' '}
                        {activeAccount.nickname}, {activeAccount.provider}
                    </p>
                </>
            )}
        </section>
    );
}
