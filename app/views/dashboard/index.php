<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/* ====================================================================
 * Dashboard - Painel da Campanha
 * Visual rico baseado em Chart.js (mesma biblioteca do relatorio).
 * Os dados sao os ja entregues por Eleitor::estatisticas(); o backend
 * nao foi alterado.
 * ==================================================================== */
$total       = (int)($stats['total'] ?? 0);
$confirmado  = (int)($stats['por_status']['confirmado'] ?? 0);
$indeciso    = (int)($stats['por_status']['indeciso']   ?? 0);
$naoApto     = (int)($stats['por_status']['nao_apto']   ?? 0);
$taxaConfirm = $total > 0 ? round(($confirmado / $total) * 100, 1) : 0;

$liderancas  = $stats['por_lideranca'] ?? [];
$qtdFiscais  = count($liderancas);
$fiscaisAtivos = 0;
$fiscaisMeta   = 0;
foreach ($liderancas as $l) {
    $q = (int)$l['qtd'];
    $c = (int)($l['qtd_confirmados'] ?? 0);
    if ($q > 0) $fiscaisAtivos++;
    if ($q > 0 && ($c / $q) >= 0.70) $fiscaisMeta++;
}
$pctMetaFiscais = $fiscaisAtivos > 0 ? round(($fiscaisMeta / $fiscaisAtivos) * 100) : 0;

$regioes = $stats['por_regiao'] ?? [];
$regioesAtivas = 0;
foreach ($regioes as $r) if ((int)$r['qtd'] > 0) $regioesAtivas++;

