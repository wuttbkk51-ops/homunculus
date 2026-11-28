<?php

declare(strict_types=1);

namespace App\Filters;

use App\Models\TenantUserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use LogicException;

// ตรวจว่า user ที่ login เป็นสมาชิก tenant ที่ขอ — ต้องวางหลัง auth/tokens เสมอ
class TenantFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        try {
            $tenantId = service('tenantContext')->tenantId();
        } catch (LogicException) {
            return $this->notFound();
        }

        $userId = (int) auth()->id();

        if ($userId === 0 || ! model(TenantUserModel::class)->isActiveMember($userId, $tenantId)) {
            return $this->notFound();
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        //
    }

    // 404 ไม่ใช่ 403: ไม่บอกว่าข้อมูลของ tenant อื่นมีอยู่
    private function notFound(): ResponseInterface
    {
        return service('response')
            ->setStatusCode(404)
            ->setJSON(['error' => 'ไม่พบข้อมูล']);
    }
}
