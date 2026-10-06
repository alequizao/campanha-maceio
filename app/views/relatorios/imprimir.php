<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Relatorio profissional para impressao / PDF.
 * Identidade visual da Bandeira de Maceio.
 * Aberto em nova aba; o navegador gera o PDF via Ctrl+P -> "Salvar como PDF".
 */
$total       = (int)$stats['total'];
$confirmado  = (int)$stats['por_status']['confirmado'];
$indeciso    = (int)$stats['por_status']['indeciso'];
$naoApoia    = (int)$stats['por_status']['nao_apto'];
$pct = function ($v) use ($total) {
    return $total > 0 ? round($v * 100 / $total, 1) : 0;
};
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Relatorio de Campanha - <?= htmlspecialchars(APP_NAME) ?></title>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
    /* ============= Configuracao da pagina PDF ============= */
    @page {
        size: A4;
        margin: 18mm 14mm 22mm 14mm;
    }
    @page :first {
        margin: 0;
    }

    * { box-sizing: border-box; }

    :root {
        --azul:     #0033A0;
        --azul-d:   #002577;
        --vermelho: #C8102E;
        --branco:   #FFFFFF;
        --texto:    #1F2937;
        --mute:     #5B6472;
        --linha:    #E1E5EA;
        --sucesso:  #1B7E34;
        --amarelo:  #8A6400;
        --bg:       #F8FAFC;
    }

    html, body {
        margin: 0;
        padding: 0;
        font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
        color: var(--texto);
        font-size: 11pt;
        line-height: 1.45;
        background: #fff;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    /* ============= Barra de acoes (so na tela) ============= */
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
    .toolbar .title {
        font-weight: 600;
        font-size: 1rem;
        margin-right: auto;
    }
    .toolbar button, .toolbar a {
        background: #fff;
        color: var(--azul);
        border: 0;
        padding: .55rem 1.1rem;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        font-size: .92rem;
    }
    .toolbar a.alt {
        background: transparent;
        color: #fff;
        border: 1px solid rgba(255,255,255,.5);
    }

    /* ============= CAPA ============= */
    .capa {
        page-break-after: always;
        position: relative;
        height: 297mm;
        width: 210mm;
        margin: 0 auto;
        padding: 0;
        background:
            linear-gradient(180deg,
                var(--azul) 0 38%,
                #fff 38% 62%,
                var(--azul) 62% 100%);
        overflow: hidden;
    }
    .capa .faixa-vermelha {
        position: absolute;
        top: 38%; left: 0; right: 0;
        height: 8mm;
        background: var(--vermelho);
    }
    .capa .faixa-vermelha-2 {
        position: absolute;
        bottom: 38%; left: 0; right: 0;
        height: 8mm;
        background: var(--vermelho);
    }
    .capa .conteudo {
        position: absolute;
        top: 38%; left: 0; right: 0;
        height: 24%;
        padding: 4rem 3rem;
        background: #fff;
        text-align: center;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .capa .selo {
        display: inline-block;
        font-size: .8rem;
        text-transform: uppercase;
        letter-spacing: 4px;
        color: var(--vermelho);
        font-weight: 700;
        margin-bottom: 1rem;
    }
    .capa h1 {
        color: var(--azul);
        font-size: 2.4rem;
        margin: 0 0 .35rem;
        letter-spacing: -.5px;
    }
    .capa .subtitulo {
        color: var(--texto);
        font-size: 1.1rem;
        margin: 0;
        font-weight: 500;
    }
    .capa .escudo {
        position: absolute;
        top: 4rem; left: 0; right: 0;
        text-align: center;
        color: #fff;
    }
    .capa .escudo .estado {
        font-size: 1rem;
        text-transform: uppercase;
        letter-spacing: 5px;
        opacity: .85;
    }
    .capa .escudo .nome {
        font-size: 1.6rem;
        font-weight: 700;
        margin-top: .25rem;
    }
    .capa .meta {
        position: absolute;
        bottom: 4rem; left: 0; right: 0;
        text-align: center;
        color: #fff;
        font-size: .9rem;
    }
    .capa .meta strong { display: block; font-size: 1rem; margin-bottom: .15rem; }
    .capa .meta .linha-meta { margin: .35rem 0; }

    /* ============= Header/footer fixos das paginas internas ============= */
    .page-header {
        position: fixed;
        top: 0; left: 0; right: 0;
        height: 14mm;
        padding: 4mm 14mm 0;
        border-bottom: 2px solid var(--vermelho);
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 8pt;
        color: var(--azul);
    }
    .page-header .brand {
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1.5px;
    }
    .page-header .brand .stripe {
        display: inline-block;
        width: 4px; height: 14px;
        background: var(--vermelho);
        vertical-align: middle;
        margin-right: .5rem;
    }
    .page-footer {
        position: fixed;
        bottom: 0; left: 0; right: 0;
        height: 12mm;
        padding: 0 14mm;
        border-top: 1px solid var(--linha);
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 7.5pt;
        color: var(--mute);
        background: #fff;
    }
    .page-footer .confidencial {
        text-transform: uppercase;
        letter-spacing: 2px;
        color: var(--vermelho);
        font-weight: 700;
    }

    /* ============= CONTEUDO ============= */
    .conteudo-wrap {
        padding: 0;
    }
    .secao {
        page-break-inside: avoid;
        margin-bottom: 1.5rem;
    }
    .secao + .secao { margin-top: 0; }

    h2.titulo-secao {
        color: var(--azul);
        font-size: 1.05rem;
        margin: 0 0 .85rem;
        padding: 0 0 .4rem;
        border-bottom: 2px solid var(--azul);
        display: flex;
        align-items: center;
        gap: .5rem;
        text-transform: uppercase;
        letter-spacing: .8px;
    }
    h2.titulo-secao::before {
        content: "";
        display: inline-block;
        width: 6px; height: 18px;
        background: var(--vermelho);
        border-radius: 2px;
    }

    /* Sumario executivo - cards */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: .65rem;
        margin-bottom: 1rem;
    }
    .kpi {
        border: 1px solid var(--linha);
        border-left: 5px solid var(--azul);
        border-radius: 4px;
        padding: .75rem .85rem;
        background: var(--bg);
        page-break-inside: avoid;
    }
    .kpi.success { border-left-color: var(--sucesso); }
    .kpi.warning { border-left-color: var(--amarelo); }
    .kpi.danger  { border-left-color: var(--vermelho); }

    .kpi .label {
        font-size: 7.5pt;
        text-transform: uppercase;
        color: var(--mute);
        letter-spacing: .5px;
        font-weight: 600;
    }
    .kpi .valor {
        font-size: 1.7rem;
        font-weight: 700;
        color: var(--azul);
        margin-top: .15rem;
        line-height: 1;
    }
    .kpi.success .valor { color: var(--sucesso); }
    .kpi.warning .valor { color: var(--amarelo); }
    .kpi.danger  .valor { color: var(--vermelho); }
    .kpi .pct {
        font-size: 9pt;
        color: var(--mute);
        margin-top: .15rem;
    }

    /* Sumario textual */
    .sumario-exec {
        background: linear-gradient(135deg, #f8faff 0%, #ffffff 100%);
        border: 1px solid var(--linha);
        border-left: 4px solid var(--azul);
        padding: 1rem 1.25rem;
        margin-bottom: 1.25rem;
        border-radius: 4px;
        font-size: 10pt;
    }
    .sumario-exec p { margin: 0 0 .4rem; }
    .sumario-exec p:last-child { margin: 0; }
    .sumario-exec strong { color: var(--azul); }

    /* Filtros aplicados */
    .filtros-tags {
        margin: -.3rem 0 1rem;
    }
    .filtros-tags .tag {
        display: inline-block;
        background: #eef3ff;
        color: var(--azul);
        font-size: 8.5pt;
        padding: .2rem .55rem;
        border-radius: 999px;
        border: 1px solid #c8d6f4;
        margin: .15rem .25rem .15rem 0;
    }
    .filtros-tags .tag b { font-weight: 600; }

    /* Graficos */
    .charts-grid {
        display: grid;
        grid-template-columns: 1fr 1.6fr;
        gap: 1rem;
        margin-bottom: 1.5rem;
        page-break-inside: avoid;
    }
    .chart-card {
        border: 1px solid var(--linha);
        border-radius: 4px;
        padding: .8rem;
        background: #fff;
    }
    .chart-card h3 {
        margin: 0 0 .5rem;
        font-size: .85rem;
        color: var(--azul);
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .5px;
    }
    .chart-box {
        position: relative;
        height: 200px;
    }

    /* Tabelas */
    table.tab {
        width: 100%;
        border-collapse: collapse;
        font-size: 9.5pt;
        margin-bottom: 1rem;
    }
    table.tab thead th {
        background: var(--azul);
        color: #fff;
        text-align: left;
        padding: .45rem .55rem;
        font-weight: 600;
        font-size: 8.5pt;
        text-transform: uppercase;
        letter-spacing: .4px;
    }
    table.tab tbody td {
        padding: .4rem .55rem;
        border-bottom: 1px solid var(--linha);
        vertical-align: middle;
    }
    table.tab tbody tr:nth-child(odd) td { background: #f8fafd; }
    table.tab .right { text-align: right; }
    table.tab .center { text-align: center; }
    table.tab .num   { font-weight: 700; color: var(--azul); }

    .progress {
        background: #e9eef5;
        border-radius: 999px;
        height: 8px;
        overflow: hidden;
    }
    .progress > span {
        display: block;
        height: 100%;
        background: var(--azul);
        border-radius: 999px;
    }
    .progress > span.warn { background: var(--amarelo); }
    .progress > span.danger { background: var(--vermelho); }

    .dot {
        display: inline-block;
        width: 10px; height: 10px;
        border-radius: 50%;
        margin-right: .35rem;
        vertical-align: middle;
        border: 1px solid rgba(0,0,0,.1);
    }

    .badge-status {
        display: inline-block;
        padding: .12rem .55rem;
        border-radius: 999px;
        font-size: 7.5pt;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .3px;
    }
    .badge-status.confirmado { background: #e8f5ec; color: var(--sucesso); }
    .badge-status.indeciso   { background: #fff3cf; color: var(--amarelo); }
    .badge-status.nao_apto  { background: #fde3e7; color: var(--vermelho); }

    .vazio {
        padding: 1rem;
        text-align: center;
        color: var(--mute);
        font-style: italic;
        background: #f8fafd;
        border-radius: 4px;
    }

    /* Margem de seguranca para o header/footer fixos nas paginas internas */
    .conteudo-paginas {
        padding: 18mm 0 14mm;
    }

    /* ============= Regras especificas de impressao ============= */
    @media screen {
        body { background: #e8ecef; }
        .capa, .conteudo-paginas {
            margin: 1rem auto;
            box-shadow: 0 4px 16px rgba(0,0,0,.15);
            background: #fff;
        }
        .conteudo-paginas {
            width: 210mm;
            min-height: 280mm;
            padding: 25mm 14mm 25mm;
        }
        /* Na tela mostramos o cabecalho/rodape estaticos no topo do bloco */
        .page-header, .page-footer { position: relative; }
        .page-header { margin: 0 0 1rem; }
        .page-footer { margin: 1.25rem 0 0; }
    }
    @media print {
        .toolbar { display: none !important; }
        body { background: #fff; }
        .conteudo-paginas { padding: 0; }
        /* Na impressao, header/footer ficam fixos via @page */
        .page-header, .page-footer { display: none; }
    }

    /* No modo de impressao, usamos running header/footer via @page (Chrome aceita simulado com posicao fixed). */
    @media print {
        .print-header, .print-footer {
            position: fixed;
            left: 0; right: 0;
            background: #fff;
        }
        .print-header { top: 0; }
        .print-footer { bottom: 0; }
    }
</style>
</head>
<body>

<!-- ===== Barra de acoes (oculta no PDF) ===== -->
<div class="toolbar">
    <div class="title">Relatorio de Campanha - pronto para impressao / PDF</div>
    <button type="button" onclick="window.print()">Imprimir / Salvar como PDF</button>
    <a href="<?= BASE_URL ?>/relatorios" class="alt">Voltar</a>
</div>

<!-- ============= CAPA ============= -->
<section class="capa">
    <div class="escudo">
        <div class="estado">Estado de Alagoas</div>
        <div class="nome">Sistema de Gestao de Campanha</div>
    </div>

    <div class="faixa-vermelha"></div>
    <div class="conteudo">
        <span class="selo">Documento Oficial</span>
        <h1>Relatorio Estrategico de Campanha</h1>
        <p class="subtitulo">Analise consolidada de eleitores, fiscais e cobertura territorial</p>
    </div>
    <div class="faixa-vermelha-2"></div>

    <div class="meta">
        <div class="linha-meta">
            <strong>Gerado em</strong>
            <?= htmlspecialchars($gerado_em) ?>
        </div>
        <div class="linha-meta">
            <strong>Solicitante</strong>
            <?= htmlspecialchars($usuario['nome']) ?> &nbsp;&middot;&nbsp; <?= strtoupper(htmlspecialchars($usuario['tipo'])) ?>
        </div>
        <div class="linha-meta">
            <?= htmlspecialchars(APP_NAME) ?> &middot; v<?= htmlspecialchars(APP_VERSION) ?>
        </div>
    </div>
</section>

<!-- ============= MIOLO ============= -->
<div class="conteudo-paginas">

    <header class="page-header">
        <div class="brand"><span class="stripe"></span> <?= htmlspecialchars(APP_NAME) ?></div>
        <div>Relatorio Estrategico &middot; <?= htmlspecialchars($gerado_em) ?></div>
    </header>

    <!-- Sumario Executivo -->
    <section class="secao">
        <h2 class="titulo-secao">Sumario Executivo</h2>

        <?php if (!empty($filtros)): ?>
            <div class="filtros-tags">
                <span style="font-size:8.5pt; color: var(--mute); margin-right:.35rem;">Filtros aplicados:</span>
                <?php foreach ($filtros as $k => $v): ?>
                    <span class="tag"><b><?= htmlspecialchars($k) ?>:</b> <?= htmlspecialchars($v) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="kpi-grid">
            <div class="kpi">
                <div class="label">Total de Eleitores</div>
                <div class="valor"><?= number_format($total, 0, ',', '.') ?></div>
                <div class="pct">100% da base</div>
            </div>
            <div class="kpi success">
                <div class="label">Confirmados</div>
                <div class="valor"><?= number_format($confirmado, 0, ',', '.') ?></div>
                <div class="pct"><?= $pct($confirmado) ?>% da base</div>
            </div>
            <div class="kpi warning">
                <div class="label">Indecisos</div>
                <div class="valor"><?= number_format($indeciso, 0, ',', '.') ?></div>
                <div class="pct"><?= $pct($indeciso) ?>% da base</div>
            </div>
            <div class="kpi danger">
                <div class="label">Nao Apto</div>
                <div class="valor"><?= number_format($naoApoia, 0, ',', '.') ?></div>
                <div class="pct"><?= $pct($naoApoia) ?>% da base</div>
            </div>
        </div>

        <div class="sumario-exec">
            <?php if ($total === 0): ?>
                <p>Ainda nao ha eleitores cadastrados no escopo de visualizacao deste usuario.</p>
            <?php else: ?>
                <p>
                    A campanha conta com <strong><?= number_format($total, 0, ',', '.') ?> eleitores</strong>
                    cadastrados no escopo deste relatorio. Desse total,
                    <strong><?= $pct($confirmado) ?>%</strong> ja confirmaram apoio,
                    <strong><?= $pct($indeciso) ?>%</strong> permanecem indecisos
                    <?php if ($naoApoia > 0): ?>
                        e <strong><?= $pct($naoApoia) ?>%</strong> declararam nao apoiar.
                    <?php else: ?>.
                    <?php endif; ?>
                </p>
                <?php
                $topLid = $stats['por_lideranca'][0] ?? null;
                $topReg = null;
                foreach ($stats['por_regiao'] as $r) { if ((int)$r['qtd'] > 0) { $topReg = $r; break; } }
                ?>
                <?php if ($topLid && (int)$topLid['qtd'] > 0): ?>
                    <p>
                        O fiscal de maior alcance e <strong><?= htmlspecialchars($topLid['nome']) ?></strong>
                        com <strong><?= (int)$topLid['qtd'] ?></strong> eleitores cadastrados
                        (<?= round((int)$topLid['qtd'] * 100 / LIMITE_ELEITORES_LIDERANCA) ?>% da meta individual).
                    </p>
                <?php endif; ?>
                <?php if ($topReg): ?>
                    <p>
                        A regiao com maior concentracao e <strong><?= htmlspecialchars($topReg['nome']) ?></strong>,
                        respondendo por <strong><?= (int)$topReg['qtd'] ?></strong> eleitores.
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Graficos -->
    <?php if ($total > 0): ?>
    <section class="secao">
        <h2 class="titulo-secao">Visao Grafica</h2>
        <div class="charts-grid">
            <div class="chart-card">
                <h3>Distribuição por Status</h3>
                <div class="chart-box"><canvas id="grafStatus"></canvas></div>
            </div>
            <div class="chart-card">
                <h3>Top 10 Fiscais (eleitores)</h3>
                <div class="chart-box"><canvas id="grafLid"></canvas></div>
            </div>
        </div>

        <?php if (!empty($stats['por_regiao'])): ?>
        <div class="chart-card" style="page-break-inside: avoid; margin-bottom: 1.5rem;">
            <h3>Eleitores por Região</h3>
            <div class="chart-box" style="height: 220px;"><canvas id="grafReg"></canvas></div>
        </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <!-- Liderancas -->
    <?php if (!empty($stats['por_lideranca'])): ?>
    <section class="secao">
        <h2 class="titulo-secao">Desempenho por Fiscal</h2>
        <table class="tab">
            <thead>
                <tr>
                    <th style="width: 5%;" class="center">#</th>
                    <th>Fiscal</th>
                    <th style="width: 30%;">Ocupacao da meta</th>
                    <th style="width: 12%;" class="right">Eleitores</th>
                    <th style="width: 10%;" class="right">% Meta</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($stats['por_lideranca'] as $i => $l):
                $qtd  = (int)$l['qtd'];
                $pctMeta = min(100, round($qtd * 100 / LIMITE_ELEITORES_LIDERANCA, 1));
                $cls  = $pctMeta >= 100 ? 'danger' : ($pctMeta >= 80 ? 'warn' : '');
            ?>
                <tr>
                    <td class="center"><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($l['nome']) ?></td>
                    <td>
                        <div class="progress">
                            <span class="<?= $cls ?>" style="width: <?= $pctMeta ?>%;"></span>
                        </div>
                    </td>
                    <td class="right num"><?= $qtd ?> / <?= LIMITE_ELEITORES_LIDERANCA ?></td>
                    <td class="right"><?= $pctMeta ?>%</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <?php endif; ?>

    <!-- Coordenadores (apenas supervisao) -->
    <?php if (eh_supervisao($usuario) && !empty($stats['por_delegado'])): ?>
    <section class="secao">
        <h2 class="titulo-secao">Desempenho por Coordenador</h2>
        <table class="tab">
            <thead>
                <tr>
                    <th style="width: 5%;" class="center">#</th>
                    <th>Coordenador</th>
                    <th style="width: 35%;">Participacao</th>
                    <th style="width: 12%;" class="right">Eleitores</th>
                    <th style="width: 10%;" class="right">% Total</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $maxC = 0;
            foreach ($stats['por_delegado'] as $c) $maxC = max($maxC, (int)$c['qtd']);
            foreach ($stats['por_delegado'] as $i => $c):
                $qtd = (int)$c['qtd'];
                $pctTot = $total ? round($qtd * 100 / $total, 1) : 0;
                $bar    = $maxC ? round($qtd * 100 / $maxC, 1) : 0;
            ?>
                <tr>
                    <td class="center"><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($c['nome']) ?></td>
                    <td><div class="progress"><span style="width: <?= $bar ?>%;"></span></div></td>
                    <td class="right num"><?= $qtd ?></td>
                    <td class="right"><?= $pctTot ?>%</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <?php endif; ?>

    <!-- Regioes -->
    <?php if (!empty($stats['por_regiao'])): ?>
    <section class="secao">
        <h2 class="titulo-secao">Cobertura por Regiao</h2>
        <table class="tab">
            <thead>
                <tr>
                    <th>Região</th>
                    <th style="width: 40%;">Participacao</th>
                    <th style="width: 12%;" class="right">Eleitores</th>
                    <th style="width: 10%;" class="right">%</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $maxR = 0;
            foreach ($stats['por_regiao'] as $r) $maxR = max($maxR, (int)$r['qtd']);
            foreach ($stats['por_regiao'] as $r):
                $qtd = (int)$r['qtd'];
                $pctTot = $total ? round($qtd * 100 / $total, 1) : 0;
                $bar = $maxR ? round($qtd * 100 / $maxR, 1) : 0;
            ?>
                <tr>
                    <td>
                        <span class="dot" style="background: <?= htmlspecialchars($r['cor']) ?>;"></span>
                        <?= htmlspecialchars($r['nome']) ?>
                    </td>
                    <td><div class="progress"><span style="width: <?= $bar ?>%; background: <?= htmlspecialchars($r['cor']) ?>;"></span></div></td>
                    <td class="right num"><?= $qtd ?></td>
                    <td class="right"><?= $pctTot ?>%</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <?php endif; ?>

    <!-- Zonas eleitorais -->
    <?php if (!empty($stats['por_zona'])): ?>
    <section class="secao">
        <h2 class="titulo-secao">Cobertura por Zona Eleitoral</h2>
        <table class="tab">
            <thead>
                <tr>
                    <th style="width: 12%;">Zona</th>
                    <th>Cidade</th>
                    <th style="width: 35%;">Participacao</th>
                    <th style="width: 12%;" class="right">Eleitores</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $maxZ = 0;
            foreach ($stats['por_zona'] as $z) $maxZ = max($maxZ, (int)$z['qtd']);
            foreach ($stats['por_zona'] as $z):
                $qtd = (int)$z['qtd'];
                $bar = $maxZ ? round($qtd * 100 / $maxZ, 1) : 0;
            ?>
                <tr>
                    <td class="num"><?= htmlspecialchars($z['zona']) ?></td>
                    <td><?= htmlspecialchars($z['cidade']) ?></td>
                    <td><div class="progress"><span style="width: <?= $bar ?>%;"></span></div></td>
                    <td class="right num"><?= $qtd ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <?php endif; ?>

    <!-- Lista detalhada de eleitores (respeita filtros) -->
    <section class="secao">
        <h2 class="titulo-secao">Relacao Detalhada de Eleitores</h2>
        <?php if (empty($eleitores)): ?>
            <div class="vazio">Nenhum eleitor encontrado para os filtros aplicados.</div>
        <?php else: ?>
            <?php if (!empty($lista_truncada)): ?>
                <div style="background:#fff7ed; border:1px solid #fdba74; border-left:4px solid #f97316;
                            color:#7c2d12; padding:.65rem .85rem; border-radius:4px;
                            margin: 0 0 .8rem; font-size:9pt;">
                    <strong>Atencao:</strong> ha
                    <strong><?= number_format((int)$total_eleitores, 0, ',', '.') ?></strong>
                    eleitor(es) atendendo aos filtros, mas a relacao detalhada foi limitada
                    aos <strong><?= number_format((int)$max_detalhe, 0, ',', '.') ?></strong> mais recentes
                    para evitar travamento do navegador. Use filtros (delegado, fiscal, regiao, status)
                    para refinar a lista ou baixe o <em>CSV completo</em> em <em>Eleitores &gt; Exportar CSV</em>.
                </div>
            <?php endif; ?>
            <p style="font-size:8.5pt; color:var(--mute); margin: -.4rem 0 .6rem;">
                Total nesta relacao: <strong style="color:var(--azul);"><?= count($eleitores) ?></strong>
                <?php if (!empty($lista_truncada)): ?>
                    de <?= number_format((int)$total_eleitores, 0, ',', '.') ?>
                <?php endif; ?>
                eleitor(es).
            </p>
            <?php
            $fmtTel = function ($t) {
                $t = preg_replace('/\D+/', '', (string)$t);
                if (strlen($t) === 11) return sprintf('(%s) %s-%s', substr($t,0,2), substr($t,2,5), substr($t,7));
                if (strlen($t) === 10) return sprintf('(%s) %s-%s', substr($t,0,2), substr($t,2,4), substr($t,6));
                return $t;
            };
            ?>
            <style>
                /* Aptidao - reflete os dados reais do banco no relatorio estrategico */
                .pdf-apt-list { display:flex; flex-direction:column; gap:3px; line-height:1.1; }
                .pdf-apt { display:inline-flex; align-items:center; gap:5px;
                           font-size: 8.5pt; font-weight: 600; white-space: nowrap; }
                .pdf-apt .pdf-apt-box {
                    width: 12px; height: 12px;
                    border: 1.3px solid currentColor;
                    border-radius: 2px;
                    position: relative;
                    box-sizing: border-box;
                    flex: 0 0 12px;
                }
                .pdf-apt.on  { color: #2E7D32; }
                .pdf-apt.off { color: #B0B6BD; }
                .pdf-apt.on .pdf-apt-box {
                    background: #2E7D32; border-color: #2E7D32;
                }
                .pdf-apt.on .pdf-apt-box::after {
                    content:""; position:absolute; left:2px; top:-1px;
                    width:4px; height:8px;
                    border-right:1.5px solid #fff; border-bottom:1.5px solid #fff;
                    transform: rotate(45deg);
                }
            </style>
            <table class="tab">
                <thead>
                    <tr>
                        <th style="width: 4%;" class="center">#</th>
                        <th>Nome</th>
                        <th style="width: 16%;">Telefones</th>
                        <th>Bairro / Cidade</th>
                        <th style="width: 10%; white-space:nowrap;" class="center">Zona / Seção</th>
                        <th style="width: 9%;">Aptidão</th>
                        <th>Fiscal</th>
                        <th style="width: 12%;" class="center">Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($eleitores as $i => $e): ?>
                    <tr>
                        <td class="center"><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($e['nome']) ?></td>
                        <td>
                            <?= htmlspecialchars($fmtTel($e['telefone'])) ?>
                            <?php if (!empty($e['telefone2'])): ?>
                                <div style="color:var(--mute); font-size:8.5pt;">
                                    <?= htmlspecialchars($fmtTel($e['telefone2'])) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($e['bairro'] ?? '') ?>
                            <?php if (!empty($e['cidade'])): ?>
                                <span style="color: var(--mute);"> &middot; <?= htmlspecialchars($e['cidade']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="center" style="white-space:nowrap;">
                            <strong><?= htmlspecialchars($e['zona_eleitoral'] ?? '-') ?></strong>
                            <span style="color:var(--mute);"> / </span>
                            <strong><?= htmlspecialchars($e['secao'] ?? '-') ?></strong>
                        </td>
                        <td>
                            <div class="pdf-apt-list">
                                <span class="pdf-apt <?= !empty($e['estadual']) ? 'on' : 'off' ?>">
                                    <span class="pdf-apt-box"></span>Estadual
                                </span>
                                <span class="pdf-apt <?= !empty($e['federal']) ? 'on' : 'off' ?>">
                                    <span class="pdf-apt-box"></span>Federal
                                </span>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($e['lideranca_nome'] ?? '') ?></td>
                        <td class="center">
                            <span class="badge-status <?= htmlspecialchars($e['status']) ?>">
                                <?= ucfirst(str_replace('_',' ', $e['status'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <footer class="page-footer">
        <span class="confidencial">Documento Confidencial</span>
        <span>
            Gerado por <?= htmlspecialchars($usuario['nome']) ?> em <?= htmlspecialchars($gerado_em) ?>
        </span>
        <span><?= htmlspecialchars(APP_NAME) ?> &middot; v<?= htmlspecialchars(APP_VERSION) ?></span>
    </footer>

</div>

<script>
(function () {
    var jaImprimiu = false;
    function imprimirUmaVez() {
        if (jaImprimiu) return;
        jaImprimiu = true;
        if (window.location.hash !== '#noprint') {
            window.print();
        }
    }
    // Fallback global: independente do estado dos graficos, imprime
    // apos a janela carregar + um pequeno tempo para o paint final.
    window.addEventListener('load', function () {
        setTimeout(imprimirUmaVez, 800);
    });

    var dadosProntos = 0;
    var alvo = 0;
    function tudoPronto() {
        dadosProntos++;
        if (dadosProntos >= alvo) setTimeout(imprimirUmaVez, 200);
    }

    if (typeof Chart === 'undefined') return;

    // Defaults visuais
    Chart.defaults.font.family = "'Segoe UI', Roboto, sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#1F2937';
    Chart.defaults.animation = false;
    Chart.defaults.plugins.legend.position = 'bottom';

    var azul = '#0033A0';
    var vermelho = '#C8102E';
    var amarelo = '#FFB81C';
    var sucesso = '#1B7E34';

    <?php if ($total > 0): ?>
    alvo++;
    new Chart(document.getElementById('grafStatus'), {
        type: 'doughnut',
        data: {
            labels: ['Confirmados', 'Indecisos', 'Nao aptos'],
            datasets: [{
                data: [<?= $confirmado ?>, <?= $indeciso ?>, <?= $naoApoia ?>],
                backgroundColor: [sucesso, amarelo, vermelho],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '58%',
            plugins: {
                tooltip: { enabled: false },
                legend: { labels: { boxWidth: 12, padding: 10 } }
            },
            animation: { onComplete: tudoPronto }
        }
    });

    <?php if (!empty($stats['por_lideranca'])): ?>
    alvo++;
    new Chart(document.getElementById('grafLid'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_map(function ($l) {
                $n = $l['nome'];
                return mb_strlen($n) > 18 ? mb_substr($n, 0, 16) . '...' : $n;
            }, $stats['por_lideranca'])) ?>,
            datasets: [{
                label: 'Eleitores',
                data: <?= json_encode(array_map(function ($l) { return (int)$l['qtd']; }, $stats['por_lideranca'])) ?>,
                backgroundColor: azul,
                borderRadius: 4
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, grid: { color: '#eef0f3' } },
                y: { grid: { display: false } }
            },
            animation: { onComplete: tudoPronto }
        }
    });
    <?php endif; ?>

    <?php if (!empty($stats['por_regiao'])): ?>
    alvo++;
    new Chart(document.getElementById('grafReg'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_map(function ($r) { return $r['nome']; }, $stats['por_regiao'])) ?>,
            datasets: [{
                label: 'Eleitores',
                data: <?= json_encode(array_map(function ($r) { return (int)$r['qtd']; }, $stats['por_regiao'])) ?>,
                backgroundColor: <?= json_encode(array_map(function ($r) { return $r['cor']; }, $stats['por_regiao'])) ?>,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, grid: { color: '#eef0f3' } }
            },
            animation: { onComplete: tudoPronto }
        }
    });
    <?php endif; ?>
    <?php else: ?>
    // Sem graficos quando nao ha dados
    if (window.location.hash !== '#noprint') {
        setTimeout(function () { window.print(); }, 400);
    }
    <?php endif; ?>
})();
</script>

</body>
</html>
