<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

// max_uses = 1 คือใช้ครั้งเดียว; >1 ใช้เป็นลิงก์กลางได้ตามจำนวนที่กำหนด
class AddMaxUsesToInvites extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('invites', [
            'max_uses' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 1,
            ],
            'used_count' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('invites', ['max_uses', 'used_count']);
    }
}
