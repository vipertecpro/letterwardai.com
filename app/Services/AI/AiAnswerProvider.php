<?php

namespace App\Services\AI;

interface AiAnswerProvider
{
    /**
     * @param  array{model?: string|null, temperature?: float|int|null, max_tokens?: int|null}  $options
     */
    public function answer(string $systemPrompt, string $userPrompt, array $options = []): string;
}
