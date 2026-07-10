import { Form, Head } from '@inertiajs/react';
import { ArrowRight, ShieldCheck, TerminalSquare } from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

export default function SuperAdminLogin() {
    return (
        <>
            <Head title="Super Admin Login" />

            <div className="mb-5 rounded-lg border bg-foreground p-4 text-background">
                <div className="flex items-start gap-3">
                    <div className="grid size-9 place-items-center rounded-md border border-background/15 bg-background text-foreground">
                        <ShieldCheck />
                    </div>
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <p className="text-sm font-medium">
                                Platform console
                            </p>
                            <Badge
                                variant="outline"
                                className="border-background/20 text-background/80"
                            >
                                Restricted
                            </Badge>
                        </div>
                        <p className="mt-1 text-sm leading-6 text-background/65">
                            Use this sign-in only for platform operations,
                            provider settings, billing review, and company
                            administration.
                        </p>
                    </div>
                </div>
            </div>

            <Form
                action="/super-admin/login"
                method="post"
                resetOnSuccess={['password']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-5">
                            <div className="grid gap-2">
                                <Label htmlFor="email">Platform email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    autoComplete="email"
                                    placeholder="admin@letterwardai.test"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">Password</Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    autoComplete="current-password"
                                    placeholder="Password"
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="flex items-center gap-3">
                                <Checkbox id="remember" name="remember" />
                                <Label htmlFor="remember">Remember me</Label>
                            </div>

                            <Button type="submit" disabled={processing}>
                                {processing && <Spinner />}
                                Enter platform
                                {!processing && (
                                    <ArrowRight data-icon="inline-end" />
                                )}
                            </Button>
                        </div>

                        <div className="rounded-lg border bg-muted/30 p-3 text-sm text-muted-foreground">
                            <div className="flex items-center gap-2">
                                <TerminalSquare />
                                Company workspace users must use the standard
                                login page.
                            </div>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

SuperAdminLogin.layout = {
    title: 'Super Admin access',
    description:
        'A separate entry point for Letterward AI platform administrators.',
};
