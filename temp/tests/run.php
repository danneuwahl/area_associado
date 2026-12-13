<?php
declare(strict_types=1);

putenv('APP_ENV=test');
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/Integration/Receipts/ReceiptsProvider.php';
require_once __DIR__ . '/../app/Integration/Receipts/ReceiptsApiClient.php';

$checks = 0;
$assert = static function (bool $condition, string $message) use (&$checks): void {
    $checks++;
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
};

$assert(url('assets/app.css') === '/area_associado/assets/app.css', 'asset URLs use APP_BASE_PATH');
$assert(e('<script>"x"</script>') === '&lt;script&gt;&quot;x&quot;&lt;/script&gt;', 'HTML output is escaped');

$_SERVER['REQUEST_URI'] = '/area_associado/avisos';
$assert(requestPath() === '/avisos', 'request path strips the configured subpath');

$token = csrfToken();
$assert(strlen($token) === 64 && ctype_xdigit($token), 'CSRF token is a 32-byte random hex value');
$assert(safeVideoUrl('https://media.example.invalid/lesson.mp4') === 'https://media.example.invalid/lesson.mp4', 'HTTPS media URL is accepted');
$assert(safeVideoUrl('http://media.example.invalid/lesson.mp4') === null, 'plain HTTP media URL is rejected');
$assert(safeVideoUrl('javascript:alert(1)') === null, 'script URL is rejected');
$assert(contentMetadata(['metadata' => '{"partner":"Demonstração"}'])['partner'] === 'Demonstração', 'JSON metadata is decoded safely');

$receiptsClient = new ReceiptsApiClient();
putenv('RECEIPTS_API_BASE_URL=');
putenv('RECEIPTS_API_TOKEN=');
$assert(!$receiptsClient->configured(), 'Recibos integration stays disabled without a private token');
putenv('RECEIPTS_API_BASE_URL=http://recibos-web:8080/');
putenv('RECEIPTS_API_TOKEN=test-only-local-token-0123456789abcdef');
$assert($receiptsClient->configured(), 'local Docker service URL and a sufficiently strong test token are accepted');
putenv('RECEIPTS_API_BASE_URL=http://other-container:8080/');
$assert(!$receiptsClient->configured(), 'plain HTTP to another container is rejected');
putenv('RECEIPTS_API_BASE_URL=http://recibos-web:3306/');
$assert(!$receiptsClient->configured(), 'local HTTP to any port except the Recibos web port is rejected');
putenv('RECEIPTS_API_BASE_URL=https://astraya-associacao.org/astraya-recibos/');
$assert($receiptsClient->configured(), 'the exact production HTTPS host and subpath are accepted for a local test');
putenv('RECEIPTS_API_BASE_URL=https://recibos.example.test/');
$assert(!$receiptsClient->configured(), 'arbitrary HTTPS hosts are rejected');
putenv('RECEIPTS_API_BASE_URL=https://astraya-associacao.org/other/');
$assert(!$receiptsClient->configured(), 'other paths on the production host are rejected');
putenv('RECEIPTS_API_BASE_URL=https://astraya-associacao.org:444/astraya-recibos/');
$assert(!$receiptsClient->configured(), 'nonstandard HTTPS ports are rejected');
putenv('RECEIPTS_API_BASE_URL=https://recibos.example.test/?member_id=1');
$assert(!$receiptsClient->configured(), 'endpoint URL cannot contain query parameters');
putenv('RECEIPTS_API_BASE_URL=');
putenv('RECEIPTS_API_TOKEN=');

fwrite(STDOUT, "{$checks} checks passed.\n");
