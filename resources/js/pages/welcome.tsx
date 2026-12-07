import { Head, usePage } from '@inertiajs/react';
import { ArrowDown } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import GoogleSignInButton from '@/components/google-sign-in-button';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

export default function Welcome() {
    const { errors } = usePage<{ errors: { google?: string } }>().props;

    return (
        <>
            <Head title="iPONatin">
                <meta
                    name="description"
                    content="Isang lugar para i-track ang gastos, magplano ng budget, at mag-ipon kasama ang partner mo."
                />
            </Head>

            <div className="min-h-screen bg-background text-foreground">
                <header className="border-b border-border">
                    <div className="mx-auto w-full max-w-5xl px-4 py-4 md:px-6">
                        <AppLogo />
                    </div>
                </header>

                <main className="mx-auto grid w-full max-w-5xl grid-cols-1 items-start gap-6 px-4 py-6 md:px-6 lg:grid-cols-2 lg:items-center lg:gap-8 lg:py-8">
                    <section
                        aria-labelledby="welcome-heading"
                        className="min-w-0 space-y-4"
                    >
                        <h1
                            id="welcome-heading"
                            className="max-w-[19ch] text-3xl leading-tight font-semibold tracking-tight sm:text-4xl"
                        >
                            Budget, gastos, at ipon ninyong dalawa.
                        </h1>
                        <p className="max-w-md text-base leading-relaxed text-muted-foreground">
                            Isang lugar para i-track ang gastos, magplano ng
                            budget, at mag-ipon kasama ang partner mo.
                        </p>
                        <div className="flex flex-wrap gap-3">
                            <GoogleSignInButton />
                            <Button asChild variant="outline">
                                <a href="#sample-dashboard">
                                    Tingnan ang preview
                                    <ArrowDown aria-hidden="true" />
                                </a>
                            </Button>
                        </div>
                        <InputError message={errors.google} />
                    </section>

                    <section
                        id="sample-dashboard"
                        aria-labelledby="preview-heading"
                        tabIndex={-1}
                        className="min-w-0 scroll-mt-4 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
                    >
                        <Card>
                            <CardHeader>
                                <p className="text-xs font-medium text-muted-foreground">
                                    Sample data
                                </p>
                                <CardTitle>
                                    <h2
                                        id="preview-heading"
                                        className="text-base"
                                    >
                                        Sample dashboard
                                    </h2>
                                </CardTitle>
                            </CardHeader>

                            <CardContent className="space-y-4">
                                <div className="space-y-1 rounded-lg border border-border bg-muted p-4">
                                    <h3 className="text-sm text-muted-foreground">
                                        Shared balance
                                    </h3>
                                    <p className="text-3xl leading-tight font-semibold tracking-tight tabular-nums">
                                        ₱24,850
                                    </p>
                                </div>

                                <div className="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div className="min-w-0 space-y-2">
                                        <h3
                                            id="grocery-heading"
                                            className="text-sm font-medium"
                                        >
                                            Grocery budget
                                        </h3>
                                        <p className="text-sm leading-relaxed text-muted-foreground">
                                            <span className="font-medium whitespace-nowrap text-foreground tabular-nums">
                                                ₱3,200
                                            </span>{' '}
                                            of{' '}
                                            <span className="whitespace-nowrap tabular-nums">
                                                ₱8,000
                                            </span>{' '}
                                            used
                                        </p>
                                        <div
                                            role="progressbar"
                                            aria-labelledby="grocery-heading"
                                            aria-valuemin={0}
                                            aria-valuemax={8000}
                                            aria-valuenow={3200}
                                            aria-valuetext="₱3,200 of ₱8,000 used, 40%"
                                            className="h-2 overflow-hidden rounded-lg border border-border bg-muted"
                                        >
                                            <div className="h-full w-2/5 bg-accent" />
                                        </div>
                                    </div>

                                    <div className="min-w-0 space-y-2">
                                        <h3
                                            id="savings-heading"
                                            className="text-sm font-medium"
                                        >
                                            Emergency fund
                                        </h3>
                                        <p className="text-sm leading-relaxed text-muted-foreground">
                                            <span className="font-medium whitespace-nowrap text-foreground tabular-nums">
                                                ₱7,500
                                            </span>{' '}
                                            of{' '}
                                            <span className="whitespace-nowrap tabular-nums">
                                                ₱15,000
                                            </span>{' '}
                                            saved
                                        </p>
                                        <div
                                            role="progressbar"
                                            aria-labelledby="savings-heading"
                                            aria-valuemin={0}
                                            aria-valuemax={15000}
                                            aria-valuenow={7500}
                                            aria-valuetext="₱7,500 of ₱15,000 saved, 50%"
                                            className="h-2 overflow-hidden rounded-lg border border-border bg-muted"
                                        >
                                            <div className="h-full w-1/2 bg-accent" />
                                        </div>
                                    </div>
                                </div>

                                <section
                                    aria-labelledby="transactions-heading"
                                    className="space-y-3 border-t border-border pt-4"
                                >
                                    <h3
                                        id="transactions-heading"
                                        className="text-sm font-medium"
                                    >
                                        Sample transactions
                                    </h3>
                                    <ul className="divide-y divide-border">
                                        <li className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 pb-3">
                                            <div className="min-w-0 flex-1">
                                                <p className="text-sm font-medium">
                                                    Grocery run
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    Grocery budget
                                                </p>
                                            </div>
                                            <p className="shrink-0 text-sm font-medium whitespace-nowrap tabular-nums">
                                                −₱1,200
                                            </p>
                                        </li>
                                        <li className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 pt-3">
                                            <div className="min-w-0 flex-1">
                                                <p className="text-sm font-medium">
                                                    Emergency fund top-up
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    Savings
                                                </p>
                                            </div>
                                            <p className="shrink-0 text-sm font-medium whitespace-nowrap tabular-nums">
                                                +₱1,500
                                            </p>
                                        </li>
                                    </ul>
                                </section>
                            </CardContent>
                        </Card>
                    </section>
                </main>
            </div>
        </>
    );
}
