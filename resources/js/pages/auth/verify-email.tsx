// Components
import { Form, Head } from '@inertiajs/react';
import { MailCheck } from 'lucide-react';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

export default function VerifyEmail({ status }: { status?: string }) {
    return (
        <>
            <Head title="Email verification" />

            {status === 'verification-link-sent' && (
                <div className="mb-5 rounded-lg border bg-muted/30 p-4 text-sm text-muted-foreground">
                    <div className="flex items-start gap-3">
                        <MailCheck />
                        <span>
                            A fresh verification link has been sent to your
                            workspace email.
                        </span>
                    </div>
                </div>
            )}

            <div className="mb-6 rounded-lg border bg-muted/30 p-4 text-sm leading-6 text-muted-foreground">
                Verify your email to protect your campaign projects, generated
                posts, image concepts, video drafts, and downloadable assets.
            </div>

            <Form {...send.form()} className="flex flex-col gap-4 text-center">
                {({ processing }) => (
                    <>
                        <Button disabled={processing}>
                            {processing && <Spinner data-icon="inline-start" />}
                            Resend verification email
                        </Button>

                        <TextLink
                            href={logout()}
                            className="mx-auto block text-sm"
                        >
                            Log out
                        </TextLink>
                    </>
                )}
            </Form>
        </>
    );
}

VerifyEmail.layout = {
    title: 'Verify your workspace email',
    description:
        'Confirm your email address before opening your AI Content Studio.',
};
