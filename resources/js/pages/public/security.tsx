import { Head } from '@inertiajs/react';
import {
    Reveal,
    SpotlightCard,
    StaggerContainer,
    StaggerItem,
} from '@/components/motion';
import { Button } from '@/components/ui/button';

const controls = [
    {
        title: 'Workspace data isolation',
        description:
            'Company projects, generated assets, usage records, billing records, and settings are scoped to the workspace that owns them.',
    },
    {
        title: 'Project asset storage',
        description:
            'Generated assets are exposed only through authorized application flows and project download actions.',
    },
    {
        title: 'Role-based access',
        description:
            'Company admins manage billing, settings, projects, and workspace access.',
    },
    {
        title: 'Focused asset workflow',
        description:
            'Letterward AI keeps normal users focused on projects, generated posts, generated images, generated video, and downloads.',
    },
    {
        title: 'Verified billing workflows',
        description:
            'Card payments are handled through Stripe. Subscription updates are confirmed by verified server-side webhooks.',
    },
    {
        title: 'Audit logging',
        description:
            'Important workspace and billing actions create audit records with user, workspace, entity, IP address, and timestamp context.',
    },
];

export default function Security() {
    return (
        <>
            <Head title="Security">
                <meta
                    name="description"
                    content="How Letterward AI protects company workspaces, campaign projects, generated assets, AI usage, and billing workflows."
                />
            </Head>

            <section className="px-4 py-16 md:px-6 lg:py-24">
                <div className="mx-auto max-w-7xl">
                    <Reveal className="max-w-3xl">
                        <p className="text-sm font-medium text-muted-foreground">
                            Security
                        </p>
                        <h1 className="mt-4 text-4xl font-semibold tracking-tight text-balance md:text-5xl">
                            Security boundaries for company content workflows.
                        </h1>
                        <p className="mt-5 text-lg leading-8 text-muted-foreground">
                            Letterward AI is built for organizations with
                            internal data treatment rules and review needs. The
                            platform focuses on private workspaces, generated
                            assets, and practical administrative oversight.
                        </p>
                    </Reveal>

                    <StaggerContainer className="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        {controls.map((control) => (
                            <StaggerItem key={control.title} className="h-full">
                                <SpotlightCard className="h-full p-5">
                                    <h2 className="text-lg font-semibold">
                                        {control.title}
                                    </h2>
                                    <p className="mt-3 text-sm leading-6 text-muted-foreground">
                                        {control.description}
                                    </p>
                                </SpotlightCard>
                            </StaggerItem>
                        ))}
                    </StaggerContainer>

                    <Reveal className="mt-12 max-w-3xl border bg-muted/30 p-6">
                        <h2 className="text-lg font-semibold">
                            Current compliance status
                        </h2>
                        <p className="mt-3 text-sm leading-6 text-muted-foreground">
                            Letterward AI does not currently claim SOC 2, ISO
                            27001, HIPAA, PCI certification, or other formal
                            security attestations. Businesses should review
                            their own requirements before using highly sensitive
                            campaign material.
                        </p>
                    </Reveal>

                    <Button className="mt-8" asChild>
                        <a href="mailto:support@letterwardai.com">
                            Email Letterward AI Support
                        </a>
                    </Button>
                </div>
            </section>
        </>
    );
}
