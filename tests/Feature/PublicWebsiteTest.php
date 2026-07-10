<?php

use App\Models\Country;
use App\Models\Plan;
use App\Models\PlanPrice;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('public website pages load without authentication', function (string $route, string $component) {
    $this->withoutVite();

    $this->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['public.home', 'public/home'],
    ['public.features', 'public/features'],
    ['public.use-cases', 'public/use-cases'],
    ['public.pricing', 'public/pricing'],
    ['public.faq', 'public/faq'],
    ['public.privacy-policy', 'public/legal'],
    ['public.terms', 'public/legal'],
    ['public.security', 'public/security'],
]);

test('lead capture routes and pages are retired', function () {
    expect(Route::has('public.request-demo'))->toBeFalse()
        ->and(Route::has('public.request-demo.store'))->toBeFalse()
        ->and(Route::has('public.contact'))->toBeFalse()
        ->and(Route::has('public.contact.store'))->toBeFalse()
        ->and(Route::has('super-admin.demo-requests.index'))->toBeFalse()
        ->and(Route::has('super-admin.contact-messages.index'))->toBeFalse()
        ->and(file_exists(resource_path('js/pages/public/request-demo.tsx')))->toBeFalse()
        ->and(file_exists(resource_path('js/pages/public/contact.tsx')))->toBeFalse()
        ->and(file_exists(app_path('Models/DemoRequest.php')))->toBeFalse()
        ->and(file_exists(app_path('Models/ContactMessage.php')))->toBeFalse();
});

test('health check returns non sensitive json', function () {
    $this->get(route('public.health'))
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('app', 'Letterward AI')
        ->assertJsonMissingPath('env')
        ->assertJsonMissingPath('debug')
        ->assertJsonMissingPath('database.database');
});

test('letterward brand assets and safe local defaults are configured', function () {
    $environmentExample = file_get_contents(base_path('.env.example'));
    $favicon = file_get_contents(public_path('favicon.svg'));
    $logo = file_get_contents(public_path('letterward-logo.svg'));

    expect($environmentExample)
        ->toContain('APP_NAME="Letterward AI"')
        ->toContain('APP_URL=http://localhost:8000')
        ->toContain('MAIL_FROM_NAME="${APP_NAME}"')
        ->and($favicon)
        ->toContain('#E5E7EB')
        ->and($logo)
        ->toContain('Letterward AI logo')
        ->toContain('#E5E7EB')
        ->and(file_exists(public_path('favicon.ico')))->toBeTrue()
        ->and(file_exists(public_path('apple-touch-icon.png')))->toBeTrue();
});

test('branded error pages load without stack traces', function () {
    $this->withoutVite();

    $this->get('/missing-letterward-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('error')
            ->where('status', 404))
        ->assertDontSee('Stack trace')
        ->assertDontSee('Illuminate\\');
});

test('public website favors simple content studio positioning', function () {
    $homePage = file_get_contents(resource_path('js/pages/public/home.tsx'));
    $publicLayout = file_get_contents(resource_path('js/components/public/public-layout.tsx'));
    $sectionHeading = file_get_contents(resource_path('js/components/public/section-heading.tsx'));
    $publicContent = file_get_contents(resource_path('js/lib/public-content.ts'));
    $securityPage = file_get_contents(resource_path('js/pages/public/security.tsx'));
    $themeToggle = file_get_contents(resource_path('js/components/theme-toggle.tsx'));
    $appearanceHook = file_get_contents(resource_path('js/hooks/use-appearance.tsx'));
    $appCss = file_get_contents(resource_path('css/app.css'));

    expect($homePage)
        ->toContain('AI Content Studio for creators, freelancers, and')
        ->toContain('businesses')
        ->toContain('Turn one idea into a complete campaign')
        ->toContain('Generated asset workflow')
        ->toContain('It does not currently claim SOC 2, ISO 27001')
        ->toContain('HIPAA')
        ->toContain('PCI certification')
        ->toContain('Studio workflow')
        ->toContain('AI Content Studio')
        ->toContain('Simple pricing')
        ->toContain('What you can review')
        ->toContain('bg-black')
        ->toContain('letterward-animated-gradient')
        ->toContain('backdrop-blur-xl')
        ->toContain('StaggerContainer')
        ->toContain('SpotlightCard')
        ->not->toContain('Lorem')
        ->not->toContain('placeholder')
        ->not->toContain('Knowledge Chat')
        ->not->toContain('source-backed')
        ->not->toContain('document questions')
        ->not->toContain('document AI')
        ->not->toContain('Request Demo')
        ->not->toContain('requestDemo')
        ->and($publicLayout)
        ->toContain('<ThemeToggle')
        ->toContain('const user = auth?.user')
        ->toContain("user ? 'Open app' : 'Login'")
        ->toContain('AI Content Studio.')
        ->toContain('One idea to generated post, image concepts')
        ->toContain('Review security')
        ->toContain('Start Free Trial')
        ->not->toContain('Request Demo')
        ->not->toContain('requestDemo')
        ->and($sectionHeading)
        ->not->toContain('letterward-title-word')
        ->not->toContain('letterward-kinetic-title')
        ->and($publicContent)
        ->toContain('AI Content Studio')
        ->toContain('Campaign Workspace')
        ->toContain('Can Letterward AI replace human review?')
        ->not->toContain('AI generations')
        ->not->toContain('prompt')
        ->and($securityPage)
        ->toContain('Security boundaries for company content workflows')
        ->toContain('Focused asset workflow')
        ->toContain('does not currently claim SOC 2, ISO')
        ->toContain('support@letterwardai.com')
        ->and($themeToggle)
        ->toContain("'system'")
        ->toContain('DropdownMenuRadioGroup')
        ->toContain('Select color theme')
        ->and($appearanceHook)
        ->toContain("localStorage.setItem('appearance', 'system')")
        ->toContain("setCookie('appearance', 'system')")
        ->and($appCss)
        ->toContain('@keyframes letterward-gradient-drift')
        ->toContain('@keyframes letterward-gradient-sweep')
        ->toContain('.letterward-animated-gradient')
        ->toContain('prefers-reduced-motion: reduce')
        ->toContain('animation: none !important');
});

