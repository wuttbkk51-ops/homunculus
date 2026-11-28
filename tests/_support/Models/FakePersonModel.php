<?php

declare(strict_types=1);

namespace Tests\Support\Models;

use App\Models\PersonModel;

class FakePersonModel extends PersonModel
{
    protected $DBGroup       = 'tests';
    protected $useTimestamps = false;
}
