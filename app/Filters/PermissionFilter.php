<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

// alias `can:` — ใช้แทน `permission:` ของ Shield เพราะ Registrar ของ Shield ทับ alias นั้นและอ่าน config matrix
class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // route เขียนได้ทั้ง 'can:a.b.c' และ 'can:a.b.c,a.b.d'
        $permissions = is_array($arguments) ? $arguments : explode(',', (string) $arguments);
        $user        = auth()->user();

        foreach ($permissions as $permission) {
            if (service('permissions')->can($user, trim((string) $permission))) {
                return;
            }
        }

        return service('response')
            ->setStatusCode(403)
            ->setJSON(['error' => 'ไม่มีสิทธิ์เข้าถึง']);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        //
    }
}