test('public pricing page shows country based prices', function () {
    $this->withoutVite();
    $this->seed();

    $this->get(route('public.pricing', ['country' => 'US']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/pricing')
            ->where('selectedCountry.iso2', 'US')
            ->where('selectedCountry.currency_code', 'USD')
            ->where('billingPlans.0.slug', Plan::FREE_TRIAL)
            ->where('billingPlans.0.price', '$0/month')
            ->where('billingPlans.1.slug', Plan::STARTER)
            ->where('billingPlans.1.price', '$19/month')
            ->where('billingPlans.2.slug', Plan::BUSINESS)
            ->where('billingPlans.2.price', '$149/month')
            ->has('billingPlans', 3));

    $this->get(route('public.pricing', ['country' => 'GB']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedCountry.iso2', 'GB')
            ->where('billingPlans.1.price', '£15/month')
            ->where('billingPlans.2.price', '£119/month'));
});

test('public pricing defaults to configured country and detects supported visitor country', function () {
    $this->withoutVite();
    $this->seed();

    $this->get(route('public.pricing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/pricing')
            ->where('selectedCountry.iso2', 'IN')
            ->where('selectedCountry.currency_code', 'INR')
            ->where('billingPlans.1.price', '₹999/month'));

    $this->withHeader('CF-IPCountry', 'GB')
        ->get(route('public.pricing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedCountry.iso2', 'GB')
            ->where('billingPlans.1.price', '£15/month'));
});

test('plan prices seed correctly for supported countries', function () {
    $this->seed();

    $countries = Country::query()
        ->whereIn('iso2', ['IN', 'US', 'GB', 'EU', 'OT'])
        ->pluck('currency_code', 'iso2');

    expect($countries->all())->toMatchArray([
        'IN' => 'INR',
        'US' => 'USD',
        'GB' => 'GBP',
        'EU' => 'EUR',
        'OT' => 'USD',
    ]);

    expect(PlanPrice::query()->where('monthly_amount', 9999)->where('currency_code', 'INR')->exists())->toBeTrue()
        ->and(PlanPrice::query()->where('monthly_amount', 149)->where('currency_code', 'USD')->exists())->toBeTrue()
        ->and(PlanPrice::query()->where('monthly_amount', 119)->where('currency_code', 'GBP')->exists())->toBeTrue()
        ->and(PlanPrice::query()->where('monthly_amount', 139)->where('currency_code', 'EUR')->exists())->toBeTrue();
});

test('transactional email templates share the letterward layout', function () {
    $paths = [
        resource_path('views/mail/auth/welcome.blade.php'),
        resource_path('views/mail/auth/reset-password.blade.php'),
        resource_path('views/mail/auth/account-deleted.blade.php'),
        resource_path('views/mail/newsletter/default.blade.php'),
    ];

    foreach ($paths as $path) {
        $template = file_get_contents($path);

        expect($template)
            ->toContain('mail.partials.panel')
            ->toContain('mail.partials.footer')
            ->not->toContain('The body of your message')
            ->not->toContain('Button Text')
            ->not->toContain('# Introduction');
    }
});
