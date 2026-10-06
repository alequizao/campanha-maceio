<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Relatorio "Eleitores fora de Maceio".
 * Variaveis: $usuario, $grupos, $sem_base, $por_municipio, $total_fora,
 *            $total_geral, $liderancas, $delegados, $filtros,
 *            $filtros_label, $gerado_em
 */
$pct = $total_geral > 0 ? round($total_fora / $total_geral * 100, 1) : 0;
$dentro = $total_geral - $total_fora;
?>
<div class="flex-between" style="flex-wrap:wrap; gap:.5rem;">
    <h1 class="al-page-title">
        <i class="fa-solid fa-location-dot" style="color:var(--al-vermelho)"></i>
        Eleitores fora de Maceió
    </h1>
    <div class="flex gap-1">
        <a href="<?= BASE_URL ?>/relatorios" class="btn-al btn-al-outline btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Relatórios
        </a>
        <button onclick="window.print()" class="btn-al btn-al-secondary btn-sm">
            <i class="fa-solid fa-print"></i> Imprimir / PDF
        </button>
    </div>
</div>
<p class="text-mute small" style="margin-top:-.5rem;">
    Gerado em <?= Controller::e($gerado_em) ?>
    <?php if (!empty($filtros_label)): ?>
        &middot; <?php foreach ($filtros_label as $k => $v): ?>
            <strong><?= Controller::e($k) ?>:</strong> <?= Controller::e($v) ?>&nbsp;
        <?php endforeach; ?>
    <?php endif; ?>
</p>

