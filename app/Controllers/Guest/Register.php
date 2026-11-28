<?php

declare(strict_types=1);

namespace App\Controllers\Guest;

use App\Models\TenantModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Shield\Controllers\RegisterController;
use Throwable;

// สมัครปกติ = สร้าง tenant ใหม่และได้ group owner (defaultGroup)
class Register extends RegisterController
{
    public function registerAction(): RedirectResponse
    {
        $companyName = trim((string) $this->request->getPost('company_name'));

        if ($companyName === '') {
            return redirect()->back()->withInput()
                ->with('errors', ['company_name' => 'กรุณากรอกชื่อองค์กร']);
        }

        $response = parent::registerAction();

        // validation ไม่ผ่าน parent redirect กลับและยังไม่ login
        if (! auth()->loggedIn()) {
            return $response;
        }

        try {
            $tenantId = service('tenantProvisioning')->provisionOwner(
                (int) auth()->id(),
                $companyName,
                (string) $this->request->getPost('owner_name'),
            );

            $tenant = model(TenantModel::class)->find($tenantId);
            session()->set('tenant_uuid', $tenant['uuid']);
        } catch (Throwable $error) {
            log_message('error', 'สร้าง tenant ไม่สำเร็จ: {message}', ['message' => $error->getMessage()]);

            return redirect()->to('/dashboard')->with('error', 'สร้างองค์กรไม่สำเร็จ กรุณาติดต่อผู้ดูแลระบบ');
        }

        return redirect()->to('/dashboard')->with('message', 'สร้างองค์กรสำเร็จ ยินดีต้อนรับ');
    }
}
