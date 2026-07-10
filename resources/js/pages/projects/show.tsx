import { Form, Head, Link, router, useForm, usePoll } from '@inertiajs/react';
import {
    AlertTriangle,
    Archive,
    ArrowLeft,
    CheckCircle2,
    Copy,
    Download,
    Film,
    ImageIcon,
    LoaderCircle,
    MoreHorizontal,
    RefreshCcw,
    Save,
    Sparkles,
    Trash2,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';

import { ChannelMultiSelect } from '@/components/studio/channel-multi-select';
import { StudioField } from '@/components/studio/field';
import { StudioStatusBadge } from '@/components/studio/status-badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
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
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { useClipboard } from '@/hooks/use-clipboard';
import { cn } from '@/lib/utils';
import { download as downloadImage } from '@/routes/app/images';
import { regenerate as regenerateImage } from '@/routes/app/images';
import { update as updateImageSelection } from '@/routes/app/images/selection';
import { update as updatePost } from '@/routes/app/posts';
import { generate as generatePostImages } from '@/routes/app/posts/images';
import {
    destroy,
    index as projectsIndex,
    show,
    update as updateProject,
} from '@/routes/app/projects';
import { generate as generateProjectPost } from '@/routes/app/projects/post';
import { generate as generateProjectVideo } from '@/routes/app/projects/videos';
import { download as downloadVideo } from '@/routes/app/videos';
import { refresh as refreshVideo } from '@/routes/app/videos';
import type { StudioChannel, StudioOptions } from '@/types';

type ProjectChannel = StudioChannel & {
    character_limit?: number | null;
};

type Project = {
    id: number;
    name: string;
    description?: string | null;
    target_platform?: string | null;
    tone?: string | null;
    status: string;
    current_step: string;
    channels?: ProjectChannel[];
};

type PostScene = {
    id: number;
    scene_order: number;
    title: string;
    description?: string | null;
    image_prompt: string;
    on_screen_text?: string | null;
    caption?: string | null;
    visual_style?: string | null;
};

type GeneratedImage = {
    id: number;
    post_scene_id?: number | null;
    prompt: string;
    image_path?: string | null;
    image_url?: string | null;
    is_selected: boolean;
    status: 'pending' | 'generating' | 'completed' | 'unavailable' | 'failed';
    error_message?: string | null;
};

type GeneratedVideo = {
    id: number;
    title?: string | null;
    aspect_ratio?: string | null;
    duration_seconds?: number | null;
    video_path?: string | null;
    video_url?: string | null;
    status:
        | 'draft'
        | 'queued'
        | 'generating'
        | 'completed'
        | 'unavailable'
        | 'failed';
    error_message?: string | null;
    metadata?: {
        provider_video_id?: string | null;
        provider_status?: string | null;
    } | null;
};

type Post = {
    id: number;
    title: string;
    body: string;
    improved_body?: string | null;
    target_platform?: string | null;
    tone?: string | null;
    call_to_action?: string | null;
    hashtags?: string[] | null;
    status: 'draft' | 'queued' | 'generating' | 'ready' | 'failed';
    error_message?: string | null;
    image_status: string;
    image_error_message?: string | null;
    scenes?: PostScene[];
    images?: GeneratedImage[];
    videos?: GeneratedVideo[];
};

type ProviderState = {
    provider: string;
    configured: boolean;
    message: string;
};

type WorkspaceTab = 'images' | 'post' | 'video';

type Props = {
    activeTab: WorkspaceTab;
    project: Project;
    post?: Post | null;
    imageProvider: ProviderState;
    videoProvider: ProviderState;
    options: StudioOptions;
    tabStatuses: Record<WorkspaceTab, string>;
};

export default function ProjectsShow({
    activeTab: initialTab,
    project,
    post = null,
    imageProvider,
    videoProvider,
    options,
    tabStatuses,
}: Props) {
    const [activeTab, setActiveTab] = useState<WorkspaceTab>(initialTab);
    const generationActive = Object.values(tabStatuses).some((status) =>
        ['pending', 'queued', 'generating'].includes(status),
    );
    const { start, stop } = usePoll(
        3500,
        {
            only: ['project', 'post', 'tabStatuses'],
        },
        { autoStart: false },
    );

    useEffect(() => {
        if (generationActive) {
            start();
        } else {
            stop();
        }

        return stop;
    }, [generationActive, start, stop]);

    function changeTab(value: string) {
        const tab = value as WorkspaceTab;
        setActiveTab(tab);

        const next = show.url({ project: project.id }, { query: { tab } });
        window.history.replaceState(window.history.state, '', next);
    }

    function archiveProject() {
        router.delete(destroy.url({ project: project.id }));
    }

    return (
        <>
            <Head title={project.name} />

            <section className="flex flex-col gap-5">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="min-w-0">
                        <Button asChild variant="ghost" size="sm">
                            <Link href={projectsIndex()} prefetch>
                                <ArrowLeft data-icon="inline-start" />
                                Projects
                            </Link>
                        </Button>
                        <div className="mt-3 flex flex-wrap items-center gap-2">
                            <h1 className="truncate text-2xl font-semibold tracking-tight">
                                {project.name}
                            </h1>
                            <StudioStatusBadge
                                status={project.current_step}
                                label={stageLabel(project.current_step)}
                            />
                        </div>
                        <p className="mt-1 max-w-3xl truncate text-sm text-muted-foreground">
                            {project.description ||
                                'Add a campaign brief in the Post tab.'}
                        </p>
                    </div>

                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button type="button" variant="outline">
                                <MoreHorizontal data-icon="inline-start" />
                                Project actions
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuGroup>
                                <DropdownMenuItem onSelect={archiveProject}>
                                    <Archive />
                                    Archive project
                                </DropdownMenuItem>
                            </DropdownMenuGroup>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </header>

                <Tabs value={activeTab} onValueChange={changeTab}>
                    <TabsList className="grid h-auto w-full grid-cols-3 sm:w-fit sm:min-w-xl">
                        <WorkspaceTabTrigger
                            value="post"
                            label="Post"
                            status={tabStatuses.post}
                        />
                        <WorkspaceTabTrigger
                            value="images"
                            label="Images"
                            status={tabStatuses.images}
                        />
                        <WorkspaceTabTrigger
                            value="video"
                            label="Video"
                            status={tabStatuses.video}
                        />
                    </TabsList>

                    <TabsContent value="post" className="mt-5">
                        <PostWorkspace
                            project={project}
                            post={post}
                            options={options}
                        />
                    </TabsContent>
                    <TabsContent value="images" className="mt-5">
                        <ImagesWorkspace
                            post={post}
                            provider={imageProvider}
                            onContinue={() => changeTab('video')}
                        />
                    </TabsContent>
                    <TabsContent value="video" className="mt-5">
                        <VideoWorkspace
                            project={project}
                            post={post}
                            provider={videoProvider}
                        />
                    </TabsContent>
                </Tabs>
            </section>
        </>
    );
}

function WorkspaceTabTrigger({
    label,
    status,
    value,
}: {
    label: string;
    status: string;
    value: WorkspaceTab;
}) {
    return (
        <TabsTrigger value={value} className="gap-2">
            <StatusIcon status={status} />
            {label}
        </TabsTrigger>
    );
}

function StatusIcon({ status }: { status: string }) {
    if (['pending', 'queued', 'generating'].includes(status)) {
        return <Spinner className="text-status-warning" />;
    }

    if (['ready', 'completed'].includes(status)) {
        return <CheckCircle2 className="text-status-success" />;
    }

    if (['failed', 'unavailable', 'partial'].includes(status)) {
        return <AlertTriangle className="text-status-warning" />;
    }

    return <span className="size-2 rounded-full border bg-muted" />;
}

function PostWorkspace({
    options,
    post,
    project,
}: {
    options: StudioOptions;
    post: Post | null;
    project: Project;
}) {
    const selectedChannels =
        project.channels?.map((channel) => channel.name) ??
        (project.target_platform ? [project.target_platform] : []);
    const form = useForm({
        name: project.name,
        description: project.description ?? '',
        channels: selectedChannels,
        target_platform: selectedChannels[0] ?? project.target_platform ?? '',
        tone: project.tone ?? 'Professional',
        call_to_action: post?.call_to_action ?? '',
        raw_idea: post?.body ?? project.description ?? '',
    });
    const generationErrors = form.errors as Record<string, string | undefined>;

    function saveBrief() {
        form.transform((data) => ({
            ...data,
            target_platform: data.channels[0] ?? null,
        }));
        form.patch(updateProject.url({ project: project.id }), {
            preserveScroll: true,
        });
    }

    function generatePost(event: FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            target_platform: data.channels[0] ?? null,
        }));
        form.post(generateProjectPost.url({ project: project.id }), {
            preserveScroll: true,
        });
    }

    return (
        <div className="grid gap-5 xl:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>Campaign brief</CardTitle>
                    <CardDescription>
                        This source brief guides the post and every downstream
                        asset.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form
                        onSubmit={generatePost}
                        className="flex flex-col gap-5"
                    >
                        <StudioField
                            label="Project name"
                            required
                            error={form.errors.name}
                        >
                            <Input
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                aria-invalid={Boolean(form.errors.name)}
                            />
                        </StudioField>

                        <StudioField
                            label="Campaign brief"
                            required
                            error={
                                form.errors.raw_idea ?? form.errors.description
                            }
                        >
                            <Textarea
                                value={form.data.raw_idea}
                                onChange={(event) => {
                                    form.setData(
                                        'raw_idea',
                                        event.target.value,
                                    );
                                    form.setData(
                                        'description',
                                        event.target.value,
                                    );
                                }}
                                rows={9}
                                aria-invalid={Boolean(
                                    form.errors.raw_idea ??
                                    form.errors.description,
                                )}
                                placeholder="Describe the audience, offer, and intended outcome."
                            />
                        </StudioField>

                        <StudioField
                            label="Selected channels"
                            error={form.errors.channels}
                        >
                            <ChannelMultiSelect
                                channels={options.channels}
                                value={form.data.channels}
                                onChange={(channels) =>
                                    form.setData('channels', channels)
                                }
                            />
                        </StudioField>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <StudioField label="Tone and style">
                                <Select
                                    value={form.data.tone}
                                    onValueChange={(value) =>
                                        form.setData('tone', value)
                                    }
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectGroup>
                                            {options.tones.map((tone) => (
                                                <SelectItem
                                                    key={tone}
                                                    value={tone}
                                                >
                                                    {tone}
                                                </SelectItem>
                                            ))}
                                        </SelectGroup>
                                    </SelectContent>
                                </Select>
                            </StudioField>
                            <StudioField
                                label="Call to action"
                                error={form.errors.call_to_action}
                            >
                                <Input
                                    value={form.data.call_to_action}
                                    onChange={(event) =>
                                        form.setData(
                                            'call_to_action',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Book a demo"
                                />
                            </StudioField>
                        </div>

                        {generationErrors.credits ||
                        generationErrors.provider ? (
                            <Alert variant="destructive">
                                <AlertTriangle />
                                <AlertTitle>Unable to generate</AlertTitle>
                                <AlertDescription>
                                    {generationErrors.credits ??
                                        generationErrors.provider}
                                </AlertDescription>
                            </Alert>
                        ) : null}

                        <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={saveBrief}
                                disabled={form.processing}
                            >
                                <Save data-icon="inline-start" />
                                Save Brief
                            </Button>
                            <Button
                                type="submit"
                                disabled={
                                    form.processing ||
                                    ['queued', 'generating'].includes(
                                        post?.status ?? '',
                                    )
                                }
                            >
                                {form.processing ||
                                ['queued', 'generating'].includes(
                                    post?.status ?? '',
                                ) ? (
                                    <Spinner data-icon="inline-start" />
                                ) : (
                                    <Sparkles data-icon="inline-start" />
                                )}
                                {post?.status === 'ready'
                                    ? 'Regenerate Post'
                                    : 'Generate Post'}
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>

            <PostResult project={project} post={post} />
        </div>
    );
}

function PostResult({
    post,
    project,
}: {
    post: Post | null;
    project: Project;
}) {
    if (!post) {
        return (
            <Card>
                <CardHeader>
                    <CardTitle>Generated post</CardTitle>
                    <CardDescription>
                        Your editable AI draft will appear here.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <Empty className="min-h-96 border">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <Sparkles />
                            </EmptyMedia>
                            <EmptyTitle>No post generated yet</EmptyTitle>
                            <EmptyDescription>
                                Complete the campaign brief and generate the
                                first draft.
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                </CardContent>
            </Card>
        );
    }

    if (['queued', 'generating'].includes(post.status)) {
        return <PostGenerating status={post.status} />;
    }

    if (post.status === 'failed') {
        return (
            <Card>
                <CardHeader>
                    <CardTitle>Generated post</CardTitle>
                    <CardDescription>
                        Generation needs attention.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <Alert variant="destructive">
                        <AlertTriangle />
                        <AlertTitle>Post generation failed</AlertTitle>
                        <AlertDescription>
                            {post.error_message ??
                                'Review the brief and try generating again.'}
                        </AlertDescription>
                    </Alert>
                </CardContent>
            </Card>
        );
    }

    return <PostEditor key={post.id} project={project} post={post} />;
}

function PostGenerating({ status }: { status: string }) {
    return (
        <Card>
            <CardHeader>
                <div>
                    <CardTitle>Generated post</CardTitle>
                    <CardDescription>
                        {status === 'queued'
                            ? 'Queued for generation'
                            : 'Writing your channel-aware draft'}
                    </CardDescription>
                </div>
                <CardAction>
                    <Badge variant="outline">
                        <Spinner data-icon="inline-start" />
                        {status}
                    </Badge>
                </CardAction>
            </CardHeader>
            <CardContent className="flex min-h-96 flex-col gap-4">
                <Skeleton className="h-10 w-2/3" />
                <Skeleton className="h-5 w-full" />
                <Skeleton className="h-5 w-11/12" />
                <Skeleton className="h-5 w-4/5" />
                <Skeleton className="mt-6 h-28 w-full" />
            </CardContent>
        </Card>
    );
}

function PostEditor({ project, post }: { project: Project; post: Post }) {
    const [, copy] = useClipboard();
    const form = useForm({
        title: post.improved_body ? post.title : project.name,
        improved_body: post.improved_body ?? post.body,
        hashtags: (post.hashtags ?? []).join(' '),
        call_to_action: post.call_to_action ?? '',
    });
    const channelLimits = project.channels
        ?.map((channel) => channel.character_limit)
        .filter((limit): limit is number => typeof limit === 'number');
    const characterLimit = channelLimits?.length
        ? Math.min(...channelLimits)
        : null;
    const count = form.data.improved_body.length;

    function savePost(event: FormEvent) {
        event.preventDefault();
        form.patch(updatePost.url({ post: post.id }), {
            preserveScroll: true,
        });
    }

    return (
        <Card>
            <CardHeader>
                <div>
                    <CardTitle>Generated post</CardTitle>
                    <CardDescription>
                        Edit the draft before moving into images.
                    </CardDescription>
                </div>
                <CardAction>
                    <StudioStatusBadge
                        status="completed"
                        label="Ready"
                        tone="success"
                    />
                </CardAction>
            </CardHeader>
            <CardContent>
                <form onSubmit={savePost} className="flex flex-col gap-5">
                    <StudioField label="Title" error={form.errors.title}>
                        <Input
                            value={form.data.title}
                            onChange={(event) =>
                                form.setData('title', event.target.value)
                            }
                        />
                    </StudioField>
                    <StudioField
                        label="Post body"
                        error={form.errors.improved_body}
                    >
                        <Textarea
                            value={form.data.improved_body}
                            onChange={(event) =>
                                form.setData(
                                    'improved_body',
                                    event.target.value,
                                )
                            }
                            rows={14}
                        />
                        <p
                            className={cn(
                                'text-right text-xs text-muted-foreground',
                                characterLimit !== null &&
                                    count > characterLimit &&
                                    'text-status-warning',
                            )}
                        >
                            {count.toLocaleString()}
                            {characterLimit !== null
                                ? ` / ${characterLimit.toLocaleString()}`
                                : ''}{' '}
                            characters
                        </p>
                    </StudioField>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <StudioField
                            label="Hashtags"
                            error={form.errors.hashtags}
                        >
                            <Input
                                value={form.data.hashtags}
                                onChange={(event) =>
                                    form.setData('hashtags', event.target.value)
                                }
                            />
                        </StudioField>
                        <StudioField
                            label="Call to action"
                            error={form.errors.call_to_action}
                        >
                            <Input
                                value={form.data.call_to_action}
                                onChange={(event) =>
                                    form.setData(
                                        'call_to_action',
                                        event.target.value,
                                    )
                                }
                            />
                        </StudioField>
                    </div>
                    <div className="flex flex-wrap justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() =>
                                void copy(
                                    [
                                        form.data.title,
                                        form.data.improved_body,
                                        form.data.hashtags,
                                        form.data.call_to_action,
                                    ]
                                        .filter(Boolean)
                                        .join('\n\n'),
                                )
                            }
                        >
                            <Copy data-icon="inline-start" />
                            Copy
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? (
                                <Spinner data-icon="inline-start" />
                            ) : (
                                <Save data-icon="inline-start" />
                            )}
                            Save
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}

