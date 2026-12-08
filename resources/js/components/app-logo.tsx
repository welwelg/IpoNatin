import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

export default function AppLogo({ compact = false }: { compact?: boolean }) {
    return (
        <span
            role="img"
            aria-label="iPONatin"
            className="inline-flex shrink-0 items-center gap-1.5"
        >
            <AppLogoIcon className="size-8" alt="" aria-hidden="true" />
            <span
                aria-hidden="true"
                className={cn(
                    'shrink-0 text-lg leading-none font-semibold whitespace-nowrap text-foreground',
                    compact && 'hidden sm:block',
                )}
            >
                iPONatin
            </span>
        </span>
    );
}
