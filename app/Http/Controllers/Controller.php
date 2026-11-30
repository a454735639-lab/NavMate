<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Database\Query\Builder;

abstract class Controller
{
    /**
     * Escape LIKE metacharacters (backslash first) with an explicit ESCAPE
     * character. MySQL assumes backslash by default but PostgreSQL and SQLite
     * do not, so a search for "%" would otherwise match every row there.
     */
    protected function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * @param  Builder  $query
     * @param  array<int, string>  $columns  Literal column names only.
     */
    protected function applyLike($query, array $columns, string $value): void
    {
        $pattern = '%'.$this->escapeLike($value).'%';

        $query->where(function ($q) use ($columns, $pattern) {
            foreach ($columns as $column) {
                $q->orWhereRaw("{$column} LIKE ? ESCAPE '\\'", [$pattern]);
            }
        });
    }
}
