import { Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

type Props = {
    title: string;
    description: string;
    sections?: {
        heading: string;
        body: string;
    }[];
};

export default function Legal({ title, description, sections = [] }: Props) {
    const titleWords = title.split(' ');

    return (
        <>
            <Head title={title}>
                <meta name="description" content={description} />
            </Head>

            <section className="px-4 py-16 md:px-6">
                <div className="mx-auto max-w-3xl">
                    <h1
                        className="letterward-kinetic-title mt-4 overflow-hidden text-4xl font-semibold tracking-tight"
                        aria-label={title}
                    >
                        <span className="sr-only">{title}</span>
                        {titleWords.map((word, index) => (
                            <span
                                key={`${word}-${index}`}
                                aria-hidden="true"
                                className="letterward-title-word inline-block"
                            >
                                {index < titleWords.length - 1
                                    ? `${word} `
                                    : word}
                            </span>
                        ))}
                    </h1>
                    <p className="letterward-scroll-reveal mt-6 leading-7 text-muted-foreground">
                        {description}
                    </p>
                    <div className="mt-10 grid gap-8">
                        {sections.map((section) => (
                            <section
                                key={section.heading}
                                className="letterward-scroll-reveal"
                            >
                                <h2 className="text-lg font-semibold">
                                    {section.heading}
                                </h2>
                                <p className="mt-3 leading-7 text-muted-foreground">
                                    {section.body}
                                </p>
                            </section>
                        ))}
                    </div>
                    <div className="letterward-surface-card letterward-scroll-reveal mt-10 p-6">
                        <h2 className="text-lg font-semibold">
                            Important notice
                        </h2>
                        <p className="mt-3 text-sm leading-6 text-muted-foreground">
                            Letterward AI provides AI-assisted content
                            generation. Letterward AI does not replace legal,
                            financial, compliance, or professional advice. Users
                            should verify important outputs before making
                            business decisions.
                        </p>
                    </div>
                    <Button className="letterward-scroll-reveal mt-8" asChild>
                        <a href="mailto:support@letterwardai.com">
                            Email Letterward AI Support
                        </a>
                    </Button>
                </div>
            </section>
        </>
    );
}
