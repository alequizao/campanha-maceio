<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/**
 * app/views/excluidos/index.php
 * ---------------------------------------------------------------------------
 * TELA DE EXCLUIDOS.
 *
 * Quem saiu da base continua aqui, com motivo, autor, data e a rodada de
 * pesquisa em que saiu. E esta a tela que comprova o trabalho: mostra o que
 * foi corrigido em cada rodada e por que cada nome deixou a lista.
 *
 * PADRAO AJAX PROGRESSIVO: com $ajax_parcial sai so o bloco de resultados.
 */
$parcial = !empty($ajax_parcial);
$t = $resumo['totais'];
if (!$parcial):
?>
<h1 class="al-page-title">Excluídos</h1>

<div class="al-aviso-info">
    <i class="fa-solid fa-circle-info"></i>
    <div>
        <strong>Ninguém é apagado do sistema.</strong>
        Quem sai da base fica registrado aqui com o motivo, quem excluiu, a data e a
        rodada de pesquisa. Estes cadastros <strong>não contam</strong> no limite de
        <?= LIMITE_ELEITORES_LIDERANCA ?> de cada fiscal, não entram no dashboard nem
        nos relatórios de meta — mas podem ser <strong>editados</strong> e
        <strong>remanejados</strong> de um fiscal para outro.
        <?php if (!empty($pode_reativar)): ?>
            Como supervisão, você também pode <strong>reativar</strong> e devolver o
            eleitor à lista de trabalho.
        <?php else: ?>
            Somente a supervisão pode reativar um excluído.
        <?php endif; ?>
    </div>
</div>

