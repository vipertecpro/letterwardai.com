<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('public package metadata identifies Letterward AI', function () {
    $composer = json_decode((string) file_get_contents(base_path('composer.json')), true, flags: JSON_THROW_ON_ERROR);
    $package = json_decode((string) file_get_contents(base_path('package.json')), true, flags: JSON_THROW_ON_ERROR);

    expect($composer)
        ->toHaveKey('name', 'vipertecpro/letterward-ai')
        ->toHaveKey('license', 'MIT')
        ->and($composer['description'])->toContain('AI content studio')
        ->and($package)->toHaveKey('name', 'letterward-ai')
        ->toHaveKey('license', 'MIT');
});

test('public release community and security files are present', function () {
    foreach ([
        'LICENSE',
        'SECURITY.md',
        'CONTRIBUTING.md',
        'CODE_OF_CONDUCT.md',
        '.github/ISSUE_TEMPLATE/bug_report.yml',
        '.github/ISSUE_TEMPLATE/feature_request.yml',
        '.github/pull_request_template.md',
        '.github/dependabot.yml',
        '.github/workflows/ci.yml',
    ] as $path) {
        expect(base_path($path))->toBeFile();
    }
});

test('example environment contains no populated credentials', function () {
    $environment = (string) file_get_contents(base_path('.env.example'));

    foreach ([
        'APP_KEY',
        'DB_PASSWORD',
        'MAIL_PASSWORD',
        'REDIS_PASSWORD',
        'STRIPE_PUBLISHABLE_KEY',
        'STRIPE_SECRET_KEY',
        'STRIPE_WEBHOOK_SECRET',
        'AWS_ACCESS_KEY_ID',
        'AWS_SECRET_ACCESS_KEY',
    ] as $variable) {
        expect($environment)->toMatch('/^'.preg_quote($variable, '/').'=$/m');
    }

    expect($environment)
        ->not->toMatch('/sk_(?:live|test|proj)_[A-Za-z0-9_-]{16,}/')
        ->not->toMatch('/whsec_[A-Za-z0-9]{16,}/')
        ->not->toMatch('/AKIA[0-9A-Z]{16}/')
        ->not->toMatch('/-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----/');
});

test('local demo users do not use a published default password', function () {
    $this->seed();

    $passwords = User::query()
        ->whereIn('email', ['admin@letterwardai.test', 'priya@acme.test'])
        ->pluck('password');

    expect($passwords)->toHaveCount(2);

    foreach ($passwords as $password) {
        expect(Hash::check('password', $password))->toBeFalse();
    }
});

test('application and public documentation contain no retired brand identifier', function () {
    $retiredBrand = 'ai'.'zen';
    $roots = [
        app_path(),
        config_path(),
        database_path(),
        base_path('docs'),
        resource_path(),
        base_path('README.md'),
        base_path('.env.example'),
        base_path('composer.json'),
        base_path('package.json'),
    ];
    $violations = [];

    foreach ($roots as $root) {
        $paths = is_file($root)
            ? [$root]
            : iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)));

        foreach ($paths as $path) {
            $file = $path instanceof SplFileInfo ? $path : new SplFileInfo($path);

            if (! $file->isFile() || $file->getSize() > 2_000_000) {
                continue;
            }

            $contents = file_get_contents($file->getPathname());

            if (is_string($contents) && stripos($contents, $retiredBrand) !== false) {
                $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }
    }

    expect($violations)->toBeEmpty(implode(PHP_EOL, array_unique($violations)));
});
