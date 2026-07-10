import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, Home } from 'lucide-react';
import { home } from '@/actions/App/Http/Controllers/PublicPageController';
import { Button } from '@/components/ui/button';

const copy: Record<number, { title: string; description: string }> = {
    403: {
        title: 'Access restricted',
        description: 'You do not have permission to access this page.',
    },
    404: {
        title: 'Page not found',
        description: 'The page or record you requested could not be found.',
    },
    419: {
        title: 'Session expired',
        description: 'Your session has expired. Please sign in again.',
    },
    429: {
        title: 'Too many requests',
        description: 'Too many requests. Please try again shortly.',
    },
    500: {
        title: 'Something went wrong',
        description:
            'Something went wrong. Please try again or contact support.',
    },
    503: {
        title: 'Service unavailable',
        description:
            'Letterward AI is unavailable right now. Please try again shortly.',
    },
};

export default function ErrorPage({ status }: { status: number }) {
    const content = copy[status] ?? copy[500];

    return (
        <>
            <Head title={`${status} ${content.title}`} />

            <section className="flex min-h-[70svh] items-center px-4 py-16 md:px-6">
                <div className="mx-auto max-w-xl text-center">
                    <AlertTriangle className="mx-auto size-10 text-muted-foreground" />
                    <p className="mt-6 text-sm font-medium text-muted-foreground">
                        Error {status}
                    </p>
                    <h1 className="mt-3 text-4xl font-semibold tracking-tight">
                        {content.title}
                    </h1>
                    <p className="mt-4 leading-7 text-muted-foreground">
                        {content.description}
                    </p>
                    <Button className="mt-8" asChild>
                        <Link href={home()}>
                            <Home />
                            Go home
                        </Link>
                    </Button>
                </div>
            </section>
        </>
    );
}
