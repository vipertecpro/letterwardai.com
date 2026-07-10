import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, Menu, X } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import {
    faq,
    features,
    home,
    pricing,
    privacyPolicy,
    security,
    terms,
    useCases as casesRoute,
} from '@/actions/App/Http/Controllers/PublicPageController';
import { ThemeToggle } from '@/components/theme-toggle';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { login } from '@/routes';
import { index as projectsIndex } from '@/routes/app/projects';

type SharedProps = {
    auth?: {
        user?: unknown;
    };
};

const navigation = [
    { label: 'Features', href: features() },
    { label: 'Use Cases', href: casesRoute() },
    { label: 'Pricing', href: pricing() },
    { label: 'FAQ', href: faq() },
];

export default function PublicLayout({ children }: { children: ReactNode }) {
    const page = usePage<SharedProps>();
    const { auth } = page.props;
    const user = auth?.user;
    const [open, setOpen] = useState(false);

    return (
        <div className="min-h-svh bg-background text-foreground">
            <header className="sticky top-0 z-40 border-b border-border/50 bg-background/65 shadow-sm shadow-foreground/5 backdrop-blur-2xl supports-[backdrop-filter]:bg-background/45">
                <div className="border-b border-white/10 bg-[linear-gradient(110deg,#000,#27272a,#000)] text-white">
                    <div className="mx-auto flex min-h-10 max-w-7xl items-center justify-between gap-4 px-4 py-2 text-xs md:px-6">
                        <div className="flex min-w-0 items-center gap-3">
                            <span className="rounded-md border border-white/20 bg-white/10 px-2 py-1 font-semibold">
                                Studio
                            </span>
                            <p className="truncate text-white/80">
                                <span className="font-semibold text-white">
                                    AI Content Studio.
                                </span>{' '}
                                One idea to generated post, image concepts,
                                video draft, and downloadable assets.
                            </p>
                        </div>
                        <Link
                            href={security()}
                            className="hidden shrink-0 items-center gap-1 font-medium text-white transition-opacity hover:opacity-70 sm:flex"
                        >
                            Review security
                            <ArrowRight
                                data-icon="inline-end"
                                className="size-3.5"
                            />
                        </Link>
                    </div>
                </div>

                <div className="mx-auto flex min-h-20 max-w-7xl items-center justify-between gap-4 px-4 md:px-6">
                    <Link href={home()} className="flex items-center gap-3">
                        <div className="flex size-10 items-center justify-center rounded-md border border-border/70 bg-background/65 text-xs font-semibold shadow-inner shadow-foreground/10 backdrop-blur-xl">
                            LW
                        </div>
                        <span className="text-lg font-semibold tracking-tight">
                            Letterward AI
                        </span>
                    </Link>

                    <nav className="hidden items-center gap-1 rounded-full border border-border/70 bg-background/45 p-1 shadow-[inset_0_1px_0_color-mix(in_oklch,var(--background),var(--foreground)_14%),0_18px_60px_color-mix(in_oklch,var(--foreground),transparent_92%)] backdrop-blur-2xl md:flex">
                        {navigation.map((item) => (
                            <Button
                                key={item.label}
                                variant="ghost"
                                className="rounded-full text-muted-foreground transition-all duration-200 hover:bg-foreground hover:text-background"
                                asChild
                            >
                                <Link href={item.href}>{item.label}</Link>
                            </Button>
                        ))}
                    </nav>

                    <div className="hidden items-center gap-2 md:flex">
                        <ThemeToggle className="border border-border/70 bg-background/45 text-muted-foreground shadow-sm backdrop-blur-xl hover:bg-muted hover:text-foreground" />
                        <Button
                            variant="ghost"
                            className="rounded-full text-muted-foreground hover:bg-background/70 hover:text-foreground"
                            asChild
                        >
                            <Link href={user ? projectsIndex() : login()}>
                                {user ? 'Open app' : 'Login'}
                            </Link>
                        </Button>
                        <Button
                            className="rounded-full border border-white/20 bg-black px-5 text-white shadow-[0_0_0_1px_rgb(255_255_255/0.18)_inset,0_0_30px_rgb(255_255_255/0.16)] transition-all duration-200 hover:bg-black/90 hover:shadow-[0_0_0_1px_rgb(255_255_255/0.26)_inset,0_0_44px_rgb(255_255_255/0.22)]"
                            asChild
                        >
                            <Link href={user ? projectsIndex() : login()}>
                                {user ? 'Open app' : 'Start Free Trial'}
                                <ArrowRight data-icon="inline-end" />
                            </Link>
                        </Button>
                    </div>

                    <Button
                        variant="ghost"
                        size="icon"
                        className="md:hidden"
                        onClick={() => setOpen((value) => !value)}
                        aria-label="Toggle navigation"
                    >
                        {open ? <X /> : <Menu />}
                    </Button>
                </div>

                <div
                    className={cn(
                        'overflow-hidden border-t bg-background transition-[max-height,opacity] duration-300 md:hidden',
                        open
                            ? 'max-h-[28rem] opacity-100'
                            : 'max-h-0 opacity-0',
                    )}
                >
                    <div className="mx-auto flex max-w-7xl flex-col gap-2 bg-background/75 px-4 py-4 backdrop-blur-xl">
                        {navigation.map((item) => (
                            <Button
                                key={item.label}
                                variant="ghost"
                                className="justify-start rounded-full"
                                asChild
                            >
                                <Link href={item.href}>{item.label}</Link>
                            </Button>
                        ))}
                        <div className="flex items-center gap-2">
                            <ThemeToggle
                                align="start"
                                className="border border-border/70 bg-background/45 text-muted-foreground hover:bg-muted hover:text-foreground"
                            />
                            <Button
                                variant="ghost"
                                className="flex-1 justify-start rounded-full"
                                asChild
                            >
                                <Link href={user ? projectsIndex() : login()}>
                                    {user ? 'Open app' : 'Login'}
                                </Link>
                            </Button>
                        </div>
                        <Button className="justify-start rounded-full" asChild>
                            <Link href={user ? projectsIndex() : login()}>
                                {user ? 'Open app' : 'Start Free Trial'}
                                <ArrowRight data-icon="inline-end" />
                            </Link>
                        </Button>
                    </div>
                </div>
            </header>

            <main>{children}</main>

            <footer className="border-t bg-background">
                <div className="mx-auto grid max-w-7xl gap-10 px-4 py-12 md:grid-cols-[1.5fr_1fr_1fr] md:px-6">
                    <div className="flex flex-col gap-4">
                        <Link href={home()} className="flex items-center gap-3">
                            <div className="flex size-9 items-center justify-center border bg-foreground text-xs font-semibold text-background">
                                LW
                            </div>
                            <span className="text-lg font-semibold">
                                Letterward AI
                            </span>
                        </Link>
                        <p className="max-w-md text-sm leading-6 text-muted-foreground">
                            Letterward AI helps creators, freelancers, and
                            businesses turn campaign ideas into generated posts,
                            image concepts, video drafts, and downloadable
                            assets.
                        </p>
                        <p className="text-sm text-muted-foreground">
                            © {new Date().getFullYear()} Letterward AI. All
                            rights reserved.
                        </p>
                    </div>
                    <div className="flex flex-col gap-3 text-sm">
                        <h3 className="font-semibold">Product</h3>
                        <Link href={features()}>Features</Link>
                        <Link href={casesRoute()}>Use Cases</Link>
                        <Link href={pricing()}>Pricing</Link>
                        <Link href={pricing()}>Pricing</Link>
                    </div>
                    <div className="flex flex-col gap-3 text-sm">
                        <h3 className="font-semibold">Company</h3>
                        <a href="mailto:support@letterwardai.com">Support</a>
                        <Link href={security()}>Security</Link>
                        <Link href={faq()}>FAQ</Link>
                        <Link href={privacyPolicy()}>Privacy Policy</Link>
                        <Link href={terms()}>Terms of Service</Link>
                    </div>
                </div>
            </footer>
        </div>
    );
}
