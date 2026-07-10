<?php

namespace App\Services\Mvp\VideoProviders;

use RuntimeException;

class VideoProviderException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        string $message,
        private readonly array $metadata = [],
    ) {
        parent::__construct($message);
    }

    /**
     * @return array<string, mixed>
     */
    public function metadata(): array
    {
        return $this->metadata;
    }
}
