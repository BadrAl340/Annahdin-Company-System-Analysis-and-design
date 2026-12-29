<?php
// src/Controllers/BonusController.php

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;
use App\Services\BonusService;
use App\Services\EmployeeService;

class BonusController extends BaseController
{
    public function index(Request $req): void
    {
        $this->requirePermission('BONUS_MANAGE');
        $service = new BonusService();
        $filter = [
            'doctor_id' => $req->get('doctor_id'),
            'status' => $req->get('status'),
        ];
        $this->render('bonus.index', [
            'pageTitle' => 'إدارة البونص النقدي للدكاترة (10%)',
            'doctors' => $service->listDoctors(),
            'bonuses' => $service->listBonuses($filter),
            'payments' => $service->listPayments(),
            'reps' => (new EmployeeService())->activeSalesReps(),
        ]);
    }

    public function storeDoctor(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('BONUS_MANAGE');
        try {
            (new BonusService())->createDoctor($req->allPost(), $actor);
            $this->flash('success', 'تم تسجيل الدكتور بنجاح.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/bonus');
    }

    public function pay(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('BONUS_MANAGE');
        try {
            (new BonusService())->payPeriod(
                (string)$req->post('doctor_id'),
                (string)$req->post('period'),
                (string)$req->post('period_start'),
                (string)$req->post('period_end'),
                (string)$req->post('notes'),
                $actor
            );
            $this->flash('success', 'تم اعتماد صرف مستحقات البونص للدكتور وتحديث حالتها إلى (مصروف).');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/bonus');
    }
}
