<?php

namespace App\Services\System;

use App\Support\SensitiveDataRedactor;
use Illuminate\Support\Str;
use SplFileObject;

class SystemLogReader
{
    private const WATCHED_LEVELS = ['EMERGENCY', 'ALERT', 'CRITICAL', 'ERROR', 'WARNING'];

    /**
     * @return array<int, array{timestamp: string, environment: string, level: string, message: string, details: string, context: string|null}>
     */
    public function latest(int $limit = 8): array
    {
        $path = storage_path('logs/laravel.log');

        if (! is_file($path) || ! is_readable($path)) {
            return [];
        }

        $file = new SplFileObject($path, 'r');
        $file->seek(PHP_INT_MAX);

        $entries = [];
        $continuation = [];
        $lineNumber = $file->key();

        while ($lineNumber >= 0 && count($entries) < $limit) {
            $file->seek($lineNumber);
            $current = $file->current();
            $line = is_string($current) ? rtrim($current) : '';
            $entry = $this->parseEntry($line, $continuation);

            if ($entry !== null) {
                $entries[] = $entry;
                $continuation = [];
            } elseif ($this->isLogStart($line)) {
                $continuation = [];
            } elseif ($line !== '') {
                $continuation[] = $line;
            }

            $lineNumber--;
        }

        return $entries;
    }

    /**
     * @param  array<int, string>  $continuation
     * @return array{timestamp: string, environment: string, level: string, message: string, details: string, context: string|null}|null
     */
    private function parseEntry(string $line, array $continuation): ?array
    {
        if ($line === '') {
            return null;
        }

        if (! preg_match('/^\[(?<timestamp>[\d\-\s:]+)]\s+(?<environment>[a-zA-Z0-9_-]+)\.(?<level>[A-Z]+):\s+(?<message>.*)$/', $line, $matches)) {
            return null;
        }

        $level = strtoupper($matches['level']);

        if (! in_array($level, self::WATCHED_LEVELS, true)) {
            return null;
        }

        $message = $this->sanitizeMessage($matches['message']);
        $details = $this->sanitizeMessage(implode("\n", [
            $matches['message'],
            ...array_reverse($continuation),
        ]));

        return [
            'timestamp' => $matches['timestamp'],
            'environment' => $matches['environment'],
            'level' => $level,
            'message' => Str::limit($message, 220),
            'details' => $details,
            'context' => $this->extractContext($details),
        ];
    }

    private function sanitizeMessage(string $message): string
    {
        return SensitiveDataRedactor::text($message) ?? $message;
    }

    private function isLogStart(string $line): bool
    {
        return (bool) preg_match('/^\[[\d\-\s:]+]\s+[a-zA-Z0-9_-]+\.[A-Z]+:\s+.*$/', $line);
    }

    private function extractContext(string $details): ?string
    {
        $jsonStart = strpos($details, '{');

        if ($jsonStart === false) {
            return null;
        }

        $json = substr($details, $jsonStart);
        $decoded = json_decode($json, true);

        if (! is_array($decoded)) {
            return null;
        }

        return json_encode(
            SensitiveDataRedactor::value($decoded),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
        ) ?: null;
    }
}
