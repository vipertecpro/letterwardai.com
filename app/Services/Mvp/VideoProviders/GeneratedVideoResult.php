<?php

namespace App\Services\Mvp\VideoProviders;

final readonly class GeneratedVideoResult
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public ?string $providerVideoId,
        public string $status,
        public ?string $videoUrl = null,
        public ?string $videoPath = null,
        public array $metadata = [],
        public ?string $errorMessage = null,
    ) {}
}
