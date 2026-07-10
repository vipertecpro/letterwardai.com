import { Head, Link, router } from '@inertiajs/react';
import { Archive, FolderKanban, Plus, Search } from 'lucide-react';
import type { FormEvent } from 'react';

import { ProjectCard } from '@/components/studio/project-card';
import { ProjectPagination } from '@/components/studio/project-pagination';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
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
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { create, index } from '@/routes/app/projects';
import type { Paginator, StudioOptions, StudioProject } from '@/types';

type Props = {
    filters: {
        channel: string;
        search: string;
        sort: 'newest' | 'oldest' | 'updated';
        stage: string;
    };
    options: StudioOptions;
    projects: Paginator<StudioProject>;
    tab: 'active' | 'archived';
};

export default function ProjectsIndex({
    filters,
    options,
    projects,
    tab,
}: Props) {
    function visit(next: Partial<Props['filters']> & { tab?: string }) {
        router.get(
            index.url(),
            {
                tab: next.tab ?? tab,
                search: next.search ?? filters.search,
                channel: next.channel ?? filters.channel,
                stage: next.stage ?? filters.stage,
                sort: next.sort ?? filters.sort,
            },
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );
    }

    function submitSearch(event: FormEvent) {
        event.preventDefault();
        const data = new FormData(event.currentTarget as HTMLFormElement);
        visit({ search: String(data.get('search') ?? '').trim() });
    }

    return (
        <>
            <Head title="Projects" />

            <section className="flex flex-col gap-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p className="text-xs font-medium text-primary">
                            Project library
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight">
                            Projects
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Search, continue, archive, and restore your creative
                            workspaces.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={create()} prefetch>
                            <Plus data-icon="inline-start" />
                            Create Project
                        </Link>
                    </Button>
                </header>

                <Card className="overflow-hidden py-0">
                    <Tabs
                        value={tab}
                        onValueChange={(value) =>
                            visit({
                                tab: value,
                                channel: '',
                                stage: '',
                                search: '',
                            })
                        }
                    >
                        <CardHeader className="border-b px-4 py-4 sm:px-5">
                            <TabsList>
                                <TabsTrigger value="active">Active</TabsTrigger>
                                <TabsTrigger value="archived">
                                    Archived
                                </TabsTrigger>
                            </TabsList>
                        </CardHeader>
                    </Tabs>

                    <CardContent className="flex flex-col gap-5 px-4 py-5 sm:px-5">
                        <form
                            onSubmit={submitSearch}
                            className="grid gap-3 lg:grid-cols-[minmax(14rem,1fr)_12rem_13rem_12rem_auto]"
                        >
                            <div className="relative min-w-0">
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    key={`${tab}-${filters.search}`}
                                    name="search"
                                    defaultValue={filters.search}
                                    placeholder={
                                        tab === 'active'
                                            ? 'Search active projects'
                                            : 'Search archived projects'
                                    }
                                    aria-label="Search projects"
                                    className="pl-9"
                                />
                            </div>

                            {tab === 'active' ? (
                                <>
                                    <Select
                                        value={filters.channel || 'all'}
                                        onValueChange={(value) =>
                                            visit({
                                                channel:
                                                    value === 'all'
                                                        ? ''
                                                        : value,
                                            })
                                        }
                                    >
                                        <SelectTrigger aria-label="Filter by channel">
                                            <SelectValue placeholder="All channels" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectGroup>
                                                <SelectItem value="all">
                                                    All channels
                                                </SelectItem>
                                                {options.channels.map(
                                                    (channel) => (
                                                        <SelectItem
                                                            key={channel.id}
                                                            value={channel.name}
                                                        >
                                                            {channel.name}
                                                        </SelectItem>
                                                    ),
                                                )}
                                            </SelectGroup>
                                        </SelectContent>
                                    </Select>

                                    <Select
                                        value={filters.stage || 'all'}
                                        onValueChange={(value) =>
                                            visit({
                                                stage:
                                                    value === 'all'
                                                        ? ''
                                                        : value,
                                            })
                                        }
                                    >
                                        <SelectTrigger aria-label="Filter by stage">
                                            <SelectValue placeholder="All stages" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectGroup>
                                                <SelectItem value="all">
                                                    All stages
                                                </SelectItem>
                                                {options.stages.map((stage) => (
                                                    <SelectItem
                                                        key={stage.value}
                                                        value={stage.value}
                                                    >
                                                        {stage.label}
                                                    </SelectItem>
                                                ))}
                                            </SelectGroup>
                                        </SelectContent>
                                    </Select>

                                    <Select
                                        value={filters.sort}
                                        onValueChange={(value) =>
                                            visit({
                                                sort: value as Props['filters']['sort'],
                                            })
                                        }
                                    >
                                        <SelectTrigger aria-label="Sort projects">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectGroup>
                                                <SelectItem value="updated">
                                                    Recently updated
                                                </SelectItem>
                                                <SelectItem value="newest">
                                                    Newest
                                                </SelectItem>
                                                <SelectItem value="oldest">
                                                    Oldest
                                                </SelectItem>
                                            </SelectGroup>
                                        </SelectContent>
                                    </Select>
                                </>
                            ) : (
                                <div className="hidden lg:col-span-3 lg:block" />
                            )}

                            <Button type="submit" variant="outline">
                                Search
                            </Button>
                        </form>

                        {projects.data.length > 0 ? (
                            <>
                                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                    {projects.data.map((project) => (
                                        <ProjectCard
                                            key={project.id}
                                            archived={tab === 'archived'}
                                            project={project}
                                        />
                                    ))}
                                </div>

                                <div className="flex flex-col gap-3 border-t pt-5 sm:flex-row sm:items-center sm:justify-between">
                                    <p className="text-xs text-muted-foreground">
                                        Showing {projects.from ?? 0}–
                                        {projects.to ?? 0} of {projects.total}
                                    </p>
                                    <ProjectPagination paginator={projects} />
                                </div>
                            </>
                        ) : (
                            <ProjectsEmptyState archived={tab === 'archived'} />
                        )}
                    </CardContent>
                </Card>
            </section>
        </>
    );
}

function ProjectsEmptyState({ archived }: { archived: boolean }) {
    return (
        <Empty className="min-h-80 border">
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    {archived ? <Archive /> : <FolderKanban />}
                </EmptyMedia>
                <EmptyTitle>
                    {archived
                        ? 'No archived projects'
                        : 'No active projects found'}
                </EmptyTitle>
                <EmptyDescription>
                    {archived
                        ? 'Projects you archive will remain available here until permanently deleted.'
                        : 'Create a project or adjust the current filters.'}
                </EmptyDescription>
            </EmptyHeader>
            {!archived ? (
                <EmptyContent>
                    <Button asChild>
                        <Link href={create()}>
                            <Plus data-icon="inline-start" />
                            Create Project
                        </Link>
                    </Button>
                </EmptyContent>
            ) : null}
        </Empty>
    );
}
