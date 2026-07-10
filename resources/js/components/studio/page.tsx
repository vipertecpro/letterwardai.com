import type { ComponentProps, ReactNode } from 'react';

import { cn } from '@/lib/utils';

type StudioPageProps = ComponentProps<'section'> & {
    width?: 'default' | 'wide';
};

export function StudioPage({
    className,
    width = 'default',
    ...props
}: StudioPageProps) {
    return (
        <section
            className={cn(
                'mx-auto flex w-full flex-col gap-4',
                width === 'default' && 'max-w-[var(--container-studio)]',
                width === 'wide' && 'max-w-7xl',
                className,
            )}
            {...props}
        />
    );
}

type StudioPageHeaderProps = ComponentProps<'header'> & {
    actions?: ReactNode;
    description?: ReactNode;
    eyebrow?: ReactNode;
    title: ReactNode;
};

export function StudioPageHeader({
    actions,
    className,
    description,
    eyebrow,
    title,
    ...props
}: StudioPageHeaderProps) {
    return (
        <header
            className={cn(
                'flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between',
                className,
            )}
            {...props}
        >
            <div className="min-w-0 space-y-1">
                {eyebrow ? (
                    <p className="text-[11px] font-medium text-muted-foreground uppercase">
                        {eyebrow}
                    </p>
                ) : null}
                <h1 className="text-xl font-semibold tracking-tight">
                    {title}
                </h1>
                {description ? (
                    <div className="max-w-2xl text-xs/relaxed text-muted-foreground">
                        {description}
                    </div>
                ) : null}
            </div>
            {actions ? (
                <div className="flex shrink-0 items-center gap-2">
                    {actions}
                </div>
            ) : null}
        </header>
    );
}