function ImagesWorkspace({
    onContinue,
    post,
    provider,
}: {
    onContinue: () => void;
    post: Post | null;
    provider: ProviderState;
}) {
    const [filter, setFilter] = useState('all');

    if (!post || post.status !== 'ready') {
        return (
            <LockedWorkspace title="Generate the post first" icon={ImageIcon} />
        );
    }

    const images = post.images ?? [];
    const scenes = post.scenes ?? [];
    const selected = images.filter(
        (image) => image.is_selected && image.status === 'completed',
    );
    const filtered = images.filter((image) => {
        if (filter === 'selected') {
            return image.is_selected;
        }

        if (filter === 'attention') {
            return ['failed', 'unavailable'].includes(image.status);
        }

        return true;
    });

    return (
        <div className="grid gap-5 xl:grid-cols-[minmax(0,1.55fr)_minmax(20rem,0.75fr)]">
            <Card>
                <CardHeader>
                    <div>
                        <CardTitle>Image concepts</CardTitle>
                        <CardDescription>
                            Generate visual concepts, review the results, and
                            choose references for video.
                        </CardDescription>
                    </div>
                    <CardAction>
                        <Form
                            {...generatePostImages.form({ post: post.id })}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    disabled={
                                        processing ||
                                        ['queued', 'generating'].includes(
                                            post.image_status,
                                        )
                                    }
                                >
                                    {processing ||
                                    ['queued', 'generating'].includes(
                                        post.image_status,
                                    ) ? (
                                        <Spinner data-icon="inline-start" />
                                    ) : (
                                        <Sparkles data-icon="inline-start" />
                                    )}
                                    {images.length > 0
                                        ? 'Regenerate Images'
                                        : 'Generate Images'}
                                </Button>
                            )}
                        </Form>
                    </CardAction>
                </CardHeader>
                <CardContent className="flex flex-col gap-4">
                    {!provider.configured ? (
                        <Alert>
                            <AlertTriangle />
                            <AlertTitle>Image provider unavailable</AlertTitle>
                            <AlertDescription>
                                {provider.message}
                            </AlertDescription>
                        </Alert>
                    ) : null}

                    {post.image_error_message ? (
                        <Alert variant="destructive">
                            <AlertTriangle />
                            <AlertTitle>Images need attention</AlertTitle>
                            <AlertDescription>
                                {post.image_error_message}
                            </AlertDescription>
                        </Alert>
                    ) : null}

                    {images.length > 0 ? (
                        <>
                            <ToggleGroup
                                type="single"
                                value={filter}
                                onValueChange={(value) =>
                                    value && setFilter(value)
                                }
                                variant="outline"
                                size="sm"
                                className="justify-start"
                            >
                                <ToggleGroupItem value="all">
                                    All
                                </ToggleGroupItem>
                                <ToggleGroupItem value="selected">
                                    Selected
                                </ToggleGroupItem>
                                <ToggleGroupItem value="attention">
                                    Needs attention
                                </ToggleGroupItem>
                            </ToggleGroup>

                            <div className="grid gap-4 sm:grid-cols-2">
                                {filtered.map((image) => (
                                    <ImageConceptCard
                                        key={image.id}
                                        image={image}
                                        scene={scenes.find(
                                            (scene) =>
                                                scene.id ===
                                                image.post_scene_id,
                                        )}
                                    />
                                ))}
                            </div>
                        </>
                    ) : (
                        <Empty className="min-h-96 border">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <ImageIcon />
                                </EmptyMedia>
                                <EmptyTitle>No image concepts yet</EmptyTitle>
                                <EmptyDescription>
                                    Generate image concepts from the saved post.
                                    The work continues in the background.
                                </EmptyDescription>
                            </EmptyHeader>
                            <EmptyContent>
                                <Form
                                    {...generatePostImages.form({
                                        post: post.id,
                                    })}
                                >
                                    {({ processing }) => (
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            <Sparkles data-icon="inline-start" />
                                            Generate Images
                                        </Button>
                                    )}
                                </Form>
                            </EmptyContent>
                        </Empty>
                    )}
                </CardContent>
            </Card>

            <Card className="h-fit xl:sticky xl:top-20">
                <CardHeader>
                    <div>
                        <CardTitle>Selected for Video</CardTitle>
                        <CardDescription>
                            {selected.length} reference
                            {selected.length === 1 ? '' : 's'} selected
                        </CardDescription>
                    </div>
                    <CardAction>
                        <Badge variant="secondary">{selected.length}</Badge>
                    </CardAction>
                </CardHeader>
                <CardContent className="flex flex-col gap-3">
                    {selected.length > 0 ? (
                        selected.map((image) => (
                            <SelectedImageRow key={image.id} image={image} />
                        ))
                    ) : (
                        <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                            Select completed images from the gallery.
                        </p>
                    )}
                </CardContent>
                <CardFooter>
                    <Button
                        type="button"
                        className="w-full"
                        disabled={selected.length === 0}
                        onClick={onContinue}
                    >
                        Continue to Video
                    </Button>
                </CardFooter>
            </Card>
        </div>
    );
}

