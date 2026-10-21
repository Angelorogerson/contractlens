<?php

declare(strict_types=1);

namespace App\Domain\Spec\Normalization;

enum Side: string
{
    case Request = 'request';
    case Response = 'response';
}
