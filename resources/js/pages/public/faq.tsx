import { Head, Link } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { pricing } from '@/actions/App/Http/Controllers/PublicPageController';
import {
    AnimatedBorder,
    StaggerContainer,
    StaggerItem,
} from '@/components/motion';
import { SectionHeading } from '@/components/public/section-heading';
import { Button } from '@/components/ui/button';
import { faqs } from '@/lib/public-content';

export default function Faq() {
    return (
        <>
            <Head title="FAQ">
                <meta
                    name="description"
                    content="Common details about Letterward AI, AI Content Studio projects, generated assets, customization, and security boundaries."
                />
            </Head>

            <section className="px-4 py-20 md:px-6">
                <div className="mx-auto max-w-4xl">
                    <SectionHeading
                        eyebrow="FAQ"
                        title="Common details about Letterward AI."
                        description="Clear product details for businesses evaluating Letterward AI for campaign content production."
                    />
                    <StaggerContainer className="mt-12 grid gap-4">
                        {faqs.map((faq) => (
                            <StaggerItem
                                key={faq.question}
                                className="letterward-surface-card letterward-card-motion p-6"
                            >
                                <details className="group">
                                    <summary className="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold">
                                        <span>{faq.question}</span>
                                        <ChevronDown className="size-4 text-muted-foreground transition-transform duration-200 group-open:rotate-180" />
                                    </summary>
                                    <p className="mt-3 text-sm leading-6 text-muted-foreground">
                                        {faq.answer}
                                    </p>
                                </details>
                            </StaggerItem>
                        ))}
                    </StaggerContainer>
                    <AnimatedBorder className="letterward-scroll-reveal mt-10 bg-card p-6 text-center">
                        <h2 className="text-xl font-semibold">
                            Still evaluating a business use case?
                        </h2>
                        <p className="mt-3 text-sm text-muted-foreground">
                            Review the current Free Trial, Starter, and Business
                            plans for your campaign workflow.
                        </p>
                        <Button className="mt-6" asChild>
                            <Link href={pricing()}>View Pricing</Link>
                        </Button>
                    </AnimatedBorder>
                </div>
            </section>
        </>
    );
}