<!-- ============ NUMEROS ============ -->
<div class="al-cards-motivo" style="margin-bottom:1rem;">
    <div class="al-card-motivo perigo">
        <div class="n"><?= number_format((int)$t['total'], 0, ',', '.') ?></div>
        <div class="r">excluídos no total</div>
    </div>
    <div class="al-card-motivo perigo">
        <div class="n"><?= number_format((int)$t['bloqueados'], 0, ',', '.') ?></div>
        <div class="r">bloqueados (não podem voltar)</div>
    </div>
    <div class="al-card-motivo info">
        <div class="n"><?= number_format((int)$t['recuperados'], 0, ',', '.') ?></div>
        <div class="r">recuperados dos backups</div>
    </div>
    <?php foreach (array_slice($resumo['por_motivo'], 0, 3) as $m): ?>
    <div class="al-card-motivo">
        <div class="n"><?= number_format((int)$m['qtd'], 0, ',', '.') ?></div>
        <div class="r"><?= Controller::e(rotulo_motivo($m['motivo'])) ?></div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ============ FILTROS ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">Filtros</h2>
        <a href="<?= BASE_URL ?>/relatorios/exclusoes" class="btn-al btn-al-outline">
            <i class="fa-solid fa-chart-column"></i> Relatório completo
        </a>
    </div>

    <form method="get" action="<?= BASE_URL ?>/excluidos"
          data-ajax data-ajax-lista="#lista-excluidos">
        <div class="al-form-row">
            <div class="al-form-group">
                <label>Nome</label>
                <input type="text" name="nome" class="al-input" data-ajax-busca
                       value="<?= Controller::e($filtros['nome']) ?>"
                       placeholder="Buscar por nome">
            </div>
            <div class="al-form-group">
                <label>Motivo da saída</label>
                <select name="motivo_saida" class="al-select" data-ajax-auto>
                    <option value="">Todos</option>
                    <?php foreach ($motivos as $chave => $m): ?>
                        <option value="<?= Controller::e($chave) ?>"
                            <?= ($filtros['motivo_saida'] === $chave ? 'selected' : '') ?>>
                            <?= Controller::e($m['rotulo']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="al-form-group">
                <label>Saiu na pesquisa</label>
                <select name="excluido_pesquisa_id" class="al-select" data-ajax-auto>
                    <option value="">Todas as rodadas</option>
                    <?php foreach ($pesquisas as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"
                            <?= ((int)$filtros['excluido_pesquisa_id'] === (int)$p['id'] ? 'selected' : '') ?>>
                            <?= (int)$p['numero'] ?>ª — <?= Controller::e($p['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (eh_supervisao($usuario)): ?>
            <div class="al-form-group">
                <label>Coordenador</label>
                <select name="delegado_id" class="al-select" data-ajax-auto>
                    <option value="">Todos</option>
                    <?php foreach ($delegados as $d): ?>
                        <option value="<?= (int)$d['id'] ?>"
                            <?= ((int)($filtros['delegado_id'] ?? 0) === (int)$d['id'] ? 'selected' : '') ?>>
                            <?= Controller::e($d['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="al-form-group">
                <label>Fiscal</label>
                <select name="lideranca_id" class="al-select" data-ajax-auto>
                    <option value="">Todos</option>
                    <?php foreach ($liderancas as $l): ?>
                        <option value="<?= (int)$l['id'] ?>"
                            <?= ((int)$filtros['lideranca_id'] === (int)$l['id'] ? 'selected' : '') ?>>
                            <?= Controller::e($l['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="al-form-group">
                <label>Situação</label>
                <select name="bloqueado" class="al-select" data-ajax-auto>
                    <option value="">Todas</option>
                    <option value="1" <?= ((string)$filtros['bloqueado'] === '1' ? 'selected' : '') ?>>
                        Bloqueado (não pode voltar)
                    </option>
                    <option value="0" <?= ((string)$filtros['bloqueado'] === '0' ? 'selected' : '') ?>>
                        Pode ser reativado
                    </option>
                </select>
            </div>
        </div>
        <div class="flex gap-1" style="margin-top:.5rem;">
            <button type="submit" class="btn-al btn-al-primary">Filtrar</button>
            <a href="<?= BASE_URL ?>/excluidos" class="btn-al btn-al-outline">Limpar</a>
        </div>
    </form>
</div>

<?php endif; /* fim do cabecalho (so no modo pagina inteira) */ ?>

<?php if (!$parcial): ?><div id="lista-excluidos" data-lista-alvo><?php endif; ?>
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">
            <?= number_format((int)($paginacao['total'] ?? count($eleitores)), 0, ',', '.') ?>
            eleitor(es) fora da base
        </h2>
    </div>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Telefone</th>
                    <th>Motivo da saída</th>
                    <th style="white-space:nowrap;">Quando / quem</th>
                    <th>Fiscal</th>
                    <th style="white-space:nowrap;">Pesquisa</th>
                    <th style="width:210px;">Ações</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($eleitores)): ?>
                <tr><td colspan="7" class="text-center text-mute" style="padding:1.5rem;">
                    Nenhum eleitor excluído com esses filtros.
                </td></tr>
            <?php else: foreach ($eleitores as $e): ?>
                <tr>
                    <td class="fw-bold">
                        <?= Controller::e($e['nome']) ?>
                        <?php if (!empty($e['bloqueado'])): ?>
                            <span class="al-tag-bloqueado" title="Não pode ser recadastrado por nenhum fiscal">
                                <i class="fa-solid fa-ban"></i> BLOQUEADO
                            </span>
                        <?php endif; ?>
                        <?php if (($e['origem_registro'] ?? '') === 'recuperado_backup'): ?>
                            <div class="small text-mute" title="Estava apagado; foi reconstruído a partir dos backups">
                                <i class="fa-solid fa-rotate-left"></i> recuperado do backup
                            </div>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;"><?= Controller::e($e['telefone']) ?></td>
                    <td>
                        <strong><?= Controller::e(rotulo_motivo($e['motivo_saida'])) ?></strong>
                        <?php if (!empty($e['motivo_detalhe'])): ?>
                            <div class="small text-mute" style="max-width:280px;">
                                <?= Controller::e($e['motivo_detalhe']) ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <?= !empty($e['excluido_em']) ? date('d/m/Y H:i', strtotime($e['excluido_em'])) : '-' ?>
                        <div class="small text-mute"><?= Controller::e($e['excluido_por_nome'] ?? 'sistema') ?></div>
                    </td>
                    <td><?= Controller::e($e['lideranca_nome']) ?></td>
                    <td style="white-space:nowrap;">
                        <?php if (!empty($e['pesquisa_numero'])): ?>
                            <span class="al-tag-pesquisa" title="Rodada em que foi cadastrado">
                                entrou <?= (int)$e['pesquisa_numero'] ?>ª
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($e['excluido_pesquisa_numero'])): ?>
                            <div class="small text-mute">saiu na <?= (int)$e['excluido_pesquisa_numero'] ?>ª</div>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <button type="button" class="btn-al btn-al-outline btn-sm"
                                data-ficha="<?= (int)$e['id'] ?>" title="Ver histórico e ligações">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </button>
                        <a href="<?= BASE_URL ?>/eleitores/form?id=<?= (int)$e['id'] ?>"
                           class="btn-al btn-al-outline btn-sm">Editar</a>
                        <button type="button" class="btn-al btn-al-outline btn-sm"
                                data-remanejar="<?= (int)$e['id'] ?>"
                                data-nome="<?= Controller::e($e['nome']) ?>"
                                title="Passar para outro fiscal">
                            <i class="fa-solid fa-right-left"></i>
                        </button>
                        <?php if (!empty($pode_reativar)): ?>
                            <form method="post" action="<?= BASE_URL ?>/eleitores/reativar"
                                  style="display:inline;" data-ajax data-ajax-recarrega>
                                <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
                                <input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
                                <button type="button" class="btn-al btn-al-secondary btn-sm"
                                    onclick="if(confirm('Reativar <?= addslashes(Controller::e($e['nome'])) ?>? Ele volta a contar no limite do fiscal.')) this.form.requestSubmit();">
                                    Reativar
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php
        $pg = $paginacao ?? null;
        $pgQuery = $filtros ?? [];
        $pgAjaxAlvo = '#lista-excluidos';
        include VIEW_PATH . '/layouts/_paginacao.php';
    ?>
</div>
<?php if (!$parcial): ?>
</div>
<?php include VIEW_PATH . '/layouts/_modais_eleitor.php'; ?>
<?php endif; ?>
