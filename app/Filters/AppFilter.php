<?php

declare(strict_types=1);

namespace App\Filters;

use App\Models\TenantUserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Shield\Entities\User;
use LogicException;

// gate เดียวของทุก request: auth → tenant (ยกเว้น platform) → permission ระดับ module
class AppFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // หน้า public ไม่ผ่าน gate
        $controller = service('router')->controllerName();
        if (str_starts_with($controller, '\\App\\Controllers\\Guest\\')) {
            return;
        }

        if (! auth()->loggedIn()) {
            session()->setTempdata('beforeLoginUrl', current_url(), 300);

            return redirect()->to(url_to('login'))->with('error', 'กรุณาเข้าสู่ระบบก่อนทำรายการ');
        }

        $user = auth()->user();

        // platform ไม่มี membership ใน tenant จึงข้ามการตรวจ tenant
        if (! service('permissions')->can($user, 'admins.*')) {
            $error = $this->tenantError($user);
            if ($error !== null) {
                return $error;
            }
        }

        // module = controller name; grant แบบ users.create.all ก็ผ่าน users.*
        $module = $this->moduleFor($request);
        if (! service('permissions')->can($user, $module . '.*')) {
            return $this->deny(403, 'ไม่มีสิทธิ์เข้าถึง');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        //
    }

    private function tenantError(User $user): ?ResponseInterface
    {
        try {
            $tenantId = service('tenantContext')->tenantId();
        } catch (LogicException) {
            return $this->deny(404, 'ไม่พบข้อมูล');
        }

        return model(TenantUserModel::class)->isActiveMember((int) $user->id, $tenantId)
            ? null
            : $this->deny(404, 'ไม่พบข้อมูล');
    }

    private function moduleFor(RequestInterface $request): string
    {
        return self::moduleFromPath($request->getUri()->getPath(), $request->getMethod());
    }

    // /team → team; /team/invite(POST) → team; /platform/admins → admins; /admin → dashboard
    public static function moduleFromPath(string $path, string $method): string
    {
        $segments = array_values(array_filter(
            explode('/', $path),
            static fn (string $segment): bool => $segment !== '',
        ));

        // POST /team/invite: action อยู่ท้าย → module คือ segment ก่อนหน้า
        if ($method !== 'GET' && count($segments) > 1) {
            array_pop($segments);
        }

        $module = (string) end($segments);

        // /admin เป็นทางลัดของ /dashboard
        return $module === 'admin' ? 'dashboard' : $module;
    }

    // 404 ไม่บอกว่ามี tenant อื่นอยู่; 403 คือมีตัวตนแต่ไม่มีสิทธิ์
    private function deny(int $status, string $message): ResponseInterface
    {
        return service('response')->setStatusCode($status)->setJSON(['error' => $message]);
    }
}
