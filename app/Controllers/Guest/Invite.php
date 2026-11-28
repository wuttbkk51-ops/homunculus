<?php

declare(strict_types=1);

namespace App\Controllers\Guest;

use App\Controllers\BaseController;
use Throwable;

// หน้าสาธารณะสำหรับคนที่ได้รับลิงก์เชิญ (ยังไม่มีบัญชี หรือ login อยู่แล้ว)
class Invite extends BaseController
{
    public function show(string $token): string
    {
        // token อยู่ใน URL: ห้าม cache ที่ browser/proxy
        $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');

        try {
            $invite = service('invites')->preview($token);
            $error  = null;
        } catch (Throwable $exception) {
            $invite = null;
            $error  = $exception->getMessage();
        }

        $isLoggedIn   = auth()->loggedIn();
        $currentEmail = $isLoggedIn ? (string) auth()->user()->email : null;
        $hasAccount   = $invite !== null
            && auth()->getProvider()->findByCredentials(['email' => $invite['email']]) !== null;

        return view('invite/accept', [
            'token'        => $token,
            'invite'       => $invite,
            'error'        => $error,
            'isLoggedIn'   => $isLoggedIn,
            'currentEmail' => $currentEmail,
            'hasAccount'   => $hasAccount,
        ]);
    }

    public function accept(string $token)
    {
        $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');

        if ($this->tooManyAttempts('invite-accept', 10)) {
            return redirect()->back()->with('error', 'ทำรายการบ่อยเกินไป กรุณารอสักครู่');
        }

        // คนที่ login อยู่แล้วไม่ต้องกรอกรหัสผ่าน
        if (! auth()->loggedIn() && ! $this->validate([
            'password' => 'required|min_length[' . config('Auth')->minimumPasswordLength . ']|matches[password_confirm]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $user = service('invites')->accept($token, $this->request->getPost());
        } catch (Throwable $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        if (! auth()->loggedIn()) {
            auth()->login($user);
        }

        return redirect()->to('/dashboard')->with('message', 'เข้าร่วมสำเร็จ');
    }
}
