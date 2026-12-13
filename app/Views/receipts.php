<section class="page-heading">
    <div><div class="eyebrow"><span class="eyebrow-rule"></span> TRANSPARÊNCIA</div><h1>Meus Recibos</h1><p>Histórico de doações associado à sua conta.</p></div>
</section>
<?php
$formatReceiptMoney = static function (int $cents): string {
    return 'R$ ' . number_format(intdiv($cents, 100), 0, ',', '.') . ',' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
};
$formatReceiptDate = static function (string $date): string {
    if (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/D', $date, $matches)
        || !checkdate((int)$matches[2], (int)$matches[3], (int)$matches[1])) {
        return '—';
    }
    return sprintf('%02d/%02d/%04d', (int)$matches[3], (int)$matches[2], (int)$matches[1]);
};
$integrationAvailable = ($receiptSummary['available'] ?? false) === true;
?>
<section class="receipt-summary-grid">
    <article class="receipt-credit-card"><span class="metric-label">SALDO DE CRÉDITOS</span><strong><?= $integrationAvailable ? (int)$receiptSummary['credits'] : '—' ?></strong><p><?= $integrationAvailable ? 'Saldo consultado no Sistema de Recibos.' : 'O saldo será exibido após a conexão e o vínculo administrativo.' ?></p></article>
    <article class="integration-panel"><span class="status-pill <?= $integrationAvailable ? 'status-active' : 'status-pending' ?>"><?= $integrationAvailable ? 'INTEGRAÇÃO ATIVA' : 'INTEGRAÇÃO PENDENTE' ?></span><h2><?= $integrationAvailable ? 'Consulta somente leitura' : 'Consulta indisponível' ?></h2><p><?= e($receiptSummary['message']) ?> A Área não grava recibos nem calcula créditos.</p></article>
</section>
<section class="panel receipt-table-panel">
    <div class="panel-heading"><div><div class="section-kicker">RECIBOS</div><h2>Histórico de recibos</h2></div><span class="small-meta">Fonte: Sistema de Recibos</span></div>
    <div class="table-scroll"><table class="data-table"><thead><tr><th scope="col">Data</th><th scope="col">Valor</th><th scope="col">Créditos</th><th scope="col">Status</th><th scope="col">Documento</th></tr></thead><tbody>
        <?php if ($receiptSummary['receipts'] === []): ?><tr><td colspan="5"><div class="table-empty"><span class="empty-index">—</span><p><?= $integrationAvailable ? 'Nenhum recibo disponível para esta conta.' : 'Não há dados financeiros disponíveis. Verifique a integração e o vínculo administrativo.' ?></p><span class="field-help">Quando houver recibos disponíveis, abra a página de impressão para salvar uma cópia em PDF.</span></div></td></tr><?php endif; ?>
        <?php foreach ($receiptSummary['receipts'] as $receipt): ?><tr><td><?= e($formatReceiptDate((string)$receipt['date'])) ?></td><td><?= e($formatReceiptMoney((int)$receipt['total_cents'])) ?></td><td><?= (int)$receipt['credits'] ?></td><td><?= e($receipt['status']) ?></td><td><a class="text-link" href="<?= e(url('recibos/' . (int)$receipt['id'] . '/imprimir')) ?>" target="_blank" rel="noopener noreferrer">Abrir impressão / salvar PDF</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
