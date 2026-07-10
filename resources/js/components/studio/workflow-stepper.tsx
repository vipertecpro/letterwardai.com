import { Check, Circle, Loader2 } from 'lucide-react';
import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export type StudioWorkflowStep = {
    description?: ReactNode;
    id: string;
    label: ReactNode;
    status?: 'active' | 'complete' | 'locked' | 'pending';
};

type StudioWorkflowStepperProps = {
    className?: string;
    steps: StudioWorkflowStep[];
};

const stepClasses: Record<NonNullable<StudioWorkflowStep['status']>, string> = {
    active: 'border-status-active bg-status-active text-background',
    complete: 'border-status-success bg-status-success text-background',
    locked: 'border-border bg-surface-muted text-muted-foreground',
    pending: 'border-border bg-background text-muted-foreground',
};

export function StudioWorkflowStepper({
    className,
    steps,
}: StudioWorkflowStepperProps) {
    return (
        <ol className={cn('grid gap-2 md:grid-cols-5', className)}>
            {steps.map((step, index) => {
                const status = step.status ?? 'pending';
                const isLast = index === steps.length - 1;

                return (
                    <li
                        key={step.id}
                        className="relative min-w-0 md:after:absolute md:after:top-4 md:after:left-[calc(50%+1.25rem)] md:after:h-px md:after:w-[calc(100%-2.5rem)] md:after:bg-border md:last:after:hidden"
                    >
                        <div
                            className={cn(
                                'studio-panel flex h-full gap-3 p-3 md:flex-col md:items-center md:text-center',
                                status === 'active' &&
                                    'ring-1 ring-status-active/20',
                                isLast && 'md:after:hidden',
                            )}
                        >
                            <span
                                className={cn(
                                    'z-10 flex size-8 shrink-0 items-center justify-center rounded-full border',
                                    stepClasses[status],
                                )}
                            >
                                {status === 'complete' ? (
                                    <Check className="size-4" />
                                ) : status === 'active' ? (
                                    <Loader2 className="size-4 animate-spin motion-reduce:animate-none" />
                                ) : (
                                    <Circle className="size-3" />
                                )}
                            </span>
                            <span className="min-w-0 space-y-1">
                                <span className="block text-xs font-medium">
                                    {step.label}
                                </span>
                                {step.description ? (
                                    <span className="block text-xs/relaxed text-muted-foreground">
                                        {step.description}
                                    </span>
                                ) : null}
                            </span>
                        </div>
                    </li>
                );
            })}
        </ol>
    );
}
