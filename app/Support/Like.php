<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * "Contains", case-insensitive, with % _ \ in the term taken literally.
 * ESCAPE is explicit: PostgreSQL defaults to a backslash, SQLite has none.
 */
final class Like
{
    /**
     * Rows where at least one of the columns contains the term.
     *
     * @param  Builder<covariant Model>  $query
     * @param  list<literal-string>  $columns  fixed column names, never user input
     */
    public static function where(Builder $query, array $columns, string $term): void
    {
        $pattern = '%'.addcslashes(mb_strtolower($term), '%_\\').'%';

        $query->where(function (Builder $query) use ($columns, $pattern) {
            foreach ($columns as $column) {
                $query->orWhereRaw("lower({$column}) like ? escape '\\'", [$pattern]);
            }
        });
    }
}
