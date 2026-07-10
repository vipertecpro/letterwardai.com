import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    Check,
    FileText,
    LockKeyhole,
    MessageSquareText,
    ShieldCheck,
} from 'lucide-react';
import {
    features as featuresRoute,
    pricing,
    security,
} from '@/actions/App/Http/Controllers/PublicPageController';
import {
    Reveal,
    SpotlightCard,
    StaggerContainer,
    StaggerItem,
} from '@/components/motion';
import { Button } from '@/components/ui/button';
import { pricingPlans } from '@/lib/public-content';
import { cn } from '@/lib/utils';
import { login } from '@/routes';

const heroCards = [
    {
        label: 'Campaign brief',
        title: 'Post, images, video',
        body: 'Start from the campaign idea you are ready to publish.',
    },
    {
        label: 'Asset workflow',
        title: 'Studio assets',
        body: 'Generate a post, images, video, and downloadable assets from one project.',
    },
];

const metrics = [
    {
        value: '3',
        suffix: 'plans',
        label: 'Free Trial, Starter, and Business plans cover creators, freelancers, and growing businesses.',
    },
    {
        value: '4',
        suffix: 'steps',
        label: 'Each project moves from generated post to image concepts, video draft, and downloadable assets.',
    },
    {
        value: '1',
        suffix: 'idea',
        label: 'Campaign work starts with one project brief and stays organized through delivery.',
    },
];

const featureCards = [
    {
        icon: MessageSquareText,
        title: 'AI Content Studio',
        body: 'Create campaign posts, generated images, video, and assets from a focused project brief.',
    },
    {
        icon: FileText,
        title: 'Image Concepts',
        body: 'Generated assets stay tied to the project and campaign direction used to create them.',
    },
    {
        icon: LockKeyhole,
        title: 'Workspace Isolation',
        body: 'Projects, generated posts, images, videos, assets, usage, and settings stay scoped to the company workspace.',
    },
    {
        icon: ShieldCheck,
        title: 'Admin Oversight',
        body: 'Admins manage project access, usage limits, company settings, and workspace activity.',
    },
];

const steps = [
    {
        title: 'Create a project',
        body: 'Add the campaign, channel, tone, and content direction that should drive generated assets.',
    },
    {
        title: 'Generate content',
        body: 'Generate a post, images, and video while the studio stays focused on the project brief.',
    },
    {
        title: 'Review assets',
        body: 'Review the generated post, images, video, and downloadable assets before publishing.',
    },
];

const reviewCards = [
    {
        title: 'Generated post review',
        body: 'The generated post can be reviewed, edited, and regenerated before image and video creation.',
    },
    {
        title: 'Asset workflow',
        body: 'Project status, generated images, selected assets, and downloads stay visible in the workspace.',
    },
    {
        title: 'Security disclosure',
        body: 'It does not currently claim SOC 2, ISO 27001, HIPAA, or PCI certification, so businesses can evaluate fit honestly.',
    },
];

export default function Home() {
    return (
        <div className="bg-background text-foreground">
            <Head title="Letterward AI - AI Content Studio for Campaign Assets">
                <meta
                    name="description"
                    content="Letterward AI helps creators and businesses create campaign posts, images, videos, and downloadable assets inside a focused AI Content Studio."
                />
            </Head>

            <HeroSection />
            <MetricBand />
            <FeatureSection />
            <StepSection />
            <PricingSection />
            <ReviewSection />
            <FinalCta />
        </div>
    );
}

