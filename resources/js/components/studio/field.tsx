import type { ComponentProps, ReactNode } from 'react';

import { cn } from '@/lib/utils';

type StudioFieldProps = ComponentProps<'div'> & {
    description?: ReactNode;
    error?: ReactNode;
    label?: ReactNode;
    required?: boolean;
};

export function StudioField({
    children,
    className,
    description,
    error,
    label,
    required = false,
    ...props
}: StudioFieldProps) {
    return (
        <div className={cn('grid gap-1.5', className)} {...props}>
            {label ? (
                <div className="flex items-center gap-1.5 text-xs font-medium">
                    <span>{label}</span>
                    {required ? (
                        <span className="text-status-danger" aria-hidden="true">
                            *
                        </span>
                    ) : null}
                </div>
            ) : null}
            {description ? (
                <p className="text-xs/relaxed text-muted-foreground">
                    {description}
                </p>
            ) : null}
            {children}
            {error ? (
                <p className="text-xs/relaxed text-status-danger">{error}</p>
            ) : null}
        </div>
    );
}
