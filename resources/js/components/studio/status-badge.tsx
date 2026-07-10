import { Badge } from '@/components/ui/badge';
import { humanizeStudioStatus, workflowStatusMap } from '@/lib/design-system';
import type { StudioTone } from '@/lib/design-system';
import { cn } from '@/lib/utils';

const toneClasses: Record<StudioTone, string> = {
    active: 'border-status-active/20 bg-status-active/10 text-status-active',
    danger: 'border-status-danger/20 bg-status-danger/10 text-status-danger',
    neutral: 'border-border bg-surface-muted text-muted-foreground',
    success:
        'border-status-success/20 bg-status-success/10 text-status-success',
    warning:
        'border-status-warning/20 bg-status-warning/10 text-status-warning',
};

type StudioStatusBadgeProps = {
    status: string;
    label?: string;
    className?: string;
    showIcon?: boolean;
    tone?: StudioTone;
};

export function StudioStatusBadge({
    status,
    label,
    className,
    showIcon = true,
    tone,
}: StudioStatusBadgeProps) {
    const definition =
        workflowStatusMap[status as keyof typeof workflowStatusMap] ?? null;
    const Icon = definition?.icon;
    const resolvedTone = tone ?? definition?.tone ?? 'neutral';

    return (
        <Badge
            variant="outline"
            className={cn('capitalize', toneClasses[resolvedTone], className)}
        >
            {showIcon && Icon ? <Icon data-icon="inline-start" /> : null}
            {label ?? definition?.label ?? humanizeStudioStatus(status)}
        </Badge>
    );
}
