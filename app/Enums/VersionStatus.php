<?php

namespace App\Enums;

enum VersionStatus: string
{
    case Pending = 'pending';
    case Parsed = 'parsed';
    case Failed = 'failed';
}
