<?php
declare(strict_types=1);

interface ReceiptsProvider
{
    public function configured(): bool;

    /** @return array{available: bool, credits: ?int, receipts: array, message: string} */
    public function memberSummary(int $memberId): array;

    /** Streams the linked receipt's HTML print page; the browser handles print/save-to-PDF. */
    public function receiptPrint(int $memberId, int $receiptId): never;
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
            'message' => 'A integração com o Sistema de Recibos está indisponível ou não está configurada.',
        ];
    }

    public function receiptPrint(int $memberId, int $receiptId): never
    {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store, private');
        echo 'A impressão do recibo está temporariamente indisponível.';
        exit;
    }
}
