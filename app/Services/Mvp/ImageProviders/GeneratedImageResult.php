<?php

namespace App\Services\Mvp\ImageProviders;

class GeneratedImageResult
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public readonly ?string $base64Image = null,
        public readonly ?string $url = null,
        public readonly string $mimeType = 'image/png',
        public readonly ?string $revisedPrompt = null,
        public readonly array $metadata = [],
    ) {}
}
