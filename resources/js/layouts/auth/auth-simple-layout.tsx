import { Link } from '@inertiajs/react';
import { ShieldCheck, Sparkles } from 'lucide-react';
import { Reveal, StaggerContainer, StaggerItem } from '@/components/motion';
import { ThemeToggle } from '@/components/theme-toggle';
import { Badge } from '@/components/ui/badge';
import { Separator } from '@/components/ui/separator';
import { home } from '@/routes/public';
import type { AuthLayoutProps } from '@/types';

const companyHighlights = [
    'Generated post to assets',
    'Image concepts and video drafts',
    'Workspace-isolated projects',
];

const platformHighlights = [
    'Platform operations only',
    'Company data boundaries',
    'Billing and studio controls',
];

export default function AuthSimpleLayout({
    children,
    title = '',
    description = '',
}: AuthLayoutProps) {
    const isSuperAdmin = title.toLowerCase().includes('super admin');
    const highlights = isSuperAdmin ? platformHighlights : companyHighlights;
    const eyebrow = isSuperAdmin
        ? 'Restricted platform access'
        : 'AI Content Studio workspace';
    const sideTitle = isSuperAdmin
        ? 'Operate Letterward AI with platform-level controls.'
        : 'Create campaign content from the ideas your team is ready to publish.';
    const sideDescription = isSuperAdmin
        ? 'This entrance is reserved for Letterward AI platform administrators managing companies, usage, billing, studio settings, and operational review.'
        : 'Letterward AI keeps campaigns, generated posts, images, videos, and downloadable assets organized in one focused studio.';
    const footerText = isSuperAdmin
        ? 'Super admin sessions are separated from company workspaces.'
        : 'AI-powered campaign assets from approved project briefs.';
    const LogoIcon = isSuperAdmin ? ShieldCheck : Sparkles;

    return (
        <div className="grid min-h-svh bg-background text-foreground lg:grid-cols-[1.03fr_0.97fr]">
            <aside className="relative hidden min-h-svh overflow-hidden border-r bg-foreground text-background lg:flex lg:flex-col lg:justify-between lg:p-10">
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 opacity-35"
                >
                    <div
                        className="letterward-animated-gradient"
                        data-variant="auth"
                    />
                    <div className="absolute inset-x-0 top-20 mx-auto h-[28rem] max-w-3xl bg-[linear-gradient(to_right,var(--background)_1px,transparent_1px),linear-gradient(to_bottom,var(--background)_1px,transparent_1px)] [mask-image:radial-gradient(ellipse_at_center,black,transparent_72%)] bg-[size:5rem_5rem]" />
                </div>

                <Link
                    href={home()}
                    className="relative flex items-center gap-3"
                >
                    <div className="grid size-10 place-items-center rounded-md border border-background/15 bg-background text-sm font-semibold text-foreground">
                        LW
                    </div>
                    <div>
                        <div className="text-lg font-semibold">
                            Letterward AI
                        </div>
                        <div className="text-sm text-background/60">
                            {isSuperAdmin
                                ? 'Platform Console'
                                : 'Content Studio'}
                        </div>
                    </div>
                </Link>

                <div className="relative max-w-xl">
                    <Badge
                        variant="outline"
                        className="border-background/15 bg-background/5 text-background/70"
                    >
                        {eyebrow}
                    </Badge>
                    <h1 className="mt-6 text-4xl leading-tight font-semibold tracking-tight text-balance">
                        {sideTitle}
                    </h1>
                    <p className="mt-5 text-base leading-7 text-background/65">
                        {sideDescription}
                    </p>

                    <StaggerContainer className="mt-8 grid gap-3">
                        {highlights.map((item) => (
                            <StaggerItem
                                key={item}
                                className="flex items-center gap-3 rounded-lg border border-background/10 bg-background/[0.04] p-4 text-sm text-background/80"
                            >
                                <LogoIcon />
                                {item}
                            </StaggerItem>
                        ))}
                    </StaggerContainer>

                    <div className="mt-8 rounded-lg border border-background/10 bg-background/[0.04] p-5">
                        <div className="flex items-start justify-between gap-6">
                            <div>
                                <p className="text-xs font-medium text-background/50">
                                    {isSuperAdmin
                                        ? 'Access boundary'
                                        : 'Studio workflow'}
                                </p>
                                <p className="mt-3 text-2xl font-semibold">
                                    {isSuperAdmin
                                        ? 'Platform'
                                        : 'Campaign Assets'}
                                </p>
                            </div>
                            <div className="grid size-16 place-items-center rounded-full border border-background/15">
                                <LogoIcon />
                            </div>
                        </div>
                        <Separator className="my-5 bg-background/10" />
                        <p className="text-sm leading-6 text-background/60">
                            {isSuperAdmin
                                ? 'Use this route only for platform-level administration. Company users should sign in through the workspace login.'
                                : 'Projects are designed to keep generated posts, image concepts, video drafts, and downloadable assets tied to one campaign brief.'}
                        </p>
                    </div>
                </div>

                <p className="relative text-xs text-background/45">
                    {footerText}
                </p>
            </aside>

            <section className="relative flex min-h-svh items-center justify-center overflow-hidden p-6 md:p-10">
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-x-0 top-0 h-72 bg-[linear-gradient(to_right,var(--border)_1px,transparent_1px),linear-gradient(to_bottom,var(--border)_1px,transparent_1px)] [mask-image:radial-gradient(ellipse_at_top,black,transparent_72%)] bg-[size:4rem_4rem] opacity-45"
                />
                <div
                    aria-hidden="true"
                    className="letterward-animated-gradient"
                    data-variant="auth-panel"
                />

                <ThemeToggle className="absolute top-5 right-5 border border-border bg-background text-muted-foreground hover:bg-muted hover:text-foreground" />

                <Reveal className="relative w-full max-w-md">
                    <div className="mb-8 flex flex-col gap-2 text-left">
                        <Link
                            href={home()}
                            className="mb-6 flex items-center gap-3"
                        >
                            <div className="grid size-9 place-items-center rounded-md bg-foreground text-xs font-semibold text-background">
                                LW
                            </div>
                            <span className="text-lg font-semibold">
                                Letterward AI
                            </span>
                        </Link>
                        <Badge variant="outline" className="mb-2 w-fit">
                            {isSuperAdmin ? 'Super Admin' : 'Company Workspace'}
                        </Badge>
                        <h1 className="text-3xl leading-tight font-semibold tracking-tight">
                            {title}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    <div className="rounded-xl border bg-card p-5 shadow-sm md:p-6">
                        {children}
                    </div>
                </Reveal>
            </section>
        </div>
    );
}
