import { usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import AppLayout from '@/layouts/app-layout';
import AuthLayoutTemplate from '@/layouts/auth/auth-simple-layout';

export default function AuthLayout({
    title = '',
    description = '',
    children,
}: {
    title?: string;
    description?: string;
    children: React.ReactNode;
}) {
    const {
        component,
        props: { auth },
    } = usePage();

    if (component === 'auth/workspace-invitation' && auth.user) {
        return (
            <AppLayout>
                <div className="mx-auto w-full max-w-md space-y-4 p-4 md:p-6">
                    <Heading title={title} description={description} />
                    {children}
                </div>
            </AppLayout>
        );
    }

    return (
        <AuthLayoutTemplate title={title} description={description}>
            {children}
        </AuthLayoutTemplate>
    );
}
