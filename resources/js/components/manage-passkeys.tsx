import { router } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import { destroy } from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyRegistrationController';
import Heading from '@/components/heading';
import PasskeyItem from '@/components/passkey-item';
import PasskeyRegistration from '@/components/passkey-register';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { Passkey } from '@/types/auth';

export type Props = {
    canManagePasskeys?: boolean;
    passkeys?: Passkey[];
};

const EmptyState = () => {
    return (
        <div className="p-8 text-center">
            <div className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-lg bg-muted">
                <KeyRound className="h-7 w-7 text-muted-foreground" />
            </div>
            <p className="font-medium">No passkeys yet</p>
            <p className="mt-1 text-sm text-muted-foreground">
                Add a passkey for faster workspace access.
            </p>
        </div>
    );
};

export default function ManagePasskeys(props: Props) {
    const passkeys = props.passkeys ?? [];

    const handleDelete = (id: number, onError: () => void) => {
        router.delete(destroy.url(id), {
            preserveScroll: true,
            onError,
        });
    };

    const handleRegisterSuccess = () => {
        router.reload();
    };

    if (!(props.canManagePasskeys ?? false)) {
        return null;
    }

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title="Passkeys"
                description="Use device-backed passkeys for fast, secure sign-in."
            />

            <Card className="rounded-lg">
                <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <CardTitle>Registered passkeys</CardTitle>
                        <CardDescription>
                            Passkeys let approved devices open the workspace
                            without entering a password.
                        </CardDescription>
                    </div>
                    <Badge
                        variant={passkeys.length > 0 ? 'secondary' : 'outline'}
                    >
                        {passkeys.length > 0
                            ? `${passkeys.length} active`
                            : 'None yet'}
                    </Badge>
                </CardHeader>
                <CardContent>
                    <div className="overflow-hidden rounded-lg border border-border">
                        {passkeys.length > 0 ? (
                            passkeys.map((passkey) => (
                                <PasskeyItem
                                    key={passkey.id}
                                    passkey={passkey}
                                    onDelete={handleDelete}
                                />
                            ))
                        ) : (
                            <EmptyState />
                        )}
                    </div>
                </CardContent>
            </Card>

            <PasskeyRegistration onSuccess={handleRegisterSuccess} />
        </div>
    );
}
