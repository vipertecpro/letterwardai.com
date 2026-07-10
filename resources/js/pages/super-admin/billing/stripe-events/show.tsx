import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Event = {
    stripe_event_id: string;
    event_type: string;
    status: string;
    payload: unknown;
    error_message?: string | null;
};

export default function StripeEventShow({ event }: { event: Event }) {
    return (
        <>
            <Head title="Stripe Event" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {event.stripe_event_id}
                    </h1>
                    <Button variant="outline" asChild>
                        <Link href="/super-admin/stripe-events">Back</Link>
                    </Button>
                </div>
                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>{event.event_type}</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <p className="text-sm text-muted-foreground">
                            Status: {event.status}
                        </p>
                        {event.error_message && (
                            <p className="text-sm text-destructive">
                                {event.error_message}
                            </p>
                        )}
                        <pre className="max-h-[560px] overflow-auto rounded-lg bg-muted p-4 text-xs">
                            {JSON.stringify(event.payload, null, 2)}
                        </pre>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