function HeroSection() {
    return (
        <section className="relative overflow-hidden bg-black px-4 pt-16 pb-14 text-white md:px-6 lg:pt-20 lg:pb-20">
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-0"
            >
                <div className="letterward-animated-gradient" />
                <div className="absolute inset-0 bg-[radial-gradient(circle_at_center,rgb(255_255_255/0.08)_1px,transparent_1px)] [background-size:34px_34px] opacity-35" />
                <div className="absolute inset-x-0 bottom-0 h-44 bg-gradient-to-b from-transparent to-background" />
            </div>
            <CircuitBackdrop />

            <div className="relative mx-auto max-w-7xl">
                <Reveal className="mx-auto flex max-w-4xl flex-col items-center text-center">
                    <p className="rounded-full border border-white/15 bg-white/10 px-4 py-2 text-sm font-medium text-white/70 shadow-[inset_0_1px_0_rgb(255_255_255/0.18)] backdrop-blur-xl">
                        AI Content Studio for creators, freelancers, and
                        businesses
                    </p>
                    <h1 className="mt-5 max-w-4xl text-4xl leading-[1.02] font-semibold tracking-tight text-balance md:text-6xl">
                        Turn one idea into a complete campaign.
                    </h1>
                    <p className="mt-5 max-w-2xl text-sm leading-6 text-white/65 md:text-base">
                        Letterward AI creates a generated post, image concepts,
                        a video draft, and downloadable assets from one focused
                        project brief.
                    </p>
                    <div className="mt-7 flex flex-col gap-3 sm:flex-row">
                        <Button
                            size="lg"
                            className="border-white/20 bg-white text-black shadow-[0_0_34px_rgb(255_255_255/0.28)] hover:bg-white/90"
                            asChild
                        >
                            <Link href={login()}>
                                Start Free Trial
                                <ArrowRight data-icon="inline-end" />
                            </Link>
                        </Button>
                        <Button
                            size="lg"
                            variant="outline"
                            className="border-white/15 bg-white/10 text-white backdrop-blur-xl hover:bg-white/15 hover:text-white"
                            asChild
                        >
                            <Link href={security()}>Review Security</Link>
                        </Button>
                    </div>
                </Reveal>

                <Reveal delay={0.12} className="mx-auto mt-10 max-w-6xl">
                    <div className="grid gap-3 md:grid-cols-12">
                        <div className="grid gap-3 md:col-span-3">
                            {heroCards.map((card) => (
                                <div
                                    key={card.title}
                                    className="min-h-36 rounded-lg border border-white/12 bg-white/[0.07] p-4 shadow-[inset_0_1px_0_rgb(255_255_255/0.14)] backdrop-blur-xl"
                                >
                                    <p className="text-xs font-medium text-white/50">
                                        {card.label}
                                    </p>
                                    <h2 className="mt-4 text-xl font-semibold">
                                        {card.title}
                                    </h2>
                                    <p className="mt-3 text-sm leading-6 text-white/60">
                                        {card.body}
                                    </p>
                                </div>
                            ))}
                        </div>

                        <div className="min-h-80 overflow-hidden rounded-lg border border-white/12 bg-white text-black shadow-[0_24px_80px_rgb(255_255_255/0.12)] md:col-span-4">
                            <div className="grid h-full place-items-center p-8">
                                <div className="relative size-56 rounded-full border border-black/20 bg-[radial-gradient(circle_at_center,rgb(0_0_0/0.12),transparent_58%)]">
                                    <div className="absolute inset-7 rounded-full border border-black/20" />
                                    <div className="absolute inset-14 rounded-full border border-black/20" />
                                    <div className="absolute top-1/2 left-1/2 size-16 -translate-x-1/2 -translate-y-1/2 rounded-full bg-black" />
                                    <div className="absolute inset-x-4 top-1/2 h-px bg-black/20" />
                                    <div className="absolute inset-y-4 left-1/2 w-px bg-black/20" />
                                </div>
                            </div>
                        </div>

                        <div className="grid gap-3 md:col-span-5">
                            <div className="grid min-h-36 gap-3 rounded-lg border border-white/12 bg-white/[0.07] p-4 shadow-[inset_0_1px_0_rgb(255_255_255/0.14)] backdrop-blur-xl md:grid-cols-[0.8fr_1fr]">
                                <div>
                                    <p className="text-xs font-medium text-white/50">
                                        Studio workflow
                                    </p>
                                    <p className="mt-4 text-4xl font-semibold">
                                        100%
                                    </p>
                                    <p className="mt-2 text-sm leading-6 text-white/60">
                                        Built around campaign projects, not
                                        scattered one-off requests.
                                    </p>
                                </div>
                                <div className="rounded-md border border-white/12 bg-white/10 p-3 backdrop-blur-xl">
                                    <div className="mb-3 h-2 w-20 rounded-full bg-white" />
                                    <div className="grid gap-2">
                                        <div className="h-2 rounded-full bg-white/20" />
                                        <div className="h-2 w-5/6 rounded-full bg-white/20" />
                                        <div className="h-2 w-2/3 rounded-full bg-white/20" />
                                    </div>
                                    <div className="mt-5 rounded-md bg-white/10 p-3 text-xs text-white/60">
                                        Asset: Campaign image concept, selected
                                    </div>
                                </div>
                            </div>

                            <div className="grid gap-3 md:grid-cols-2">
                                <div className="rounded-lg border border-white/12 bg-white/[0.07] p-4 shadow-[inset_0_1px_0_rgb(255_255_255/0.14)] backdrop-blur-xl">
                                    <p className="text-xs font-medium text-white/50">
                                        AI Content Studio
                                    </p>
                                    <p className="mt-4 text-lg font-semibold">
                                        Generated asset workflow
                                    </p>
                                    <div className="mt-4 flex -space-x-2">
                                        {['HR', 'Ops', 'Risk'].map((label) => (
                                            <div
                                                key={label}
                                                className="grid size-9 place-items-center rounded-full border border-white/12 bg-white/10 text-[10px] font-semibold backdrop-blur-xl"
                                            >
                                                {label}
                                            </div>
                                        ))}
                                    </div>
                                </div>
                                <div className="rounded-lg border border-white/12 bg-white/[0.07] p-4 shadow-[inset_0_1px_0_rgb(255_255_255/0.14)] backdrop-blur-xl">
                                    <p className="text-xs font-medium text-white/50">
                                        Review posture
                                    </p>
                                    <p className="mt-4 text-lg font-semibold">
                                        Clear workflow, no overstated claims.
                                    </p>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        className="mt-5 border-white/15 bg-white/10 text-white hover:bg-white/15 hover:text-white"
                                        asChild
                                    >
                                        <Link href={security()}>
                                            Security
                                            <ArrowRight data-icon="inline-end" />
                                        </Link>
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </div>
                </Reveal>
            </div>
        </section>
    );
}

