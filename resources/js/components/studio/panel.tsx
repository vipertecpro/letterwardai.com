import type { ComponentProps, ReactNode } from 'react';

import {
    Card,
    CardAction,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';

type StudioPanelProps = ComponentProps<typeof Card> & {
    interactive?: boolean;
};

export function StudioPanel({
    className,
    interactive = false,
    ...props
}: StudioPanelProps) {
    return (
        <Card
            className={cn(
                'studio-panel',
                interactive &&
                    'hover:-translate-y-0.5 hover:border-foreground/20 hover:shadow-[var(--shadow-studio-panel)]',
                className,
            )}
            {...props}
        />
    );
}

type StudioPanelHeaderProps = ComponentProps<typeof CardHeader> & {
    action?: ReactNode;
    description?: ReactNode;
    eyebrow?: ReactNode;
    title?: ReactNode;
};

export function StudioPanelHeader({
    action,
    children,
    className,
    description,
    eyebrow,
    title,
    ...props
}: StudioPanelHeaderProps) {
    return (
        <CardHeader className={cn('gap-2', className)} {...props}>
            {children ?? (
                <>
                    <div className="min-w-0 space-y-1">
                        {eyebrow ? (
                            <p className="text-[11px] font-medium text-muted-foreground uppercase">
                                {eyebrow}
                            </p>
                        ) : null}
                        {title ? <CardTitle>{title}</CardTitle> : null}
                        {description ? (
                            <CardDescription>{description}</CardDescription>
                        ) : null}
                    </div>
                    {action ? <CardAction>{action}</CardAction> : null}
                </>
            )}
        </CardHeader>
    );
}

export function StudioPanelBody({
    className,
    ...props
}: ComponentProps<typeof CardContent>) {
    return (
        <CardContent
            className={cn('flex flex-col gap-4', className)}
            {...props}
        />
    );
}
