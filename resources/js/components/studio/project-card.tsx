import { Link, router } from '@inertiajs/react';
import {
    Archive,
    ArrowRight,
    MoreHorizontal,
    RotateCcw,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';

import { StudioStatusBadge } from '@/components/studio/status-badge';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardAction,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { destroy, forceDestroy, restore, show } from '@/routes/app/projects';
import type { StudioProject } from '@/types';

export function ProjectCard({
    archived = false,
    project,
}: {
    archived?: boolean;
    project: StudioProject;
}) {
    const [confirmingDelete, setConfirmingDelete] = useState(false);
    const channels = project.channels?.length
        ? project.channels.map((channel) => channel.name)
        : project.target_platform
          ? [project.target_platform]
          : [];
    const assetCount =
        (project.generated_posts_count ?? 0) +
        (project.generated_images_count ?? 0) +
        (project.generated_videos_count ?? 0);

    function archiveProject() {
        router.delete(destroy.url({ project: project.id }), {
            preserveScroll: true,
        });
    }

    function restoreProject() {
        router.patch(
            restore.url({ project: project.id }),
            {},
            { preserveScroll: true },
        );
    }

    function permanentlyDelete() {
        router.delete(forceDestroy.url({ project: project.id }), {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Card className="group h-full border-border/80 bg-card/90 shadow-sm transition-[border-color,box-shadow,transform] hover:-translate-y-0.5 hover:border-primary/30 hover:shadow-lg motion-reduce:transform-none">
                <CardHeader>
                    <div className="min-w-0">
                        <CardTitle className="truncate text-base">
                            {project.name}
                        </CardTitle>
                        <CardDescription className="mt-1 line-clamp-2 min-h-10">
                            {project.description ||
                                'No campaign brief has been added yet.'}
                        </CardDescription>
                    </div>
                    <CardAction>
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    aria-label={`Actions for ${project.name}`}
                                >
                                    <MoreHorizontal />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuGroup>
                                    {archived ? (
                                        <>
                                            <DropdownMenuItem
                                                onSelect={restoreProject}
                                            >
                                                <RotateCcw />
                                                Restore
                                            </DropdownMenuItem>
                                            <DropdownMenuItem
                                                variant="destructive"
                                                onSelect={() =>
                                                    setConfirmingDelete(true)
                                                }
                                            >
                                                <Trash2 />
                                                Permanently delete
                                            </DropdownMenuItem>
                                        </>
                                    ) : (
                                        <DropdownMenuItem
                                            onSelect={archiveProject}
                                        >
                                            <Archive />
                                            Archive
                                        </DropdownMenuItem>
                                    )}
                                </DropdownMenuGroup>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </CardAction>
                </CardHeader>

                <CardContent className="flex flex-col gap-4">
                    <div className="flex flex-wrap gap-1.5">
                        {channels.length > 0 ? (
                            channels.map((channel) => (
                                <Badge
                                    key={channel}
                                    variant="secondary"
                                    className={channelBadgeClass(channel)}
                                >
                                    {channel}
                                </Badge>
                            ))
                        ) : (
                            <Badge variant="outline">No channel</Badge>
                        )}
                    </div>

                    <div className="grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <p className="text-muted-foreground">Stage</p>
                            <StudioStatusBadge
                                status={project.current_step}
                                label={stageLabel(project.current_step)}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <p className="text-muted-foreground">Assets</p>
                            <p className="mt-1 font-medium">
                                {assetCount} generated
                            </p>
                        </div>
                    </div>
                </CardContent>

                <CardFooter className="mt-auto justify-between border-t pt-4">
                    <p className="text-xs text-muted-foreground">
                        {archived ? 'Archived' : 'Updated'}{' '}
                        {formatDate(
                            archived ? project.deleted_at : project.updated_at,
                        )}
                    </p>
                    {!archived ? (
                        <Button asChild variant="ghost" size="sm">
                            <Link
                                href={show(
                                    { project: project.id },
                                    {
                                        query: {
                                            tab: tabForStage(
                                                project.current_step,
                                            ),
                                        },
                                    },
                                )}
                                prefetch
                            >
                                Continue
                                <ArrowRight data-icon="inline-end" />
                            </Link>
                        </Button>
                    ) : (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={restoreProject}
                        >
                            <RotateCcw data-icon="inline-start" />
                            Restore
                        </Button>
                    )}
                </CardFooter>
            </Card>

            <AlertDialog
                open={confirmingDelete}
                onOpenChange={setConfirmingDelete}
            >
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>
                            Permanently delete {project.name}?
                        </AlertDialogTitle>
                        <AlertDialogDescription>
                            This removes the project and all generated assets.
                            This action cannot be undone.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Cancel</AlertDialogCancel>
                        <AlertDialogAction onClick={permanentlyDelete}>
                            Permanently delete
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </>
    );
}

function stageLabel(stage: string): string {
    const labels: Record<string, string> = {
        project: 'Not started',
        generate_post: 'Post',
        generate_images: 'Images',
        generate_video: 'Video',
        downloads: 'Assets ready',
        completed: 'Completed',
    };

    return labels[stage] ?? stage.replaceAll('_', ' ');
}

function tabForStage(stage: string): 'images' | 'post' | 'video' {
    if (stage === 'generate_images') {
        return 'images';
    }

    if (['generate_video', 'downloads', 'completed'].includes(stage)) {
        return 'video';
    }

    return 'post';
}

function channelBadgeClass(channel: string): string | undefined {
    const classes: Record<string, string> = {
        linkedin:
            'border-channel-linkedin/20 bg-channel-linkedin/10 text-channel-linkedin',
        instagram:
            'border-channel-instagram/20 bg-channel-instagram/10 text-channel-instagram',
        facebook:
            'border-channel-facebook/20 bg-channel-facebook/10 text-channel-facebook',
        x: 'border-channel-x/20 bg-channel-x/10 text-channel-x',
        tiktok: 'border-channel-tiktok/20 bg-channel-tiktok/10 text-channel-tiktok',
        youtube:
            'border-channel-youtube/20 bg-channel-youtube/10 text-channel-youtube',
        'youtube shorts':
            'border-channel-youtube/20 bg-channel-youtube/10 text-channel-youtube',
    };

    return classes[channel.toLowerCase()];
}

function formatDate(value?: string | null): string {
    if (!value) {
        return 'recently';
    }

    return new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' }).format(
        Math.round((new Date(value).getTime() - Date.now()) / 86_400_000),
        'day',
    );
}
