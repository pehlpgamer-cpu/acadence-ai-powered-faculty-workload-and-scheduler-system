<?php

declare(strict_types=1);

namespace App\Enums;

enum Weekday: string
{
    case Monday = 'mon';
    case Tuesday = 'tue';
    case Wednesday = 'wed';
    case Thursday = 'thu';
    case Friday = 'fri';
    case Saturday = 'sat';
    case Sunday = 'sun';

    /** @return list<self> */
    public static function workweek(): array
    {
        return [self::Monday, self::Tuesday, self::Wednesday, self::Thursday, self::Friday];
    }

    public function position(): int
    {
        return array_search($this, self::cases(), true) + 1;
    }

    public function label(): string
    {
        return strtoupper($this->name);
    }
}
