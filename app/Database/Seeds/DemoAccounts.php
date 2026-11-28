<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\Shield\Entities\User;

// บัญชีตัวอย่างสำหรับ dev: superadmin (platform), owner และ staff ของ tenant เดียวกัน
// รหัสผ่านทุกบัญชี: Pass4Devs!2026#
class DemoAccounts extends Seeder
{
    private const PASSWORD = 'Pass4Devs!2026#';

    public function run(): void
    {
        // superadmin แยกจาก admin เพื่อให้เชิญ admin ได้คนเดียว
        $superadmin = $this->ensureUser('superadmin@demo.local', 'superadmin');

        if ($superadmin->inGroup('admin')) {
            $superadmin->removeGroup('admin');
        }

        $this->ensureGroup($superadmin, 'superadmin');

        $owner = $this->ensureUser('owner@demo.local', 'demo-owner');
        $this->ensureGroup($owner, 'owner');

        $tenantId = service('tenantProvisioning')
            ->provisionOwner((int) $owner->id, 'บริษัท ตัวอย่าง จำกัด', 'สมชาย ใจดี');

        $staff = $this->ensureUser('staff@demo.local', 'demo-staff');
        $this->ensureGroup($staff, 'staff');
        service('tenantProvisioning')->addMember($tenantId, (int) $staff->id, 'สมหญิง ตั้งใจ');

        echo "Demo accounts: superadmin@demo.local, owner@demo.local, staff@demo.local\n";
    }

    private function ensureUser(string $email, string $username): User
    {
        $users = auth()->getProvider();
        $user  = $users->findByCredentials(['email' => $email]);

        if ($user !== null) {
            return $user;
        }

        $user = new User(['username' => $username, 'email' => $email, 'password' => self::PASSWORD]);
        $users->save($user);

        $user = $users->findById($users->getInsertID());
        $user->activate();

        return $user;
    }

    private function ensureGroup(User $user, string $group): void
    {
        if (! $user->inGroup($group)) {
            $user->addGroup($group);
        }
    }
}
