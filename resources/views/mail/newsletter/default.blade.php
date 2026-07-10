<x-mail::message>
@include('mail.partials.panel', [
    'title' => $headline,
    'intro' => $intro,
])

We will keep these updates concise and focused on practical product improvements, security posture, and source-backed AI workflows for business teams.

@include('mail.partials.action', [
    'url' => $actionUrl,
    'label' => $actionLabel,
])

@include('mail.partials.footer')
</x-mail::message>
