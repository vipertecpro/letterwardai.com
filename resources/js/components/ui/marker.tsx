import * as React from 'react';
import { cva, type VariantProps } from 'class-variance-authority';
import { Slot } from 'radix-ui';
import { cn } from '@/lib/utils';

const markerVariants = cva('group/marker relative flex w-full items-center', {
    variants: {
        variant: {
            default: 'gap-2 text-xs text-muted-foreground',
            separator:
                'gap-3 text-xs text-muted-foreground before:h-px before:flex-1 before:bg-border after:h-px after:flex-1 after:bg-border',
            border: 'border-b pb-2 text-xs text-muted-foreground',
        },
    },
    defaultVariants: {
        variant: 'default',
    },
});

function Marker({
    className,
    variant = 'default',
    asChild = false,
    ...props
}: React.ComponentProps<'div'> &
    VariantProps<typeof markerVariants> & {
        asChild?: boolean;
    }) {
    const Comp = asChild ? Slot.Root : 'div';

    return (
        <Comp
            data-slot="marker"
            data-variant={variant}
            className={cn(markerVariants({ variant, className }))}
            {...props}
        />
    );
}

function MarkerIcon({ className, ...props }: React.ComponentProps<'span'>) {
    return (
        <span
            data-slot="marker-icon"
            aria-hidden="true"
            className={cn('shrink-0', className)}
            {...props}
        />
    );
}

function MarkerContent({ className, ...props }: React.ComponentProps<'span'>) {
    return (
        <span
            data-slot="marker-content"
            className={cn('min-w-0 break-words', className)}
            {...props}
        />
    );
}

export { Marker, MarkerIcon, MarkerContent, markerVariants };
