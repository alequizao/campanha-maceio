<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/* PADRAO AJAX PROGRESSIVO: com $ajax_parcial, renderiza so o bloco de
   resultados (tabela + paginacao) para o JS trocar sem recarregar. */
$parcial = !empty($ajax_parcial);
if (!$parcial):
?>
<h1 class="al-page-title">Usuarios do Sistema</h1>

<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">Filtros</h2>
        <?php if (in_array($usuario['tipo'], ['supervisao','coordenador','master'], true)): ?>
            <a href="<?= BASE_URL ?>/usuarios/form" class="btn-al btn-al-primary">
                + <?= $usuario['tipo'] === 'coordenador' ? 'Novo Fiscal' : 'Novo Usuario' ?>
            </a>
        <?php endif; ?>
    </div>
    <form method="get" action="<?= BASE_URL ?>/usuarios"
          data-ajax data-ajax-lista="#lista-usuarios">
        <div class="al-form-row">
            <div class="al-form-group">
                <label>Buscar</label>
                <input type="text" name="q" class="al-input" data-ajax-busca
                       value="<?= Controller::e($busca ?? '') ?>"
                       placeholder="Nome ou e-mail">
            </div>
            <div class="al-form-group">
                <label>Tipo</label>
                <select name="tipo" class="al-select" data-ajax-auto>
                    <option value="">Todos</option>
                    <?php if (eh_supervisao($usuario)): ?>
                        <option value="supervisao" <?= ($tipoFiltro==='supervisao'?'selected':'') ?>>Supervisao</option>
                        <option value="coordenador"   <?= ($tipoFiltro==='coordenador'?'selected':'') ?>>Coordenador</option>
                    <?php endif; ?>
                    <option value="fiscal" <?= ($tipoFiltro==='fiscal'?'selected':'') ?>>Fiscal</option>
                </select>
            </div>
        </div>
        <div class="flex gap-1" style="margin-top:.5rem;">
            <button type="submit" class="btn-al btn-al-primary">Filtrar</button>
            <a href="<?= BASE_URL ?>/usuarios" class="btn-al btn-al-outline">Limpar</a>
        </div>
    </form>
</div>

<?php endif; /* fim dos filtros (so no modo pagina inteira) */ ?>

