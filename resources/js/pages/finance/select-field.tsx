import { useId } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

type Props = {
    name: string;
    label: string;
    options: { value: string; label: string }[];
    defaultValue?: string;
    value?: string;
    onValueChange?: (value: string) => void;
    error?: string;
    required?: boolean;
    allLabel?: string;
};

export default function SelectField({
    name,
    label,
    options,
    defaultValue,
    value,
    onValueChange,
    error,
    required,
    allLabel,
}: Props) {
    const id = useId();

    return (
        <div className="grid min-w-0 gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Select
                name={name}
                defaultValue={defaultValue || (allLabel ? 'all' : undefined)}
                value={value}
                onValueChange={onValueChange}
                required={required}
            >
                <SelectTrigger
                    id={id}
                    className="w-full min-w-0 [&_[data-slot=select-value]]:truncate"
                    aria-invalid={Boolean(error)}
                    aria-describedby={error ? `${id}-error` : undefined}
                >
                    <SelectValue placeholder="Choose an option" />
                </SelectTrigger>
                <SelectContent className="max-w-[calc(100vw-2rem)]">
                    {allLabel && (
                        <SelectItem value="all">{allLabel}</SelectItem>
                    )}
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError id={`${id}-error`} message={error} />
        </div>
    );
}
