import { Form, Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    Film,
    ImageIcon,
    Sparkles,
} from 'lucide-react';
import { useState } from 'react';

import { ChannelMultiSelect } from '@/components/studio/channel-multi-select';
import { StudioField } from '@/components/studio/field';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { index, store } from '@/routes/app/projects';
import type { StudioOptions } from '@/types';

type Props = {
    initialIdea?: string;
    options: StudioOptions;
};

export default function ProjectsCreate({ initialIdea = '', options }: Props) {
    const [channels, setChannels] = useState<string[]>([]);
    const [tone, setTone] = useState('Professional');

    return (
        <>
            <Head title="Create Project" />

            <section className="flex flex-col gap-5">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <Button asChild variant="ghost" size="sm">
                            <Link href={index()}>
                                <ArrowLeft data-icon="inline-start" />
                                Projects
                            </Link>
                        </Button>
                        <h1 className="mt-3 text-2xl font-semibold tracking-tight">
                            Create Project
                        </h1>
                        <p className="mt-1 max-w-2xl text-sm text-muted-foreground">
                            Set the creative direction now. After saving, the
                            project opens in the Post workspace.
                        </p>
                    </div>
                </header>

                <Tabs value="post">
                    <TabsList className="grid h-auto w-full grid-cols-3 sm:w-fit sm:min-w-lg">
                        <TabsTrigger value="post">
                            <Sparkles data-icon="inline-start" />
                            Post
                        </TabsTrigger>
                        <TabsTrigger value="images" disabled>
                            <ImageIcon data-icon="inline-start" />
                            Images
                        </TabsTrigger>
                        <TabsTrigger value="video" disabled>
                            <Film data-icon="inline-start" />
                            Video
                        </TabsTrigger>
                    </TabsList>
                </Tabs>

                <Form {...store.form()}>
                    {({ errors, processing }) => (
                        <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(22rem,0.82fr)]">
                            <Card>
                                <CardHeader>
                                    <CardTitle>Campaign brief</CardTitle>
                                    <CardDescription>
                                        The Post tab will use this as the source
                                        of truth for every generated asset.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="flex flex-col gap-5">
                                    {channels.map((channel) => (
                                        <input
                                            key={channel}
                                            type="hidden"
                                            name="channels[]"
                                            value={channel}
                                        />
                                    ))}
                                    <input
                                        type="hidden"
                                        name="target_platform"
                                        value={channels[0] ?? ''}
                                    />
                                    <input
                                        type="hidden"
                                        name="tone"
                                        value={tone}
                                    />

                                    <StudioField
                                        label="Project name"
                                        required
                                        error={errors.name}
                                    >
                                        <Input
                                            id="name"
                                            name="name"
                                            autoFocus
                                            required
                                            aria-invalid={Boolean(errors.name)}
                                            placeholder="Autumn product launch"
                                        />
                                    </StudioField>

                                    <StudioField
                                        label="Campaign brief"
                                        description="Explain the offer, audience, and outcome you want the content to communicate."
                                        error={errors.description}
                                    >
                                        <Textarea
                                            id="description"
                                            name="description"
                                            defaultValue={initialIdea}
                                            rows={8}
                                            aria-invalid={Boolean(
                                                errors.description,
                                            )}
                                            placeholder="We are launching..."
                                        />
                                    </StudioField>

                                    <StudioField
                                        label="Selected channels"
                                        description="Choose every channel this project should account for."
                                        error={
                                            errors.channels ??
                                            errors['channels.0']
                                        }
                                    >
                                        <ChannelMultiSelect
                                            channels={options.channels}
                                            value={channels}
                                            onChange={setChannels}
                                        />
                                    </StudioField>

                                    <StudioField label="Tone and style">
                                        <Select
                                            value={tone}
                                            onValueChange={setTone}
                                        >
                                            <SelectTrigger id="tone">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectGroup>
                                                    {options.tones.map(
                                                        (option) => (
                                                            <SelectItem
                                                                key={option}
                                                                value={option}
                                                            >
                                                                {option}
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                </SelectGroup>
                                            </SelectContent>
                                        </Select>
                                    </StudioField>

                                    {errors.project ? (
                                        <p className="text-sm text-destructive">
                                            {errors.project}
                                        </p>
                                    ) : null}

                                    <div className="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                                        <Button asChild variant="outline">
                                            <Link href={index()}>Cancel</Link>
                                        </Button>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {processing ? (
                                                <Spinner data-icon="inline-start" />
                                            ) : (
                                                <Sparkles data-icon="inline-start" />
                                            )}
                                            {processing
                                                ? 'Creating'
                                                : 'Create Project'}
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>

                            <Card className="border-primary/15 bg-[radial-gradient(circle_at_top_right,color-mix(in_oklch,var(--primary),transparent_82%),transparent_22rem)]">
                                <CardHeader>
                                    <CardTitle>
                                        Your project workspace
                                    </CardTitle>
                                    <CardDescription>
                                        One project keeps the full production
                                        flow together.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="flex flex-col gap-4">
                                    <WorkspacePreviewStep
                                        number="01"
                                        title="Write the post"
                                        description="Generate and refine the channel-aware copy."
                                    />
                                    <WorkspacePreviewStep
                                        number="02"
                                        title="Create the images"
                                        description="Generate concepts and select references for video."
                                    />
                                    <WorkspacePreviewStep
                                        number="03"
                                        title="Render the video"
                                        description="Configure, preview, and download the final asset."
                                    />
                                </CardContent>
                            </Card>
                        </div>
                    )}
                </Form>
            </section>
        </>
    );
}

function WorkspacePreviewStep({
    description,
    number,
    title,
}: {
    description: string;
    number: string;
    title: string;
}) {
    return (
        <div className="flex gap-3 rounded-lg border bg-background/70 p-4">
            <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-xs font-semibold text-primary">
                {number}
            </span>
            <div className="min-w-0">
                <div className="flex items-center gap-2">
                    <p className="font-medium">{title}</p>
                    <CheckCircle2 className="size-4 text-muted-foreground" />
                </div>
                <p className="mt-1 text-sm text-muted-foreground">
                    {description}
                </p>
            </div>
        </div>
    );
}
