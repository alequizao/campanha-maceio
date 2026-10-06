<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Mapa RA - inteligencia politica territorial de Maceio.
 * Variaveis: $usuario, $ras, $total_tse, $total_secoes_tse, $total_cadastros, $apur
 * (v3.3.0) Modo "Apuracao": votos de Samyra/Andre por local de votacao (TSE) em circulos coloridos pela cobertura.
 *
 * Estrutura:
 *  - Tema claro alinhado com a paleta Alagoas (branco / azul #0033A0 / vermelho #C8102E)
 *  - Mapa Leaflet com tile claro (CARTO Positron)
 *  - Sidebar com cards das 6 macrorregioes ordenados por cobertura % do total cadastrado
 *  - Camada toggleavel de densidade de eleitores cadastrados (1 circulo por bairro,
 *    raio proporcional a sqrt(qtd), tooltip com breakdown por status)
 *  - Detalhe abre como DRAWER lateral direito (mapa segue visivel; ESC ou backdrop fecha)
 */

// Ordena cards do sidebar por cobertura % desc
$ras_ordenadas = $ras;
usort($ras_ordenadas, fn($a,$b) => $b['cadastros'] <=> $a['cadastros']);
?>
<style>
:root {
    --mra-bg:        #f4f6fa;
    --mra-card:      #ffffff;
    --mra-card-bd:   #e2e6ee;
    --mra-text:      #1f2937;
    --mra-muted:     #4b5563;
    --mra-azul:      var(--al-azul);
    --mra-vermelho:  var(--al-vermelho);
    --mra-shadow:    0 2px 8px rgba(15,23,42,.06);
    --mra-shadow-lg: 0 10px 30px rgba(15,23,42,.10);
}

.mra-wrap { color: var(--mra-text); }

/* ----- HERO ----- */
.mra-hero {
    background: #fff;
    border: 1px solid var(--mra-card-bd);
    border-radius: 12px;
    padding: 1.1rem 1.25rem;
    box-shadow: var(--mra-shadow);
    margin-bottom: 1rem;
    display: flex; align-items: flex-start; justify-content: space-between;
    flex-wrap: wrap; gap: 1rem;
    border-left: 5px solid var(--mra-azul);
}
.mra-hero .titulo {
    font-size: 1.5rem; font-weight: 800; letter-spacing: -0.3px;
    margin: 0; line-height: 1.15; color: var(--mra-azul);
}
.mra-hero .titulo .badge {
    display: inline-block;
    background: var(--mra-vermelho);
    color: #fff; font-size: .68rem; font-weight: 700; letter-spacing: 1px;
    padding: 3px 9px; border-radius: 999px; vertical-align: middle;
    margin-left: .5rem;
}
.mra-hero .subtitulo { color: var(--mra-muted); font-size: .9rem; margin-top: .25rem; }
.mra-hero .stats { display: flex; gap: .75rem; flex-wrap: wrap; }
.mra-hero .stat {
    background: #f8fafc;
    border: 1px solid var(--mra-card-bd);
    padding: .55rem .9rem; border-radius: 8px;
    min-width: 110px;
}
.mra-hero .stat .v { font-size: 1.25rem; font-weight: 800; line-height: 1; color: var(--mra-azul); }
.mra-hero .stat .l { font-size: .68rem; color: var(--mra-muted); text-transform: uppercase; letter-spacing: .8px; margin-top: 4px; font-weight: 600; }
.mra-hero .stat.accent .v { color: var(--mra-vermelho); }

/* ----- GRID ----- */
.mra-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 360px;
    gap: 1rem;
}
@media (max-width: 1024px) {
    .mra-grid { grid-template-columns: 1fr; }
}

#mapa-ra {
    height: clamp(420px, 65vh, 680px);
    width: 100%;
    border-radius: 12px;
    border: 1px solid var(--mra-card-bd);
    background: #eef2f7;
    box-shadow: var(--mra-shadow);
}

.mra-leg {
    margin-top: .75rem;
    padding: .65rem .9rem;
    background: #fff;
    border: 1px solid var(--mra-card-bd);
    border-left: 4px solid var(--mra-azul);
    border-radius: 8px;
    color: var(--mra-muted);
    font-size: .82rem;
    line-height: 1.45;
}

/* ----- SIDEBAR ----- */
.mra-side {
    display: flex; flex-direction: column; gap: .55rem;
    max-height: clamp(420px, 65vh, 680px);
    overflow-y: auto;
    padding-right: .25rem;
}
.mra-side::-webkit-scrollbar { width: 6px; }
.mra-side::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 99px; }

