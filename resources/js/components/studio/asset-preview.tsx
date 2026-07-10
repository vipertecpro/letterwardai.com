import { Download, FileText, Film, ImageIcon } from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

type StudioAssetPreviewProps = ComponentProps<'div'> & {
    action?: ReactNode;
    meta?: ReactNode;
    src?: string | null;
    title: ReactNode;
    type?: 'download' | 'image' | 'post' | 'video';
};

const assetIcons = {
    download: Download,
    image: ImageIcon,
    post: FileText,
    video: Film,
} satisfies Record<
    NonNullable<StudioAssetPreviewProps['type']>,
    typeof FileText
>;

export function StudioAssetPreview({
    action,
    className,
    meta,
    src,
    title,
    type = 'image',
    ...props
}: StudioAssetPreviewProps) {
    const Icon = assetIcons[type];

    return (
        <div
            className={cn('studio-panel overflow-hidden', className)}
            {...props}
        >
            <div className="flex aspect-video items-center justify-center overflow-hidden bg-surface-muted">
                {src ? (
                    <img
                        src={src}
                        alt=""
                        className="size-full object-cover"
                        loading="lazy"
                    />
                ) : (
                    <Icon className="size-7 text-muted-foreground" />
                )}
            </div>
            <div className="flex items-start justify-between gap-3 p-3">
                <div className="min-w-0 space-y-1">
                    <p className="truncate text-xs font-medium">{title}</p>
                    {meta ? (
                        <p className="text-xs/relaxed text-muted-foreground">
                            {meta}
                        </p>
                    ) : null}
                </div>
                {action ? (
                    action
                ) : (
                    <Button
                        size="icon-sm"
                        variant="outline"
                        aria-label="Download asset"
                    >
                        <Download />
                    </Button>
                )}
            </div>
        </div>
    );
}
