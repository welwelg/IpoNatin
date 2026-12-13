import { Form, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { index as finance } from '@/routes/finance';

export default function DashboardHeader({ month }: { month: string }) {
    return (
        <div className="min-w-0 lg:shrink-0">
            <div className="flex min-w-0 flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-start">
                <Form
                    {...dashboard.form()}
                    className="flex min-w-0 flex-wrap items-start gap-2"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid min-w-0 flex-1 gap-1">
                                <Label
                                    htmlFor="dashboard-month"
                                    className="sr-only"
                                >
                                    Reporting month (Asia/Manila)
                                </Label>
                                <Input
                                    id="dashboard-month"
                                    name="month"
                                    type="month"
                                    className="h-8 min-w-0"
                                    defaultValue={month}
                                    required
                                    aria-invalid={Boolean(errors.month)}
                                    aria-describedby={
                                        errors.month
                                            ? 'dashboard-month-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="dashboard-month-error"
                                    message={errors.month}
                                />
                            </div>
                            <Button
                                type="submit"
                                size="sm"
                                variant="outline"
                                disabled={processing}
                            >
                                View month
                            </Button>
                        </>
                    )}
                </Form>
                <Button asChild size="sm">
                    <Link href={finance()}>Accounts &amp; transactions</Link>
                </Button>
            </div>
        </div>
    );
}
