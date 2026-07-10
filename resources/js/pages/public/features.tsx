import { Head, Link } from '@inertiajs/react';
import { pricing } from '@/actions/App/Http/Controllers/PublicPageController';
import {
    Reveal,
    SpotlightCard,
    StaggerContainer,
    StaggerItem,
} from '@/components/motion';
import { SectionHeading } from '@/components/public/section-heading';
import { Button } from '@/components/ui/button';
import { features } from '@/lib/public-content';

export default function Features() {
    return (
        <>
            <Head title="Features">
                <meta
                    name="description"
                    content="Explore Letterward AI features for campaign projects, generated posts, generated images, generated video, asset downloads, usage tracking, and admin controls."
                />
            </Head>

            <section className="px-4 py-20 md:px-6">
                <div className="mx-auto max-w-7xl">
                    <SectionHeading
                        eyebrow="Features"
                        title="AI Content Studio features for campaign businesses."
                        description="Letterward AI turns campaign ideas into a controlled workflow for generated posts, images, video, and downloadable assets."
                    />
                    <StaggerContainer className="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                        {features.map((feature) => (
                            <StaggerItem key={feature.title} className="h-full">
                                <SpotlightCard className="h-full p-5">
                                    <h3 className="text-lg font-semibold">
                                        {feature.title}
                                    </h3>
                                    <p className="mt-3 text-sm leading-6 text-muted-foreground">
                                        {feature.description}
                                    </p>
                                    <p className="mt-4 text-sm font-medium">
                                        {feature.benefit}
                                    </p>
                                </SpotlightCard>
                            </StaggerItem>
                        ))}
                    </StaggerContainer>
                </div>
            </section>

            <section className="border-t bg-muted/35 px-4 py-20 md:px-6">
                <Reveal className="mx-auto flex max-w-4xl flex-col items-center gap-6 text-center">
                    <h2 className="text-3xl font-semibold tracking-tight">
                        Turn campaign ideas into generated assets.
                    </h2>
                    <p className="text-muted-foreground">
                        Letterward AI provides AI-assisted content generation
                        for businesses that need posts, images, videos, and
                        assets in one workspace. Users should verify important
                        outputs before publishing.
                    </p>
                    <Button asChild>
                        <Link href={pricing()}>View Pricing</Link>
                    </Button>
                </Reveal>
            </section>
        </>
    );
}
