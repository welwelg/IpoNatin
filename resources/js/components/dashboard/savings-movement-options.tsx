import { Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import SelectField from '@/pages/finance/select-field';
import { show } from '@/routes/finance';

export default function SavingsMovementOptions({
    workspaceId,
    goalId,
    kind,
    onKindChange,
    nowManila,
    errors,
}: {
    workspaceId: number;
    goalId: number;
    kind: string;
    onKindChange: (kind: string) => void;
    nowManila: string;
    errors: Record<string, string>;
}) {
    return (
        <details className="text-sm">
            <summary className="w-fit cursor-pointer rounded-lg text-muted-foreground focus-visible:outline-2 focus-visible:outline-ring">
                More options
            </summary>
            <div className="grid gap-3 pt-3">
                <SelectField
                    name="savings_action"
                    label="Action"
                    value={kind}
                    onValueChange={onKindChange}
                    required
                    options={[
                        { value: 'savings_in', label: 'Ipon' },
                        { value: 'savings_out', label: 'Withdraw savings' },
                        { value: 'savings_purchase', label: 'Use savings' },
                    ]}
                    error={errors.kind}
                />
                <div className="grid min-w-0 gap-2">
                    <Label htmlFor="savings-time">Date and time (Manila)</Label>
                    <Input
                        id="savings-time"
                        name="effective_at"
                        type="datetime-local"
                        min="1900-01-01T00:00"
                        max="2099-12-31T23:59"
                        defaultValue={nowManila}
                        required
                        aria-invalid={Boolean(errors.effective_at)}
                        aria-describedby="savings-time-error"
                    />
                    <InputError
                        id="savings-time-error"
                        message={errors.effective_at}
                    />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="savings-note">
                        {kind === 'savings_purchase'
                            ? 'Purchase details / payee (optional)'
                            : 'Note (optional)'}
                    </Label>
                    <Input
                        id="savings-note"
                        name="note"
                        maxLength={1000}
                        aria-invalid={Boolean(errors.note)}
                        aria-describedby="savings-note-error"
                    />
                    <InputError id="savings-note-error" message={errors.note} />
                </div>
                <Link
                    className="w-fit rounded-lg underline underline-offset-4"
                    href={show(workspaceId, {
                        query: { savings_goal_id: goalId },
                    })}
                >
                    Goal history
                </Link>
            </div>
        </details>
    );
}
