<?php

declare(strict_types=1);

namespace Tests\Support\Models;

use App\Models\RoleModel;

class FakeRoleModel extends RoleModel
{
    protected $DBGroup       = 'tests';
    protected $useTimestamps = false;
}
