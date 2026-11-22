<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

interface ScheduleProvider
{
    public function propose(array $input): array;
}