<?php if (!$parcial): ?><div id="lista-usuarios" data-lista-alvo><?php endif; ?>
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">
            <?= number_format((int)($paginacao['total'] ?? count($usuarios)), 0, ',', '.') ?> usuario(s) encontrado(s)
        </h2>
    </div>
    <div class="al-table-wrap">
    <table class="al-table">
        <thead>
            <tr>
                <th>Nome</th>
                <th>Usuário / E-mail</th>
                <?php if (eh_supervisao($usuario)): ?><th>Senha</th><?php endif; ?>
                <th>Tipo</th>
                <th>Coordenador</th>
                <th>Status</th>
                <?php if (in_array($usuario['tipo'], ['supervisao','coordenador','master'], true)): ?>
                    <th style="width:230px;">Ações</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($usuarios as $u): ?>
            <tr>
                <td class="fw-bold"><?= Controller::e($u['nome']) ?></td>
                <td><?= Controller::e($u['email']) ?></td>
                <?php if (eh_supervisao($usuario)): ?>
                <td>
                    <?php if (!empty($u['senha_visivel'])): ?>
                        <code class="senha-val" data-s="<?= Controller::e($u['senha_visivel']) ?>">••••••</code>
                        <button type="button" class="btn-al btn-al-outline btn-sm" style="padding:.15rem .45rem;" onclick="revelarSenha(this)" title="Mostrar/ocultar"><i class="fa-solid fa-eye"></i></button>
                    <?php else: ?>
                        <span class="text-mute small" title="Senha definida antes deste recurso ou alterada externamente">—</span>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
                <td>
                    <span class="al-tipo <?= Controller::e($u['tipo']) ?>"><?= ucfirst(Controller::e($u['tipo'])) ?></span>
                    <?php if ($u['tipo'] === 'coordenador' && !empty($u['regioes'])): ?>
                        <div style="margin-top:.35rem; display:flex; flex-wrap:wrap; gap:3px;">
                            <?php foreach ($u['regioes'] as $r): ?>
                                <span style="background: <?= Controller::e($r['cor']) ?>15;
                                             color: <?= Controller::e($r['cor']) ?>;
                                             border:1px solid <?= Controller::e($r['cor']) ?>50;
                                             font-size:.65rem; font-weight:700; letter-spacing:.3px;
                                             padding:2px 7px; border-radius:999px;
                                             white-space:nowrap;"
                                      title="<?= Controller::e($r['nome']) ?>">
                                    <?= Controller::e(preg_replace('/^RA-\d+\s*/', '', $r['nome'])) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td><?= Controller::e($u['delegado_nome'] ?? '-') ?></td>
                <td>
                    <?php if ((int)$u['ativo']): ?>
                        <span class="al-status confirmado">Ativo</span>
                    <?php else: ?>
                        <span class="al-status nao_apto">Inativo</span>
                    <?php endif; ?>
                </td>
                <?php
                // Quem pode aparecer com botao "Editar":
                //  - supervisao: edita qualquer um
                //  - delegado: edita apenas seus fiscais
                //  - a conta master so pode ser mexida por outro master
                $ehAlvoMaster = ($u['tipo'] === 'master');
                $podeEditar = (eh_supervisao($usuario))
                    || ($usuario['tipo'] === 'coordenador'
                        && $u['tipo'] === 'fiscal'
                        && (int)$u['delegado_id'] === (int)$usuario['id']);
                if ($ehAlvoMaster && ($usuario['tipo'] ?? '') !== 'master') {
                    $podeEditar = false;
                }
                ?>
                <?php if (in_array($usuario['tipo'], ['supervisao','coordenador','master'], true)): ?>
                <td class="actions">
                    <?php if ($podeEditar): ?>
                        <a href="<?= BASE_URL ?>/usuarios/form?id=<?= (int)$u['id'] ?>"
                           class="btn-al btn-al-outline btn-sm">Editar</a>
                    <?php endif; ?>
                    <?php if (eh_supervisao($usuario) && $u['tipo'] === 'fiscal'): ?>
                        <a href="<?= BASE_URL ?>/relatorios/pesquisa?lideranca_id=<?= (int)$u['id'] ?>"
                           target="_blank"
                           class="btn-al btn-al-secondary btn-sm"
                           title="Gerar folha de pesquisa apenas deste fiscal">Folha PDF</a>
                    <?php elseif (eh_supervisao($usuario) && $u['tipo'] === 'coordenador'): ?>
                        <a href="<?= BASE_URL ?>/relatorios/pesquisa?delegado_id=<?= (int)$u['id'] ?>"
                           target="_blank"
                           class="btn-al btn-al-secondary btn-sm"
                           title="Gerar folha de pesquisa de todos os fiscais deste delegado">Folha PDF</a>
                    <?php endif; ?>
                    <?php
                    /* INATIVAR e o "excluir" do usuario: bloqueia o login e tira das
                       listas, mas preserva o historico e os eleitores dele. Nao existe
                       exclusao definitiva de usuario de proposito - apagar um fiscal
                       levaria junto o vinculo dos eleitores e todo o registro do que
                       ele fez.
                       O aviso abaixo mostra quantos eleitores ficariam SEM FISCAL, para
                       ninguem inativar alguem e deixar 20 pessoas sem quem ligue. */
                    $podeMexer = eh_supervisao($usuario)
                        && (int)$u['id'] !== (int)$usuario['id']
                        && (!$ehAlvoMaster || ($usuario['tipo'] ?? '') === 'master');
                    $qtdVinculados = (int)($u['qtd_eleitores_ativos'] ?? 0);
                    ?>
                    <?php if ($podeMexer && (int)$u['ativo']): ?>
                        <?php
                        $aviso = 'Inativar ' . addslashes($u['nome']) . '?'
                               . '\n\nEle perde o acesso ao sistema, mas o histórico dele fica guardado.';
                        if ($qtdVinculados > 0) {
                            $aviso .= '\n\nATENÇÃO: ' . $qtdVinculados . ' eleitor(es) continuam vinculados a ele'
                                    . ' e ficarão sem ninguém para ligar. Remaneje antes, na tela de Eleitores.';
                        }
                        ?>
                        <form method="post" action="<?= BASE_URL ?>/usuarios/inativar"
                              data-confirm="<?= Controller::e($aviso) ?>" style="display:inline;"
                              data-ajax data-ajax-recarrega>
                            <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn-al btn-al-danger btn-sm"
                                    title="Bloqueia o acesso. Nada e apagado.">Inativar</button>
                        </form>
                    <?php elseif ($podeMexer): ?>
                        <?php /* Faltava o caminho de volta: um usuario inativado por
                                engano ficava preso, sem botao para reativar. */ ?>
                        <form method="post" action="<?= BASE_URL ?>/usuarios/reativar"
                              data-confirm="Reativar <?= Controller::e(addslashes($u['nome'])) ?> e devolver o acesso ao sistema?"
                              style="display:inline;" data-ajax data-ajax-recarrega>
                            <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn-al btn-al-secondary btn-sm"
                                    title="Devolve o acesso ao sistema">Reativar</button>
                        </form>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($usuarios)): ?>
            <tr><td colspan="8" class="text-center text-mute" style="padding:1.5rem;">
                Nenhum usuario encontrado.
            </td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>

    <?php
        $pg = $paginacao ?? null;
        $pgQuery = ['tipo' => $tipoFiltro, 'q' => $busca];
        $pgAjaxAlvo = '#lista-usuarios';
        include VIEW_PATH . '/layouts/_paginacao.php';
    ?>
</div>

<?php if (!$parcial): ?></div><?php endif; ?>

<?php if (!$parcial && eh_supervisao($usuario)): ?>
<script>
function revelarSenha(btn) {
    var el = btn.previousElementSibling;
    if (!el || !el.dataset.s) return;
    var mostrando = el.dataset.shown === '1';
    el.textContent = mostrando ? '••••••' : el.dataset.s;
    el.dataset.shown = mostrando ? '0' : '1';
    btn.innerHTML = mostrando ? '<i class="fa-solid fa-eye"></i>' : '<i class="fa-solid fa-eye-slash"></i>';
}
</script>
<?php endif; ?>
