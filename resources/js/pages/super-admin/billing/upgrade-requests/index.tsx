import { Head, router } from '@inertiajs/react';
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

type Page<T> = { data: T[] };
type UpgradeRequest = {
    id: number;
    workspace?: { name: string };
    requester?: { name: string; email: string };
    current_plan?: { name: string } | null;
    requested_plan?: { name: string } | null;
    requested_plan_name?: string | null;
    status: string;
    message?: string | null;
};

export default function UpgradeRequestsIndex({
    upgradeRequests,
}: {
    upgradeRequests: Page<UpgradeRequest>;
}) {
    function setStatus(id: number, status: string) {
        router.patch(`/super-admin/upgrade-requests/${id}`, {
            status,
        });
    }

    return (
        <>
            <Head title="Upgrade Requests" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <h1 className="text-2xl font-semibold tracking-tight">
                    Upgrade Requests
                </h1>
                <Card className="rounded-lg">
                    <CardContent className="pt-6">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Company</TableHead>
                                    <TableHead>Requester</TableHead>
                                    <TableHead>Requested</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {upgradeRequests.data.map((request) => (
                                    <TableRow key={request.id}>
                                        <TableCell>
                                            {request.workspace?.name}
                                        </TableCell>
                                        <TableCell>
                                            {request.requester?.name}
                                        </TableCell>
                                        <TableCell>
                                            {request.requested_plan?.name ??
                                                request.requested_plan_name}
                                        </TableCell>
                                        <TableCell>{request.status}</TableCell>
                                        <TableCell className="flex gap-2">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    setStatus(
                                                        request.id,
                                                        'contacted',
                                                    )
                                                }
                                            >
                                                Contacted
                                            </Button>
                                            <Button
                                                size="sm"
                                                onClick={() =>
                                                    setStatus(
                                                        request.id,
                                                        'completed',
                                                    )
                                                }
                                            >
                                                Complete
                                            </Button>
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
