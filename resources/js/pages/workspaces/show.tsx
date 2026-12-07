import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useClipboard } from '@/hooks/use-clipboard';
import { store } from '@/routes/workspaces/invitations';
import { formatInvitationExpiry } from './format';

type Props = {
    workspace: { id: number; name: string };
    members: { id: number; name: string; email: string }[];
    pendingInvitation: { email: string; expiresAt: string } | null;
    invitationUrl: string | null;
};

export default function Workspace({
    workspace,
    members,
    pendingInvitation,
    invitationUrl,
}: Props) {
    const [copiedText, copy] = useClipboard();
    const [copyFailed, setCopyFailed] = useState(false);

    return (
        <>
            <Head title="Shared workspace" />
            <div className="mx-auto w-full max-w-4xl space-y-4 p-4 [overflow-wrap:anywhere] md:p-6">
                <Heading
                    title={workspace.name}
                    description="Both partners have equal access to this workspace."
                />
                <div className="grid min-w-0 items-start gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                <h2>Members</h2>
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ul className="divide-y divide-border">
                                {members.map((member) => (
                                    <li
                                        key={member.id}
                                        className="py-2 [overflow-wrap:anywhere] first:pt-0 last:pb-0"
                                    >
                                        <p className="text-sm font-medium">
                                            {member.name}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {member.email}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                <h2>Invite your partner</h2>
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {members.length < 2 ? (
                                <>
                                    <Form
                                        onSuccess={() => setCopyFailed(false)}
                                        {...store.form(workspace.id)}
                                        className="space-y-4"
                                    >
                                        {({ processing, errors }) => (
                                            <>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="partner-email">
                                                        Partner's Google email
                                                    </Label>
                                                    <Input
                                                        id="partner-email"
                                                        name="email"
                                                        type="email"
                                                        required
                                                        maxLength={254}
                                                        placeholder="partner@gmail.com"
                                                    />
                                                    <InputError
                                                        message={errors.email}
                                                    />
                                                </div>
                                                <p className="text-sm text-muted-foreground">
                                                    Links expire after 24 hours
                                                    and can be used once. A new
                                                    link replaces the previous
                                                    one.
                                                </p>
                                                <Button
                                                    disabled={processing}
                                                    className="w-full"
                                                >
                                                    Create invite link
                                                </Button>
                                            </>
                                        )}
                                    </Form>
                                    {pendingInvitation && (
                                        <p className="text-sm [overflow-wrap:anywhere] text-muted-foreground">
                                            Pending for{' '}
                                            {pendingInvitation.email}. Expires{' '}
                                            <time
                                                dateTime={
                                                    pendingInvitation.expiresAt
                                                }
                                            >
                                                {formatInvitationExpiry(
                                                    pendingInvitation.expiresAt,
                                                )}
                                            </time>
                                            .
                                        </p>
                                    )}
                                    {invitationUrl && (
                                        <div className="grid min-w-0 gap-2">
                                            <Label htmlFor="invite-link">
                                                Private invite link
                                            </Label>
                                            <Input
                                                id="invite-link"
                                                value={invitationUrl}
                                                readOnly
                                                onFocus={(event) =>
                                                    event.currentTarget.select()
                                                }
                                                onClick={(event) =>
                                                    event.currentTarget.select()
                                                }
                                            />
                                            <Button
                                                variant="outline"
                                                onClick={async () =>
                                                    setCopyFailed(
                                                        !(await copy(
                                                            invitationUrl,
                                                        )),
                                                    )
                                                }
                                            >
                                                {copiedText === invitationUrl &&
                                                !copyFailed
                                                    ? 'Copied'
                                                    : 'Copy invite link'}
                                            </Button>
                                            <span
                                                role="status"
                                                className="sr-only"
                                            >
                                                {copiedText === invitationUrl &&
                                                !copyFailed
                                                    ? 'Invite link copied'
                                                    : ''}
                                            </span>
                                            <InputError
                                                message={
                                                    copyFailed
                                                        ? 'Copy failed. Select the link above and copy it manually.'
                                                        : undefined
                                                }
                                            />
                                        </div>
                                    )}
                                </>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    This workspace has its two members.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
