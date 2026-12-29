<?php
// src/Controllers/CustomerController.php

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\CustomerService;
use App\Services\EmployeeService;

class CustomerController extends BaseController
{
    public function index(Request $req): void
    {
        $this->requirePermission('CUSTOMER_READ');
        $q = $req->get('q');
        $type = $req->get('type');
        $custService = new CustomerService();
        $empService = new EmployeeService();

        $this->render('customers.index', [
            'pageTitle' => 'إدارة العملاء',
            'customers' => $custService->search($q, $type),
            'regions' => $empService->listRegions(),
            'collectors' => $empService->activeCollectors(),
            'q' => $q,
            'type' => $type,
        ]);
    }

    public function store(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('CUSTOMER_MANAGE');
        try {
            $id = (new CustomerService())->register($req->allPost(), $actor);
            $this->flash('success', 'تم تسجيل العميل وإنشاء حسابه المالي بنجاح.');
            $this->redirect("/customers/{$id}");
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/customers');
        }
    }

    public function show(Request $req, array $params): void
    {
        $this->requirePermission('CUSTOMER_READ');
        $custService = new CustomerService();
        $history = $custService->getHistory($params['id']);
        if (!$history['customer']) {
            throw new NotFoundException('العميل غير موجود.');
        }
        $empService = new EmployeeService();
        $this->render('customers.show', [
            'pageTitle' => 'ملف العميل: ' . $history['customer']['name'],
            'history' => $history,
            'regions' => $empService->listRegions(),
            'collectors' => $empService->activeCollectors(),
        ]);
    }

    public function update(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('CUSTOMER_MANAGE');
        try {
            (new CustomerService())->update($params['id'], $req->allPost(), $actor);
            $this->flash('success', 'تم تحديث بيانات العميل بنجاح.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/customers/' . $params['id']);
    }

    public function changeTrust(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('CUSTOMER_TRUST_CHANGE');
        try {
            (new CustomerService())->changeTrust($params['id'], (string)$req->post('trust_status'), (string)$req->post('reason'), $actor);
            $this->flash('success', 'تم تحديث موثوقية العميل وتوثيق السبب في السجل التاريخي.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/customers/' . $params['id']);
    }

    public function linkCollector(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('CUSTOMER_MANAGE');
        try {
            (new CustomerService())->linkCollector($params['id'], (string)$req->post('collector_id'), (string)$req->post('notes'), $actor);
            $this->flash('success', 'تم ربط المحصّل بالعميل بنجاح.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/customers/' . $params['id']);
    }

    public function closeCollectorLink(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('CUSTOMER_MANAGE');
        (new CustomerService())->closeCollectorLink((string)$req->post('relation_id'), $actor);
        $this->flash('success', 'تم إغلاق فترة الارتباط مع المحصّل مع الاحتفاظ بالسجل التاريخي.');
        $this->redirect('/customers/' . $params['id']);
    }
}
