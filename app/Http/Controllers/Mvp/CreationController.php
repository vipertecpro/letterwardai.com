<?php

namespace App\Http\Controllers\Mvp;

use App\Http\Controllers\Controller;
use App\Services\Mvp\PostService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CreationController extends Controller
{
    public function __construct(private readonly PostService $postService) {}

    public function index(Request $request): Response
    {
        return Inertia::render('creations/index', [
            'posts' => $this->postService->listForUser($request->user()),
        ]);
    }
}