function ImageConceptCard({
    image,
    scene,
}: {
    image: GeneratedImage;
    scene?: PostScene;
}) {
    function toggleSelection(checked: boolean | 'indeterminate') {
        router.patch(
            updateImageSelection.url({ generatedImage: image.id }),
            { is_selected: checked === true },
            { preserveScroll: true },
        );
    }

    const ready = image.status === 'completed' && image.image_url;

    return (
        <Card className="overflow-hidden py-0">
            <div className="relative aspect-[4/3] overflow-hidden bg-muted">
                {ready ? (
                    <img
                        src={image.image_url ?? undefined}
                        alt={scene?.title ?? 'Generated concept'}
                        className="size-full object-cover"
                    />
                ) : ['pending', 'generating'].includes(image.status) ? (
                    <div className="flex size-full items-center justify-center">
                        <div className="flex flex-col items-center gap-3 text-sm text-muted-foreground">
                            <Spinner />
                            {image.status === 'pending'
                                ? 'Queued'
                                : 'Generating image'}
                        </div>
                    </div>
                ) : (
                    <div className="flex size-full items-center justify-center p-6 text-center text-sm text-muted-foreground">
                        {image.error_message ?? 'This image needs attention.'}
                    </div>
                )}
            </div>
            <CardHeader className="py-4">
                <div className="min-w-0">
                    <CardTitle className="truncate text-sm">
                        {scene?.title ?? 'Visual concept'}
                    </CardTitle>
                    <CardDescription className="line-clamp-2">
                        {scene?.description ?? image.prompt}
                    </CardDescription>
                </div>
                <CardAction>
                    <StudioStatusBadge status={image.status} showIcon={false} />
                </CardAction>
            </CardHeader>
            <CardFooter className="justify-between border-t py-3">
                <label className="flex min-h-8 items-center gap-2 text-xs font-medium">
                    <Checkbox
                        checked={image.is_selected}
                        disabled={!ready}
                        onCheckedChange={toggleSelection}
                    />
                    Select for video
                </label>
                <div className="flex gap-1">
                    <Form
                        {...regenerateImage.form({ generatedImage: image.id })}
                        options={{ preserveScroll: true }}
                    >
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="ghost"
                                size="icon-sm"
                                disabled={processing}
                                aria-label="Regenerate image"
                            >
                                {processing ? <Spinner /> : <RefreshCcw />}
                            </Button>
                        )}
                    </Form>
                    {image.image_path ? (
                        <Button asChild variant="ghost" size="icon-sm">
                            <a
                                href={downloadImage.url({
                                    generatedImage: image.id,
                                })}
                                aria-label="Download image"
                            >
                                <Download />
                            </a>
                        </Button>
                    ) : null}
                </div>
            </CardFooter>
        </Card>
    );
}

