import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { moneyInput } from '@/pages/finance/format';
import { store, update } from '@/routes/workspaces/savings-goals';
import type { SavingsGoal } from './types';

export default function GoalForm({
    workspaceId,
    goal,
    onSaved,
}: {
    workspaceId: number;
    goal: SavingsGoal | null;
    onSaved: () => void;
}) {
    const action = goal
        ? update.form([workspaceId, goal.id])
        : store.form(workspaceId);
    return (
        <Form {...action} onSuccess={onSaved} className="space-y-4">
            {({ errors, processing }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="goal-name">Goal name</Label>
                        <Input
                            id="goal-name"
                            name="name"
                            maxLength={100}
                            defaultValue={goal?.name}
                            required
                            aria-invalid={Boolean(errors.name)}
                            aria-describedby="goal-name-error"
                        />
                        <InputError
                            id="goal-name-error"
                            message={errors.name}
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="goal-target">Target (PHP)</Label>
                        <Input
                            id="goal-target"
                            name="target"
                            type="number"
                            min="0.01"
                            max="999999999.99"
                            step="0.01"
                            defaultValue={
                                goal ? moneyInput(goal.target_minor) : undefined
                            }
                            required
                            aria-invalid={Boolean(errors.target)}
                            aria-describedby="goal-target-error"
                        />
                        <InputError
                            id="goal-target-error"
                            message={errors.target}
                        />
                    </div>
                    <p className="text-sm text-muted-foreground">
                        A target does not reserve money. Set aside funds from an
                        account after creating the goal.
                    </p>
                    <Button type="submit" disabled={processing}>
                        {goal ? 'Save goal' : 'Tara Ipon!'}
                    </Button>
                </>
            )}
        </Form>
    );
}
