<?php

declare(strict_types=1);

namespace App\Controllers\Guest;

use App\Controllers\BaseController;
use Throwable;

// หน้าสาธารณะสำหรับคนที่ได้รับลิงก์เชิญ (ยังไม่มีบัญชี)
class Invite extends BaseController
{
    public function show(string $token): string
    {
        try {
            $invite = service('invites')->preview($token);
            $error  = null;
        } catch (Throwable $exception) {
            $invite = null;
            $error  = $exception->getMessage();
        }

        return view('invite/accept', ['token' => $token, 'invite' => $invite, 'error' => $error]);
    }

    public function accept(string $token)
    {
        if (! $this->validate([
            'password' => 'required|min_length[' . config('Auth')->minimumPasswordLength . ']|matches[password_confirm]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $user = service('invites')->accept($token, $this->request->getPost());
        } catch (Throwable $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        auth()->login($user);

        return redirect()->to('/dashboard')->with('message', 'เข้าร่วมสำเร็จ');
    }
}
