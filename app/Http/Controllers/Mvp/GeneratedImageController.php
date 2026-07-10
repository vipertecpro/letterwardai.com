<?php

namespace App\Http\Controllers\Mvp;

use App\Enums\GeneratedImageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mvp\RegenerateGeneratedImageRequest;
use App\Http\Requests\Mvp\UpdateGeneratedImageSelectionRequest;
use App\Jobs\Mvp\RegenerateGeneratedImage;
use App\Models\GeneratedImage;
use Illuminate\Http\RedirectResponse;

class GeneratedImageController extends Controller
{
    public function regenerate(
        RegenerateGeneratedImageRequest $request,
        GeneratedImage $generatedImage,
    ): RedirectResponse {
        $generatedImage->forceFill([
            'status' => GeneratedImageStatus::Pending,
            'error_message' => null,
        ])->save();

        RegenerateGeneratedImage::dispatch($generatedImage->id)->afterCommit();

        return back()->with('toast', [
            'type' => 'info',
            'message' => 'Image regeneration queued.',
        ]);
    }

    public function updateSelection(UpdateGeneratedImageSelectionRequest $request, GeneratedImage $generatedImage): RedirectResponse
    {
        $generatedImage->forceFill([
            'is_selected' => (bool) $request->validated('is_selected'),
        ])->save();

        return back()->with('toast', [
            'type' => 'success',
            'message' => $generatedImage->is_selected
                ? 'Image selected for the future video step.'
                : 'Image removed from the future video step.',
        ]);
    }
}
