<?php

namespace App\Support;

/** One place for "contains" search so every list treats the typed text the same way. */
class Search
{
    /** OR-match $term against the given (hard-coded, never user supplied) columns. */
    public static function like($query, array $columns, string $term): void
    {
        $value = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
        foreach ($columns as $column) {
            $query->orWhereRaw("{$column} like ? escape '!'", [$value]);
        }
    }

    /** "+880 1712-345678" and "01712345678" should find the same customer. */
    public static function phone(string $term): ?string
    {
        if (! preg_match('/^[\d\s()+-]{6,}$/', $term)) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $term);

        return str_starts_with($digits, '880') ? substr($digits, 2) : $digits;
    }
}
