<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\InviteModel;
use App\Models\PersonModel;
use App\Models\TenantUserModel;
use Throwable;

class Team extends BaseController
{
    public function index(): string
    {
        $tenantId = service('tenantContext')->tenantId();

        return view('team/index', [
            'members'   => $this->membersWithName($tenantId),
            'invites'   => model(InviteModel::class)->pending($tenantId),
            'inviteUrl' => session()->getFlashdata('invite_url'),
        ]);
    }

    public function store()
    {
        if ($this->tooManyAttempts('invite-create', 5)) {
            return redirect()->back()->with('error', 'สร้างคำเชิญบ่อยเกินไป กรุณารอสักครู่');
        }

        $tenantId = service('tenantContext')->tenantId();

        try {
            $invite = service('invites')->inviteStaff(
                (string) $this->request->getPost('email'),
                $tenantId,
                (int) auth()->id(),
                (int) ($this->request->getPost('max_uses') ?: 1),
            );
        } catch (Throwable $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->to('/team')
            ->with('message', 'สร้างคำเชิญแล้ว ส่งลิงก์ด้านล่างให้ผู้รับ')
            ->with('invite_url', $invite['url']);
    }

    // ชื่อจาก people; ไม่มีก็แสดงเป็นผู้ใช้ #id
    private function membersWithName(int $tenantId): array
    {
        $members = [];

        foreach (model(TenantUserModel::class)->membersOfTenant($tenantId) as $membership) {
            $person = $membership['person_id'] === null
                ? null
                : model(PersonModel::class)->find((int) $membership['person_id']);

            $members[] = [
                'label'  => $person === null
                    ? 'ผู้ใช้ #' . $membership['user_id']
                    : trim($person['first_name'] . ' ' . $person['last_name']),
                'active' => (bool) $membership['active'],
            ];
        }

        return $members;
    }
}
