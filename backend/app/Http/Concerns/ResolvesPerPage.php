<?php

declare(strict_types=1);

namespace App\Http\Concerns;

/**
 * ?per_page= for list endpoints, bounded so pickers can load a full catalog
 * (up to 100 rows) without allowing unbounded queries.
 */
trait ResolvesPerPage
{
    protected function perPage(int $default = 15, int $max = 100): int
    {
        return max(1, min($max, request()->integer('per_page', $default)));
    }
}
