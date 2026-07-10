import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    FileText,
    MessageSquareText,
    ShieldCheck,
} from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { login, register } from '@/routes';
import { index as projectsIndex } from '@/routes/app/projects';

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Letterward AI" />

            <main className="min-h-svh bg-background text-foreground">
                <header className="mx-auto flex max-w-7xl items-center justify-between px-6 py-6">
                    <Link href="/" className="flex items-center gap-3">
                        <div className="flex size-9 items-center justify-center rounded-md bg-neutral-950 text-xs font-semibold text-white dark:bg-white dark:text-neutral-950">
                            <AppLogoIcon className="size-5 fill-current" />
                        </div>
                        <span className="text-lg font-semibold">
                            Letterward AI
                        </span>
                    </Link>

                    <nav className="flex items-center gap-2">
                        {auth.user ? (
                            <Button asChild>
                                <Link href={projectsIndex()}>Open app</Link>
                            </Button>
                        ) : (
                            <>
                                <Button variant="ghost" asChild>
                                    <Link href={login()}>Log in</Link>
                                </Button>
                                <Button asChild>
                                    <Link href={register()}>Register</Link>
                                </Button>
                            </>
                        )}
                    </nav>
                </header>

                <section className="mx-auto grid max-w-7xl gap-12 px-6 py-16 lg:grid-cols-[1.05fr_0.95fr] lg:py-24">
                    <div className="flex flex-col justify-center gap-8">
                        <div className="space-y-5">
                            <p className="text-sm font-medium text-muted-foreground">
                                Company AI Content Studio
                            </p>
                            <h1 className="max-w-3xl text-4xl leading-tight font-semibold tracking-tight md:text-6xl">
                                Turn campaign ideas into assets.
                            </h1>
                            <p className="max-w-2xl text-lg leading-8 text-muted-foreground">
                                Letterward AI helps businesses turn campaign
                                ideas into generated posts, images, video, and
                                downloadable assets.
                            </p>
                        </div>
                        <div className="flex flex-col gap-3 sm:flex-row">
                            <Button size="lg" asChild>
                                <Link
                                    href={auth.user ? projectsIndex() : login()}
                                >
                                    Open Letterward AI
                                    <ArrowRight />
                                </Link>
                            </Button>
                            <Button size="lg" variant="outline" asChild>
                                <Link href={register()}>Create workspace</Link>
                            </Button>
                        </div>
                    </div>

                    <div className="rounded-lg border bg-card p-6 shadow-sm">
                        <div className="mb-6">
                            <h2 className="text-xl font-semibold">
                                AI Content Studio for business teams.
                            </h2>
                            <p className="mt-2 text-sm text-muted-foreground">
                                Create a project and generate posts, images,
                                video, and assets from one workflow.
                            </p>
                        </div>
                        <div className="grid gap-3">
                            {[
                                [
                                    FileText,
                                    'Generated post',
                                    'Campaign ideas, target channels, tones, and calls to action.',
                                ],
                                [
                                    MessageSquareText,
                                    'Generated assets',
                                    'Generated images and videos connected to the project brief.',
                                ],
                                [
                                    ShieldCheck,
                                    'Professional workflow',
                                    'Project history, downloads, and business-ready asset management.',
                                ],
                            ].map(([Icon, title, description]) => (
                                <div
                                    key={title as string}
                                    className="flex gap-4 rounded-lg border p-4"
                                >
                                    <Icon className="mt-1 size-5 text-muted-foreground" />
                                    <div>
                                        <div className="font-medium">
                                            {title as string}
                                        </div>
                                        <div className="mt-1 text-sm text-muted-foreground">
                                            {description as string}
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>
            </main>
        </>
    );
}
