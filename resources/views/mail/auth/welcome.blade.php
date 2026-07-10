<x-mail::message>
@include('mail.partials.panel', [
    'title' => 'Welcome to Letterward AI',
    'intro' => "Hi {$name}, your {$workspaceName} workspace is ready for source-backed document intelligence.",
])

Start by uploading a focused set of company documents, then ask questions that need citations and business context.

@include('mail.partials.action', [
    'url' => route('app.assistant.index'),
    'label' => 'Open workspace',
])

@include('mail.partials.footer')
</x-mail::message>
