<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/**
 * app/views/relatorios/exclusoes.php
 * ---------------------------------------------------------------------------
 * RELATORIO DE EXCLUSOES - prestacao de contas das perdas da base.
 * Feito para ser impresso: o cabecalho traz quem gerou, quando e com que
 * filtro, e os botoes somem na impressao (@media print no style.css).
 */
$t     = $resumo['totais'];
$total = (int)$t['total'];
?>
<h1 class="al-page-title">Relatório de exclusões</h1>

<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">Filtros</h2>
        <div class="flex gap-1">
            <a href="<?= BASE_URL ?>/excluidos" class="btn-al btn-al-outline btn-sm">
                <i class="fa-solid fa-list"></i> Ver lista nominal
            </a>
            <button type="button" class="btn-al btn-al-secondary btn-sm" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Imprimir
            </button>
        </div>
    </div>
    <form method="get" action="<?= BASE_URL ?>/relatorios/exclusoes">
        <div class="al-form-row">
            <div class="al-form-group">
                <label>Rodada em que a saída aconteceu</label>
                <select name="pesquisa_id" class="al-select" onchange="this.form.submit()">
                    <option value="">Todas as rodadas</option>
                    <?php foreach ($pesquisas as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"
                            <?= ((int)$filtros['pesquisa_id'] === (int)$p['id'] ? 'selected' : '') ?>>
                            <?= (int)$p['numero'] ?>ª — <?= Controller::e($p['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="al-form-group">
                <label>Motivo</label>
                <select name="motivo_saida" class="al-select" onchange="this.form.submit()">
                    <option value="">Todos</option>
                    <?php foreach ($motivos as $chave => $m): ?>
                        <option value="<?= Controller::e($chave) ?>"
                            <?= ($filtros['motivo_saida'] === $chave ? 'selected' : '') ?>>
                            <?= Controller::e($m['rotulo']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <noscript><button type="submit" class="btn-al btn-al-primary">Aplicar</button></noscript>
    </form>
    <p class="small text-mute" style="margin-top:.6rem;">
        Gerado em <?= Controller::e($gerado_em) ?> por <?= Controller::e($usuario['nome']) ?>.
        <?php if ($usuario['tipo'] === 'coordenador'): ?>
            Mostrando apenas os fiscais da sua equipe.
        <?php endif; ?>
    </p>
</div>

<!-- ============ TOTAIS ============ -->
<div class="al-cards-motivo" style="margin-bottom:1rem;">
    <div class="al-card-motivo perigo">
        <div class="n"><?= number_format($total, 0, ',', '.') ?></div>
        <div class="r">saíram da base</div>
    </div>
    <div class="al-card-motivo perigo">
        <div class="n"><?= number_format((int)$t['bloqueados'], 0, ',', '.') ?></div>
        <div class="r">bloqueados — não podem voltar</div>
    </div>
    <div class="al-card-motivo info">
        <div class="n"><?= number_format((int)$t['recuperados'], 0, ',', '.') ?></div>
        <div class="r">recuperados dos backups</div>
    </div>
</div>

<!-- ============ POR MOTIVO ============ -->
<div class="al-card">
    <div class="al-card-header"><h2 class="al-card-title">Por que saíram</h2></div>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead><tr><th>Motivo</th><th style="width:110px;">Quantidade</th>
                       <th style="width:90px;">%</th><th>Efeito</th></tr></thead>
            <tbody>
            <?php if (empty($resumo['por_motivo'])): ?>
                <tr><td colspan="4" class="text-center text-mute" style="padding:1.5rem;">
                    Nenhuma exclusão registrada com esses filtros.
                </td></tr>
            <?php else: foreach ($resumo['por_motivo'] as $m):
                $pct = $total > 0 ? round((int)$m['qtd'] * 100 / $total, 1) : 0;
                $def = motivo_e_definitivo($m['motivo']);
            ?>
                <tr>
                    <td class="fw-bold"><?= Controller::e(rotulo_motivo($m['motivo'])) ?></td>
                    <td><?= number_format((int)$m['qtd'], 0, ',', '.') ?></td>
                    <td>
                        <?= number_format($pct, 1, ',', '.') ?>%
                        <div class="al-barra"><span class="perda" style="width:<?= $pct ?>%"></span></div>
                    </td>
                    <td>
                        <?php if ($def): ?>
                            <span class="al-tag-bloqueado"><i class="fa-solid fa-ban"></i> BLOQUEIA</span>
                            <span class="small text-mute">não pode ser recadastrado</span>
                        <?php else: ?>
                            <span class="small text-mute">
                                <i class="fa-solid fa-rotate-left"></i>
                                pode voltar se a supervisão reativar
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ============ POR RODADA ============ -->
<div class="al-card">
    <div class="al-card-header"><h2 class="al-card-title">Em que rodada as saídas aconteceram</h2></div>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead><tr><th>Rodada</th><th style="width:140px;">Saídas</th></tr></thead>
            <tbody>
            <?php foreach ($resumo['por_pesquisa'] as $p): ?>
                <tr>
                    <td class="fw-bold">
                        <?php if (!empty($p['numero'])): ?>
                            <span class="al-tag-pesquisa"><?= (int)$p['numero'] ?>ª</span>
                            <?= Controller::e($p['nome']) ?>
                        <?php else: ?>
                            <span class="text-mute">Sem rodada registrada (saída anterior ao histórico)</span>
                        <?php endif; ?>
                    </td>
                    <td><?= number_format((int)$p['excluidos'], 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ============ POR FISCAL ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">Perdas por fiscal</h2>
    </div>
    <p class="small text-mute" style="padding:0 1rem;">
        A coluna <strong>% de perda</strong> é o que realmente compara fiscais
        diferentes: 3 perdas em 5 cadastros é muito pior que 3 em 25. Percentual alto
        com motivo <em>número não existe</em> costuma indicar cadastro feito às pressas.
    </p>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Fiscal</th><th>Coordenador</th>
                    <th style="width:90px;">Excluídos</th>
                    <th style="width:90px;">Bloqueados</th>
                    <th style="width:90px;">Base viva</th>
                    <th style="width:150px;">% de perda</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($resumo['por_fiscal'])): ?>
                <tr><td colspan="6" class="text-center text-mute" style="padding:1.5rem;">
                    Nenhuma exclusão registrada.
                </td></tr>
            <?php else: foreach ($resumo['por_fiscal'] as $f):
                $ex   = (int)$f['excluidos'];
                $at   = (int)$f['ativos'];
                $base = $ex + $at;
                $pct  = $base > 0 ? round($ex * 100 / $base, 1) : 0;
            ?>
                <tr>
                    <td class="fw-bold"><?= Controller::e($f['nome']) ?></td>
                    <td><?= Controller::e($f['coordenador_nome'] ?: '—') ?></td>
                    <td><?= $ex ?></td>
                    <td><?= (int)$f['bloqueados'] ?></td>
                    <td><?= $at ?></td>
                    <td>
                        <?= number_format($pct, 1, ',', '.') ?>%
                        <div class="al-barra" title="<?= $ex ?> de <?= $base ?> cadastros">
                            <span class="perda" style="width:<?= $pct ?>%"></span>
                            <span class="viva"  style="width:<?= 100 - $pct ?>%"></span>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (eh_supervisao($usuario) && !empty($resumo['por_coordenador'])): ?>
<div class="al-card">
    <div class="al-card-header"><h2 class="al-card-title">Perdas por coordenador</h2></div>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead><tr><th>Coordenador</th><th style="width:140px;">Excluídos</th></tr></thead>
            <tbody>
            <?php foreach ($resumo['por_coordenador'] as $c): ?>
                <tr>
                    <td class="fw-bold"><?= Controller::e($c['nome'] ?: 'Sem coordenador') ?></td>
                    <td><?= number_format((int)$c['excluidos'], 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
