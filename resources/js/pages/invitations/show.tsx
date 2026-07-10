import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { store } from '@/actions/App/Http/Controllers/InvitationAcceptanceController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Props = {
    invitation: {
        token: string;
        name?: string | null;
        email: string;
        role: string;
        workspace_name: string;
        expires_at: string;
    };
};

export default function InvitationShow({ invitation }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        name: invitation.name ?? '',
        password: '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        post(store.url(invitation.token));
    }

    return (
        <>
            <Head title="Accept Invitation" />

            <main className="flex min-h-screen items-center justify-center bg-muted/30 p-6">
                <Card className="w-full max-w-md rounded-lg">
                    <CardHeader>
                        <CardTitle>Join {invitation.workspace_name}</CardTitle>
                        <CardDescription>
                            Complete your Letterward AI account for{' '}
                            {invitation.email}.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="grid gap-4">
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    value={data.name}
                                    onChange={(event) =>
                                        setData('name', event.target.value)
                                    }
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password">Password</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    value={data.password}
                                    onChange={(event) =>
                                        setData('password', event.target.value)
                                    }
                                />
                                <InputError message={errors.password} />
                            </div>
                            <Button type="submit" disabled={processing}>
                                Accept invitation
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </main>
        </>
    );
}
