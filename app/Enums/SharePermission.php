<?php

namespace App\Enums;

enum SharePermission: string
{
    case Viewer = 'viewer';
    case Editor = 'editor';
}
