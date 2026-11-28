<?php

declare(strict_types=1);

namespace Tests\Support\Models;

use App\Models\InviteModel;

class FakeInviteModel extends InviteModel
{
    protected $DBGroup       = 'tests';
    protected $useTimestamps = false;
}
