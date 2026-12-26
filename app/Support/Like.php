<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;

/**
 * "Contains" searches that treat the search text literally: % and _ typed by a user match
 * those characters instead of acting as wildcards. "!" is the escape character because it
 * works the same in MySQL and SQLite (SQLite has no default escape character).
 */
class Like
{
    public static function pattern(string $term): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
    }

    /** @param  string  $column  a trusted column name, never user input */
    public static function contains(Builder $query, string $column, string $term, string $boolean = 'and'): Builder
    {
        return $query->whereRaw("{$column} like ? escape '!'", [self::pattern($term)], $boolean);
    }
}
