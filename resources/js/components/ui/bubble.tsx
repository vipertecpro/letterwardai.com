import * as React from 'react';
import { cva, type VariantProps } from 'class-variance-authority';
import { Slot } from 'radix-ui';
import { cn } from '@/lib/utils';

function BubbleGroup({ className, ...props }: React.ComponentProps<'div'>) {
    return (
        <div
            data-slot="bubble-group"
            className={cn('flex min-w-0 flex-col gap-2', className)}
            {...props}
        />
    );
}

const bubbleVariants = cva(
    'group/bubble relative flex w-fit min-w-0 max-w-[80%] flex-col rounded-lg transition-colors data-[align=end]:self-end data-[align=start]:self-start data-[variant=ghost]:w-full data-[variant=ghost]:max-w-none',
    {
        variants: {
            variant: {
                default: 'bg-foreground text-background shadow-sm',
                secondary: 'bg-secondary text-secondary-foreground shadow-sm',
                muted: 'bg-muted text-foreground',
                tinted: 'bg-muted text-foreground ring-1 ring-border',
                outline: 'border bg-background text-foreground shadow-sm',
                ghost: 'text-foreground',
                destructive:
                    'bg-destructive/10 text-destructive ring-1 ring-destructive/20',
            },
        },
        defaultVariants: {
            variant: 'default',
        },
    },
);

function Bubble({
    variant = 'default',
    align = 'start',
    className,
    ...props
}: React.ComponentProps<'div'> &
    VariantProps<typeof bubbleVariants> & {
        align?: 'start' | 'end';
    }) {
    return (
        <div
            data-slot="bubble"
            data-variant={variant}
            data-align={align}
            className={cn(bubbleVariants({ variant }), className)}
            {...props}
        />
    );
}

function BubbleContent({
    asChild = false,
    className,
    ...props
}: React.ComponentProps<'div'> & {
    asChild?: boolean;
}) {
    const Comp = asChild ? Slot.Root : 'div';

    return (
        <Comp
            data-slot="bubble-content"
            className={cn(
                'min-w-0 max-w-full px-4 py-3 text-sm leading-6 break-words whitespace-pre-wrap outline-none transition-colors [button]:text-left',
                className,
            )}
            {...props}
        />
    );
}

function BubbleReactions({
    side = 'bottom',
    align = 'end',
    className,
    ...props
}: React.ComponentProps<'div'> & {
    align?: 'start' | 'end';
    side?: 'top' | 'bottom';
}) {
    return (
        <div
            data-slot="bubble-reactions"
            data-align={align}
            data-side={side}
            className={cn(
                'absolute flex w-fit items-center justify-center gap-1 rounded-full border bg-background p-0.5 shadow-sm',
                side === 'top' ? '-top-3' : '-bottom-3',
                align === 'start' ? 'left-3' : 'right-3',
                className,
            )}
            {...props}
        />
    );
}

export { BubbleGroup, Bubble, BubbleContent, BubbleReactions };
