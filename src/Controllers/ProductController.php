<?php
// src/Controllers/ProductController.php

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\ProductService;

class ProductController extends BaseController
{
    public function index(Request $req): void
    {
        $this->requireAnyPermission(['INVENTORY_READ', 'ORDER_CREATE', 'ORDER_READ']);
        $q = $req->get('q');
        $service = new ProductService();
        $this->render('products.index', [
            'pageTitle' => 'الأصناف والتشغيلات',
            'products' => $service->search($q),
            'q' => $q,
        ]);
    }

    public function store(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('STOCK_RECEIVE');
        try {
            (new ProductService())->create($req->allPost(), $actor);
            $this->flash('success', 'تم إضافة الصنف بنجاح.');
        } catch (\Throwable $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/products');
    }

    public function batches(Request $req, array $params): void
    {
        $this->requirePermission('INVENTORY_READ');
        $service = new ProductService();
        $product = $service->findById($params['id']);
        if (!$product) {
            throw new NotFoundException('الصنف غير موجود.');
        }
        $this->render('products.batches', [
            'pageTitle' => 'تشغيلات الصنف: ' . $product['name'],
            'product' => $product,
            'batches' => $service->batchesForProduct($params['id']),
        ]);
    }

    public function addBatch(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('STOCK_RECEIVE');
        try {
            (new ProductService())->addBatch($params['id'], $req->allPost(), $actor);
            $this->flash('success', 'تم تسجيل التشغيلة بنجاح.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/products/' . $params['id'] . '/batches');
    }
}
