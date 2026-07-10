<x-mail::message>
@include('mail.partials.panel', [
    'title' => 'Reset your password',
    'intro' => "Hi {$name}, use the secure link below to set a new Letterward AI password.",
])

The reset link is time-limited. If you did not request a password reset, you can ignore this message.

@include('mail.partials.action', [
    'url' => $resetUrl,
    'label' => 'Reset password',
])

@include('mail.partials.footer')
</x-mail::message>
