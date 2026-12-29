<?php
// src/Domain/Services/HqIntegrationPort.php - منفذ التكامل مع الإدارة العامة (OPEN-18 - تنفيذ محلي بدون أي API خارجي)

namespace App\Domain\Services;

interface HqIntegrationPort
{
    public function sendSupplyRequest(array $request): array;
    public function sendTransferRequest(array $transfer): array;
    public function sendReport(array $submission): array;
}

class LocalHqIntegrationAdapter implements HqIntegrationPort
{
    public function sendSupplyRequest(array $request): array
    {
        return ['status' => 'SENT_TO_HQ', 'mode' => 'INTERNAL_PORTAL', 'sent_at' => date('Y-m-d H:i:s')];
    }

    public function sendTransferRequest(array $transfer): array
    {
        return ['status' => 'QUEUED_FOR_HQ', 'mode' => 'INTERNAL_PORTAL', 'sent_at' => date('Y-m-d H:i:s')];
    }

    public function sendReport(array $submission): array
    {
        return ['status' => 'SENT', 'mode' => 'INTERNAL_ARCHIVE', 'sent_at' => date('Y-m-d H:i:s')];
    }
}
