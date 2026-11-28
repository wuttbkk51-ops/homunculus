<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

// ที่อยู่กลาง ใช้ร่วมได้ทุกตารางผ่าน address_id จึงไม่มี tenant_id
class AddressModel extends Model
{
    protected $table         = 'addresses';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'recipient_name', 'phone', 'address_line1', 'address_line2',
        'subdistrict', 'district', 'province', 'postal_code', 'country',
    ];

    protected $validationRules = [
        'address_line1' => 'required|max_length[255]',
        'province'      => 'required|max_length[100]',
        'postal_code'   => 'required|max_length[10]',
        'country'       => 'permit_empty|exact_length[2]',
    ];
}