function SelectedImageRow({ image }: { image: GeneratedImage }) {
    function remove() {
        router.patch(
            updateImageSelection.url({ generatedImage: image.id }),
            { is_selected: false },
            { preserveScroll: true },
        );
    }

    return (
        <div className="flex items-center gap-3 rounded-lg border p-2">
            <div className="size-14 overflow-hidden rounded-md bg-muted">
                {image.image_url ? (
                    <img
                        src={image.image_url}
                        alt="Selected video reference"
                        className="size-full object-cover"
                    />
                ) : null}
            </div>
            <p className="min-w-0 flex-1 truncate text-xs font-medium">
                Selected image #{image.id}
            </p>
            <Button
                type="button"
                variant="ghost"
                size="icon-sm"
                onClick={remove}
                aria-label="Remove selected image"
            >
                <Trash2 />
            </Button>
        </div>
    );
}

function VideoWorkspace({
    post,
    project,
    provider,
}: {
    post: Post | null;
    project: Project;
    provider: ProviderState;
}) {
    if (!post || post.status !== 'ready') {
        return <LockedWorkspace title="Generate the post first" icon={Film} />;
    }

    const selected = (post.images ?? []).filter(
        (image) => image.is_selected && image.status === 'completed',
    );
    const video =
        [...(post.videos ?? [])].sort((a, b) => b.id - a.id)[0] ?? null;

    return (
        <div className="grid gap-5 xl:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>Video configuration</CardTitle>
                    <CardDescription>
                        Configure the short-form output from the selected image
                        references.
                    </CardDescription>
                </CardHeader>
                <CardContent className="flex flex-col gap-5">
                    {!provider.configured ? (
                        <Alert>
                            <AlertTriangle />
                            <AlertTitle>Video provider unavailable</AlertTitle>
                            <AlertDescription>
                                {provider.message}
                            </AlertDescription>
                        </Alert>
                    ) : null}

                    <div>
                        <p className="text-xs font-medium">
                            Selected references
                        </p>
                        <div className="mt-2 flex flex-wrap gap-2">
                            {selected.length > 0 ? (
                                selected.map((image) => (
                                    <div
                                        key={image.id}
                                        className="size-14 overflow-hidden rounded-md border bg-muted"
                                    >
                                        {image.image_url ? (
                                            <img
                                                src={image.image_url}
                                                alt="Video reference"
                                                className="size-full object-cover"
                                            />
                                        ) : null}
                                    </div>
                                ))
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    Select at least one completed image in the
                                    Images tab.
                                </p>
                            )}
                        </div>
                    </div>

                    <Form
                        {...generateProjectVideo.form({ project: project.id })}
                        options={{ preserveScroll: true }}
                    >
                        {({ errors, processing }) => (
                            <div className="flex flex-col gap-5">
                                <StudioField
                                    label="Video title"
                                    error={errors.title}
                                >
                                    <Input
                                        name="title"
                                        defaultValue={`${post.title} video`}
                                    />
                                </StudioField>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <StudioField
                                        label="Aspect ratio"
                                        error={errors.aspect_ratio}
                                    >
                                        <Select
                                            name="aspect_ratio"
                                            defaultValue="9:16"
                                        >
                                            <SelectTrigger>
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectGroup>
                                                    <SelectItem value="9:16">
                                                        9:16 Vertical
                                                    </SelectItem>
                                                    <SelectItem value="1:1">
                                                        1:1 Square
                                                    </SelectItem>
                                                    <SelectItem value="16:9">
                                                        16:9 Landscape
                                                    </SelectItem>
                                                </SelectGroup>
                                            </SelectContent>
                                        </Select>
                                    </StudioField>
                                    <StudioField
                                        label="Duration"
                                        error={errors.duration_seconds}
                                    >
                                        <Select
                                            name="duration_seconds"
                                            defaultValue="4"
                                        >
                                            <SelectTrigger>
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectGroup>
                                                    {[4, 8, 12].map(
                                                        (seconds) => (
                                                            <SelectItem
                                                                key={seconds}
                                                                value={String(
                                                                    seconds,
                                                                )}
                                                            >
                                                                {seconds}{' '}
                                                                seconds
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                </SelectGroup>
                                            </SelectContent>
                                        </Select>
                                    </StudioField>
                                </div>

                                {errors.video ? (
                                    <p className="text-sm text-destructive">
                                        {errors.video}
                                    </p>
                                ) : null}

                                <Button
                                    type="submit"
                                    disabled={
                                        processing ||
                                        selected.length === 0 ||
                                        ['queued', 'generating'].includes(
                                            video?.status ?? '',
                                        )
                                    }
                                >
                                    {processing ||
                                    ['queued', 'generating'].includes(
                                        video?.status ?? '',
                                    ) ? (
                                        <Spinner data-icon="inline-start" />
                                    ) : (
                                        <Film data-icon="inline-start" />
                                    )}
                                    {video?.status === 'failed'
                                        ? 'Retry Video'
                                        : 'Generate Video'}
                                </Button>
                            </div>
                        )}
                    </Form>
                </CardContent>
            </Card>

            <VideoPreview video={video} />
        </div>
    );
}

function VideoPreview({ video }: { video: GeneratedVideo | null }) {
    if (!video) {
        return (
            <Card>
                <CardHeader>
                    <CardTitle>Video preview</CardTitle>
                    <CardDescription>
                        The generated video will appear here.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <Empty className="min-h-96 border">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <Film />
                            </EmptyMedia>
                            <EmptyTitle>No video generated yet</EmptyTitle>
                            <EmptyDescription>
                                Select image references and start a video
                                render.
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                </CardContent>
            </Card>
        );
    }

    const processing = ['queued', 'generating'].includes(video.status);
    const ready =
        video.status === 'completed' &&
        Boolean(video.video_url || video.video_path);

    return (
        <Card>
            <CardHeader>
                <div>
                    <CardTitle>Video preview</CardTitle>
                    <CardDescription>
                        {video.title ?? 'Generated video'}
                    </CardDescription>
                </div>
                <CardAction>
                    <StudioStatusBadge status={video.status} />
                </CardAction>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                <div className="aspect-video overflow-hidden rounded-lg border bg-muted">
                    {ready && video.video_url ? (
                        <video
                            src={video.video_url}
                            controls
                            className="size-full bg-black object-contain"
                        />
                    ) : processing ? (
                        <div className="flex size-full flex-col items-center justify-center gap-3 text-sm text-muted-foreground">
                            <LoaderCircle className="animate-spin motion-reduce:animate-none" />
                            {video.status === 'queued'
                                ? 'Queued for rendering'
                                : 'Rendering video'}
                        </div>
                    ) : (
                        <div className="flex size-full flex-col items-center justify-center gap-3 p-6 text-center text-sm text-muted-foreground">
                            <AlertTriangle />
                            {video.error_message ??
                                'This video needs attention before it can be downloaded.'}
                        </div>
                    )}
                </div>

                <div className="grid grid-cols-2 gap-3 text-xs">
                    <div className="rounded-lg border p-3">
                        <p className="text-muted-foreground">Aspect ratio</p>
                        <p className="mt-1 font-medium">
                            {video.aspect_ratio ?? '9:16'}
                        </p>
                    </div>
                    <div className="rounded-lg border p-3">
                        <p className="text-muted-foreground">Duration</p>
                        <p className="mt-1 font-medium">
                            {video.duration_seconds ?? 4} seconds
                        </p>
                    </div>
                </div>
            </CardContent>
            {(processing || ready) && (
                <CardFooter className="justify-end gap-2 border-t">
                    {processing && video.metadata?.provider_video_id ? (
                        <Form
                            {...refreshVideo.form({ generatedVideo: video.id })}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing: refreshing }) => (
                                <Button
                                    type="submit"
                                    variant="outline"
                                    disabled={refreshing}
                                >
                                    {refreshing ? (
                                        <Spinner data-icon="inline-start" />
                                    ) : (
                                        <RefreshCcw data-icon="inline-start" />
                                    )}
                                    Refresh Status
                                </Button>
                            )}
                        </Form>
                    ) : null}
                    {ready && video.video_path ? (
                        <Button asChild>
                            <a
                                href={downloadVideo.url({
                                    generatedVideo: video.id,
                                })}
                            >
                                <Download data-icon="inline-start" />
                                Download
                            </a>
                        </Button>
                    ) : null}
                </CardFooter>
            )}
        </Card>
    );
}

function LockedWorkspace({
    icon: Icon,
    title,
}: {
    icon: typeof ImageIcon;
    title: string;
}) {
    return (
        <Card>
            <CardContent>
                <Empty className="min-h-96 border-0">
                    <EmptyHeader>
                        <EmptyMedia variant="icon">
                            <Icon />
                        </EmptyMedia>
                        <EmptyTitle>{title}</EmptyTitle>
                        <EmptyDescription>
                            Complete the Post tab before continuing to this
                            workspace.
                        </EmptyDescription>
                    </EmptyHeader>
                </Empty>
            </CardContent>
        </Card>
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
