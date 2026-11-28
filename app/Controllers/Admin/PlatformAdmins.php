<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\InviteModel;
use Throwable;

// ผู้ที่มี permission platform.admins.view/manage (route filter + service ตรวจซ้ำ)
class PlatformAdmins extends BaseController
{
    public function index(): string
    {
        return view('platform/admins', [
            'invites'   => model(InviteModel::class)->pending(null),
            'inviteUrl' => session()->getFlashdata('invite_url'),
        ]);
    }

    public function store()
    {
        if ($this->tooManyAttempts('admin-invite-create', 5)) {
            return redirect()->back()->with('error', 'สร้างคำเชิญบ่อยเกินไป กรุณารอสักครู่');
        }

        try {
            $invite = service('invites')->invitePlatformAdmin(
                (string) $this->request->getPost('email'),
                (int) auth()->id(),
                (int) ($this->request->getPost('max_uses') ?: 1),
            );
        } catch (Throwable $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->to('/platform/admins')
            ->with('message', 'สร้างคำเชิญแล้ว ส่งลิงก์ด้านล่างให้ผู้รับ')
            ->with('invite_url', $invite['url']);
    }
}