function MetricBand() {
    return (
        <section className="border-y bg-muted/30 px-4 py-12 md:px-6">
            <div className="mx-auto grid max-w-7xl gap-6 md:grid-cols-3">
                {metrics.map((metric) => (
                    <div
                        key={metric.label}
                        className="border-b pb-6 md:border-r md:border-b-0 md:pr-8 md:last:border-r-0"
                    >
                        <p className="text-5xl font-semibold tracking-tight md:text-6xl">
                            {metric.value}
                            <span className="align-super text-lg">
                                {metric.suffix}
                            </span>
                        </p>
                        <p className="mt-4 max-w-xs text-sm leading-6 text-muted-foreground">
                            {metric.label}
                        </p>
                    </div>
                ))}
            </div>
        </section>
    );
}

function FeatureSection() {
    return (
        <section className="px-4 py-16 md:px-6 lg:py-24">
            <div className="mx-auto max-w-7xl">
                <div className="grid gap-10 lg:grid-cols-[0.82fr_1.18fr]">
                    <Reveal>
                        <p className="text-sm font-medium text-muted-foreground">
                            Features to support review-ready work
                        </p>
                        <h2 className="mt-3 text-3xl font-semibold tracking-tight text-balance md:text-4xl">
                            Focused tools for creating, reviewing, and
                            downloading campaign assets.
                        </h2>
                    </Reveal>
                    <Reveal
                        delay={0.08}
                        direction="left"
                        className="text-sm leading-6 text-muted-foreground"
                    >
                        Letterward AI focuses on the workflow creators and
                        businesses need now: project briefs, generated posts,
                        image concepts, video drafts, and downloadable assets.
                    </Reveal>
                </div>

                <StaggerContainer className="mt-10 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    {featureCards.map((feature) => {
                        const Icon = feature.icon;

                        return (
                            <StaggerItem key={feature.title} className="h-full">
                                <SpotlightCard className="h-full rounded-lg p-5">
                                    <div className="grid size-10 place-items-center rounded-md border bg-background">
                                        <Icon />
                                    </div>
                                    <h3 className="mt-6 text-lg font-semibold">
                                        {feature.title}
                                    </h3>
                                    <p className="mt-3 text-sm leading-6 text-muted-foreground">
                                        {feature.body}
                                    </p>
                                </SpotlightCard>
                            </StaggerItem>
                        );
                    })}
                </StaggerContainer>
            </div>
        </section>
    );
}

