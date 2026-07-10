// Components
import { Form, Head } from '@inertiajs/react';
import { ArrowRight, MailCheck } from 'lucide-react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword({ status }: { status?: string }) {
    return (
        <>
            <Head title="Forgot password" />

            {status && (
                <div className="mb-5 rounded-lg border bg-muted/30 p-4 text-sm text-muted-foreground">
                    <div className="flex items-start gap-3">
                        <MailCheck />
                        <span>{status}</span>
                    </div>
                </div>
            )}

            <div className="flex flex-col gap-6">
                <div className="rounded-lg border bg-muted/30 p-4 text-sm leading-6 text-muted-foreground">
                    Enter your workspace email and we will send a secure link to
                    continue building campaign assets.
                </div>

                <Form {...email.form()}>
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email address</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="off"
                                    autoFocus
                                />

                                <InputError message={errors.email} />
                            </div>

                            <div className="my-6 flex items-center justify-start">
                                <Button
                                    className="w-full"
                                    disabled={processing}
                                    data-test="email-password-reset-link-button"
                                >
                                    {processing && (
                                        <Spinner data-icon="inline-start" />
                                    )}
                                    Send reset link
                                    {!processing && (
                                        <ArrowRight data-icon="inline-end" />
                                    )}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <div className="space-x-1 text-center text-sm text-muted-foreground">
                    <span>Or, return to</span>
                    <TextLink href={login()}>log in</TextLink>
                </div>
            </div>
        </>
    );
}

ForgotPassword.layout = {
    title: 'Recover workspace access',
    description:
        'Reset your password and return to your AI Content Studio projects.',
};
