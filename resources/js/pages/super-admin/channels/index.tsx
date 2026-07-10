import { Head, router, useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type Channel = {
    id: number;
    name: string;
    slug: string;
    logo_path?: string | null;
    color?: string | null;
    character_limit?: number | null;
    caption_limit?: number | null;
    recommended_hashtags: string[];
    recommended_image_count?: number | null;
    recommended_video_duration_seconds?: number | null;
    recommended_tone?: string | null;
    aspect_ratio?: string | null;
    description_limit?: number | null;
    display_order: number;
    status: string;
    future_api_credentials_enabled: boolean;
    future_oauth_enabled: boolean;
    future_auto_publishing_enabled: boolean;
    settings_count: number;
};

type Page<T> = {
    data: T[];
};

type ChannelFormValues = {
    name: string;
    slug: string;
    logo_path: string;
    color: string;
    character_limit: string;
    caption_limit: string;
    recommended_hashtags: string;
    recommended_image_count: string;
    recommended_video_duration_seconds: string;
    recommended_tone: string;
    aspect_ratio: string;
    description_limit: string;
    display_order: string;
    status: string;
    future_api_credentials_enabled: boolean;
    future_oauth_enabled: boolean;
    future_auto_publishing_enabled: boolean;
};

const emptyChannel: ChannelFormValues = {
    name: '',
    slug: '',
    logo_path: '',
    color: '#111111',
    character_limit: '',
    caption_limit: '',
    recommended_hashtags: '',
    recommended_image_count: '',
    recommended_video_duration_seconds: '',
    recommended_tone: '',
    aspect_ratio: '',
    description_limit: '',
    display_order: '0',
    status: 'active',
    future_api_credentials_enabled: false,
    future_oauth_enabled: false,
    future_auto_publishing_enabled: false,
};

function valuesFromChannel(channel: Channel): ChannelFormValues {
    return {
        name: channel.name,
        slug: channel.slug,
        logo_path: channel.logo_path ?? '',
        color: channel.color ?? '#111111',
        character_limit: String(channel.character_limit ?? ''),
        caption_limit: String(channel.caption_limit ?? ''),
        recommended_hashtags: channel.recommended_hashtags.join(', '),
        recommended_image_count: String(channel.recommended_image_count ?? ''),
        recommended_video_duration_seconds: String(
            channel.recommended_video_duration_seconds ?? '',
        ),
        recommended_tone: channel.recommended_tone ?? '',
        aspect_ratio: channel.aspect_ratio ?? '',
        description_limit: String(channel.description_limit ?? ''),
        display_order: String(channel.display_order ?? 0),
        status: channel.status,
        future_api_credentials_enabled: channel.future_api_credentials_enabled,
        future_oauth_enabled: channel.future_oauth_enabled,
        future_auto_publishing_enabled: channel.future_auto_publishing_enabled,
    };
}

export default function ChannelsIndex({
    channels,
    filters = {},
}: {
    channels: Page<Channel>;
    filters?: Record<string, string>;
    statuses: Record<string, string>;
}) {
    const form = useForm<ChannelFormValues>(emptyChannel);
    const filterForm = useForm({
        search: filters.search ?? '',
        status: filters.status ?? '',
    });

    function submit(event: React.FormEvent) {
        event.preventDefault();

        form.transform((data) => ({
            ...data,
            recommended_hashtags: data.recommended_hashtags
                .split(/[,\s]+/)
                .map((tag) => tag.trim())
                .filter(Boolean),
        }));

        form.post('/super-admin/channels', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    function update(channel: Channel) {
        const payload = valuesFromChannel(channel);

        router.patch(
            `/super-admin/channels/${channel.id}`,
            {
                ...payload,
                recommended_hashtags: payload.recommended_hashtags
                    .split(/[,\s]+/)
                    .map((tag) => tag.trim())
                    .filter(Boolean),
            },
            { preserveScroll: true },
        );
    }

    function filter(event: React.FormEvent) {
        event.preventDefault();

        router.get('/super-admin/channels', filterForm.data, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title="Channels" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Channels
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Configure publishing channels, generation limits, and
                        future publishing capabilities.
                    </p>
                </div>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Create channel</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submit}
                            className="grid gap-4 md:grid-cols-4"
                        >
                            {[
                                ['name', 'Name'],
                                ['slug', 'Slug'],
                                ['color', 'Color'],
                                ['display_order', 'Display order'],
                                ['character_limit', 'Character limit'],
                                ['caption_limit', 'Caption limit'],
                                ['recommended_image_count', 'Image count'],
                                [
                                    'recommended_video_duration_seconds',
                                    'Video duration',
                                ],
                                ['aspect_ratio', 'Aspect ratio'],
                                ['description_limit', 'Description limit'],
                                ['recommended_tone', 'Recommended tone'],
                                ['recommended_hashtags', 'Hashtags'],
                            ].map(([key, label]) => (
                                <div key={key} className="grid gap-2">
                                    <Label htmlFor={key}>{label}</Label>
                                    <Input
                                        id={key}
                                        value={
                                            form.data[
                                                key as keyof ChannelFormValues
                                            ] as string
                                        }
                                        onChange={(event) =>
                                            form.setData(
                                                key as keyof ChannelFormValues,
                                                event.target.value as never,
                                            )
                                        }
                                    />
                                </div>
                            ))}

                            <div className="grid gap-3 md:col-span-4 md:grid-cols-3">
                                {[
                                    [
                                        'future_api_credentials_enabled',
                                        'Future API credentials',
                                    ],
                                    ['future_oauth_enabled', 'Future OAuth'],
                                    [
                                        'future_auto_publishing_enabled',
                                        'Future auto publishing',
                                    ],
                                ].map(([key, label]) => (
                                    <label
                                        key={key}
                                        className="flex items-center gap-2 text-sm"
                                    >
                                        <Checkbox
                                            checked={
                                                form.data[
                                                    key as keyof ChannelFormValues
                                                ] as boolean
                                            }
                                            onCheckedChange={(checked) =>
                                                form.setData(
                                                    key as keyof ChannelFormValues,
                                                    Boolean(checked) as never,
                                                )
                                            }
                                        />
                                        {label}
                                    </label>
                                ))}
                            </div>

                            <div className="md:col-span-4">
                                <Button disabled={form.processing}>
                                    <Save data-icon="inline-start" />
                                    Save channel
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card className="rounded-lg">
                    <CardContent className="pt-6">
                        <form
                            onSubmit={filter}
                            className="flex flex-col gap-3 md:flex-row md:items-end"
                        >
                            <div className="grid gap-2 md:w-80">
                                <Label htmlFor="search">Search</Label>
                                <Input
                                    id="search"
                                    value={filterForm.data.search}
                                    onChange={(event) =>
                                        filterForm.setData(
                                            'search',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <Button>Apply filters</Button>
                        </form>
                    </CardContent>
                </Card>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Channel catalog</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Channel</TableHead>
                                    <TableHead>Limits</TableHead>
                                    <TableHead>Creative</TableHead>
                                    <TableHead>Future</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {channels.data.map((channel) => (
                                    <TableRow key={channel.id}>
                                        <TableCell>
                                            <div className="font-medium">
                                                {channel.name}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {channel.slug} ·{' '}
                                                {channel.status}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-sm">
                                            {channel.character_limit ??
                                                'Custom'}{' '}
                                            chars ·{' '}
                                            {channel.caption_limit ?? 'Custom'}{' '}
                                            caption
                                        </TableCell>
                                        <TableCell className="text-sm">
                                            {channel.aspect_ratio ?? 'Any'} ·{' '}
                                            {channel.recommended_image_count ??
                                                'Any'}{' '}
                                            images ·{' '}
                                            {channel.recommended_hashtags.join(
                                                ' ',
                                            )}
                                        </TableCell>
                                        <TableCell className="text-sm">
                                            {[
                                                channel.future_api_credentials_enabled
                                                    ? 'API'
                                                    : null,
                                                channel.future_oauth_enabled
                                                    ? 'OAuth'
                                                    : null,
                                                channel.future_auto_publishing_enabled
                                                    ? 'Publishing'
                                                    : null,
                                            ]
                                                .filter(Boolean)
                                                .join(', ') || 'Locked'}
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex justify-end">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        update(channel)
                                                    }
                                                >
                                                    Refresh settings
                                                </Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
