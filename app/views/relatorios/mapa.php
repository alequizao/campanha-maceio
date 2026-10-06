<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Relatorio por Mapa (macrorregioes) - print/PDF.
 * Variaveis: $usuario, $ras, $todas_ras, $ra_id, $total_tse,
 *            $total_secoes_tse, $total_cadastros, $gerado_em
 *
 * - Quando $ra_id > 0, $ras contem somente a RA escolhida.
 * - Quando $ra_id == 0, $ras contem todas as RAs (uma secao por RA).
 * - $todas_ras sempre contem TODAS as macrorregioes (para o resumo geral).
 */

$todas = $todas_ras ?? $ras;

$totalConf = 0; $totalInd = 0; $totalNao = 0;
foreach ($todas as $r) {
    $totalConf += (int)($r['confirmado'] ?? 0);
    $totalInd  += (int)($r['indeciso']   ?? 0);
    $totalNao  += (int)($r['nao_apto']   ?? 0);
}
$totalGeral = (int)$total_cadastros;
$pct = function ($v) use ($totalGeral) {
    return $totalGeral > 0 ? round($v * 100 / $totalGeral, 1) : 0.0;
};

$raSelecionada = null;
if (!empty($ra_id)) {
    foreach ($ras as $r) {
        if ((int)$r['id'] === (int)$ra_id) { $raSelecionada = $r; break; }
    }
}
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Relatorio por Mapa - <?= htmlspecialchars(APP_NAME) ?></title>
<style>
@page { size: A4; margin: 16mm 14mm 18mm 14mm; }

* { box-sizing: border-box; }

:root {
    --azul:     #0033A0;
    --azul-d:   #002577;
    --vermelho: #C8102E;
    --texto:    #1F2937;
    --mute:     #5B6472;
    --linha:    #E1E5EA;
    --sucesso:  #1B7E34;
    --amarelo:  #8A6400;
    --bg:       #F8FAFC;
}

html, body {
    margin: 0; padding: 0;
    font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
    color: var(--texto);
    font-size: 10.5pt;
    line-height: 1.45;
    background: #fff;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.toolbar {
    position: sticky; top: 0;
    background: var(--azul);
    color: #fff;
    padding: .85rem 1.25rem;
    display: flex;
    align-items: center;
    gap: .75rem;
    box-shadow: 0 2px 6px rgba(0,0,0,.2);
    z-index: 999;
}
.toolbar .title { font-weight: 600; font-size: 1rem; margin-right: auto; }
.toolbar button, .toolbar a {
    background: #fff; color: var(--azul);
    border: 0; padding: .55rem 1.1rem; border-radius: 6px;
    font-weight: 600; cursor: pointer; text-decoration: none; font-size: .92rem;
}
.toolbar a.alt {
    background: transparent; color: #fff;
    border: 1px solid rgba(255,255,255,.5);
}
@media print { .toolbar { display: none; } }

.pagina { max-width: 190mm; margin: 0 auto; padding: 8mm 0; }

/* Cabecalho */
.cab {
    border-bottom: 3px solid var(--azul);
    padding-bottom: .8rem;
    margin-bottom: 1.2rem;
    display: flex; justify-content: space-between; align-items: flex-end;
    gap: 1rem; flex-wrap: wrap;
}
.cab h1 {
    margin: 0; color: var(--azul);
    font-size: 1.55rem; font-weight: 800; letter-spacing: -.4px;
}
.cab .sub { color: var(--mute); font-size: .85rem; margin-top: .2rem; }
.cab .meta { text-align: right; font-size: .78rem; color: var(--mute); }
.cab .meta strong { color: var(--texto); }
.cab .badge {
    display: inline-block;
    background: var(--vermelho); color: #fff;
    font-size: .7rem; font-weight: 700; letter-spacing: 1px;
    padding: 3px 9px; border-radius: 999px;
    vertical-align: middle; margin-left: .4rem;
}

/* Resumo cards */
.resumo {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: .55rem;
    margin-bottom: 1.1rem;
}
@media (max-width:640px){ .resumo { grid-template-columns: repeat(2, 1fr); } }
.kpi {
    min-width: 0;
    border: 1px solid var(--linha);
    border-left: 4px solid var(--azul);
    background: #fff;
    border-radius: 8px;
    padding: .6rem .8rem;
}
.kpi .v { font-size: 1.4rem; font-weight: 800; color: var(--azul); line-height: 1.05; }
.kpi .l { font-size: .68rem; color: var(--mute); text-transform: uppercase; letter-spacing: .7px; margin-top: .25rem; font-weight: 600; }
.kpi.ok    { border-left-color: var(--sucesso); } .kpi.ok    .v { color: var(--sucesso); }
.kpi.warn  { border-left-color: var(--amarelo); } .kpi.warn  .v { color: var(--amarelo); }
.kpi.bad   { border-left-color: var(--vermelho); } .kpi.bad  .v { color: var(--vermelho); }

