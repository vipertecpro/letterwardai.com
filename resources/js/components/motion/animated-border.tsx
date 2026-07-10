import { forwardRef } from 'react';
import type { ComponentPropsWithoutRef, ReactNode } from 'react';
import { cn } from '@/lib/utils';

type AnimatedBorderProps = ComponentPropsWithoutRef<'div'> & {
    children: ReactNode;
};

export const AnimatedBorder = forwardRef<HTMLDivElement, AnimatedBorderProps>(
    ({ children, className, ...props }, ref) => {
        return (
            <div
                ref={ref}
                className={cn(
                    'letterward-border-surface relative overflow-hidden border bg-card before:absolute before:inset-x-0 before:top-0 before:h-px before:bg-gradient-to-r before:from-transparent before:via-foreground/35 before:to-transparent before:opacity-70',
                    className,
                )}
                {...props}
            >
                <div className="relative">{children}</div>
            </div>
        );
    },
);

AnimatedBorder.displayName = 'AnimatedBorder';
