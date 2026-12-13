<?php
declare(strict_types=1);

final class ReceiptsApiClient implements ReceiptsProvider
{
    private const STATUSES = ['Pedido em Aberto', 'Em Produção', 'Pronto para Envio', 'Enviado', 'Entregue'];
    private const MAX_RESPONSE_BYTES = 131072;
    private const MAX_PRINT_RESPONSE_BYTES = 2097152;

    public function configured(): bool
    {
        return $this->configuration() !== null;
    }

    public function memberSummary(int $memberId): array
    {
        if ($memberId < 1) {
            return $this->unavailable('A consulta não está disponível para a conta demonstrativa.');
        }
        $configuration = $this->configuration();
        if ($configuration === null) {
            return $this->unavailable('A integração com o Sistema de Recibos ainda não está configurada.');
        }

        [$baseUrl, $token] = $configuration;
        $url = $baseUrl . '?action=associate-summary';
        $payload = json_encode(['member_id' => $memberId], JSON_THROW_ON_ERROR);
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'timeout' => 5,
                'ignore_errors' => true,
                'follow_location' => 0,
                'max_redirects' => 0,
                'protocol_version' => 1.1,
                'header' => "Accept: application/json\r\nContent-Type: application/json\r\nAuthorization: Bearer {$token}\r\nConnection: close\r\n",
                'content' => $payload,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $stream = @fopen($url, 'rb', false, $context);
        $body = is_resource($stream) ? stream_get_contents($stream, self::MAX_RESPONSE_BYTES + 1) : false;
        if (is_resource($stream)) {
            fclose($stream);
        }
        $headers = $http_response_header ?? [];
        $status = 0;
        foreach ($headers as $header) {
            if (preg_match('/\AHTTP\/\S+\s+(\d{3})\b/', $header, $match)) {
                $status = (int) $match[1];
            }
        }
        if (!is_string($body) || strlen($body) > self::MAX_RESPONSE_BYTES || $status !== 200) {
            return $this->unavailable('O Sistema de Recibos está temporariamente indisponível.');
        }

        try {
            $response = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $this->unavailable('O Sistema de Recibos retornou uma resposta inválida.');
        }
        $data = is_array($response) ? ($response['data'] ?? null) : null;
        if (($response['success'] ?? false) !== true || !is_array($data) || !is_bool($data['linked'] ?? null)) {
            return $this->unavailable('O Sistema de Recibos retornou uma resposta inválida.');
        }
        if ($data['linked'] === false) {
            return [
                'available' => false,
                'credits' => null,
                'receipts' => [],
                'message' => 'O administrador ainda não vinculou esta conta ao cliente correspondente no Sistema de Recibos.',
            ];
        }

        $credits = filter_var($data['credits'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $receiptRows = $data['receipts'] ?? null;
        if ($credits === false || !is_array($receiptRows) || count($receiptRows) > 50) {
            return $this->unavailable('O Sistema de Recibos retornou dados inválidos.');
        }

        $receipts = [];
        foreach ($receiptRows as $receipt) {
            if (!is_array($receipt)) {
                return $this->unavailable('O Sistema de Recibos retornou dados inválidos.');
            }
            $id = filter_var($receipt['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $date = $receipt['date'] ?? null;
            $status = $receipt['status'] ?? null;
            $totalCents = filter_var($receipt['total_cents'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            $earned = filter_var($receipt['credits'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || !is_string($date) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $date)
                || !is_string($status) || !in_array($status, self::STATUSES, true)
                || $totalCents === false || $earned === false) {
                return $this->unavailable('O Sistema de Recibos retornou dados inválidos.');
            }
            $receipts[] = [
                'id' => (int) $id,
                'date' => $date,
                'status' => $status,
                'total_cents' => (int) $totalCents,
                'credits' => (int) $earned,
            ];
        }

        return ['available' => true, 'credits' => (int) $credits, 'receipts' => $receipts, 'message' => ''];
    }

    public function receiptPrint(int $memberId, int $receiptId): never
    {
        if ($memberId < 1 || $receiptId < 1) {
            $this->printFailure(404, 'Recibo não encontrado para esta conta.');
        }
        $configuration = $this->configuration();
        if ($configuration === null) {
            $this->printFailure(503, 'A impressão do recibo está temporariamente indisponível.');
        }

        [$baseUrl, $token] = $configuration;
        $url = $baseUrl . '?action=associate-receipt-print';
        $payload = json_encode(['member_id' => $memberId, 'receipt_id' => $receiptId], JSON_THROW_ON_ERROR);
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'timeout' => 8,
                'ignore_errors' => true,
                'follow_location' => 0,
                'max_redirects' => 0,
                'protocol_version' => 1.1,
                'header' => "Accept: text/html\r\nContent-Type: application/json\r\nAuthorization: Bearer {$token}\r\nConnection: close\r\n",
                'content' => $payload,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $stream = @fopen($url, 'rb', false, $context);
        $body = is_resource($stream) ? stream_get_contents($stream, self::MAX_PRINT_RESPONSE_BYTES + 1) : false;
        if (is_resource($stream)) {
            fclose($stream);
        }
        $headers = $http_response_header ?? [];
        $status = 0;
        $contentType = '';
        foreach ($headers as $header) {
            if (preg_match('/\AHTTP\/\S+\s+(\d{3})\b/', $header, $match)) {
                $status = (int) $match[1];
            } elseif (preg_match('/\AContent-Type:\s*([^;\s]+)/i', $header, $match)) {
                $contentType = strtolower($match[1]);
            }
        }

        if ($status === 404) {
            $this->printFailure(404, 'Recibo não encontrado para esta conta.');
        }
        if (!is_string($body) || strlen($body) > self::MAX_PRINT_RESPONSE_BYTES || $status !== 200
            || $contentType !== 'text/html' || stripos(ltrim($body), '<!doctype html>') !== 0) {
            $this->printFailure(503, 'A impressão do recibo está temporariamente indisponível.');
        }

        http_response_code(200);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: no-referrer');
        header('X-Frame-Options: DENY');
        header("Content-Security-Policy: default-src 'none'; style-src 'none'; script-src 'none'; img-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
        echo $body;
        exit;
    }

    /** @return array{0:string,1:string}|null */
    private function configuration(): ?array
    {
        if (!in_array(APP_ENV, ['local', 'test'], true)) {
            return null;
        }
        $url = trim((string) getenv('RECEIPTS_API_BASE_URL'));
        $token = (string) getenv('RECEIPTS_API_TOKEN');
        $parts = $url === '' ? false : parse_url($url);
        if (!is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
            || strlen($token) < 32 || strlen($token) > 256 || !preg_match('/\A[A-Za-z0-9._~-]+\z/D', $token)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) $parts['host']);
        $path = (string) ($parts['path'] ?? '/');
        $localHttpAllowed = $scheme === 'http'
            && $host === 'recibos-web'
            && ($parts['port'] ?? null) === 8080
            && $path === '/';
        $productionHttpsAllowed = $scheme === 'https'
            && $host === 'astraya-associacao.org'
            && in_array($parts['port'] ?? null, [null, 443], true)
            && $path === '/astraya-recibos/';
        if (!$localHttpAllowed && !$productionHttpsAllowed) {
            return null;
        }
        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
        return [$scheme . '://' . $host . $port . $path, $token];
    }

    private function printFailure(int $status, string $message): never
    {
        http_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: no-referrer');
        echo $message;
        exit;
    }

    private function unavailable(string $message): array
    {
        return ['available' => false, 'credits' => null, 'receipts' => [], 'message' => $message];
    }
}
