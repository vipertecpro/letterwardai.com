import type { ComponentPropsWithoutRef, ReactNode } from 'react';
import { cn } from '@/lib/utils';

type SpotlightCardProps = ComponentPropsWithoutRef<'div'> & {
    children: ReactNode;
};

export function SpotlightCard({
    children,
    className,
    ...props
}: SpotlightCardProps) {
    return (
        <div
            className={cn(
                'group relative overflow-hidden border bg-card transition-[transform,box-shadow,border-color] duration-300 hover:-translate-y-1 hover:border-foreground/20 hover:shadow-lg',
                className,
            )}
            {...props}
        >
            <div className="pointer-events-none absolute inset-0 opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                <div className="absolute -inset-24 bg-[radial-gradient(circle_at_50%_0%,color-mix(in_oklch,var(--foreground),transparent_88%),transparent_45%)]" />
            </div>
            <div className="relative">{children}</div>
        </div>
    );
}
