import {
    CheckCircle2,
    Circle,
    CircleAlert,
    Clock3,
    Download,
    Film,
    ImageIcon,
    Loader2,
    Newspaper,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

export type StudioTone =
    'active' | 'danger' | 'neutral' | 'success' | 'warning';

export type StudioStatusDefinition = {
    label: string;
    tone: StudioTone;
    icon: LucideIcon;
};

export const studioRadii = {
    control: 'rounded-md',
    panel: 'rounded-lg',
    preview: 'rounded-lg',
} as const;

export const studioSpacing = {
    stack: 'gap-4',
    section: 'gap-6',
    shell: 'p-4 md:p-6',
} as const;

export const workflowStatusMap = {
    draft: {
        label: 'Draft',
        tone: 'neutral',
        icon: Circle,
    },
    pending: {
        label: 'Pending',
        tone: 'warning',
        icon: Clock3,
    },
    queued: {
        label: 'Queued',
        tone: 'warning',
        icon: Clock3,
    },
    generating: {
        label: 'Generating',
        tone: 'active',
        icon: Loader2,
    },
    completed: {
        label: 'Complete',
        tone: 'success',
        icon: CheckCircle2,
    },
    unavailable: {
        label: 'Unavailable',
        tone: 'neutral',
        icon: CircleAlert,
    },
    failed: {
        label: 'Failed',
        tone: 'danger',
        icon: CircleAlert,
    },
    project: {
        label: 'Project',
        tone: 'active',
        icon: Circle,
    },
    post: {
        label: 'Generated post',
        tone: 'active',
        icon: Newspaper,
    },
    images: {
        label: 'Generated images',
        tone: 'active',
        icon: ImageIcon,
    },
    video: {
        label: 'Generated video',
        tone: 'active',
        icon: Film,
    },
    downloads: {
        label: 'Download assets',
        tone: 'active',
        icon: Download,
    },
} satisfies Record<string, StudioStatusDefinition>;

export function humanizeStudioStatus(status: string): string {
    return status
        .replace(/[_-]+/g, ' ')
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
}
