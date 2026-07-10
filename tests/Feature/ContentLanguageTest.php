<?php

use Illuminate\Support\Str;

test('customer facing content avoids launch and placeholder language', function () {
    $bannedPatterns = [
        '/\bMVP\b/i',
        '/demo app/i',
        '/\bprototype\b/i',
        '/test application/i',
        '/startup idea/i',
        '/\bexperimental\b/i',
        '/\bbeta\b/i',
        '/\bdummy\b/i',
        '/\bfake\b/i',
        '/sample company/i',
        '/trial project/i',
        '/basic version/i',
        '/\bplaceholder\b/i',
        '/coming soon/i',
        '/we are building/i',
        '/in progress/i',
        '/not ready/i',
        '/\btemporary\b|\btemporarily\b/i',
        '/for now/i',
        '/manual workaround/i',
        '/developer test/i',
        '/\bsandbox\b/i',
        '/seed data/i',
        '/\bchatbot\b/i',
        '/\bAI bot\b/i',
        '/workspace demo/i',
        '/startup app/i',
    ];

    $files = customerFacingContentFiles();
    $violations = [];

    foreach ($files as $file) {
        foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $lineNumber => $line) {
            if (contentAuditLineIsAllowed($line)) {
                continue;
            }

            foreach ($bannedPatterns as $pattern) {
                if (preg_match($pattern, $line) === 1) {
                    $violations[] = Str::after($file, base_path().DIRECTORY_SEPARATOR).':'.($lineNumber + 1).' contains '.$pattern.' => '.trim($line);
                }
            }
        }
    }

    expect($violations)->toBeEmpty(implode(PHP_EOL, $violations));
});

/**
 * @return list<string>
 */
function customerFacingContentFiles(): array
{
    $roots = [
        app_path('Http/Controllers'),
        app_path('Http/Requests'),
        app_path('Mail'),
        app_path('Services/AI'),
        resource_path('js/components'),
        resource_path('js/lib'),
        resource_path('js/pages'),
        resource_path('views/mail'),
    ];

    $extensions = ['php', 'ts', 'tsx', 'blade.php'];
    $files = [];

    foreach ($roots as $root) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $path = $file->getPathname();

            if (! contentAuditPathIsIncluded($path)) {
                continue;
            }

            if (collect($extensions)->contains(fn (string $extension): bool => str_ends_with($path, '.'.$extension))) {
                $files[] = $path;
            }
        }
    }

    sort($files);

    return $files;
}

function contentAuditPathIsIncluded(string $path): bool
{
    $excludedSegments = [
        resource_path('js/actions'),
        resource_path('js/routes'),
        resource_path('js/components/ui'),
    ];

    foreach ($excludedSegments as $segment) {
        if (str_starts_with($path, $segment.DIRECTORY_SEPARATOR)) {
            return false;
        }
    }

    return true;
}

function contentAuditLineIsAllowed(string $line): bool
{
    $allowedFragments = [
        'placeholder=',
        'data-test=',
        'DemoRequest',
        'demoRequest',
        'demo_requests',
        'demo-requests',
        'request-demo',
        'Request Demo',
        'demo request',
        'demo requests',
        'manualSetupKey',
        'ManualInvoice',
        'ManualPayment',
        'ManualSubscription',
        'manual invoice',
        'manual payment',
        'manual subscription',
        'Record manual payment',
        'Create manual invoice',
        'Create manual subscription',
        'Stripe sandbox',
        'App\\Http\\Controllers\\Mvp',
        'App\\Http\\Requests\\Mvp',
        'App\\Jobs\\Mvp',
        'App\\Services\\Mvp',
    ];

    foreach ($allowedFragments as $fragment) {
        if (str_contains($line, $fragment)) {
            return true;
        }
    }

    return false;
}
