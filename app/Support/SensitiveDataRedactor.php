<?php

namespace App\Support;

class SensitiveDataRedactor
{
    /**
     * @param  mixed  $value
     * @return mixed
     */
    public static function value($value)
    {
        if (is_string($value)) {
            return self::text($value);
        }

        if (is_array($value)) {
            $redacted = [];

            foreach ($value as $key => $item) {
                if (is_string($key) && self::isSensitiveKey($key)) {
                    $redacted[$key] = '[redacted]';

                    continue;
                }

                $redacted[$key] = self::value($item);
            }

            return $redacted;
        }

        return $value;
    }

    public static function text(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $patterns = [
            '/\bBearer\s+[A-Za-z0-9_\-\.]+/i' => 'Bearer [redacted]',
            '/\b(sk|pk|rk)_(live|test|proj)_[A-Za-z0-9_\-]+/i' => '$1_$2_[redacted]',
            '/\bwhsec_[A-Za-z0-9_\-]+/i' => 'whsec_[redacted]',
        ];

        return preg_replace(array_keys($patterns), array_values($patterns), $value) ?? $value;
    }

    private static function isSensitiveKey(string $key): bool
    {
        return (bool) preg_match('/api[_-]?key|authorization|password|secret|token/i', $key);
    }
}
