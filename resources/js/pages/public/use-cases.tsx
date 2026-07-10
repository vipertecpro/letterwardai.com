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
import { useCases } from '@/lib/public-content';

export default function UseCases() {
    return (
        <>
            <Head title="Use Cases">
                <meta
                    name="description"
                    content="See how marketing, support, operations, sales, agencies, and consultants can use Letterward AI for campaign posts, generated images, generated video, and downloadable assets."
                />
            </Head>

            <section className="px-4 py-20 md:px-6">
                <div className="mx-auto max-w-7xl">
                    <SectionHeading
                        eyebrow="Use Cases"
                        title="Letterward AI helps businesses create campaign assets from projects."
                        description="Each workspace can support a specific department, client, or business workflow while keeping generated assets organized by project."
                    />
                    <StaggerContainer className="mt-12 grid gap-6 lg:grid-cols-2">
                        {useCases.map((useCase) => (
                            <StaggerItem key={useCase.title} className="h-full">
                                <SpotlightCard className="h-full p-5">
                                    <p className="text-sm font-medium text-muted-foreground">
                                        {useCase.audience}
                                    </p>
                                    <h2 className="mt-2 text-xl font-semibold">
                                        {useCase.title}
                                    </h2>
                                    <div className="mt-5 grid gap-4 text-sm leading-6 text-muted-foreground">
                                        <p>
                                            <span className="font-medium text-foreground">
                                                Problem:
                                            </span>{' '}
                                            {useCase.problem}
                                        </p>
                                        <p>
                                            <span className="font-medium text-foreground">
                                                How Letterward AI helps:
                                            </span>{' '}
                                            {useCase.solution}
                                        </p>
                                    </div>
                                    <div className="mt-6 border bg-muted/60 p-4">
                                        <p className="text-sm font-medium">
                                            Example project questions
                                        </p>
                                        <ul className="mt-3 grid gap-2 text-sm text-muted-foreground">
                                            {useCase.examples.map((example) => (
                                                <li key={example}>{example}</li>
                                            ))}
                                        </ul>
                                    </div>
                                </SpotlightCard>
                            </StaggerItem>
                        ))}
                    </StaggerContainer>
                </div>
            </section>

            <section className="border-t bg-muted/35 px-4 py-20 md:px-6">
                <Reveal className="mx-auto flex max-w-4xl flex-col items-center gap-6 text-center">
                    <h2 className="text-3xl font-semibold tracking-tight">
                        Built for practical content workflows, not generic AI
                        request boxes.
                    </h2>
                    <p className="text-muted-foreground">
                        Campaign assets stay organized with company-level data
                        isolation, review workflows, usage tracking, and admin
                        controls.
                    </p>
                    <Button asChild>
                        <Link href={pricing()}>View Pricing</Link>
                    </Button>
                </Reveal>
            </section>
        </>
    );
}