<!-- ===== FILTRO ===== -->
<div class="al-card no-print">
    <form method="get" action="<?= BASE_URL ?>/relatorios/fora-maceio" class="al-form-row" style="align-items:end;">
        <?php if (eh_supervisao($usuario)): ?>
        <div class="al-form-group">
            <label>Coordenador</label>
            <select name="delegado_id" class="al-select">
                <option value="">Todos os coordenadores</option>
                <?php foreach ($delegados as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= (int)($filtros['delegado_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>>
                        <?= Controller::e($d['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="al-form-group">
            <label>Fiscal</label>
            <select name="lideranca_id" class="al-select">
                <option value="">Todos os fiscais</option>
                <?php foreach ($liderancas as $l): ?>
                    <option value="<?= (int)$l['id'] ?>" <?= (int)($filtros['lideranca_id'] ?? 0) === (int)$l['id'] ? 'selected' : '' ?>>
                        <?= Controller::e($l['nome']) ?>
                        (<?= (int)$l['qtd_eleitores'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="al-form-group" style="flex:0 0 auto;">
            <label>&nbsp;</label>
            <button type="submit" class="btn-al btn-al-primary"><i class="fa-solid fa-filter"></i> Filtrar</button>
        </div>
        <div class="al-form-group" style="flex:0 0 auto;">
            <label>&nbsp;</label>
            <a href="<?= BASE_URL ?>/relatorios/fora-maceio" class="btn-al btn-al-outline">Limpar</a>
        </div>
    </form>
    <p class="text-mute small" style="margin:.6rem 0 0;">
        Um eleitor entra aqui quando a <strong>zona/seção do título dele</strong> pertence a
        outro município na base do TSE. Ele continua valendo para as eleições
        <strong>estadual e federal</strong>, mas <strong>não vota na eleição municipal de Maceió</strong>.
    </p>
</div>

<!-- ===== RESUMO ===== -->
<div class="al-stats-grid">
    <div class="al-stat">
        <div class="label">Eleitores no filtro</div>
        <div class="value"><?= (int)$total_geral ?></div>
    </div>
    <div class="al-stat success">
        <div class="label">Votam em Maceió</div>
        <div class="value"><?= (int)$dentro ?></div>
    </div>
    <div class="al-stat danger">
        <div class="label">FORA de Maceió</div>
        <div class="value"><?= (int)$total_fora ?></div>
    </div>
    <div class="al-stat danger">
        <div class="label">Perda na municipal</div>
        <div class="value"><?= $pct ?>%</div>
    </div>
    <div class="al-stat warning">
        <div class="label">Zona/seção não confere</div>
        <div class="value"><?= count($sem_base) ?></div>
    </div>
</div>

<?php if (!empty($por_coordenador)): ?>
<!-- ===== RESUMO POR COORDENADOR ===== -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><i class="fa-solid fa-user-tie" style="color:var(--cor-primaria)"></i> Por coordenador</h2>
        <span class="text-mute small"><?= count($por_coordenador) ?> coordenador(es)</span>
    </div>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Coordenador</th>
                    <th style="text-align:center;">Fiscais com eleitor fora</th>
                    <th style="text-align:center;">Eleitores fora</th>
                    <th style="text-align:center;">Total de eleitores</th>
                    <th style="width:28%;">Perda</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($por_coordenador as $c):
                $p = $c['total'] > 0 ? round($c['fora'] / $c['total'] * 100) : 0; ?>
                <tr>
                    <td><strong><?= Controller::e($c['nome']) ?></strong></td>
                    <td style="text-align:center;"><?= (int)$c['fiscais'] ?></td>
                    <td style="text-align:center; font-weight:700; color:var(--al-vermelho);"><?= (int)$c['fora'] ?></td>
                    <td style="text-align:center;"><?= (int)$c['total'] ?></td>
                    <td>
                        <div class="al-progress" style="margin-bottom:.2rem;">
                            <div class="al-progress-bar" style="width:<?= $p ?>%; background:var(--al-vermelho);"></div>
                        </div>
                        <span class="small text-mute"><?= $p ?>%</span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($por_municipio)): ?>
<!-- ===== POR MUNICIPIO ===== -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><i class="fa-solid fa-city" style="color:var(--cor-primaria)"></i> Por município do título</h2>
        <span class="text-mute small"><?= count($por_municipio) ?> município(s)</span>
    </div>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead><tr><th>Município do título</th><th style="text-align:center;">Eleitores</th><th style="width:40%;">Peso</th></tr></thead>
            <tbody>
            <?php foreach ($por_municipio as $mun => $qtd):
                $w = $total_fora > 0 ? round($qtd / $total_fora * 100) : 0; ?>
                <tr>
                    <td><strong><?= Controller::e($mun) ?></strong></td>
                    <td style="text-align:center; font-weight:700;"><?= (int)$qtd ?></td>
                    <td>
                        <div class="al-progress" style="margin-bottom:.2rem;">
                            <div class="al-progress-bar" style="width:<?= $w ?>%; background:var(--al-vermelho);"></div>
                        </div>
                        <span class="small text-mute"><?= $w ?>%</span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- ===== POR FISCAL ===== -->
<?php if (empty($grupos)): ?>
    <div class="al-card">
        <p class="text-mute" style="text-align:center; padding:1.5rem 0; margin:0;">
            <i class="fa-solid fa-circle-check" style="color:#1e9e57; font-size:1.4rem;"></i><br>
            Nenhum eleitor fora de Maceió no filtro selecionado.
        </p>
    </div>
<?php else: ?>
    <?php $coordAtual = null;
    foreach ($grupos as $g):
        $qtdFora = count($g['eleitores']);
        $totFis  = (int)$g['total_fiscal'];
        $pctFis  = $totFis > 0 ? round($qtdFora / $totFis * 100) : 0;

        // Faixa de quebra: agrupa visualmente os fiscais sob o coordenador
        if ($coordAtual !== $g['coordenador_nome']):
            $coordAtual = $g['coordenador_nome'];
            $resumoC = $por_coordenador[$coordAtual] ?? null; ?>
        <div style="background:var(--cor-primaria); color:#fff; padding:.55rem .9rem; border-radius:var(--raio);
                    margin:1.4rem 0 .7rem; display:flex; flex-wrap:wrap; gap:.5rem; align-items:center;">
            <strong style="font-size:1rem;">
                <i class="fa-solid fa-user-tie"></i> Coordenador: <?= Controller::e($coordAtual) ?>
            </strong>
            <?php if ($resumoC): ?>
            <span style="margin-left:auto; font-size:.8rem; opacity:.9;">
                <?= (int)$resumoC['fiscais'] ?> fiscal(is) &middot;
                <?= (int)$resumoC['fora'] ?> eleitor(es) fora de <?= (int)$resumoC['total'] ?>
            </span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="al-card" style="border-left:5px solid var(--al-vermelho); page-break-inside:avoid;">
        <div class="al-card-header" style="flex-wrap:wrap; gap:.4rem;">
            <h2 class="al-card-title" style="margin:0;">
                <i class="fa-solid fa-user" style="color:var(--cor-primaria)"></i>
                <?= Controller::e($g['fiscal_nome']) ?>
            </h2>
            <span class="al-status nao_apto" style="margin-left:.4rem;">
                <?= $qtdFora ?> de <?= $totFis ?> fora (<?= $pctFis ?>%)
            </span>
            <span class="text-mute small" style="margin-left:auto;">
                <i class="fa-solid fa-sitemap"></i>
                Vinculado a: <strong><?= Controller::e($g['coordenador_nome']) ?></strong>
                <?php if (!empty($g['fiscal_telefone'])): ?>
                    &middot; <?= Controller::e($g['fiscal_telefone']) ?>
                <?php endif; ?>
            </span>
        </div>
        <p class="text-mute small" style="margin:-.3rem 0 .7rem;">
            Municípios:
            <?php $partes = [];
                  foreach ($g['municipios'] as $m => $q) { $partes[] = Controller::e($m) . ' (' . (int)$q . ')'; }
                  echo implode(' &middot; ', $partes); ?>
        </p>
        <div class="al-table-wrap">
            <table class="al-table">
                <thead>
                    <tr>
                        <th style="width:40px;">#</th>
                        <th>Eleitor</th>
                        <th>Telefone</th>
                        <th>Título</th>
                        <th style="text-align:center;">Zona</th>
                        <th style="text-align:center;">Seção</th>
                        <th>Município do título</th>
                        <th>Local de votação</th>
                        <th style="text-align:center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($g['eleitores'] as $i => $e): ?>
                    <tr>
                        <td class="text-mute"><?= $i + 1 ?></td>
                        <td>
                            <a href="<?= BASE_URL ?>/eleitores/form?id=<?= (int)$e['id'] ?>">
                                <strong><?= Controller::e($e['nome']) ?></strong>
                            </a>
                            <?php if (!empty($e['bairro'])): ?>
                                <br><span class="small text-mute"><?= Controller::e($e['bairro']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= Controller::e($e['telefone']) ?></td>
                        <td class="small"><?= Controller::e($e['numero_titulo']) ?></td>
                        <td style="text-align:center;"><?= Controller::e($e['zona_eleitoral']) ?></td>
                        <td style="text-align:center;"><?= Controller::e($e['secao']) ?></td>
                        <td><strong style="color:var(--al-vermelho);"><?= Controller::e($e['tse_municipio']) ?></strong></td>
                        <td class="small"><?= Controller::e($e['tse_local'] ?: $e['local_votacao']) ?></td>
                        <td style="text-align:center;">
                            <span class="al-status <?= Controller::e($e['status']) ?>">
                                <?= ucfirst(str_replace('_', ' ', $e['status'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php if (!empty($sem_base)): ?>
<!-- ===== ZONA/SECAO QUE NAO EXISTE NA BASE DO TSE ===== -->
<div class="al-card" style="border-left:5px solid #8a6508; page-break-inside:avoid;">
    <div class="al-card-header" style="flex-wrap:wrap; gap:.4rem;">
        <h2 class="al-card-title" style="color:#8a6508; margin:0;">
            <i class="fa-solid fa-triangle-exclamation"></i> Zona/seção que não confere com o TSE
        </h2>
        <span class="text-mute small" style="margin-left:auto;"><?= count($sem_base) ?> eleitor(es)</span>
    </div>
    <p class="text-mute small" style="margin-top:0;">
        A combinação zona + seção destes eleitores <strong>não existe</strong> na base do TSE.
        Não dá para dizer se votam em Maceió ou não. Quase sempre é erro de leitura do título —
        conferir no e-Título e corrigir o cadastro.
    </p>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Eleitor</th>
                    <th>Telefone</th>
                    <th>Título</th>
                    <th style="text-align:center;">Zona</th>
                    <th style="text-align:center;">Seção</th>
                    <th>Fiscal</th>
                    <th>Vinculado a</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($sem_base as $e): ?>
                <tr>
                    <td>
                        <a href="<?= BASE_URL ?>/eleitores/form?id=<?= (int)$e['id'] ?>">
                            <strong><?= Controller::e($e['nome']) ?></strong>
                        </a>
                    </td>
                    <td><?= Controller::e($e['telefone']) ?></td>
                    <td class="small"><?= Controller::e($e['numero_titulo']) ?></td>
                    <td style="text-align:center; color:#8a6508; font-weight:700;"><?= Controller::e($e['zona_eleitoral']) ?></td>
                    <td style="text-align:center; color:#8a6508; font-weight:700;"><?= Controller::e($e['secao']) ?></td>
                    <td><?= Controller::e($e['fiscal_nome']) ?></td>
                    <td class="small text-mute"><?= Controller::e($e['coordenador_nome'] ?: '(sem coordenador)') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<style>
@media print {
    .no-print, .al-sidebar, .al-topbar, .btn-al { display: none !important; }
    .al-card { box-shadow: none; border: 1px solid #ccc; }
}
</style>
