<?php

namespace App\Http\Controllers\Mvp;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mvp\GeneratePostScenesRequest;
use App\Models\Post;
use App\Services\Mvp\SceneGenerationService;
use Illuminate\Http\RedirectResponse;

class PostSceneController extends Controller
{
    public function store(GeneratePostScenesRequest $request, Post $post, SceneGenerationService $scenes): RedirectResponse
    {
        $scenes->generate($post, $post->global_style);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Scenes generated from the saved post.',
        ]);
    }
}
