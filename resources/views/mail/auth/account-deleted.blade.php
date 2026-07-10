<x-mail::message>
@include('mail.partials.panel', [
    'title' => 'Account deleted',
    'intro' => "Hi {$name}, this confirms that your Letterward AI user account has been deleted.",
])

Workspace records, billing records, and audit history may be retained where required for operations, security, accounting, or legal obligations.

@include('mail.partials.footer')
</x-mail::message>
