import { ArrowRight } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

type StudioEmptyStateProps = ComponentProps<'div'> & {
    action?: ReactNode;
    description?: ReactNode;
    icon?: LucideIcon;
    title: ReactNode;
};

export function StudioEmptyState({
    action,
    className,
    description,
    icon: Icon,
    title,
    ...props
}: StudioEmptyStateProps) {
    return (
        <div
            className={cn(
                'studio-panel flex min-h-44 flex-col items-center justify-center gap-3 px-6 py-8 text-center',
                className,
            )}
            {...props}
        >
            {Icon ? (
                <span className="flex size-9 items-center justify-center rounded-md border bg-surface-muted text-muted-foreground">
                    <Icon className="size-4" />
                </span>
            ) : null}
            <div className="max-w-md space-y-1">
                <h2 className="text-sm font-medium">{title}</h2>
                {description ? (
                    <p className="text-xs/relaxed text-muted-foreground">
                        {description}
                    </p>
                ) : null}
            </div>
            {action ? <div className="pt-1">{action}</div> : null}
        </div>
    );
}

export function StudioEmptyStateAction({
    children,
    className,
    ...props
}: ComponentProps<typeof Button>) {
    return (
        <Button className={cn('gap-1.5', className)} {...props}>
            {children}
            <ArrowRight data-icon="inline-end" />
        </Button>
    );
}
