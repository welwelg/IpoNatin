import { Form, Head, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store } from '@/routes/workspaces';

type Props = {
    googleEmail: string;
    pendingInvitationUrl: string | null;
};

export default function WorkspaceOnboarding({
    googleEmail,
    pendingInvitationUrl,
}: Props) {
    return (
        <>
            <Head title="Your workspace" />
            <p className="text-sm [overflow-wrap:anywhere] text-muted-foreground">
                Signed in with Google as {googleEmail}.
            </p>
            {pendingInvitationUrl && (
                <Button asChild variant="outline" className="w-full">
                    <Link href={pendingInvitationUrl}>
                        Review pending invitation
                    </Link>
                </Button>
            )}
            <Form {...store.form()} className="space-y-4">
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="workspace-name">
                                Workspace name
                            </Label>
                            <Input
                                id="workspace-name"
                                name="name"
                                required
                                maxLength={100}
                                autoFocus
                                placeholder="Our shared workspace"
                            />
                            <InputError message={errors.name} />
                        </div>
                        <Button disabled={processing} className="w-full">
                            Create shared workspace
                        </Button>
                    </>
                )}
            </Form>
        </>
    );
}

WorkspaceOnboarding.layout = {
    title: 'Your shared workspace',
    description: "Create a workspace or review your partner's invitation.",
};
