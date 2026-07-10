<?php

namespace App\Jobs\Mvp;

use App\Models\GeneratedImage;
use App\Services\Mvp\ImageGenerationService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RegenerateGeneratedImage implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public int $tries = 1;

    public int $uniqueFor = 600;

    public function __construct(public int $generatedImageId) {}

    /**
     * Execute the job.
     */
    public function handle(ImageGenerationService $images): void
    {
        $image = GeneratedImage::query()->find($this->generatedImageId);

        if ($image instanceof GeneratedImage) {
            $images->regenerate($image);
        }
    }

    public function uniqueId(): string
    {
        return (string) $this->generatedImageId;
    }
}
