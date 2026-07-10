import { Head, Link, router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDateTime } from '@/lib/format';

type Page<T> = { data: T[] };
type Event = {
    id: number;
    stripe_event_id: string;
    event_type: string;
    status: string;
    processed_at?: string | null;
    error_message?: string | null;
    created_at: string;
};

export default function StripeEventsIndex({ events }: { events: Page<Event> }) {
    return (
        <>
            <Head title="Stripe Events" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <h1 className="text-2xl font-semibold tracking-tight">
                    Stripe Events
                </h1>
                <Card className="rounded-lg">
                    <CardContent className="pt-6">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Event</TableHead>
                                    <TableHead>Type</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Processed</TableHead>
                                    <TableHead>Error</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {events.data.map((event) => (
                                    <TableRow key={event.id}>
                                        <TableCell>
                                            <Link
                                                className="font-medium underline-offset-4 hover:underline"
                                                href={`/super-admin/stripe-events/${event.id}`}
                                            >
                                                {event.stripe_event_id}
                                            </Link>
                                        </TableCell>
                                        <TableCell>
                                            {event.event_type}
                                        </TableCell>
                                        <TableCell>{event.status}</TableCell>
                                        <TableCell>
                                            {formatDateTime(event.processed_at)}
                                        </TableCell>
                                        <TableCell>
                                            {event.error_message ?? 'None'}
                                        </TableCell>
                                        <TableCell>
                                            {event.status === 'failed' && (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        router.post(
                                                            `/super-admin/stripe-events/${event.id}/retry`,
                                                        )
                                                    }
                                                >
                                                    Retry
                                                </Button>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
