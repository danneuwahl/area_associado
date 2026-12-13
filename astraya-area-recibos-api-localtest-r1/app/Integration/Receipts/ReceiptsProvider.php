<?php
declare(strict_types=1);

interface ReceiptsProvider
{
    public function configured(): bool;

    /** @return array{available: bool, credits: ?int, receipts: array, message: string} */
    public function memberSummary(int $memberId): array;

    public function receiptPdf(int $memberId, string $receiptReference): never;
}

final class ReceiptsIntegrationPending implements ReceiptsProvider
{
    public function configured(): bool
    {
        return false;
    }

    public function memberSummary(int $memberId): array
    {
        return [
            'available' => false,
            'credits' => null,
            'receipts' => [],
            'message' => 'A integração com o Sistema de Recibos aguarda a definição do contrato autenticado para associados.',
        ];
    }

    public function receiptPdf(int $memberId, string $receiptReference): never
    {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'O download estará disponível quando o Sistema de Recibos fornecer o endpoint e as regras de autorização.';
        exit;
    }
}
