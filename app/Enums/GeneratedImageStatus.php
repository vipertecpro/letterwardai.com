<?php

namespace App\Enums;

enum GeneratedImageStatus: string
{
    case Pending = 'pending';
    case Generating = 'generating';
    case Completed = 'completed';
    case Unavailable = 'unavailable';
    case Failed = 'failed';
}
