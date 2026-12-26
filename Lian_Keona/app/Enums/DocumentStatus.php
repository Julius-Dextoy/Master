<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Pending = 'Pending';
    case Verified = 'Verified';
    case Rejected = 'Rejected';
}
