<?php

namespace App\Services\Mvp\VideoProviders;

interface VideoProvider
{
    /**
     * @param  array<int, array{id: int, url: string|null, prompt: string|null}>  $references
     * @param  array{user?: string|null, size?: string, seconds?: int|string}  $options
     */
    public function generate(string $prompt, array $references = [], array $options = []): GeneratedVideoResult;

    public function retrieve(string $providerVideoId): GeneratedVideoResult;

    public function downloadContent(string $providerVideoId): string;
}
