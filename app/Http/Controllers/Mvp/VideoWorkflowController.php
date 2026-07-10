<?php

namespace App\Http\Controllers\Mvp;

use App\Http\Controllers\Controller;
use App\Models\GeneratedVideo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VideoWorkflowController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return to_route('app.projects.index');
    }

    public function store(Request $request): RedirectResponse
    {
        return to_route('app.projects.index');
    }

    public function preview(Request $request, GeneratedVideo $video): RedirectResponse
    {
        return to_route('app.projects.index');
    }

    public function download(Request $request, GeneratedVideo $video): RedirectResponse
    {
        return to_route('app.projects.index');
    }
}
