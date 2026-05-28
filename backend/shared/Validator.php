<?php

declare(strict_types=1);

final class Validator
{
    public static function intId(mixed $value, string $field): int
    {
        if (!is_numeric($value) || (int) $value < 1) {
            Http::json(['error' => "{$field} must be a positive integer."], 422);
        }

        return (int) $value;
    }

    public static function string(mixed $value, string $field, int $min = 1, int $max = 2000): string
    {
        if (!is_string($value)) {
            Http::json(['error' => "{$field} must be a string."], 422);
        }

        $value = trim($value);
        $length = mb_strlen($value);
        if ($length < $min || $length > $max) {
            Http::json(['error' => "{$field} must be between {$min} and {$max} characters."], 422);
        }

        return $value;
    }

    /**
     * @return string[]
     */
    public static function keywords(mixed $value): array
    {
        if (!is_array($value)) {
            Http::json(['error' => 'keywords must be an array.'], 422);
        }

        $keywords = [];
        foreach ($value as $item) {
            if (!is_string($item)) {
                continue;
            }

            $keyword = trim(mb_strtolower($item));
            if ($keyword !== '' && mb_strlen($keyword) <= 80) {
                $keywords[] = $keyword;
            }
        }

        return array_values(array_unique(array_slice($keywords, 0, 12)));
    }

    /**
     * @return string[]
     */
    public static function stringList(mixed $value, int $maxItems = 8, int $maxLength = 160): array
    {
        if (!is_array($value)) {
            return [];
        }

        $items = [];
        foreach ($value as $item) {
            if (!is_string($item)) {
                continue;
            }

            $clean = trim($item);
            if ($clean !== '' && mb_strlen($clean) <= $maxLength) {
                $items[] = $clean;
            }
        }

        return array_values(array_unique(array_slice($items, 0, $maxItems)));
    }
}
