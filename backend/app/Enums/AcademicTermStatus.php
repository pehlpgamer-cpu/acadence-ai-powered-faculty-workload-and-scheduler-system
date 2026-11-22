<?php

declare(strict_types=1);

namespace App\Enums;

enum AcademicTermStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
}
