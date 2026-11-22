<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** A schedule generation run could not produce a valid draft; the message is shown to the admin. */
final class GenerationFailed extends RuntimeException
{
}
