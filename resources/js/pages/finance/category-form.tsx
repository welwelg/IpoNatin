import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store } from '@/routes/workspaces/categories';
import SelectField from './select-field';

export default function CategoryForm({
    workspaceId,
    onSaved,
}: {
    workspaceId: number;
    onSaved: () => void;
}) {
    return (
        <Form
            {...store.form(workspaceId)}
            onSuccess={onSaved}
            className="space-y-4"
        >
            {({ errors, processing }) => (
                <>
                    <SelectField
                        name="kind"
                        label="Type"
                        options={[
                            { value: 'income', label: 'Income' },
                            { value: 'expense', label: 'Expense' },
                        ]}
                        defaultValue="expense"
                        error={errors.kind}
                        required
                    />
                    <div className="grid gap-2">
                        <Label htmlFor="category-name">Category name</Label>
                        <Input
                            id="category-name"
                            name="name"
                            maxLength={100}
                            required
                            aria-invalid={Boolean(errors.name)}
                            aria-describedby="category-name-error"
                        />
                        <InputError
                            id="category-name-error"
                            message={errors.name}
                        />
                    </div>
                    <Button type="submit" disabled={processing}>
                        Add category
                    </Button>
                </>
            )}
        </Form>
    );
}
