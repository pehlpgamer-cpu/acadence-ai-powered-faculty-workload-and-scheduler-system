<?php

declare(strict_types=1);

namespace App\Exports\Timetable;

/** Excel sheet names: no []:*?/\ , no edge apostrophes, at most 31 characters, unique case-insensitively. */
final class SheetNames
{
    private const int MAX = 31;

    /** Excel refuses these names for user sheets. */
    private const array RESERVED = ['history'];

    /** @var array<string, true> */
    private array $taken = [];

    public function claim(string $wanted): string
    {
        $base = trim((string) preg_replace('/[\[\]:*?\/\\\\]+/u', ' ', $wanted));
        $base = trim((string) preg_replace('/\s+/u', ' ', $base), " '");
        $base = $base === '' ? 'Sheet' : $base;

        $name = rtrim(mb_substr($base, 0, self::MAX), " '");
        for ($copy = 2; isset($this->taken[mb_strtolower($name)]) || in_array(mb_strtolower($name), self::RESERVED, true); $copy++) {
            $suffix = " ({$copy})";
            $name = rtrim(mb_substr($base, 0, self::MAX - mb_strlen($suffix)), " '").$suffix;
        }
        $this->taken[mb_strtolower($name)] = true;

        return $name;
    }
}
