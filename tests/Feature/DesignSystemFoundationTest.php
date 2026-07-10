<?php

test('studio foundation primitives are available for the redesign phase', function () {
    $basePath = resource_path('js/components/studio');

    expect([
        "{$basePath}/asset-preview.tsx",
        "{$basePath}/empty-state.tsx",
        "{$basePath}/field.tsx",
        "{$basePath}/loading.tsx",
        "{$basePath}/notice.tsx",
        "{$basePath}/page.tsx",
        "{$basePath}/panel.tsx",
        "{$basePath}/status-badge.tsx",
        "{$basePath}/workflow-stepper.tsx",
    ])->each->toBeFile();

    $index = file_get_contents("{$basePath}/index.ts");

    expect($index)
        ->toContain("export * from './workflow-stepper';")
        ->toContain("export * from './status-badge';")
        ->toContain("export * from './asset-preview';")
        ->toContain("export * from './empty-state';");
});

test('normal app shell exposes the shadcn studio shell without restoring retired product language', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    $layout = file_get_contents(resource_path('js/layouts/app/ai-app-layout.tsx'));

    expect($css)
        ->toContain('--color-surface')
        ->toContain('--status-active')
        ->toContain('--shadow-studio-panel')
        ->toContain('.studio-panel')
        ->toContain('.studio-focus-ring');

    expect($layout)
        ->toContain('AI Content Studio')
        ->toContain('<SidebarProvider')
        ->toContain('<UsagePopover')
        ->toContain("title: 'Dashboard'")
        ->toContain("title: 'Projects'")
        ->toContain('tooltip="Settings"')
        ->not->toContain('Knowledge Chat')
        ->not->toContain('Documents');
});

test('dashboard uses the real project overview and usage data', function () {
    $dashboard = file_get_contents(resource_path('js/pages/dashboard.tsx'));

    expect($dashboard)
        ->toContain('Continue Creating')
        ->toContain('Recent Projects')
        ->toContain('Creative Credits')
        ->toContain('Storage Used')
        ->toContain('Create Project')
        ->toContain('ProjectCard')
        ->not->toContain('Knowledge Chat')
        ->not->toContain('document assistant')
        ->not->toContain('source-backed');
});

test('projects page provides active and archived server driven libraries', function () {
    $projects = file_get_contents(resource_path('js/pages/projects/index.tsx'));

    expect($projects)
        ->toContain('value={tab}')
        ->toContain('<TabsTrigger value="active">Active</TabsTrigger>')
        ->toContain('<TabsTrigger value="archived">')
        ->toContain('ProjectPagination')
        ->toContain('ProjectCard')
        ->toContain('router.get(')
        ->toContain('index.url()')
        ->not->toContain('Knowledge Chat')
        ->not->toContain('document assistant')
        ->not->toContain('source-backed');
});

test('project workflow page uses three focused tabs and preserves workflow actions', function () {
    $workflow = file_get_contents(resource_path('js/pages/projects/show.tsx'));

    expect($workflow)
        ->toContain('TabsList')
        ->toContain('TabsContent')
        ->toContain('StudioField')
        ->toContain('StudioStatusBadge')
        ->toContain('value="post"')
        ->toContain('value="images"')
        ->toContain('value="video"')
        ->toContain('Generate Post')
        ->toContain('Generate Images')
        ->toContain('Generate Video')
        ->toContain('generatePostImages.form')
        ->toContain('generateProjectVideo.form')
        ->toContain('updateImageSelection.url')
        ->toContain('regenerateImage.form')
        ->toContain('downloadImage.url')
        ->toContain('downloadVideo.url')
        ->not->toContain('Knowledge Chat')
        ->not->toContain('document assistant')
        ->not->toContain('source-backed')
        ->not->toContain('future video')
        ->not->toContain('Provider job')
        ->not->toContain('provider returns');
});

test('create project page opens as a dedicated workspace setup', function () {
    $create = file_get_contents(resource_path('js/pages/projects/create.tsx'));

    expect($create)
        ->toContain('<Head title="Create Project"')
        ->toContain('Campaign brief')
        ->toContain('value="post"')
        ->toContain('Images')
        ->toContain('Video')
        ->toContain('Create Project')
        ->toContain('store.form')
        ->toContain('disabled')
        ->not->toContain('DialogContent')
        ->not->toContain('tiny CRUD');
});