/* Tabela de resumo */
@media (max-width:640px){ .tab-resumo { display:block; overflow-x:auto; } }
.tab-resumo {
    width: 100%;
    border-collapse: collapse;
    font-size: .82rem;
    margin-bottom: 1.4rem;
}
.tab-resumo th, .tab-resumo td {
    padding: .45rem .55rem;
    text-align: left;
    border-bottom: 1px solid var(--linha);
}
.tab-resumo thead th {
    background: var(--azul); color: #fff;
    font-size: .72rem; text-transform: uppercase; letter-spacing: .5px;
    border-bottom: 0;
}
.tab-resumo tbody tr:nth-child(odd) { background: var(--bg); }
.tab-resumo td.num, .tab-resumo th.num { text-align: right; font-variant-numeric: tabular-nums; }
.tab-resumo .ra-cor {
    display: inline-block; width: 10px; height: 10px;
    border-radius: 2px; vertical-align: middle; margin-right: 6px;
}
.tab-resumo tfoot td {
    font-weight: 700; background: #eef2f7;
    border-top: 2px solid var(--azul);
}

/* Secao por RA */
.ra-secao {
    page-break-inside: avoid;
    border: 1px solid var(--linha);
    border-radius: 8px;
    margin-bottom: 1rem;
    overflow: hidden;
    background: #fff;
}
.ra-secao + .ra-secao { margin-top: .8rem; }
.ra-secao.break { page-break-before: always; }

.ra-head {
    padding: .85rem 1rem;
    color: #fff;
    background: linear-gradient(135deg, var(--cor) 0%, var(--azul-d) 100%);
    display: flex; justify-content: space-between; gap: 1rem; align-items: flex-start;
}
.ra-head .id { font-size: .7rem; font-weight: 800; letter-spacing: 2px; opacity: .9; }
.ra-head h2 { margin: .1rem 0 .1rem; font-size: 1.15rem; font-weight: 800; letter-spacing: -.3px; }
.ra-head .eixo { font-size: .78rem; opacity: .9; }
.ra-head .stats { display: flex; gap: .4rem; flex-wrap: wrap; }
.ra-head .stat {
    background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.25);
    padding: .35rem .55rem; border-radius: 6px; min-width: 70px;
    text-align: center;
}
.ra-head .stat strong { display: block; font-size: 1.05rem; line-height: 1; }
.ra-head .stat span { font-size: .6rem; text-transform: uppercase; letter-spacing: .8px; opacity: .9; }

.ra-body { padding: .85rem 1rem; }
.ra-body .meta-line {
    color: var(--mute); font-size: .8rem; margin-bottom: .55rem;
    display: flex; justify-content: space-between; gap: .8rem; flex-wrap: wrap;
}
.ra-body .meta-line .pill {
    background: #f1f5f9; color: #334155;
    padding: 3px 9px; border-radius: 999px; font-weight: 600; font-size: .7rem;
}

.tab-bairros {
    width: 100%;
    border-collapse: collapse;
    font-size: .78rem;
    margin-top: .35rem;
}
.tab-bairros th, .tab-bairros td {
    padding: .35rem .5rem;
    text-align: left;
    border-bottom: 1px solid var(--linha);
}
.tab-bairros thead th {
    background: #f1f5f9; color: var(--texto);
    font-size: .68rem; text-transform: uppercase; letter-spacing: .5px;
    font-weight: 700;
    border-bottom: 1px solid var(--linha);
}
.tab-bairros td.num, .tab-bairros th.num { text-align: right; font-variant-numeric: tabular-nums; }
.tab-bairros tfoot td {
    font-weight: 700; background: #fafafa;
    border-top: 1px solid #cbd5e1;
}

.qual {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: .55rem;
    margin-top: .8rem;
}
.qual .box {
    background: var(--bg);
    border: 1px solid var(--linha);
    border-radius: 6px;
    padding: .55rem .7rem;
}
.qual .box h4 {
    color: var(--cor, var(--azul));
    margin: 0 0 .25rem;
    font-size: .65rem;
    font-weight: 800; text-transform: uppercase; letter-spacing: 1px;
}
.qual .box p { margin: 0; font-size: .8rem; line-height: 1.42; color: var(--texto); }

.rodape {
    margin-top: 1.5rem;
    text-align: center;
    color: var(--mute);
    font-size: .72rem;
    border-top: 1px solid var(--linha);
    padding-top: .55rem;
}
</style>
</head>
<body>

