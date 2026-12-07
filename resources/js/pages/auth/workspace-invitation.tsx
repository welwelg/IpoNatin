import { Form, Head, Link } from '@inertiajs/react';
import GoogleSignInButton from '@/components/google-sign-in-button';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { accept } from '@/routes/workspace-invitations';
import { create } from '@/routes/workspaces';

type Props = {
    token: string;
    canAccept: boolean;
    workspaceName: string | null;
};

export default function WorkspaceInvitation({
    token,
    canAccept,
    workspaceName,
}: Props) {
    return (
        <>
            <Head title="Workspace invitation" />
            {canAccept ? (
                <div className="space-y-4">
                    <p className="text-sm [overflow-wrap:anywhere]">
                        Join <strong>{workspaceName}</strong> with the same
                        access as your partner.
                    </p>
                    <Form {...accept.form(token)} className="space-y-4">
                        {({ processing, errors }) => (
                            <>
                                <InputError message={errors.invitation} />
                                <Button
                                    className="w-full"
                                    disabled={processing}
                                >
                                    Accept invitation
                                </Button>
                            </>
                        )}
                    </Form>
                    <Button asChild variant="outline" className="w-full">
                        <Link href={create()}>Create a workspace instead</Link>
                    </Button>
                </div>
            ) : (
                <div className="space-y-4">
                    <p className="text-sm text-muted-foreground">
                        Sign in with the verified Google email this invitation
                        was sent to. You can select a different Google account.
                    </p>
                    <GoogleSignInButton className="w-full" />
                </div>
            )}
        </>
    );
}

WorkspaceInvitation.layout = {
    title: 'Workspace invitation',
    description: 'Share one workspace with your partner.',
};
