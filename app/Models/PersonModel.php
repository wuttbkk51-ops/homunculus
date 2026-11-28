<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class PersonModel extends Model
{
    protected $table         = 'people';
    protected $useTimestamps = true;
    protected $allowedFields = ['tenant_id', 'first_name', 'last_name', 'phone', 'email', 'avatar', 'address_id'];
    protected array $casts  = ['tenant_id' => 'integer', 'address_id' => 'integer'];

    protected $validationRules = [
        'tenant_id'  => 'required|is_natural_no_zero',
        'first_name' => 'required|max_length[100]',
        'last_name'  => 'required|max_length[100]',
        'email'      => 'permit_empty|valid_email|max_length[100]',
        'address_id' => 'permit_empty|is_natural_no_zero',
    ];
}
