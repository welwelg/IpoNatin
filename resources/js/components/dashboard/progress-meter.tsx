export default function ProgressMeter({
    label,
    value,
    max,
}: {
    label: string;
    value: number;
    max: number;
}) {
    return (
        <progress
            aria-label={label}
            value={Math.min(value, max || 1)}
            max={max || 1}
            className="block h-2 w-full appearance-none overflow-hidden rounded-sm border-0 bg-muted [&::-moz-progress-bar]:bg-accent [&::-webkit-progress-bar]:bg-muted [&::-webkit-progress-value]:bg-accent"
        />
    );
}