<div class="toolbar">
    <span class="title">Relatorio por Mapa <?= $raSelecionada ? '- ' . htmlspecialchars($raSelecionada['nome']) : '- Todas as macrorregioes' ?></span>
    <button onclick="window.print()">Imprimir / Salvar PDF</button>
    <a class="alt" href="<?= BASE_URL ?>/relatorios">Voltar</a>
</div>

<div class="pagina">

    <header class="cab">
        <div>
            <h1>
                Relatorio por Mapa
                <span class="badge">RA</span>
            </h1>
            <div class="sub">
                <?php if ($raSelecionada): ?>
                    Macrorregiao <strong><?= htmlspecialchars($raSelecionada['cod']) ?></strong>
                    &middot; <?= htmlspecialchars($raSelecionada['nome']) ?>
                    &middot; eixo <?= htmlspecialchars($raSelecionada['eixo']) ?>
                <?php else: ?>
                    Visao das 6 macrorregioes operacionais de Maceio
                <?php endif; ?>
            </div>
        </div>
        <div class="meta">
            <div>Gerado em <strong><?= htmlspecialchars($gerado_em) ?></strong></div>
            <div>Por <strong><?= htmlspecialchars($usuario['nome'] ?? '-') ?></strong> &middot; <?= htmlspecialchars(ucfirst($usuario['tipo'] ?? '-')) ?></div>
        </div>
    </header>

    <!-- KPIs gerais (sempre considera o universo todo) -->
    <div class="resumo">
        <div class="kpi">
            <div class="v"><?= number_format((int)$total_tse, 0, ',', '.') ?></div>
            <div class="l">Eleitorado TSE (Maceio)</div>
        </div>
        <div class="kpi ok">
            <div class="v"><?= number_format($totalConf, 0, ',', '.') ?></div>
            <div class="l">Confirmados (<?= number_format($pct($totalConf), 1, ',', '.') ?>%)</div>
        </div>
        <div class="kpi warn">
            <div class="v"><?= number_format($totalInd, 0, ',', '.') ?></div>
            <div class="l">Indecisos (<?= number_format($pct($totalInd), 1, ',', '.') ?>%)</div>
        </div>
        <div class="kpi bad">
            <div class="v"><?= number_format($totalNao, 0, ',', '.') ?></div>
            <div class="l">Nao aptos (<?= number_format($pct($totalNao), 1, ',', '.') ?>%)</div>
        </div>
    </div>

    <!-- Tabela resumo: sempre lista TODAS as RAs (mesmo no modo filtrado, p/ contexto) -->
    <table class="tab-resumo">
        <thead>
            <tr>
                <th>Macrorregiao</th>
                <th>Eixo</th>
                <th class="num">Cadastros</th>
                <th class="num">Confirm.</th>
                <th class="num">Indecisos</th>
                <th class="num">Não aptos</th>
                <th class="num">% Total</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($todas as $r): ?>
            <tr<?= ($raSelecionada && (int)$r['id'] === (int)$raSelecionada['id']) ? ' style="background:#fff7d6;"' : '' ?>>
                <td>
                    <span class="ra-cor" style="background: <?= htmlspecialchars($r['cor']) ?>;"></span>
                    <strong><?= htmlspecialchars($r['cod']) ?></strong>
                    &middot; <?= htmlspecialchars($r['nome']) ?>
                </td>
                <td><?= htmlspecialchars($r['eixo']) ?></td>
                <td class="num"><?= number_format((int)$r['cadastros'], 0, ',', '.') ?></td>
                <td class="num"><?= number_format((int)($r['confirmado'] ?? 0), 0, ',', '.') ?></td>
                <td class="num"><?= number_format((int)($r['indeciso']   ?? 0), 0, ',', '.') ?></td>
                <td class="num"><?= number_format((int)($r['nao_apto']   ?? 0), 0, ',', '.') ?></td>
                <td class="num"><?= number_format((float)$r['cobertura_pct'], 1, ',', '.') ?>%</td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2">TOTAL</td>
                <td class="num"><?= number_format($totalGeral, 0, ',', '.') ?></td>
                <td class="num"><?= number_format($totalConf, 0, ',', '.') ?></td>
                <td class="num"><?= number_format($totalInd, 0, ',', '.') ?></td>
                <td class="num"><?= number_format($totalNao, 0, ',', '.') ?></td>
                <td class="num">100%</td>
            </tr>
        </tfoot>
    </table>

    <?php foreach ($ras as $idx => $ra): ?>
        <?php
            $cor = htmlspecialchars($ra['cor']);
            $totalRa = (int)$ra['cadastros'];
            $confRa  = (int)($ra['confirmado'] ?? 0);
            $indRa   = (int)($ra['indeciso']   ?? 0);
            $naoRa   = (int)($ra['nao_apto']   ?? 0);
            $bairros = $ra['bairros'] ?? [];
            usort($bairros, fn($a,$b) => ($b['total'] ?? 0) <=> ($a['total'] ?? 0));
        ?>
        <section class="ra-secao <?= $idx > 0 && count($ras) > 1 ? 'break' : '' ?>" style="--cor: <?= $cor ?>;">
            <header class="ra-head">
                <div>
                    <div class="id"><?= htmlspecialchars($ra['cod']) ?></div>
                    <h2><?= htmlspecialchars($ra['nome']) ?></h2>
                    <div class="eixo"><?= htmlspecialchars($ra['eixo']) ?></div>
                </div>
                <div class="stats">
                    <div class="stat"><strong><?= count($bairros) ?></strong><span>Bairros</span></div>
                    <div class="stat"><strong><?= number_format($totalRa, 0, ',', '.') ?></strong><span>Cadast.</span></div>
                    <div class="stat"><strong><?= number_format($confRa, 0, ',', '.') ?></strong><span>Conf.</span></div>
                    <div class="stat"><strong><?= number_format($indRa, 0, ',', '.') ?></strong><span>Indec.</span></div>
                    <div class="stat"><strong><?= number_format($naoRa, 0, ',', '.') ?></strong><span>N/apto</span></div>
                </div>
            </header>
            <div class="ra-body">
                <div class="meta-line">
                    <span><span class="pill"><?= htmlspecialchars($ra['prioridade']) ?></span></span>
                    <span><strong><?= number_format((float)$ra['cobertura_pct'], 1, ',', '.') ?>%</strong> do total cadastrado</span>
                </div>

                <table class="tab-bairros">
                    <thead>
                        <tr>
                            <th>Bairro</th>
                            <th class="num">Cadastros</th>
                            <th class="num">Confirmados</th>
                            <th class="num">Indecisos</th>
                            <th class="num">Não aptos</th>
                            <th class="num">% da RA</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($bairros)): ?>
                        <tr><td colspan="6" style="text-align:center; color:var(--mute); padding: .7rem;">Sem bairros cadastrados.</td></tr>
                    <?php else: foreach ($bairros as $b):
                        $bt = (int)($b['total'] ?? 0);
                        $pctRa = $totalRa > 0 ? round($bt * 100 / $totalRa, 1) : 0.0;
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($b['nome']) ?></td>
                            <td class="num"><?= number_format($bt, 0, ',', '.') ?></td>
                            <td class="num"><?= number_format((int)($b['confirmado'] ?? 0), 0, ',', '.') ?></td>
                            <td class="num"><?= number_format((int)($b['indeciso']   ?? 0), 0, ',', '.') ?></td>
                            <td class="num"><?= number_format((int)($b['nao_apto']   ?? 0), 0, ',', '.') ?></td>
                            <td class="num"><?= number_format($pctRa, 1, ',', '.') ?>%</td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total da macrorregiao</td>
                            <td class="num"><?= number_format($totalRa, 0, ',', '.') ?></td>
                            <td class="num"><?= number_format($confRa, 0, ',', '.') ?></td>
                            <td class="num"><?= number_format($indRa, 0, ',', '.') ?></td>
                            <td class="num"><?= number_format($naoRa, 0, ',', '.') ?></td>
                            <td class="num">100%</td>
                        </tr>
                    </tfoot>
                </table>

                <div class="qual">
                    <div class="box">
                        <h4>Perfil eleitoral</h4>
                        <p><?= htmlspecialchars($ra['perfil_eleitoral']) ?></p>
                    </div>
                    <div class="box">
                        <h4>Densidade</h4>
                        <p><?= htmlspecialchars($ra['densidade']) ?></p>
                    </div>
                    <div class="box">
                        <h4>Importancia estrategica</h4>
                        <p><?= htmlspecialchars($ra['importancia']) ?></p>
                    </div>
                    <div class="box">
                        <h4>Liderancas presentes</h4>
                        <p><?= htmlspecialchars($ra['liderancas']) ?></p>
                    </div>
                    <div class="box">
                        <h4>Comportamento eleitoral</h4>
                        <p><?= htmlspecialchars($ra['comportamento']) ?></p>
                    </div>
                    <div class="box">
                        <h4>Observacoes territoriais</h4>
                        <p><?= htmlspecialchars($ra['observacoes']) ?></p>
                    </div>
                </div>
            </div>
        </section>
    <?php endforeach; ?>

    <div class="rodape">
        Documento oficial - <?= htmlspecialchars(APP_NAME) ?> - Inteligencia territorial por macrorregiao.
    </div>
</div>

</body>
</html>
