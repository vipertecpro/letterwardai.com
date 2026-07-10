<?php

namespace App\Services\Mvp\ImageProviders;

interface ImageProvider
{
    /**
     * @param  array{size?: string, quality?: string, output_format?: string, user?: string|null}  $options
     */
    public function generate(string $prompt, array $options = []): GeneratedImageResult;
}
