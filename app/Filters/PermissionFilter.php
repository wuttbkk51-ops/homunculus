<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

// ใช้แทน filter `permission:` ของ Shield เพราะเราเก็บ permission ของ role ใน DB ไม่ใช่ config matrix
class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // route เขียนได้ทั้ง 'permission:a.b.c' และ 'permission:a.b.c,a.b.d'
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
