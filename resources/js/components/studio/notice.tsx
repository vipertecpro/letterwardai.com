import { AlertCircle, CheckCircle2, Info, TriangleAlert } from 'lucide-react';
import type { ReactNode } from 'react';

import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { cn } from '@/lib/utils';

type StudioNoticeTone = 'danger' | 'info' | 'success' | 'warning';

const noticeIcons = {
    danger: AlertCircle,
    info: Info,
    success: CheckCircle2,
    warning: TriangleAlert,
} satisfies Record<StudioNoticeTone, typeof Info>;

const noticeClasses: Record<StudioNoticeTone, string> = {
    danger: 'border-status-danger/25 bg-status-danger/10 text-status-danger',
    info: 'border-status-active/20 bg-status-active/10 text-status-active',
    success:
        'border-status-success/25 bg-status-success/10 text-status-success',
    warning:
        'border-status-warning/25 bg-status-warning/10 text-status-warning',
};

type StudioNoticeProps = {
    children?: ReactNode;
    className?: string;
    tone?: StudioNoticeTone;
    title?: ReactNode;
};

export function StudioNotice({
    children,
    className,
    tone = 'info',
    title,
}: StudioNoticeProps) {
    const Icon = noticeIcons[tone];

    return (
        <Alert className={cn(noticeClasses[tone], className)}>
            <Icon className="size-4" />
            {title ? <AlertTitle>{title}</AlertTitle> : null}
            {children ? <AlertDescription>{children}</AlertDescription> : null}
        </Alert>
    );
}
