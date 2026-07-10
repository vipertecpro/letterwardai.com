<?php

namespace App\Http\Controllers\SuperAdmin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\Settings\UpdateAiSettingsRequest;
use App\Services\Platform\PlatformSettingsService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AiSettingsController extends Controller
{
    public function edit(PlatformSettingsService $settings): Response
    {
        return Inertia::render('super-admin/settings/ai', [
            'aiSettings' => $settings->aiSettings(),
            'openAiChatModels' => $settings->openAiChatModels(),
            'testResult' => session('aiProviderTestResult'),
        ]);
    }

    public function update(UpdateAiSettingsRequest $request, PlatformSettingsService $settings): RedirectResponse
    {
        $settings->updateAiSettings($request->validated());

        return back()->with('toast', ['type' => 'success', 'message' => 'Platform AI settings saved.']);
    }
}
