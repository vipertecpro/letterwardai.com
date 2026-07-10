<?php

use App\Mail\WelcomeNewUserMail;
use Illuminate\Support\Facades\Mail;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    Mail::fake();

    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'company_name' => 'Letterward Operations',
        'company_website' => 'https://letterward.example',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('app.dashboard', absolute: false));
    $this->assertDatabaseHas('workspaces', [
        'name' => 'Letterward Operations',
        'company_website' => 'https://letterward.example',
    ]);
    $this->assertDatabaseHas('workspace_user', [
        'role' => 'owner',
    ]);
    Mail::assertSent(WelcomeNewUserMail::class, 'test@example.com');
});

test('registration submissions are rate limited', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.40']);

    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $this->post(route('register.store'), [
            'name' => 'Rate Limited User',
            'email' => "rate{$attempt}@example.com",
            'company_name' => 'Rate Limited Company',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        auth()->guard()->logout();
        session()->invalidate();
        session()->regenerateToken();
    }

    $this->post(route('register.store'), [
        'name' => 'Rate Limited User',
        'email' => 'rate4@example.com',
        'company_name' => 'Rate Limited Company',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors(['email' => 'Too many attempts. Please try again later.']);
});
