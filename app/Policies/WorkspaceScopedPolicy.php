<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesWorkspaceAccess;

class WorkspaceScopedPolicy
{
    use AuthorizesWorkspaceAccess;
}
