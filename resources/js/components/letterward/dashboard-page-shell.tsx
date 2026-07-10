import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type DashboardPageProps = {
    children: ReactNode;
    className?: string;
    contentClassName?: string;
};

type DashboardPageHeaderProps = {
    title: string;
    description?: ReactNode;
    actions?: ReactNode;
    meta?: ReactNode;
    className?: string;
};

export function DashboardPage({
    children,
    className,
    contentClassName,
}: DashboardPageProps) {
    return (
        <div
            className={cn(
                'box-border flex min-h-0 flex-1 overflow-hidden bg-background p-2 text-foreground md:p-4 dark:bg-[#07080a] dark:text-zinc-100',
                className,
            )}
        >
            <div
                className={cn(
                    'mx-auto flex min-h-0 w-full max-w-[1320px] flex-col overflow-hidden rounded-xl border border-border bg-card shadow-sm dark:border-white/10 dark:bg-[#0c0d10] dark:shadow-2xl dark:shadow-black/35',
                    contentClassName,
                )}
            >
                <div className="min-h-0 flex-1 overflow-y-auto p-4 sm:p-5 lg:p-6">
                    <div className="mx-auto flex w-full max-w-6xl flex-col gap-4 lg:gap-5">
                        {children}
                    </div>
                </div>
            </div>
        </div>
    );
}

export function DashboardPageHeader({
    title,
    description,
    actions,
    meta,
    className,
}: DashboardPageHeaderProps) {
    return (
        <header
            className={cn(
                'flex flex-col justify-between gap-4 border-b border-border pb-5 lg:flex-row lg:items-end dark:border-white/10',
                className,
            )}
        >
            <div className="min-w-0">
                {meta && (
                    <div className="mb-3 flex flex-wrap gap-2">{meta}</div>
                )}
                <h1 className="text-xl font-semibold tracking-normal text-foreground sm:text-2xl dark:text-white">
                    {title}
                </h1>
                {description && (
                    <p className="mt-1 max-w-3xl text-sm leading-6 text-muted-foreground dark:text-zinc-400">
                        {description}
                    </p>
                )}
            </div>
            {actions && (
                <div className="flex shrink-0 flex-wrap items-center gap-2">
                    {actions}
                </div>
            )}
        </header>
    );
}
