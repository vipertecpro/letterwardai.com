import { Head } from '@inertiajs/react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDateTime } from '@/lib/format';
import type { PaginatedData } from '@/types/letterward';

type Log = {
    id: number;
    company?: string | null;
    user?: string | null;
    question: string;
    question_preview: string;
    model?: string | null;
    status: string;
    response_time_ms?: number | null;
    error_message?: string | null;
    created_at: string;
};

type Props = {
    logs: PaginatedData<Log>;
};

export default function AiUsageLogsIndex({ logs }: Props) {
    return (
        <>
            <Head title="Generation Logs" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Generation Logs
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Review generation prompt metadata, model usage, status,
                        and latency without exposing sensitive workspace
                        context.
                    </p>
                </div>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Requests</CardTitle>
                        <CardDescription>
                            Latest generation requests across all companies.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Company</TableHead>
                                    <TableHead>User</TableHead>
                                    <TableHead>Prompt</TableHead>
                                    <TableHead>Model</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Latency</TableHead>
                                    <TableHead>Created</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {logs.data.map((log) => (
                                    <Dialog key={log.id}>
                                        <DialogTrigger asChild>
                                            <TableRow className="cursor-pointer">
                                                <TableCell>
                                                    {log.company ?? 'None'}
                                                </TableCell>
                                                <TableCell>
                                                    {log.user ?? 'System'}
                                                </TableCell>
                                                <TableCell className="max-w-md truncate">
                                                    {log.question_preview}
                                                </TableCell>
                                                <TableCell>
                                                    {log.model ?? 'Default'}
                                                </TableCell>
                                                <TableCell>
                                                    {log.status}
                                                </TableCell>
                                                <TableCell>
                                                    {log.response_time_ms
                                                        ? `${log.response_time_ms} ms`
                                                        : 'Not tracked'}
                                                </TableCell>
                                                <TableCell>
                                                    {formatDateTime(
                                                        log.created_at,
                                                    )}
                                                </TableCell>
                                            </TableRow>
                                        </DialogTrigger>
                                        <AiLogDetails log={log} />
                                    </Dialog>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function AiLogDetails({ log }: { log: Log }) {
    return (
        <DialogContent className="sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>Generation request details</DialogTitle>
                <DialogDescription>
                    Full log content is redacted before it reaches this page.
                </DialogDescription>
            </DialogHeader>
            <div className="grid gap-4">
                <div className="grid gap-2 rounded-md border p-3 text-xs sm:grid-cols-2">
                    <LogMeta label="Company" value={log.company ?? 'None'} />
                    <LogMeta label="User" value={log.user ?? 'System'} />
                    <LogMeta label="Model" value={log.model ?? 'Default'} />
                    <LogMeta label="Status" value={log.status} />
                    <LogMeta
                        label="Latency"
                        value={
                            log.response_time_ms
                                ? `${log.response_time_ms} ms`
                                : 'Not tracked'
                        }
                    />
                    <LogMeta
                        label="Created"
                        value={formatDateTime(log.created_at)}
                    />
                </div>
                <LogBlock label="Prompt" value={log.question} />
                {log.error_message ? (
                    <LogBlock label="Error" value={log.error_message} />
                ) : null}
            </div>
        </DialogContent>
    );
}

function LogMeta({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <p className="font-medium">{label}</p>
            <p className="text-muted-foreground">{value}</p>
        </div>
    );
}

function LogBlock({ label, value }: { label: string; value: string }) {
    return (
        <div className="grid gap-2">
            <p className="text-xs font-medium">{label}</p>
            <pre className="max-h-72 overflow-auto rounded-md border bg-muted/30 p-3 text-xs/relaxed whitespace-pre-wrap">
                {value}
            </pre>
        </div>
    );
}