function StepSection() {
    return (
        <section className="border-y bg-muted/25 px-4 py-16 md:px-6 lg:py-24">
            <div className="mx-auto max-w-7xl">
                <Reveal className="mx-auto max-w-3xl text-center">
                    <p className="text-sm font-medium text-muted-foreground">
                        Get started in three steps
                    </p>
                    <h2 className="mt-3 text-3xl font-semibold tracking-tight text-balance md:text-4xl">
                        A simple path from campaign idea to downloadable assets.
                    </h2>
                </Reveal>

                <StaggerContainer className="mt-10 grid gap-4 md:grid-cols-3">
                    {steps.map((step, index) => (
                        <StaggerItem key={step.title}>
                            <div className="min-h-64 rounded-lg border bg-card p-5">
                                <div className="flex items-center justify-between gap-4">
                                    <span className="rounded-full border px-3 py-1 text-xs text-muted-foreground">
                                        Step {index + 1}
                                    </span>
                                    <span className="text-sm text-muted-foreground">
                                        0{index + 1}
                                    </span>
                                </div>
                                <div className="mt-8 h-20 rounded-md border bg-muted/40 p-3">
                                    <div className="h-2 w-20 rounded-full bg-foreground/70" />
                                    <div className="mt-4 grid gap-2">
                                        <div className="h-2 rounded-full bg-foreground/15" />
                                        <div className="h-2 w-2/3 rounded-full bg-foreground/15" />
                                    </div>
                                </div>
                                <h3 className="mt-8 text-lg font-semibold">
                                    {step.title}
                                </h3>
                                <p className="mt-3 text-sm leading-6 text-muted-foreground">
                                    {step.body}
                                </p>
                            </div>
                        </StaggerItem>
                    ))}
                </StaggerContainer>
            </div>
        </section>
    );
}

function PricingSection() {
    return (
        <section className="px-4 py-16 md:px-6 lg:py-24">
            <div className="mx-auto max-w-7xl">
                <Reveal className="mx-auto max-w-3xl text-center">
                    <p className="text-sm font-medium text-muted-foreground">
                        Simple pricing
                    </p>
                    <h2 className="mt-3 text-3xl font-semibold tracking-tight text-balance md:text-4xl">
                        Choose a plan for your AI Content Studio.
                    </h2>
                    <p className="mt-4 text-sm leading-6 text-muted-foreground">
                        Start with a free trial, then choose Starter or Business
                        when your campaign output grows.
                    </p>
                </Reveal>

                <div className="mt-10 grid gap-4 lg:grid-cols-3">
                    {pricingPlans.map((plan) => (
                        <SpotlightCard
                            key={plan.id}
                            className="flex min-h-[34rem] flex-col rounded-lg p-5 data-[featured=true]:bg-foreground data-[featured=true]:text-background"
                            data-featured={plan.popular ? 'true' : undefined}
                        >
                            <div className="flex items-start justify-between gap-4">
                                <div>
                                    <h3 className="text-lg font-semibold">
                                        {plan.name}
                                    </h3>
                                    <p
                                        className={cn(
                                            'mt-2 text-sm leading-6',
                                            plan.popular
                                                ? 'text-background/70'
                                                : 'text-muted-foreground',
                                        )}
                                    >
                                        {plan.description}
                                    </p>
                                </div>
                                {plan.popular && (
                                    <span className="rounded-full border border-background/20 px-2 py-1 text-xs">
                                        Popular
                                    </span>
                                )}
                            </div>
                            <p className="mt-8 text-4xl font-semibold tracking-tight">
                                {plan.price}
                            </p>
                            <Button
                                className="mt-6"
                                variant={plan.popular ? 'secondary' : 'default'}
                                asChild
                            >
                                <Link href={pricing()}>{plan.cta}</Link>
                            </Button>
                            <ul className="mt-8 flex flex-col gap-3 text-sm">
                                {plan.features.slice(0, 7).map((feature) => (
                                    <li key={feature} className="flex gap-2">
                                        <Check />
                                        <span>{feature}</span>
                                    </li>
                                ))}
                            </ul>
                        </SpotlightCard>
                    ))}
                </div>

                <div className="mt-5 rounded-lg bg-foreground p-5 text-background md:flex md:items-center md:justify-between md:gap-6">
                    <div>
                        <h3 className="text-lg font-semibold">
                            Need a larger studio rollout?
                        </h3>
                        <p className="mt-2 text-sm text-background/70">
                            Growing businesses can discuss onboarding, workspace
                            setup, asset volume, and implementation
                            requirements.
                        </p>
                    </div>
                    <Button
                        className="mt-5 md:mt-0"
                        variant="secondary"
                        asChild
                    >
                        <Link href={pricing()}>View Pricing</Link>
                    </Button>
                </div>
            </div>
        </section>
    );
}

