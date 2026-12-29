<?php
// src/Controllers/AuthController.php

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;

class AuthController extends BaseController
{
    public function showLogin(Request $req): void
    {
        if ($this->auth->currentUser()) {
            $this->redirect('/');
        }
        $this->render('auth.login', ['pageTitle' => 'تسجيل الدخول'], 'auth');
    }

    public function login(Request $req): void
    {
        $this->verifyCsrf($req);
        try {
            $this->auth->authenticate((string)$req->post('username'), (string)$req->post('password'), $req->ip());
            $this->flash('success', 'تم تسجيل الدخول بنجاح.');
            $this->redirect('/');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/login');
        }
    }

    public function logout(Request $req): void
    {
        $this->verifyCsrf($req);
        $this->auth->logout($this->auth->currentUser());
        $this->redirect('/login');
    }

    public function showChangePassword(Request $req): void
    {
        $this->requireAuth();
        $this->render('auth.change_password', ['pageTitle' => 'تغيير كلمة المرور']);
    }

    public function changePassword(Request $req): void
    {
        $this->verifyCsrf($req);
        $user = $this->requireAuth();
        $old = (string)$req->post('old_password');
        $new = (string)$req->post('new_password');
        $confirm = (string)$req->post('confirm_password');
        try {
            if ($new !== $confirm) {
                throw new DomainException('تأكيد كلمة المرور الجديدة غير متطابق.');
            }
            $this->auth->changePassword($user, $old, $new);
            $this->flash('success', 'تم تغيير كلمة المرور بنجاح.');
            $this->redirect('/');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/change-password');
        }
    }
}
