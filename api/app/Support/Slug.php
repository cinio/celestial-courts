<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Slug
{
    /**
     * Build a slug from $value that is unique for the given query
     * (pass a withTrashed() query for soft-deleted models), adding
     * -2, -3, ... when it is taken.
     */
    public static function unique(
        Builder $query,
        string $value,
        ?int $ignoreId = null,
        string $column = 'slug',
    ): string {
        $base = Str::slug($value) ?: Str::lower(Str::random(8));
        $slug = $base;
        $suffix = 2;

        while (
            (clone $query)
                ->where($column, $slug)
                ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