function ReviewSection() {
    return (
        <section className="border-y bg-muted/25 px-4 py-16 md:px-6 lg:py-24">
            <div className="mx-auto max-w-7xl">
                <div className="grid gap-8 lg:grid-cols-[0.8fr_1.2fr] lg:items-end">
                    <Reveal>
                        <p className="text-sm font-medium text-muted-foreground">
                            What you can review
                        </p>
                        <h2 className="mt-3 text-3xl font-semibold tracking-tight text-balance md:text-4xl">
                            Clear review before publishing.
                        </h2>
                    </Reveal>
                    <Reveal
                        delay={0.08}
                        direction="left"
                        className="text-sm leading-6 text-muted-foreground"
                    >
                        The product keeps review surfaces close to the workflow:
                        generated post, image concepts, video draft, downloads,
                        and honest security disclosures.
                    </Reveal>
                </div>

                <StaggerContainer className="mt-10 grid gap-4 md:grid-cols-3">
                    {reviewCards.map((card) => (
                        <StaggerItem key={card.title}>
                            <div className="min-h-52 rounded-lg border bg-card p-5">
                                <div className="mb-8 h-px w-12 bg-foreground" />
                                <h3 className="text-lg font-semibold">
                                    {card.title}
                                </h3>
                                <p className="mt-3 text-sm leading-6 text-muted-foreground">
                                    {card.body}
                                </p>
                            </div>
                        </StaggerItem>
                    ))}
                </StaggerContainer>
            </div>
        </section>
    );
}

function FinalCta() {
    return (
        <section className="px-4 py-16 md:px-6 lg:py-24">
            <Reveal className="relative mx-auto max-w-7xl overflow-hidden rounded-lg border bg-card px-6 py-16 text-center">
                <CircuitBackdrop />
                <div className="relative mx-auto max-w-2xl">
                    <h2 className="text-3xl font-semibold tracking-tight text-balance md:text-4xl">
                        Ready to evaluate AI Content Studio?
                    </h2>
                    <p className="mt-4 text-sm leading-6 text-muted-foreground">
                        Start with the campaign assets your next project needs.
                    </p>
                    <div className="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
                        <Button asChild>
                            <Link href={login()}>
                                Start Free Trial
                                <ArrowRight data-icon="inline-end" />
                            </Link>
                        </Button>
                        <Button variant="outline" asChild>
                            <Link href={featuresRoute()}>Explore Features</Link>
                        </Button>
                        <Button variant="ghost" asChild>
                            <Link href={pricing()}>Pricing</Link>
                        </Button>
                    </div>
                </div>
            </Reveal>
        </section>
    );
}

function CircuitBackdrop() {
    return (
        <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-0 opacity-55"
        >
            <div className="absolute inset-x-0 top-12 mx-auto h-80 max-w-6xl bg-[linear-gradient(to_right,var(--border)_1px,transparent_1px),linear-gradient(to_bottom,var(--border)_1px,transparent_1px)] [mask-image:radial-gradient(ellipse_at_center,black,transparent_72%)] bg-[size:5rem_5rem]" />
        </div>
    );
}
