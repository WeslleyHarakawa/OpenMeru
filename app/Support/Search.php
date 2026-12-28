<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/** "Contains" for search boxes: any case, and %, _ and \ are ordinary characters. */
class Search
{
    /** Adds "OR column contains term". $column is SQL written by us, never input. */
    public static function orContains(Builder $query, string $column, string $term): void
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($term)).'%';
        $query->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '!'", [$like]);
    }
}
