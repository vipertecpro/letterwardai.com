<?php

namespace App\Enums;

enum GeneratedVideoStatus: string
{
    case Draft = 'draft';
    case Queued = 'queued';
    case Generating = 'generating';
    case Completed = 'completed';
    case Unavailable = 'unavailable';
    case Failed = 'failed';
}
