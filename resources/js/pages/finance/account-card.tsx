import { Wallet } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatMoney } from './format';
import type { Account } from './types';

export default function AccountCard({
    account,
    onEdit,
}: {
    account: Account;
    onEdit: () => void;
}) {
    return (
        <Card className="h-full">
            <CardHeader className="flex-row items-start gap-2">
                <Wallet
                    className="size-5 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                <div className="min-w-0 flex-1 space-y-1">
                    <p className="text-xs text-muted-foreground">
                        {account.provider}
                    </p>
                    <CardTitle>
                        <h3 className="break-words">{account.nickname}</h3>
                    </CardTitle>
                </div>
                <Button
                    variant="ghost"
                    size="sm"
                    onClick={onEdit}
                    aria-label={`Edit account ${account.nickname}`}
                >
                    Edit
                </Button>
            </CardHeader>
            <CardContent className="space-y-1">
                <p className="text-sm text-muted-foreground">Tracked balance</p>
                <p className="text-xl font-semibold break-words">
                    {formatMoney(account.balance_minor)}
                </p>
            </CardContent>
        </Card>
    );
}
