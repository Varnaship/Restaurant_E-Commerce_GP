<?php

namespace App\Support;

class InputSanitizer
{
    /**
     * Strip HTML/script tags and trim whitespace from plain-text inputs.
     */
    public static function cleanText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $stripped = strip_tags($value);
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $stripped);

        return trim((string) $cleaned);
    }
}
