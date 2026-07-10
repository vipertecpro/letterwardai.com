import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';

type StudioPanelSkeletonProps = {
    className?: string;
    rows?: number;
};

export function StudioPanelSkeleton({
    className,
    rows = 3,
}: StudioPanelSkeletonProps) {
    return (
        <div className={cn('studio-panel space-y-4 p-4', className)}>
            <div className="space-y-2">
                <Skeleton className="h-4 w-32" />
                <Skeleton className="h-3 w-56 max-w-full" />
            </div>
            <div className="grid gap-2">
                {Array.from({ length: rows }).map((_, index) => (
                    <Skeleton key={index} className="h-8 w-full" />
                ))}
            </div>
        </div>
    );
}

export function StudioAssetSkeleton({ className }: { className?: string }) {
    return (
        <div className={cn('studio-panel overflow-hidden p-3', className)}>
            <Skeleton className="aspect-video w-full rounded-md" />
            <div className="mt-3 space-y-2">
                <Skeleton className="h-3 w-24" />
                <Skeleton className="h-3 w-36 max-w-full" />
            </div>
        </div>
    );
}
