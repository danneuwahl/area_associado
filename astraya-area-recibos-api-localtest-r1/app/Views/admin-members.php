<section class="page-heading">
    <div><div class="eyebrow"><span class="eyebrow-rule"></span> ACESSO ADMINISTRATIVO</div><h1>Cadastros</h1><p>Revise solicitações e mantenha o acesso dos associados.</p></div>
    <span class="status-pill status-pending"><?= count(array_filter($members, static fn (array $member): bool => $member['status'] === 'pending')) ?> pendentes</span>
</section>
<section class="panel table-panel">
    <div class="panel-heading"><div><div class="section-kicker">ASSOCIADOS</div><h2>Solicitações e contas</h2></div><span class="small-meta">Ações disponíveis somente a administradores</span></div>
    <div class="table-scroll"><table class="data-table"><thead><tr><th scope="col">Nome</th><th scope="col">E-mail</th><th scope="col">Cadastro</th><th scope="col">Estado</th><th scope="col">Ação</th></tr></thead><tbody>
        <?php foreach ($members as $member): ?>
            <tr><td><strong><?= e($member['full_name']) ?><?= !empty($member['demo']) || (int) $member['id'] === 0 ? ' · DEMO' : '' ?></strong></td><td><?= e($member['email']) ?></td><td><?= e(formatDate($member['created_at'] ?? null)) ?></td><td><span class="status-pill status-<?= e($member['status']) ?>"><?= e(match ($member['status']) {'pending' => 'Pendente', 'active' => 'Ativo', 'rejected' => 'Recusado', 'disabled' => 'Desativado', default => $member['status']}) ?></span></td><td>
                <?php if ((int) $member['id'] > 0): ?>
                    <form class="inline-status-form" method="post" action="<?= e(url('admin/associados/' . (int) $member['id'] . '/status')) ?>"><input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>"><label class="visually-hidden" for="status-<?= (int) $member['id'] ?>">Alterar estado de <?= e($member['full_name']) ?></label><select id="status-<?= (int) $member['id'] ?>" name="status"><option value="active"<?= $member['status'] === 'active' ? ' selected' : '' ?>>Ativar</option><option value="rejected"<?= $member['status'] === 'rejected' ? ' selected' : '' ?>>Recusar</option><option value="disabled"<?= $member['status'] === 'disabled' ? ' selected' : '' ?>>Desativar</option></select><button class="button button-small button-secondary" type="submit">Salvar</button></form>
                <?php else: ?><span class="small-meta">Somente prévia</span><?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
        <?php if ($members === []): ?><tr><td colspan="5"><div class="table-empty"><p>Não há solicitações ou contas para exibir.</p></div></td></tr><?php endif; ?>
    </tbody></table></div>
</section>
