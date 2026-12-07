import type { ImgHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

export default function AppLogoIcon({
    className,
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/brand-icon.png"
            width={448}
            height={448}
            alt="iPONatin"
            className={cn('aspect-square shrink-0 object-contain', className)}
            {...props}
        />
    );
}
