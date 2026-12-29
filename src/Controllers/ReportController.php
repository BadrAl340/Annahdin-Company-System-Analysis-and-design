<?php
// src/Controllers/ReportController.php - FR-207..223 & FR-191..197

namespace App\Controllers;

use App\Core\Request;
use App\Services\EmployeeService;
use App\Services\ReportService;

class ReportController extends BaseController
{
    public function index(Request $req): void
    {
        $user = $this->requirePermission('REPORT_VIEW');
        $type = $req->get('type', 'sales');
        $from = $req->get('from', date('Y-m-01'));
        $to = $req->get('to', date('Y-m-d'));
        $branchId = $user->isHq() ? $req->get('branch_id') : $user->branchId;

        $service = new ReportService();
        $report = $service->build($type, ['from' => $from, 'to' => $to, 'branch_id' => $branchId], $user);

        // تصدير CSV متوافق مع Excel (UTF-8 BOM) عند الطلب (FR-223)
        if ($req->get('export') === 'csv') {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="alnahdain_' . $type . '_' . date('Ymd') . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            if (!empty($report['rows'])) {
                fputcsv($out, array_keys($report['rows'][0]));
                foreach ($report['rows'] as $row) {
                    fputcsv($out, array_values($row));
                }
            }
            fclose($out);
            exit;
        }

        $this->render('reports.index', [
            'pageTitle' => 'التقارير ولوحات المتابعة',
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'branchId' => $branchId,
            'branches' => $user->isHq() ? (new EmployeeService())->listBranches() : [],
            'report' => $report,
            'submissions' => $service->listSubmissions($user->isHq() ? null : $user->branchId),
        ]);
    }

    public function sendToHq(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('HQ_REPORT_SEND');
        try {
            $attachments = $this->handleMultiUpload($req->file('attachments'), 'hq_reports');
            (new ReportService())->sendToHq(
                (string)$req->post('report_type'),
                (string)$req->post('period_start'),
                (string)$req->post('period_end'),
                (string)$req->post('notes'),
                $attachments,
                $actor
            );
            $this->flash('success', 'تم إعداد وإرسال وحفظ نسخة إلكترونية من التقرير إلى الإدارة العامة (FR-195..197).');
        } catch (\Throwable $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/reports');
    }
}
