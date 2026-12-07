import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

export default function AppLogo({ compact = false }: { compact?: boolean }) {
    return (
        <span
            role="img"
            aria-label="iPONatin"
            className="inline-flex shrink-0 items-center gap-2"
        >
            <AppLogoIcon className="size-8" alt="" aria-hidden="true" />
            <span
                aria-hidden="true"
                className={cn(
                    "aspect-[1397/275] w-25 shrink-0 bg-foreground mask-[url('/brand-wordmark.png')] mask-contain mask-center mask-no-repeat",
                    compact && 'hidden sm:block',
                )}
            />
        </span>
    );
}
