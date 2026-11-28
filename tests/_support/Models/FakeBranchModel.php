<?php

declare(strict_types=1);

namespace Tests\Support\Models;

use App\Models\BranchModel;

class FakeBranchModel extends BranchModel
{
    protected $DBGroup       = 'tests';
    protected $useTimestamps = false;
}
