import * as React from 'react';
import { cva, type VariantProps } from 'class-variance-authority';
import { Slot } from 'radix-ui';
import { cn } from '@/lib/utils';
import { Button } from '@/components/ui/button';

const attachmentVariants = cva(
    'group/attachment relative flex max-w-full min-w-0 shrink-0 flex-wrap border bg-card text-card-foreground shadow-sm transition-colors has-[>a,>button]:hover:bg-muted/50 data-[state=error]:border-destructive/30 data-[state=idle]:border-dashed',
    {
        variants: {
            size: {
                default: 'gap-3 rounded-lg p-3',
                sm: 'gap-2 rounded-md p-2',
                xs: 'gap-2 rounded-md px-2 py-1.5',
            },
            orientation: {
                horizontal: 'items-center',
                vertical: 'flex-col',
            },
        },
        defaultVariants: {
            size: 'default',
            orientation: 'horizontal',
        },
    },
);

function Attachment({
    className,
    progress,
    state = 'done',
    size = 'default',
    orientation = 'horizontal',
    children,
    ...props
}: React.ComponentProps<'div'> &
    VariantProps<typeof attachmentVariants> & {
        progress?: number | null;
        state?: 'idle' | 'uploading' | 'processing' | 'error' | 'done';
    }) {
    const safeProgress =
        typeof progress === 'number'
            ? Math.min(Math.max(progress, 0), 100)
            : null;

    return (
        <div
            data-slot="attachment"
            data-state={state}
            data-size={size}
            data-orientation={orientation}
            data-progress={safeProgress ?? undefined}
            className={cn(attachmentVariants({ size, orientation }), className)}
            {...props}
        >
            {children}
            {safeProgress !== null && (
                <div
                    data-slot="attachment-progress"
                    role="progressbar"
                    aria-valuemin={0}
                    aria-valuemax={100}
                    aria-valuenow={Math.round(safeProgress)}
                    className="absolute inset-x-0 bottom-0 h-0.5 overflow-hidden bg-muted"
                >
                    <div
                        className="h-full bg-foreground transition-[width] duration-200"
                        style={{ width: `${safeProgress}%` }}
                    />
                </div>
            )}
        </div>
    );
}

function AttachmentMedia({
    className,
    variant = 'icon',
    ...props
}: React.ComponentProps<'div'> & { variant?: 'icon' | 'image' }) {
    return (
        <div
            data-slot="attachment-media"
            data-variant={variant}
            className={cn(
                'relative flex aspect-square size-9 shrink-0 items-center justify-center overflow-hidden rounded-md bg-muted text-muted-foreground group-data-[state=error]/attachment:bg-destructive/10 group-data-[state=error]/attachment:text-destructive [&_img]:size-full [&_img]:object-cover [&_svg]:pointer-events-none',
                className,
            )}
            {...props}
        />
    );
}

function AttachmentContent({
    className,
    ...props
}: React.ComponentProps<'div'>) {
    return (
        <div
            data-slot="attachment-content"
            className={cn('max-w-full min-w-0 flex-1', className)}
            {...props}
        />
    );
}

function AttachmentTitle({
    className,
    ...props
}: React.ComponentProps<'span'>) {
    return (
        <span
            data-slot="attachment-title"
            className={cn(
                'block max-w-full min-w-0 truncate text-sm font-medium group-data-[state=processing]/attachment:shimmer group-data-[state=uploading]/attachment:shimmer',
                className,
            )}
            {...props}
        />
    );
}

function AttachmentDescription({
    className,
    ...props
}: React.ComponentProps<'span'>) {
    return (
        <span
            data-slot="attachment-description"
            className={cn(
                'block max-w-full min-w-0 truncate text-xs text-muted-foreground group-data-[state=error]/attachment:text-destructive/80',
                className,
            )}
            {...props}
        />
    );
}

function AttachmentActions({
    className,
    ...props
}: React.ComponentProps<'div'>) {
    return (
        <div
            data-slot="attachment-actions"
            className={cn('flex shrink-0 items-center gap-1', className)}
            {...props}
        />
    );
}

function AttachmentAction({
    className,
    variant,
    size = 'icon-xs',
    ...props
}: React.ComponentProps<typeof Button>) {
    return (
        <Button
            data-slot="attachment-action"
            variant={variant ?? 'ghost'}
            size={size}
            className={cn(className)}
            {...props}
        />
    );
}

function AttachmentTrigger({
    className,
    asChild = false,
    type,
    ...props
}: React.ComponentProps<'button'> & {
    asChild?: boolean;
}) {
    const Comp = asChild ? Slot.Root : 'button';

    return (
        <Comp
            data-slot="attachment-trigger"
            type={asChild ? undefined : (type ?? 'button')}
            className={cn('absolute inset-0 outline-none', className)}
            {...props}
        />
    );
}

function AttachmentGroup({ className, ...props }: React.ComponentProps<'div'>) {
    return (
        <div
            data-slot="attachment-group"
            className={cn(
                'flex min-w-0 snap-x snap-mandatory gap-2 overflow-x-auto overscroll-x-contain pb-1 *:data-[slot=attachment]:flex-none *:data-[slot=attachment]:snap-start',
                className,
            )}
            {...props}
        />
    );
}

function AttachmentImagePreview({
    file,
    alt,
}: {
    file: File;
    alt: string;
}) {
    const [previewUrl, setPreviewUrl] = React.useState<string | null>(null);

    React.useEffect(() => {
        if (!file.type.startsWith('image/')) {
            setPreviewUrl(null);

            return;
        }

        const objectUrl = URL.createObjectURL(file);
        setPreviewUrl(objectUrl);

        return () => URL.revokeObjectURL(objectUrl);
    }, [file]);

    if (!previewUrl) {
        return null;
    }

    return <img src={previewUrl} alt={alt} loading="lazy" />;
}

export {
    Attachment,
    AttachmentGroup,
    AttachmentMedia,
    AttachmentContent,
    AttachmentTitle,
    AttachmentDescription,
    AttachmentActions,
    AttachmentAction,
    AttachmentTrigger,
    AttachmentImagePreview,
};