.mra-card {
    background: var(--mra-card);
    border: 1px solid var(--mra-card-bd);
    border-left: 5px solid;
    border-radius: 10px;
    padding: .75rem .9rem;
    cursor: pointer;
    transition: transform .14s ease, box-shadow .14s ease;
    box-shadow: var(--mra-shadow);
}
.mra-card:hover {
    transform: translateY(-1px);
    box-shadow: var(--mra-shadow-lg);
}
.mra-card.active {
    box-shadow: var(--mra-shadow-lg);
    outline: 2px solid currentColor;
    outline-offset: -1px;
}
.mra-card .cab {
    display: flex; justify-content: space-between; align-items: center; gap: .5rem;
    margin-bottom: .35rem;
}
.mra-card .cod {
    display: inline-flex; align-items: center; justify-content: center;
    width: 32px; height: 32px;
    background: linear-gradient(rgba(0,0,0,.4),rgba(0,0,0,.4)), var(--cor, var(--mra-azul));
    color: #fff !important;
    font-weight: 900; font-size: .82rem;
    border-radius: 8px;
    box-shadow: 0 2px 6px rgba(0,0,0,.10);
}
.mra-card .cod span { color: #fff; mix-blend-mode: normal; }
.mra-card h3 {
    margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.2px;
    color: var(--mra-azul);
}
.mra-card .eixo { color: var(--mra-muted); font-size: .74rem; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; }
.mra-card .bairros-mini {
    color: var(--mra-muted); font-size: .8rem; line-height: 1.35;
    margin-top: .35rem;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
    overflow: hidden;
}
.mra-card .footer {
    display: flex; justify-content: space-between; align-items: center;
    margin-top: .55rem; font-size: .76rem;
    gap: .5rem;
}
.mra-card .footer .pill {
    background: #f1f5f9; color: #334155;
    padding: 3px 8px; border-radius: 999px; font-weight: 600;
    font-size: .7rem;
}
.mra-card .footer .qtd { color: var(--mra-text); font-weight: 700; white-space: nowrap; }
.mra-card .footer .qtd small { color: var(--mra-muted); font-weight: 500; }
.mra-card .pct {
    display: inline-block;
    font-size: .68rem; font-weight: 700;
    color: #fff; background: var(--mra-azul);
    padding: 2px 7px; border-radius: 999px; margin-left: 4px;
}

/* ----- MAPA: TOGGLE OVERLAY ----- */
.mra-toggle {
    position: absolute;
    top: 12px; right: 12px;
    z-index: 500;
    background: #fff;
    border: 1px solid var(--mra-card-bd);
    border-radius: 8px;
    padding: .5rem .75rem;
    box-shadow: var(--mra-shadow);
    font-size: .82rem; font-weight: 600;
    color: var(--mra-text);
    cursor: pointer;
    user-select: none;
    display: inline-flex; align-items: center; gap: .5rem;
    transition: all .15s;
}
.mra-toggle:hover { box-shadow: var(--mra-shadow-lg); }
.mra-toggle .sw {
    width: 28px; height: 16px; border-radius: 99px;
    background: #cbd5e1; position: relative; transition: background .2s;
}
.mra-toggle .sw::after {
    content: ''; position: absolute;
    top: 2px; left: 2px;
    width: 12px; height: 12px; border-radius: 50%;
    background: #fff; transition: transform .2s;
    box-shadow: 0 1px 2px rgba(0,0,0,.2);
}
.mra-toggle.on .sw { background: var(--mra-vermelho); }
.mra-toggle.on .sw::after { transform: translateX(12px); }
.mra-mapa-rel { position: relative; }

/* ----- DRAWER ----- */
.mra-drawer-backdrop {
    position: fixed; inset: 0;
    background: rgba(15,23,42,.45);
    z-index: 1090;
    opacity: 0;
    transition: opacity .25s;
    pointer-events: none;
}
.mra-drawer-backdrop.show { opacity: 1; pointer-events: auto; }

.mra-drawer {
    position: fixed;
    top: 0; right: 0;
    width: min(440px, 92vw);
    height: 100vh; height: 100dvh;
    background: #fff;
    box-shadow: -10px 0 30px rgba(15,23,42,.18);
    transform: translateX(100%);
    transition: transform .28s ease-out;
    z-index: 1100;
    display: flex; flex-direction: column;
}
.mra-drawer.show { transform: translateX(0); }

/* Trava o scroll do body enquanto o drawer esta aberto (mobile) */
body.mra-drawer-open { overflow: hidden; }

.mra-drawer-header {
    padding: 1.25rem 1.4rem 1.1rem;
    color: #fff;
    background: linear-gradient(135deg, rgba(0,0,0,.45), rgba(15,23,42,.9)), var(--cor, var(--mra-azul));
    position: relative;
    flex-shrink: 0;
}
.mra-drawer-header .id-rg {
    font-size: .68rem; font-weight: 800; letter-spacing: 2px; text-transform: uppercase;
    opacity: .9;
}
.mra-drawer-header h2 {
    margin: .15rem 0 .15rem; font-size: 1.5rem; font-weight: 800; letter-spacing: -.5px;
}
.mra-drawer-header .eixo { color: #fff; font-size: .85rem; }
.mra-drawer-close {
    position: absolute; top: 10px; right: 10px;
    width: 44px; height: 44px;
    z-index: 5;
    background: rgba(255,255,255,.18);
    color: #fff; border: 1px solid rgba(255,255,255,.30);
    border-radius: 8px; font-size: 1.6rem; line-height: 1;
    cursor: pointer; padding: 0;
    -webkit-appearance: none; appearance: none;
    touch-action: manipulation;
    -webkit-tap-highlight-color: rgba(255,255,255,.25);
    transition: background .15s;
    display: inline-flex; align-items: center; justify-content: center;
}
.mra-drawer-close:hover,
.mra-drawer-close:active { background: rgba(255,255,255,.32); }

.mra-drawer-stats {
    display: grid; grid-template-columns: 1fr 1fr;
    gap: .5rem; margin-top: .85rem;
}
.mra-drawer-stats > div {
    background: rgba(255,255,255,.13);
    border: 1px solid rgba(255,255,255,.22);
    padding: .55rem .75rem; border-radius: 8px;
}
.mra-drawer-stats strong {
    display: block; font-size: 1.25rem; font-weight: 800; line-height: 1.1;
}
.mra-drawer-stats span {
    font-size: .7rem; color: #fff;
    text-transform: uppercase; letter-spacing: .8px; margin-top: 3px; display: block;
}

.mra-drawer-body {
    padding: 1rem 1.4rem 1.5rem;
    overflow-y: auto; flex: 1;
}
.mra-bloco {
    background: #f8fafc;
    border: 1px solid var(--mra-card-bd);
    border-radius: 8px;
    padding: .8rem .95rem;
    margin-bottom: .65rem;
}
.mra-bloco h4 {
    color: var(--cor, var(--mra-azul));
    margin: 0 0 .4rem;
    font-size: .68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.mra-bloco p {
    color: var(--mra-text); font-size: .88rem;
    line-height: 1.5; margin: 0;
}

.mra-bairros-chips {
    display: flex; flex-wrap: wrap; gap: .35rem;
    margin-top: .5rem;
}
.mra-bairros-chips .chip {
    background: #fff;
    color: var(--mra-text);
    padding: 4px 10px;
    font-size: .78rem; font-weight: 600;
    border-radius: 999px;
    border: 1px solid var(--mra-card-bd);
    display: inline-flex; align-items: center; gap: .35rem;
}
.mra-bairros-chips .chip .n {
    background: #e2e6ee; color: #475569;
    padding: 0 6px; border-radius: 999px;
    font-size: .68rem; font-weight: 700;
}
.mra-drawer-actions {
    margin-top: .25rem;
}
.mra-drawer-actions a {
    display: inline-block;
    padding: .55rem .9rem;
    background: var(--mra-azul);
    color: #fff !important;
    font-size: .85rem; font-weight: 600;
    border-radius: 6px; text-decoration: none;
    transition: background .15s;
}
.mra-drawer-actions a:hover { background: var(--al-azul-d); text-decoration: none; }

/* ----- LEAFLET OVERRIDES (tile claro) ----- */
.leaflet-container { background: #eef2f7; font-family: inherit; }
#mapa-ra .leaflet-tile-pane { filter: grayscale(.55) brightness(1.06) contrast(.92); }
.leaflet-control-attribution { font-size: .68rem; }
.mra-label { background: transparent; border: none; box-shadow: none; }
.mra-label-inner {
    background: #fff;
    color: var(--mra-text);
    padding: 4px 9px;
    border-radius: 6px;
    font-weight: 700;
    font-size: .8rem;
    border: 1px solid var(--mra-card-bd);
    box-shadow: 0 4px 12px rgba(15,23,42,.18);
    text-align: center; white-space: nowrap;
}
.mra-label-inner .ra-cod {
    color: var(--mra-muted); font-size: .72rem; display: block;
    letter-spacing: 1px; font-weight: 800;
}
.mra-density-tip {
    font-size: .82rem;
}
.mra-density-tip strong { font-size: .9rem; }
.mra-density-tip small { color: #4b5563; }

/* ----- MODO APURACAO (votos por local de votacao) ----- */
.mra-modos { display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; margin:0 0 .6rem; }
.mra-modos .seg { display:inline-flex; border:1px solid var(--mra-card-bd); border-radius:999px; overflow:hidden; background:#fff; }
.mra-modos .seg button { border:0; background:transparent; padding:.45rem .9rem; font-size:.82rem; font-weight:700; color:var(--mra-muted); cursor:pointer; }
.mra-modos .seg button.on { background:var(--mra-azul,#0033A0); color:#fff; }
.mra-modos select { font-size:.82rem; padding:.4rem .6rem; border:1px solid var(--mra-card-bd); border-radius:8px; background:#fff; }
.mra-apur-ctl { display:none; gap:.5rem; flex-wrap:wrap; align-items:center; }
.mra-apur-ctl.show { display:inline-flex; }
.mra-leg-apur { display:none; margin-top:.5rem; padding:.55rem .8rem; background:#fff; border:1px solid var(--mra-card-bd); border-radius:10px; font-size:.8rem; color:var(--mra-text); }
.mra-leg-apur.show { display:block; }
.mra-leg-apur .it { display:inline-flex; align-items:center; gap:.3rem; margin-right:.9rem; white-space:nowrap; }
.mra-leg-apur .dot { width:12px; height:12px; border-radius:50%; display:inline-block; }
.mra-leg-apur .grad { display:inline-block; width:90px; height:10px; border-radius:6px; background:linear-gradient(90deg,#dbeafe,#1e3a8a); vertical-align:middle; }
.apur-mini { font-size:.74rem; color:var(--mra-muted); margin:.1rem 0 .35rem; line-height:1.35; }
.apur-mini b { color:var(--mra-text); }
.ap-sem { display:inline-block; font-size:.68rem; font-weight:700; padding:.05rem .45rem; border-radius:999px; background:#e5e7eb; color:#374151; }
.ap-sem.verde{background:#dcfce7;color:#166534;}.ap-sem.amarelo{background:#fef3c7;color:#78350f;}.ap-sem.vermelho{background:#fee2e2;color:#991b1b;}
.md-apur table { width:100%; border-collapse:collapse; font-size:.8rem; margin-top:.4rem; }
.md-apur th { text-align:left; font-size:.68rem; text-transform:uppercase; letter-spacing:.3px; color:var(--mra-muted); padding:.25rem .3rem; }
.md-apur td { padding:.3rem; border-top:1px solid #eef0f3; vertical-align:top; }
.md-apur td.n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
.md-apur .sub { font-size:.72rem; color:var(--mra-muted); margin:.5rem 0 .1rem; font-weight:700; }
</style>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<div class="mra-wrap">

    <header class="mra-hero">
        <div>
            <h1 class="titulo">Mapa Maceió <span class="badge">INTELIGÊNCIA</span></h1>
            <p class="subtitulo">Inteligência eleitoral e territorial das 6 macrorregiões operacionais da capital alagoana</p>
        </div>
        <div class="stats">
            <div class="stat">
                <div class="v"><?= count($ras) ?></div>
                <div class="l">Regiões</div>
            </div>
            <div class="stat">
                <div class="v"><?= array_sum(array_map('count', array_column($ras, 'bairros'))) ?></div>
                <div class="l">Bairros</div>
            </div>
            <div class="stat">
                <div class="v"><?= number_format((int)$total_secoes_tse, 0, ',', '.') ?></div>
                <div class="l">Seções TSE</div>
            </div>
            <div class="stat">
                <div class="v"><?= number_format((int)$total_tse, 0, ',', '.') ?></div>
                <div class="l">Eleitorado</div>
            </div>
            <div class="stat accent">
                <div class="v"><?= number_format((int)$total_cadastros, 0, ',', '.') ?></div>
                <div class="l">Cadastrados</div>
            </div>
        </div>
    </header>

    <div class="mra-grid">
        <div>
            <div class="mra-modos">
                <div class="seg" role="group" aria-label="Camada do mapa">
                    <button type="button" id="mra-modo-apur" <?= empty($apur['tem']) ? 'disabled title="Sem dados de apuração importados"' : '' ?>>Apuração (local de votação)</button>
                    <button type="button" id="mra-modo-cad">Cadastros (bairro)</button>
                </div>
                <span class="mra-apur-ctl" id="mra-apur-ctl">
                    <select id="mra-cand" aria-label="Candidato">
                        <option value="6">Samyra (Dep. Federal)</option>
                        <option value="7">André (Dep. Estadual)</option>
                    </select>
                    <select id="mra-metr" aria-label="O que pintar">
                        <option value="cob">Cor: cobertura dos cadastrados</option>
                        <option value="votos">Cor: votos</option>
                        <option value="pct">Cor: % dos votos válidos</option>
                    </select>
                </span>
            </div>
            <div class="mra-mapa-rel">
                <div id="mapa-ra"></div>
                <div id="mra-toggle" class="mra-toggle on" title="Mostrar/ocultar densidade de eleitores">
                    <span class="sw"></span>
                    <span>Densidade de eleitores</span>
                </div>
            </div>
            <div class="mra-leg-apur" id="mra-leg-apur"></div>
            <div class="mra-leg" id="mra-leg-cad">
                <strong style="color:var(--mra-azul);">Como ler:</strong>
                cada círculo do mapa representa um bairro. Quando a densidade está ativa, o tamanho do círculo é proporcional à quantidade de eleitores cadastrados na campanha (somados por bairro). Sem geolocalização exata por endereço — a precisão é a nível de bairro.
            </div>
        </div>
        <aside class="mra-side">
            <?php foreach ($ras_ordenadas as $ra): ?>
                <div class="mra-card" data-ra="<?= (int)$ra['id'] ?>"
                     style="--cor: <?= htmlspecialchars($ra['cor']) ?>; color: <?= htmlspecialchars($ra['cor']) ?>;">
                    <div class="cab">
                        <div style="display:flex; align-items:center; gap:.65rem;">
                            <span class="cod"><?= (int)$ra['id'] ?></span>
                            <div>
                                <h3><?= htmlspecialchars($ra['nome']) ?></h3>
                                <span class="eixo"><?= htmlspecialchars($ra['cod']) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="bairros-mini">
                        <?= implode(' &middot; ',
                            array_map(fn($b) => htmlspecialchars($b['nome']), $ra['bairros'])) ?>
                    </div>
                    <?php $ap = $apur['ras'][$ra['id']] ?? null; if ($ap): $cb = $ap['cad'] > 0 ? $ap['cob6'] / $ap['cad'] : null; $cb7 = $ap['cad'] > 0 ? $ap['cob7'] / $ap['cad'] : null; ?>
                    <div class="apur-mini">
                        Apuração: Samyra <b><?= number_format($ap['v6'], 0, ',', '.') ?></b> · André <b><?= number_format($ap['v7'], 0, ',', '.') ?></b>
                        · cobertura <b><?= $cb === null ? '—' : round($cb * 100) . '%' ?></b> / <b><?= $cb7 === null ? '—' : round($cb7 * 100) . '%' ?></b>
                    </div>
                    <?php endif; ?>
                    <div class="footer">
                        <span class="pill"><?= htmlspecialchars($ra['prioridade']) ?></span>
                        <span class="qtd">
                            <?= (int)$ra['cadastros'] ?> <small>cad.</small>
                            <span class="pct"><?= number_format((float)$ra['cobertura_pct'], 1, ',', '.') ?>%</span>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </aside>
    </div>

</div>

<!-- Drawer (fora do .mra-wrap, fixed) -->
<div class="mra-drawer-backdrop" id="mra-backdrop"></div>
<aside class="mra-drawer" id="mra-drawer" aria-hidden="true">
    <div class="mra-drawer-header" id="mra-drawer-header">
        <button type="button" class="mra-drawer-close" id="mra-close" aria-label="Fechar">&times;</button>
        <div class="id-rg" id="md-cod">RA-1</div>
        <h2 id="md-nome">Orla</h2>
        <div class="eixo" id="md-eixo">Eixo</div>
        <div class="mra-drawer-stats">
            <div>
                <strong id="md-cadastrados">0</strong>
                <span>Cadastrados</span>
            </div>
            <div>
                <strong id="md-pct">0%</strong>
                <span>Do total</span>
            </div>
        </div>
    </div>
    <div class="mra-drawer-body">
        <div class="mra-bloco md-apur">
            <h4>Apuração do TSE na região</h4>
            <div id="md-apur"></div>
        </div>
        <div class="mra-bloco">
            <h4>Bairros que compõem</h4>
            <div class="mra-bairros-chips" id="md-bairros"></div>
        </div>
        <div class="mra-bloco">
            <h4>Perfil eleitoral</h4>
            <p id="md-perfil"></p>
        </div>
        <div class="mra-bloco">
            <h4>Densidade populacional</h4>
            <p id="md-densidade"></p>
        </div>
        <div class="mra-bloco">
            <h4>Importância estratégica</h4>
            <p id="md-importancia"></p>
        </div>
        <div class="mra-bloco">
            <h4>Lideranças presentes</h4>
            <p id="md-liderancas"></p>
        </div>
        <div class="mra-bloco">
            <h4>Comportamento eleitoral</h4>
            <p id="md-comportamento"></p>
        </div>
        <div class="mra-bloco">
            <h4>Observações territoriais</h4>
            <p id="md-observacoes"></p>
        </div>
    </div>
</aside>

<script>
(function () {
    var RAS = <?= json_encode($ras, JSON_UNESCAPED_UNICODE) ?>;

    // ---- Mapa Leaflet com tile claro (CARTO Positron) ----
    var map = L.map('mapa-ra', {
        center: [-9.6280, -35.7270],
        zoom: 12,
        zoomControl: true,
        scrollWheelZoom: true,
    });

    // Mapa-base: OpenStreetMap (sem chave). O CARTO passou a devolver so a imagem "API KEY REQUIRED"
    // (corrigido na v3.3.0); o filtro CSS deixa o fundo mais claro para os circulos aparecerem.
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
    }).addTo(map);

    // ---- Camadas por RA (centroide + linhas + label + bairros pequenos) ----
    var camadasPorRa = {};

    RAS.forEach(function (ra) {
        var grupo = L.layerGroup().addTo(map);
        var centro = ra.centroide;

        ra.bairros.forEach(function (b) {
            L.polyline([centro, [b.lat, b.lng]], {
                color: ra.cor, weight: 1.3, opacity: 0.45, dashArray: '4,4'
            }).addTo(grupo);
        });

        var centroideMarker = L.circle(centro, {
            radius: 1100,
            color: ra.cor, weight: 2, opacity: 0.7,
            fillColor: ra.cor, fillOpacity: 0.10,
        }).addTo(grupo);

        var label = L.marker(centro, {
            icon: L.divIcon({
                className: 'mra-label',
                html: '<div class="mra-label-inner">'
                    + '<span class="ra-cod">' + ra.cod + '</span>'
                    + ra.nome
                    + '</div>',
                iconSize: [120, 40],
                iconAnchor: [60, 20],
            }),
            interactive: true,
        }).addTo(grupo);

        // Pontos pequenos por bairro (sempre visiveis)
        ra.bairros.forEach(function (b) {
            var c = L.circleMarker([b.lat, b.lng], {
                radius: 5,
                color: '#fff', weight: 1.2,
                fillColor: ra.cor, fillOpacity: 0.95,
            }).addTo(grupo);
            c.bindTooltip(b.nome, {
                permanent: false, direction: 'top', offset: [0, -6]
            });
            c.on('click', function () { abrirRa(ra.id); });
        });

        centroideMarker.on('click', function () { abrirRa(ra.id); });
        label.on('click', function () { abrirRa(ra.id); });

        camadasPorRa[ra.id] = { grupo: grupo, ra: ra, centroide: centroideMarker };
    });

    // ---- Camada de densidade de eleitores cadastrados ----
    var densidadeLayer = L.layerGroup();
    var maxTotal = 1;
    RAS.forEach(function (ra) {
        ra.bairros.forEach(function (b) { if ((b.total||0) > maxTotal) maxTotal = b.total; });
    });

    RAS.forEach(function (ra) {
        ra.bairros.forEach(function (b) {
            var t = b.total || 0;
            if (t <= 0) return;
            var raio = 8 + (Math.sqrt(t) / Math.sqrt(maxTotal)) * 26;
            var c = L.circleMarker([b.lat, b.lng], {
                radius: raio,
                color: '#fff', weight: 1.5,
                fillColor: ra.cor, fillOpacity: 0.55,
            });
            var html = '<div class="mra-density-tip">'
                     + '<strong>' + b.nome + '</strong><br>'
                     + '<strong>' + t.toLocaleString('pt-BR') + '</strong> cadastrados<br>'
                     + '<small>'
                     + '<span style="color:#1B7E34;">&#10003; ' + (b.confirmado||0) + '</span> &middot; '
                     + '<span style="color:#7a5f00;">? ' + (b.indeciso||0) + '</span> &middot; '
                     + '<span style="color:#C8102E;">&#10007; ' + (b.nao_apto||0) + '</span>'
                     + '</small></div>';
            c.bindTooltip(html, { direction: 'top', offset: [0, -6], sticky: true });
            c.on('click', function () { abrirRa(ra.id); });
            densidadeLayer.addLayer(c);
        });
    });

    // Densidade ON por padrao
    densidadeLayer.addTo(map);

    // ---- Toggle da camada de densidade ----
    var toggleEl = document.getElementById('mra-toggle');
    function setToggleVisual(on) {
        toggleEl.classList.toggle('on', on);
    }
    toggleEl.addEventListener('click', function () {
        var on = !toggleEl.classList.contains('on');
        setToggleVisual(on);
        if (on) densidadeLayer.addTo(map);
        else map.removeLayer(densidadeLayer);
    });

    // =====================================================================
    // MODO APURACAO: votos por LOCAL DE VOTACAO (boletim de urna do TSE).
    // E onde se vota, nao onde o eleitor mora. Cobertura = cadastrados "cobertos"
    // pelos votos, secao a secao (estimativa por local; nunca por pessoa).
    // =====================================================================
    var APUR = <?= json_encode($apur, JSON_UNESCAPED_UNICODE) ?>;
    var NOMES = { '6': 'Samyra', '7': 'André' };
    var apurLayer = L.layerGroup();
    var modoAtual = null;
    var elApurCtl = document.getElementById('mra-apur-ctl');
    var elLegApur = document.getElementById('mra-leg-apur');
    var elLegCad  = document.getElementById('mra-leg-cad');
    var selCand = document.getElementById('mra-cand');
    var selMetr = document.getElementById('mra-metr');
    var btnApur = document.getElementById('mra-modo-apur');
    var btnCad  = document.getElementById('mra-modo-cad');

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function fmt(n) { return Math.round(n || 0).toLocaleString('pt-BR'); }
    function pc(a, b) { return b > 0 ? (a * 100 / b).toFixed(1).replace('.', ',') + '%' : '—'; }
    function pick(o, c, k) { return o[k + c]; }                       // v6/v7, val6/val7, cob6/cob7
    function cobRatio(o, c) { return o.cad > 0 ? pick(o, c, 'cob') / o.cad : null; }
    function semaforo(r) {                                             // [classe, cor, rotulo]
        if (r === null) return ['', '#94a3b8', 'sem cadastrados'];
        if (r >= 0.8) return ['verde', '#16a34a', 'bom'];
        if (r >= 0.5) return ['amarelo', '#eab308', 'atenção'];
        return ['vermelho', '#dc2626', 'baixo'];
    }
    function badge(r) {
        var s = semaforo(r);
        return '<span class="ap-sem ' + s[0] + '">' + (r === null ? '—' : Math.round(r * 100) + '% · ' + s[2]) + '</span>';
    }
    function escala(t) {                                               // 0..1 -> azul claro..escuro
        t = Math.max(0, Math.min(1, t));
        var a = [219, 234, 254], b = [30, 58, 138];
        return 'rgb(' + a.map(function (x, i) { return Math.round(x + (b[i] - x) * t); }).join(',') + ')';
    }

    function desenharApuracao() {
        apurLayer.clearLayers();
        if (!APUR.tem) return;
        var c = selCand.value, m = selMetr.value;
        var maxV = 1, maxCad = 1, maxP = 0.0001;
        APUR.locais.forEach(function (l) {
            maxV = Math.max(maxV, pick(l, c, 'v')); maxCad = Math.max(maxCad, l.cad);
            var val = pick(l, c, 'val'); if (val > 0) maxP = Math.max(maxP, pick(l, c, 'v') / val);
        });
        APUR.locais.forEach(function (l) {
            var v = pick(l, c, 'v'), val = pick(l, c, 'val'), r = cobRatio(l, c), cor, raio;
            if (m === 'cob') { cor = semaforo(r)[1]; raio = 5 + Math.sqrt(l.cad / maxCad) * 17; }
            else if (m === 'votos') { cor = escala(Math.sqrt(v / maxV)); raio = 5 + Math.sqrt(v / maxV) * 17; }
            else { cor = escala(Math.sqrt((val > 0 ? v / val : 0) / maxP)); raio = 5 + Math.sqrt(v / maxV) * 17; }
            var circ = L.circleMarker([l.lat, l.lng], { radius: raio, color: '#fff', weight: 1.5, fillColor: cor, fillOpacity: 0.78 });
            var o = c === '6' ? '7' : '6';
            var html = '<div class="mra-density-tip"><strong>' + esc(l.nome) + '</strong><br>'
                + '<small>' + esc(l.end) + ' · ' + esc(l.bairro) + '</small><br>'
                + '<small>' + l.secoes + ' seção(ões) · ' + fmt(l.comp) + ' compareceram de ' + fmt(l.aptos) + '</small><br>'
                + '<strong>' + NOMES[c] + ': ' + fmt(v) + ' voto(s)</strong> <small>(' + pc(v, val) + ' dos válidos)</small><br>'
                + '<small>' + NOMES[o] + ': ' + fmt(pick(l, o, 'v')) + ' voto(s)</small><br>'
                + '<small>' + fmt(l.cad) + ' cadastrado(s) da campanha · cobertura ' + (r === null ? '—' : Math.round(r * 100) + '%') + '</small>'
                + '<br><small style="color:#64748b">Balanço do LOCAL — não é o voto de ninguém.</small></div>';
            circ.bindTooltip(html, { direction: 'top', offset: [0, -6], sticky: true });
            circ.on('click', function () { abrirRa(l.ra); });
            apurLayer.addLayer(circ);
        });
        legendaApuracao();
    }

    function legendaApuracao() {
        var c = selCand.value, m = selMetr.value, h;
        if (m === 'cob') {
            h = '<span class="it"><span class="dot" style="background:#16a34a"></span>cobertura ≥ 80%</span>'
              + '<span class="it"><span class="dot" style="background:#eab308"></span>50–80%</span>'
              + '<span class="it"><span class="dot" style="background:#dc2626"></span>&lt; 50%</span>'
              + '<span class="it"><span class="dot" style="background:#94a3b8"></span>sem cadastrados</span><br>'
              + '<small>Cada círculo é um <strong>local de votação</strong> de Maceió; o tamanho é a quantidade de <strong>cadastrados</strong> da campanha nele. '
              + 'Cobertura = votos de ' + NOMES[c] + ' ÷ cadastrados, seção a seção. Círculo grande e vermelho = muitos cadastrados e poucos votos.</small>';
        } else {
            h = '<span class="it">menos <span class="grad"></span> mais</span><br>'
              + '<small>Cada círculo é um <strong>local de votação</strong>; tamanho e cor mostram ' + (m === 'votos' ? 'os votos' : 'o % dos votos válidos') + ' de ' + NOMES[c] + '.</small>';
        }
        h += '<br><small>Votos do boletim de urna do TSE (' + fmt(APUR.total.secoes) + ' seções em ' + fmt(APUR.total.locais) + ' locais)'
           + (APUR.pendentes ? ' — faltam ' + APUR.pendentes + ' seção(ões) sem boletim' : '') + '. É onde o eleitor <em>vota</em>, não onde mora.</small>';
        elLegApur.innerHTML = h;
    }

    function setModo(m) {
        if (m === 'apur' && !APUR.tem) m = 'cad';
        modoAtual = m;
        var apur = m === 'apur';
        btnApur.classList.toggle('on', apur); btnCad.classList.toggle('on', !apur);
        elApurCtl.classList.toggle('show', apur); elLegApur.classList.toggle('show', apur);
        elLegCad.style.display = apur ? 'none' : '';
        toggleEl.style.display = apur ? 'none' : '';
        if (apur) {
            map.removeLayer(densidadeLayer);
            desenharApuracao();
            apurLayer.addTo(map);
        } else {
            map.removeLayer(apurLayer);
            if (toggleEl.classList.contains('on')) densidadeLayer.addTo(map);
        }
    }
    btnApur.addEventListener('click', function () { setModo('apur'); });
    btnCad.addEventListener('click', function () { setModo('cad'); });
    selCand.addEventListener('change', desenharApuracao);
    selMetr.addEventListener('change', desenharApuracao);

    // Bloco "Apuracao do TSE na regiao" da gaveta
    function preencherApur(raId) {
        var el = document.getElementById('md-apur');
        var a = APUR.tem ? APUR.ras[raId] : null;
        if (!a) { el.innerHTML = '<p>Sem dados de apuração para esta região.</p>'; return; }
        var linhas = ['6', '7'].map(function (c) {
            return '<tr><td><strong>' + NOMES[c] + '</strong><br><small>' + (c === '6' ? 'Dep. Federal' : 'Dep. Estadual') + '</small></td>'
                + '<td class="n">' + fmt(pick(a, c, 'v')) + '</td><td class="n">' + pc(pick(a, c, 'v'), pick(a, c, 'val')) + '</td>'
                + '<td>' + badge(cobRatio(a, c)) + '</td></tr>';
        }).join('');
        var bairros = APUR.bairros.filter(function (b) { return b.ra === raId; })
            .sort(function (x, y) { return (y.v6 + y.v7) - (x.v6 + x.v7); }).slice(0, 8)
            .map(function (b) {
                return '<tr><td>' + esc(b.nome) + '</td><td class="n">' + fmt(b.v6) + '</td><td class="n">' + fmt(b.v7) + '</td>'
                     + '<td class="n">' + fmt(b.cad) + '</td></tr>';
            }).join('');
        var top = a.top.map(function (t) {
            return '<tr><td>' + esc(t.nome) + '<br><small>' + esc(t.bairro) + '</small></td><td class="n">' + t.v6 + '</td><td class="n">' + t.v7 + '</td><td class="n">' + t.cad + '</td></tr>';
        }).join('');
        el.innerHTML =
            '<table><tr><th></th><th class="n">Votos</th><th class="n">% válidos</th><th>Cobertura</th></tr>' + linhas + '</table>'
          + '<p style="margin:.4rem 0 0;font-size:.78rem;color:#64748b;">' + fmt(a.locais) + ' locais · ' + fmt(a.secoes) + ' seções · ' + fmt(a.cad) + ' cadastrados da campanha nelas.</p>'
          + '<div class="sub">Bairros (onde se vota)</div><table><tr><th>Bairro</th><th class="n">Samyra</th><th class="n">André</th><th class="n">Cadast.</th></tr>' + bairros + '</table>'
          + '<div class="sub">Locais com mais votos</div><table><tr><th>Local</th><th class="n">Samyra</th><th class="n">André</th><th class="n">Cadast.</th></tr>' + top + '</table>';
    }

    // ---- Drawer ----
    var drawer   = document.getElementById('mra-drawer');
    var backdrop = document.getElementById('mra-backdrop');
    var closeBtn = document.getElementById('mra-close');
    var totalGeral = <?= (int)$total_cadastros ?>;

    function abrirDrawer() {
        drawer.classList.add('show');
        backdrop.classList.add('show');
        drawer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('mra-drawer-open');
    }
    function fecharDrawer(e) {
        if (e && e.preventDefault) e.preventDefault();
        drawer.classList.remove('show');
        backdrop.classList.remove('show');
        drawer.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('mra-drawer-open');
        document.querySelectorAll('.mra-card').forEach(function (el) { el.classList.remove('active'); });
    }
    backdrop.addEventListener('click', fecharDrawer);
    closeBtn.addEventListener('click', fecharDrawer);
    // Fallback para webviews moveis onde 'click' pode nao disparar com transforms na cadeia
    closeBtn.addEventListener('touchend', function (e) {
        e.preventDefault();
        fecharDrawer();
    }, { passive: false });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') fecharDrawer();
    });

    // ---- Abre uma RA ----
    function abrirRa(id) {
        var item = camadasPorRa[id];
        if (!item) return;
        var ra = item.ra;

        // Foca o mapa nos limites da RA
        var pts = ra.bairros.map(function (b) { return [b.lat, b.lng]; });
        pts.push(ra.centroide);
        map.flyToBounds(L.latLngBounds(pts), { padding: [60, 60], duration: 0.55, maxZoom: 14 });

        // Realca o card correspondente
        document.querySelectorAll('.mra-card').forEach(function (el) {
            el.classList.toggle('active', el.dataset.ra == id);
        });

        // Drawer: header com cor da RA
        drawer.style.setProperty('--cor', ra.cor);
        var header = document.getElementById('mra-drawer-header');
        header.style.background = 'linear-gradient(135deg, ' + ra.cor + ' 0%, #0F172A 100%)';

        document.getElementById('md-cod').textContent  = ra.cod + ' · ' + ra.eixo;
        document.getElementById('md-nome').textContent = ra.nome;
        document.getElementById('md-eixo').textContent = ra.eixo;

        var totalRA = ra.bairros.reduce(function (s, b) { return s + (b.total||0); }, 0);
        var pct = totalGeral > 0 ? ((totalRA / totalGeral) * 100).toFixed(1).replace('.', ',') : '0,0';
        document.getElementById('md-cadastrados').textContent = totalRA.toLocaleString('pt-BR');
        document.getElementById('md-pct').textContent = pct + '%';

        // Bairros como chips com qtd cadastrada
        var chips = ra.bairros.map(function (b) {
            var t = b.total || 0;
            var nb = t > 0 ? '<span class="n">' + t + '</span>' : '';
            return '<span class="chip" style="border-color:' + ra.cor + '55;">'
                 + b.nome + nb + '</span>';
        }).join('');
        document.getElementById('md-bairros').innerHTML = chips;

        preencherApur(ra.id);
        document.getElementById('md-perfil').textContent       = ra.perfil_eleitoral;
        document.getElementById('md-densidade').textContent    = ra.densidade;
        document.getElementById('md-importancia').textContent  = ra.importancia;
        document.getElementById('md-liderancas').textContent   = ra.liderancas;
        document.getElementById('md-comportamento').textContent= ra.comportamento;
        document.getElementById('md-observacoes').textContent  = ra.observacoes;

        // Cor dos titulos h4
        drawer.querySelectorAll('.mra-bloco h4').forEach(function (h) {
            h.style.color = ra.cor;
        });

        abrirDrawer();
    }

    document.querySelectorAll('.mra-card').forEach(function (el) {
        el.addEventListener('click', function () {
            abrirRa(parseInt(el.dataset.ra, 10));
        });
    });

    // Modo inicial: Apuracao (se houver dados); senao, Cadastros como sempre foi.
    setModo(APUR.tem ? 'apur' : 'cad');
})();
</script>