$zonas = $stats['por_zona'] ?? [];
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<style>
.dash-hero {
    background: linear-gradient(120deg, #1d4ed8 0%, #2563EB 60%, #3b82f6 100%);
    color: #fff;
    border-radius: 12px;
    padding: 1.4rem 1.6rem;
    box-shadow: 0 10px 30px rgba(37,99,235,.25);
    margin-bottom: 1.25rem;
    display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap;
}
.dash-hero h1 { margin:0; font-size:1.5rem; font-weight:800; letter-spacing:.2px; }
.dash-hero p  { margin:.15rem 0 0; opacity:.85; font-size:.92rem; }
.dash-hero .hero-badge {
    background: rgba(255,255,255,.18);
    border:1px solid rgba(255,255,255,.32);
    color:#fff;
    padding:.55rem 1rem; border-radius:8px;
    font-weight:700; font-size:.95rem;
}
.dash-kpis {
    display:grid; gap: 1rem; margin-bottom: 1.25rem;
    grid-template-columns: repeat(auto-fit, minmax(180px,1fr));
}
.dash-kpi {
    background:#fff; border-radius:10px; padding:1rem 1.1rem;
    box-shadow: 0 2px 8px rgba(15,23,42,.06);
    border: 1px solid var(--cor-borda);
    border-top: 4px solid var(--cor-primaria);
    display:flex; flex-direction:column; gap:.15rem; min-height:96px;
    position:relative; overflow:hidden;
}
.dash-kpi.success { border-top-color: var(--al-sucesso); }
.dash-kpi.warning { border-top-color: var(--al-amarelo); }
.dash-kpi.danger  { border-top-color: var(--al-vermelho); }
.dash-kpi.purple  { border-top-color: #7c3aed; }
.dash-kpi.teal    { border-top-color: #14b8a6; }
.dash-kpi .lbl  { font-size:.72rem; text-transform:uppercase; letter-spacing:.6px; color:#64748b; font-weight:700; }
.dash-kpi .val  { font-size:1.85rem; font-weight:800; line-height:1.1; color:#0f172a; }
.dash-kpi .sub  { font-size:.75rem; color:#64748b; margin-top:.15rem; }
.dash-kpi .icon {
    position:absolute; right:.7rem; top:.7rem; opacity:.18; font-size:1.6rem;
}

.dash-grid {
    display:grid; gap:1rem;
    grid-template-columns: repeat(12, 1fr);
}
.dash-card {
    background:#fff; border-radius:10px; padding:1rem 1.15rem 1.15rem;
    box-shadow: 0 2px 8px rgba(15,23,42,.06);
    display:flex; flex-direction:column;
}
.dash-card h3 {
    margin:0 0 .85rem; font-size:1rem; font-weight:700;
    color: var(--al-azul); letter-spacing:.2px;
    border-bottom:2px solid #f1f5f9; padding-bottom:.5rem;
    display:flex; justify-content:space-between; align-items:baseline; gap:.5rem;
}
.dash-card h3 small { font-weight:500; color:#64748b; font-size:.72rem; text-transform:uppercase; letter-spacing:.5px; }
.col-3  { grid-column: span 3; }
.col-4  { grid-column: span 4; }
.col-5  { grid-column: span 5; }
.col-6  { grid-column: span 6; }
.col-7  { grid-column: span 7; }
.col-8  { grid-column: span 8; }
.col-12 { grid-column: span 12; }
@media (max-width: 1100px) {
    .col-3, .col-4, .col-5, .col-6, .col-7, .col-8 { grid-column: span 12; }
}
.chart-box { position:relative; flex:1 1 auto; min-height:260px; }
.chart-box.tall { min-height:340px; }
.chart-box.shrt { min-height:220px; }

.dash-mini-list { list-style:none; padding:0; margin:0; }
.dash-mini-list li {
    display:flex; justify-content:space-between; align-items:center;
    padding:.45rem 0; border-bottom:1px dashed #e2e8f0; font-size:.88rem;
}
.dash-mini-list li:last-child { border-bottom:0; }
.dash-mini-list .nome { display:flex; align-items:center; gap:.5rem; min-width:0; }
.dash-mini-list .nome span.dot { width:10px; height:10px; border-radius:50%; flex:0 0 auto; }
.dash-mini-list .nome .txt { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.dash-mini-list .qty { font-weight:800; color:#0f172a; }

.btn-pwa {
    display:inline-flex; align-items:center; gap:.5rem;
}
</style>

<!-- HERO -->
<div class="dash-hero">
    <div>
        <h1>Painel da Campanha</h1>
        <p>Visao geral em tempo real &middot; Maceio / Alagoas</p>
    </div>
    <!-- Radio: app independente (/radio), so o atalho fica aqui -->
    <a class="hero-radio" href="<?= BASE_URL ?>/radio/" target="_blank" rel="noopener" title="Abrir o Rádio (walkie-talkie da equipe)">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="7" width="12" height="15" rx="2"/><path d="M9 7V2"/><path d="M9 12h6M9 15.5h6M9 19h3"/></svg>
        <span><b>Rádio</b><small>Abrir walkie-talkie</small></span>
    </a>
</div>
<style>
.dash-hero .hero-radio{display:inline-flex;align-items:center;gap:.65rem;background:#fff;color:#1d4ed8;text-decoration:none;padding:.6rem 1rem .6rem .8rem;border-radius:12px;font-weight:800;box-shadow:0 6px 16px rgba(15,23,42,.18);transition:transform .12s,box-shadow .12s;flex:none}
.dash-hero .hero-radio:hover{transform:translateY(-2px);box-shadow:0 10px 22px rgba(15,23,42,.24)}
.dash-hero .hero-radio svg{width:26px;height:26px;flex:none}
.dash-hero .hero-radio span{display:flex;flex-direction:column;line-height:1.15}
.dash-hero .hero-radio b{font-size:1rem}
.dash-hero .hero-radio small{font-size:.72rem;font-weight:600;color:#64748b}
@media (max-width:600px){.dash-hero .hero-radio{width:100%;justify-content:center;margin-top:.9rem}}
</style>

<!-- INDICADORES: uma linha so, cada numero aparece uma vez -->
<?php $eq = $equipe ?? ['coord'=>[0,0],'fiscal'=>[0,0],'eleitor'=>[$total,(int)($stats['total_excluidos'] ?? 0)],'escopo'=>$usuario['tipo']];
      $n = fn($v) => number_format((int)$v, 0, ',', '.');
      $inat = fn($q) => $q ? ' &middot; ' . number_format($q, 0, ',', '.') . ' inativo' . ($q > 1 ? 's' : '') : '';
      $excluidos = (int)$eq['eleitor'][1];
      $baseBruta = $total + $excluidos;
      $pctPerda  = $baseBruta > 0 ? round($excluidos * 100 / $baseBruta, 1) : 0;
      $pct = fn($v) => $total > 0 ? number_format($v * 100 / $total, 1, ',', '.') . '%' : '0%'; ?>
<div class="dash-kpis dash-equipe">
    <?php if (!in_array($eq['escopo'], ['coordenador', 'fiscal'], true)): ?>
    <a class="dash-kpi eq-coord" href="<?= BASE_URL ?>/usuarios" title="Ver usuários">
        <div class="lbl">Coordenadores</div>
        <div class="val"><?= $n($eq['coord'][0]) ?></div>
        <div class="sub">ativos<?= $inat($eq['coord'][1]) ?></div>
    </a>
    <?php endif; ?>
    <?php if ($eq['escopo'] !== 'fiscal'): ?>
    <a class="dash-kpi purple" href="<?= BASE_URL ?>/usuarios" title="Ver usuários">
        <div class="lbl"><?= $eq['escopo'] === 'coordenador' ? 'Meus fiscais' : 'Fiscais' ?></div>
        <div class="val"><?= $n($eq['fiscal'][0]) ?></div>
        <div class="sub">ativos<?= $inat($eq['fiscal'][1]) ?></div>
    </a>
    <?php endif; ?>
    <a class="dash-kpi" href="<?= BASE_URL ?>/eleitores" title="Ver eleitores">
        <div class="lbl">Eleitores ativos</div>
        <div class="val"><?= $n($total) ?></div>
        <div class="sub">base viva hoje</div>
    </a>
    <a class="dash-kpi success" href="<?= BASE_URL ?>/eleitores" title="Ver eleitores">
        <div class="lbl">Confirmados</div>
        <div class="val"><?= $n($confirmado) ?></div>
        <div class="sub"><?= $pct($confirmado) ?> dos ativos</div>
    </a>
    <a class="dash-kpi warning" href="<?= BASE_URL ?>/eleitores" title="Ver eleitores">
        <div class="lbl">Indecisos</div>
        <div class="val"><?= $n($indeciso) ?></div>
        <div class="sub"><?= $pct($indeciso) ?> dos ativos</div>
    </a>
    <?php if ($naoApto > 0): ?>
    <a class="dash-kpi danger" href="<?= BASE_URL ?>/eleitores" title="Ver eleitores">
        <div class="lbl">Não aptos</div>
        <div class="val"><?= $n($naoApto) ?></div>
        <div class="sub"><?= $pct($naoApto) ?> dos ativos</div>
    </a>
    <?php endif; ?>
    <a class="dash-kpi danger" href="<?= BASE_URL ?>/excluidos" title="Ver quem saiu e por quê">
        <div class="lbl">Eleitores inativos</div>
        <div class="val"><?= $n($excluidos) ?></div>
        <div class="sub">saíram · <?= number_format($pctPerda, 1, ',', '.') ?>% de <?= $n($baseBruta) ?> cadastrados</div>
    </a>
    <div class="dash-kpi teal">
        <div class="lbl">Regiões com cobertura</div>
        <div class="val"><?= $regioesAtivas ?><span style="font-size:1rem; color:#64748b;">/<?= count($regioes) ?></span></div>
        <div class="sub">presença territorial</div>
    </div>
</div>
<style>
.dash-equipe a.dash-kpi{text-decoration:none;color:inherit;transition:transform .12s,box-shadow .12s}
.dash-equipe a.dash-kpi:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(15,23,42,.10)}
.dash-kpi.eq-coord{border-top-color:#0ea5e9}
.dash-equipe{grid-template-columns:repeat(auto-fit,minmax(128px,1fr))}
.dash-equipe .lbl{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
@media (max-width:600px){.dash-equipe{grid-template-columns:repeat(2,minmax(0,1fr));gap:.6rem}.dash-equipe .dash-kpi{min-height:0;padding:.8rem}.dash-equipe .val{font-size:1.5rem}}
</style>

<?php /* ===== APURACAO (eleicao 04/10/2026): resultado do TSE + balanco no recorte do usuario ===== */
$ap = $apuracao ?? ['ok' => false];
if (!empty($ap['ok'])):
    $apN = fn($x) => number_format((float)$x, 0, ',', '.');
    $apRef = $ap['resultados'][0]; $apK = $ap['kpi'] ?? [];
    $apPend = count($ap['carga']['pendentes'] ?? []);
?>
<style>
.ap-dash{margin:0 0 1.2rem;}
.ap-dash-top{display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:.3rem .8rem;margin:0 0 .6rem;}
.ap-dash-top h3{margin:0;font-size:1.05rem;} .ap-dash-top small{color:#6b7280;font-size:.78rem;}
.ap-dash-top a{font-weight:700;font-size:.85rem;text-decoration:none;color:var(--al-azul,#0033A0);}
.ap-dash-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:.9rem;}
.ap-dc{background:#fff;border-radius:14px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:.9rem 1rem;border-left:6px solid #dc2626;display:flex;gap:.85rem;align-items:flex-start;}
.ap-dc.eleito{border-left-color:#16a34a;}
.ap-dc img{width:64px;height:64px;border-radius:50%;object-fit:cover;object-position:top;border:3px solid #e5e7eb;flex:none;}
.ap-dc .nm{font-weight:800;font-size:1.02rem;line-height:1.2;} .ap-dc .sb{font-size:.75rem;color:#6b7280;}
.ap-dc .ver{display:inline-block;margin:.3rem 0 .15rem;font-size:.72rem;font-weight:800;padding:.12rem .6rem;border-radius:999px;background:#fee2e2;color:#991b1b;}
.ap-dc.eleito .ver{background:#dcfce7;color:#166534;}
.ap-dc .vt{font-size:1.9rem;font-weight:800;line-height:1.05;font-variant-numeric:tabular-nums;color:#0033A0;}
.ap-dc .vt small{font-size:.75rem;font-weight:600;color:#6b7280;}
.ap-dc .li{font-size:.8rem;color:#374151;margin-top:.25rem;line-height:1.4;}
.ap-dc .sem{display:inline-block;font-size:.7rem;font-weight:700;padding:.05rem .5rem;border-radius:999px;background:#e5e7eb;color:#374151;}
.ap-dc .sem.verde{background:#dcfce7;color:#166534;}.ap-dc .sem.amarelo{background:#fef3c7;color:#92400e;}.ap-dc .sem.vermelho{background:#fee2e2;color:#991b1b;}
</style>
<section class="ap-dash">
    <div class="ap-dash-top">
        <h3>Apuração · eleição de 04/10/2026
            <small style="color:#4B5563">TSE <?= htmlspecialchars($apRef['atualizado']) ?> · <?= htmlspecialchars($apRef['secoes_pct']) ?>% das seções</small></h3>
        <a href="<?= BASE_URL ?>/apuracao">Ver apuração completa →</a>
    </div>
    <div class="ap-dash-grid">
    <?php foreach ($ap['resultados'] as $i => $r): if (empty($r['ok'])) continue;
        $cad = (float)($apK['cad' . (6 + $i)] ?? 0); $cob = (float)($apK['cob' . (6 + $i)] ?? 0); $min = (float)($apK['min' . (6 + $i)] ?? 0);
        $ratio = $cad > 0 ? $cob / $cad : null; [$cl, $rot] = ApuracaoController::semaforo($ratio); ?>
        <a class="ap-dc <?= $r['eleito'] ? 'eleito' : '' ?>" href="<?= BASE_URL ?>/apuracao" style="text-decoration:none;color:inherit;">
            <img src="<?= BASE_URL ?>/assets/colinha/<?= htmlspecialchars($r['foto']) ?>" alt="">
            <div>
                <div class="nm"><?= htmlspecialchars($r['nome']) ?></div>
                <div class="sb"><?= htmlspecialchars($r['cargo']) ?> · <?= htmlspecialchars($r['numero']) ?> · <?= htmlspecialchars($r['partido']) ?></div>
                <span class="ver"><?= $r['eleito'] ? 'ELEITO(A)' : 'NÃO ELEITO(A) · ' . (int)$r['suplencia'] . 'º suplente' ?></span>
                <div class="vt"><?= $apN($r['votos']) ?> <small>votos · <?= htmlspecialchars($r['pct']) ?>% dos válidos · <?= (int)$r['posicao'] ?>º de <?= (int)$r['total_cand'] ?></small></div>
                <?php if ($cad > 0): ?>
                <div class="li"><?= $usuario['tipo'] === 'supervisao' || $usuario['tipo'] === 'master' ? 'Cadastrados da campanha nas seções' : 'Cadastrados da campanha nas ' . $apN($apK['secoes'] ?? 0) . ' seções onde você tem eleitores' ?>:
                    <b><?= $apN($cad) ?></b> · cobertura <span class="sem <?= $cl ?>"><?= round($ratio * 100) ?>% · <?= $rot ?></span>
                    <br>mínimo de <b><?= $apN($min) ?></b> sem voto nele (estimativa por seção)</div>
                <?php endif; ?>
            </div>
        </a>
    <?php endforeach; ?>
    </div>
    <?php if ($apPend): ?><p class="small" style="color:#92400e;margin:.5rem 0 0;"><?= $apPend ?> seção(ões) ainda sem boletim no TSE — os números por seção ainda não incluem os votos delas.</p><?php endif; ?>
</section>
<?php endif; ?>

<!-- LINHA 1: pizza status + pizza regioes -->
<div class="dash-grid">
    <div class="dash-card col-12">
        <h3>Eleitores por Região <small>donut + ranking</small></h3>
        <div style="display:flex; gap:1rem; align-items:stretch; flex-wrap:wrap;">
            <div style="flex:1 1 260px; min-width:260px;" class="chart-box shrt">
                <canvas id="ch-regioes"></canvas>
            </div>
            <ul class="dash-mini-list" style="flex:1 1 200px; min-width:200px;">
                <?php if (empty($regioes)): ?>
                    <li><span class="text-mute small">Nenhuma regiao com dados.</span></li>
                <?php else: foreach ($regioes as $r):
                    $q = (int)$r['qtd']; if ($q === 0) continue; ?>
                    <li>
                        <span class="nome">
                            <span class="dot" style="background: <?= htmlspecialchars($r['cor']) ?>;"></span>
                            <span class="txt"><?= htmlspecialchars($r['nome']) ?></span>
                        </span>
                        <span class="qty"><?= number_format($q, 0, ',', '.') ?></span>
                    </li>
                <?php endforeach; endif; ?>
            </ul>
        </div>
    </div>
</div>

<!-- LINHA 3: zonas (barras) + tabela fiscais -->
<div class="dash-grid" style="margin-top:1rem;">
    <div class="dash-card col-5">
        <h3>Top Zonas / Secoes <small>barras horizontais</small></h3>
        <div class="chart-box tall"><canvas id="ch-zonas"></canvas></div>
    </div>

    <div class="dash-card col-7">
        <h3>Progresso dos Fiscais <small>meta 70% &middot; limite <?= LIMITE_ELEITORES_LIDERANCA ?></small></h3>
        <?php if (empty($liderancas)): ?>
            <p class="text-mute small">Nenhum dado ainda.</p>
        <?php else: ?>
        <div class="al-table-wrap">
        <table class="al-table" style="table-layout:auto;">
            <thead>
                <tr>
                    <th>Fiscal</th>
                    <th style="min-width:160px;">Confirmação</th>
                    <th style="text-align:center; white-space:nowrap;">Status</th>
                    <th style="text-align:right; white-space:nowrap;">Total</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($liderancas as $l):
                $qtd        = (int)$l['qtd'];
                $confirm    = (int)($l['qtd_confirmados'] ?? 0);
                $pctConf    = $qtd > 0 ? round(($confirm / $qtd) * 100, 1) : 0;
                if ($qtd === 0) {
                    $cls = '';        $statusLbl = 'Sem dados'; $statusCol = '#6B7280';
                } elseif ($pctConf >= 70) {
                    $cls = '';        $statusLbl = 'Meta OK';   $statusCol = '#2E7D32';
                } elseif ($pctConf >= 50) {
                    $cls = 'warning'; $statusLbl = 'Atencao';   $statusCol = '#B45309';
                } else {
                    $cls = 'danger';  $statusLbl = 'Critico';   $statusCol = '#C8102E';
                }
            ?>
                <tr>
                    <td><?= htmlspecialchars($l['nome']) ?></td>
                    <td>
                        <div class="al-progress" style="position:relative; height:10px;">
                            <div class="al-progress-bar <?= $cls ?>" style="width: <?= $pctConf ?>%;"></div>
                            <div style="position:absolute; top:0; left:70%; width:2px; height:100%;
                                        background:#1F2937; opacity:.6;" title="Meta 70%"></div>
                        </div>
                        <span class="small" style="color:<?= $statusCol ?>; font-weight:600; display:block; margin-top:.2rem;">
                            <?= $confirm ?> conf. (<?= number_format($pctConf, 1, ',', '.') ?>%)
                        </span>
                    </td>
                    <td style="text-align:center;">
                        <span style="display:inline-block; background:<?= $statusCol ?>; color:#fff;
                                     font-size:.7rem; font-weight:700; padding:3px 10px;
                                     border-radius:999px; letter-spacing:.3px; white-space:nowrap;">
                            <?= $statusLbl ?>
                        </span>
                    </td>
                    <td style="text-align:right; white-space:nowrap;" class="fw-bold">
                        <?= $qtd ?>/<?= LIMITE_ELEITORES_LIDERANCA ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- LINHA 4 (supervisao): delegados -->
<?php if (eh_supervisao($usuario) && !empty($stats['por_delegado'])): ?>
<div class="dash-grid" style="margin-top:1rem;">
    <div class="dash-card col-12">
        <h3>Eleitores por Coordenador <small>barras</small></h3>
        <div class="chart-box shrt"><canvas id="ch-delegados"></canvas></div>
    </div>
</div>
<?php endif; ?>

<!-- ATALHOS -->
<div class="dash-card" style="margin-top:1rem;">
    <h3>Atalhos rapidos <small>acoes mais usadas</small></h3>
    <div class="flex gap-1" style="flex-wrap: wrap;">
        <a href="<?= BASE_URL ?>/eleitores/form" class="btn-al btn-al-primary">+ Novo Eleitor</a>
        <a href="<?= BASE_URL ?>/indicacoes" class="btn-al btn-al-secondary">Indicações</a>
        <a href="<?= BASE_URL ?>/eleitores" class="btn-al btn-al-outline">Listar Eleitores</a>
        <a href="<?= BASE_URL ?>/relatorios" class="btn-al btn-al-outline">Gerar Relatorio</a>

        <button type="button" data-pwa-install
                class="btn-al btn-al-outline btn-pwa"
                hidden style="display:none; align-items:center;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3v12"></path><path d="m7 10 5 5 5-5"></path><path d="M5 21h14"></path>
            </svg>
            Instalar Aplicativo
        </button>
    </div>
</div>

<script>
(function () {
    if (typeof window.Chart === 'undefined') return;
    // grafico cujo quadro saiu da tela e ignorado sem quebrar os demais
    var ChartReal = window.Chart;
    var Chart = function (el, cfg) { return el ? new ChartReal(el, cfg) : {}; };
    Chart.defaults = ChartReal.defaults;
    Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
    Chart.defaults.color = '#334155';

    var CORES = {
        azul:     '#2563EB',
        verm:     '#e74c3c',
        verde:    '#2E7D32',
        amar:     '#F59E0B',
        cinza:    '#6B7280',
        roxo:     '#7c3aed',
        teal:     '#14b8a6',
        rosa:     '#ec4899',
        laranja:  '#f97316',
        ciano:    '#06b6d4',
        indigo:   '#4f46e5'
    };
    var PALETA = [CORES.azul, CORES.verm, CORES.verde, CORES.amar, CORES.roxo, CORES.teal, CORES.rosa, CORES.laranja, CORES.ciano, CORES.indigo, CORES.cinza];

    // ---- Status (pizza) ----
    new Chart(document.getElementById('ch-status'), {
        type: 'doughnut',
        data: {
            labels: ['Confirmado', 'Indeciso', 'Nao Apto'],
            datasets: [{
                data: [<?= $confirmado ?>, <?= $indeciso ?>, <?= $naoApto ?>],
                backgroundColor: [CORES.verde, CORES.amar, CORES.verm],
                borderColor: '#fff', borderWidth: 3, hoverOffset: 8
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '55%',
            plugins: {
                legend: { position: 'bottom', labels: { padding:14, boxWidth: 14, font:{weight:'600'} } },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            var total = ctx.dataset.data.reduce(function(a,b){return a+b;},0);
                            var v = ctx.parsed;
                            var pct = total>0 ? ((v/total)*100).toFixed(1) : 0;
                            return ctx.label + ': ' + v.toLocaleString('pt-BR') + ' (' + pct + '%)';
                        }
                    }
                }
            }
        }
    });

    // ---- Regioes (donut) ----
<?php $regAtivas = array_values(array_filter($regioes, function($r){ return (int)$r['qtd'] > 0; })); ?>
    var regLabels = <?= json_encode(array_map(function($r){return $r['nome'];}, $regAtivas)) ?>;
    var regData   = <?= json_encode(array_map(function($r){return (int)$r['qtd'];}, $regAtivas)) ?>;
    var regCores  = <?= json_encode(array_map(function($r){return $r['cor'];}, $regAtivas)) ?>;
    if (regLabels.length) {
        new Chart(document.getElementById('ch-regioes'), {
            type: 'doughnut',
            data: { labels: regLabels, datasets: [{
                data: regData, backgroundColor: regCores,
                borderColor:'#fff', borderWidth:3, hoverOffset: 6
            }]},
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '60%',
                plugins: {
                    legend: { display:false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                var t = ctx.dataset.data.reduce(function(a,b){return a+b;},0);
                                var p = t>0 ? ((ctx.parsed/t)*100).toFixed(1) : 0;
                                return ctx.label + ': ' + ctx.parsed.toLocaleString('pt-BR') + ' (' + p + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    // ---- Top Fiscais (barras agrupadas total x confirmado) ----
    var fLabels = <?= json_encode(array_map(function($l){return $l['nome'];}, $liderancas)) ?>;
    var fTotal  = <?= json_encode(array_map(function($l){return (int)$l['qtd'];}, $liderancas)) ?>;
    var fConf   = <?= json_encode(array_map(function($l){return (int)($l['qtd_confirmados'] ?? 0);}, $liderancas)) ?>;
    if (fLabels.length) {
        new Chart(document.getElementById('ch-fiscais'), {
            type: 'bar',
            data: {
                labels: fLabels,
                datasets: [
                    { label: 'Total',       data: fTotal, backgroundColor: CORES.azul, borderRadius:6, maxBarThickness:32 },
                    { label: 'Confirmados', data: fConf,  backgroundColor: CORES.verde, borderRadius:6, maxBarThickness:32 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision:0 }, grid: { color:'#f1f5f9' } },
                    x: { grid: { display:false }, ticks: { autoSkip:false, maxRotation:35, minRotation:20 } }
                },
                plugins: {
                    legend: { position: 'top', labels:{ font:{weight:'600'} } },
                    tooltip: {
                        callbacks: {
                            afterLabel: function (ctx) {
                                if (ctx.datasetIndex !== 1) return '';
                                var t = ctx.chart.data.datasets[0].data[ctx.dataIndex];
                                if (!t) return '';
                                return '(' + ((ctx.parsed.y / t) * 100).toFixed(1) + '% do total)';
                            }
                        }
                    }
                }
            }
        });
    }

    // ---- Zonas / Secoes (barras horizontais) ----
    var zLabels = <?= json_encode(array_map(function($z){return 'Z'.$z['zona'].' / S'.($z['secao'] ?? '-');}, $zonas)) ?>;
    var zData   = <?= json_encode(array_map(function($z){return (int)$z['qtd'];}, $zonas)) ?>;
    if (zLabels.length) {
        new Chart(document.getElementById('ch-zonas'), {
            type: 'bar',
            data: {
                labels: zLabels,
                datasets: [{
                    label: 'Eleitores',
                    data: zData,
                    backgroundColor: zData.map(function(_,i){ return PALETA[i % PALETA.length]; }),
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true, maintainAspectRatio: false,
                scales: {
                    x: { beginAtZero: true, ticks:{ precision:0 }, grid:{ color:'#f1f5f9' } },
                    y: { grid: { display:false } }
                },
                plugins: { legend: { display:false } }
            }
        });
    }

    // ---- Coordenadores (apenas supervisao) ----
    <?php if (eh_supervisao($usuario) && !empty($stats['por_delegado'])): ?>
    var dLabels = <?= json_encode(array_map(function($d){return $d['nome'];}, $stats['por_delegado'])) ?>;
    var dData   = <?= json_encode(array_map(function($d){return (int)$d['qtd'];}, $stats['por_delegado'])) ?>;
    new Chart(document.getElementById('ch-delegados'), {
        type: 'bar',
        data: {
            labels: dLabels,
            datasets: [{
                label: 'Eleitores',
                data: dData,
                backgroundColor: CORES.azul,
                borderRadius: 6, maxBarThickness: 40
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            scales: { y:{ beginAtZero:true, ticks:{ precision:0 } }, x:{ grid:{ display:false } } },
            plugins: { legend: { display:false } }
        }
    });
    <?php endif; ?>
})();
</script>
