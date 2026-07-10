<?php

namespace App\Enums;

enum PostStatus: string
{
    case Draft = 'draft';
    case Queued = 'queued';
    case Generating = 'generating';
    case Ready = 'ready';
    case Failed = 'failed';
}
