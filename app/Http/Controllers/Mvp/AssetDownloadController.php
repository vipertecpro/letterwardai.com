<?php

namespace App\Http\Controllers\Mvp;

use App\Http\Controllers\Controller;
use App\Models\GeneratedImage;
use App\Models\GeneratedVideo;
use App\Models\Workspace;
use App\Services\Mvp\AssetDownloadService;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetDownloadController extends Controller
{
    public function image(
        Request $request,
        GeneratedImage $generatedImage,
        AssetDownloadService $downloads,
    ): StreamedResponse|RedirectResponse {
        $this->authorizeAsset($request, $generatedImage, 'download');

        try {
            [$path, $filename] = $downloads->imageDownload($generatedImage);
        } catch (FileNotFoundException $exception) {
            return back()->withErrors([
                'downloads' => $exception->getMessage(),
            ]);
        }

        return Storage::disk('public')->download($path, $filename);
    }

    public function video(
        Request $request,
        GeneratedVideo $generatedVideo,
        AssetDownloadService $downloads,
    ): StreamedResponse|RedirectResponse {
        $this->authorizeAsset($request, $generatedVideo, 'download');

        try {
            [$path, $filename] = $downloads->videoDownload($generatedVideo);
        } catch (FileNotFoundException $exception) {
            return back()->withErrors([
                'downloads' => $exception->getMessage(),
            ]);
        }

        return Storage::disk('public')->download($path, $filename);
    }

    private function authorizeAsset(Request $request, GeneratedImage|GeneratedVideo $asset, string $ability): void
    {
        $workspace = $request->attributes->get('currentWorkspace');

        abort_unless($workspace instanceof Workspace, 403);

        $projectWorkspaceId = $asset->post?->project()->value('workspace_id');

        abort_unless((int) $projectWorkspaceId === $workspace->id, 404);
        abort_unless($request->user()->can($ability, $asset), 403);
    }
}
