<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * PROJECAO DE CORTE - planejamento com limite de eleitores por fiscal.
 * Variaveis: $usuario, $limite, $criterio, $tirar, $comparativo, $coords, $todos, $fora, $totais, $gerado_em
 */
$ehSup = in_array($usuario['tipo'], ['supervisao','master'], true);
$n0 = fn($v) => number_format((float)$v, 0, ',', '.');
$n1 = fn($v) => number_format((float)$v, 1, ',', '.');
$qs = function (array $extra = []) use ($limite, $criterio, $tirar, $fora) {
    return http_build_query(array_merge(['limite' => $limite, 'criterio' => $criterio, 'tirar' => $tirar ?? '', 'fora' => $fora], $extra));
};
$nomesCrit = [
    'proporcional' => 'Proporcional aos eleitores do coordenador',
    'teto'         => 'Só o excedente de cada fiscal',
    'fixo'         => 'Tirar ' . (int)$tirar . ' de cada fiscal',
];
$maxE = $coords ? max(array_column($coords, 'eleitores')) : 0;
?>
<style>
.pc-topo{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;}
@media(max-width:700px){.pc-topo{flex-direction:column;align-items:stretch;}.pc-topo .flex{justify-content:stretch;}.pc-topo .btn-al{flex:1;justify-content:center;}}
.pc-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.7rem;margin-bottom:1rem;}
.pc-card{background:#fff;border-radius:12px;padding:.8rem .9rem;box-shadow:0 1px 3px rgba(0,0,0,.08);border-left:5px solid var(--cor-primaria);}
.pc-card .n{font-size:1.6rem;font-weight:800;line-height:1.1;font-variant-numeric:tabular-nums;}
.pc-card .l{font-size:.72rem;color:var(--cor-texto-sec);text-transform:uppercase;letter-spacing:.4px;}
.pc-card.corte{border-color:#dc2626}.pc-card.corte .n{color:#dc2626}
.pc-card.fica{border-color:#1e9e57}.pc-card.fica .n{color:#15803d}
.pc-filtros{display:flex;flex-wrap:wrap;gap:.7rem;align-items:flex-end;}
.pc-filtros label.t{display:block;font-size:.8rem;color:#6b7280;margin-bottom:.2rem;}
.pc-coords{display:flex;flex-wrap:wrap;gap:.35rem .9rem;margin-top:.7rem;font-size:.85rem;}
.pc-coords label{display:inline-flex;align-items:center;gap:.3rem;cursor:pointer;}
.pc-como{font-size:.88rem;line-height:1.5;color:#374151;margin:0;}
.pc-num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap;}
.pc-barra{position:relative;height:8px;border-radius:4px;background:#e5e7eb;min-width:90px;overflow:hidden;}
.pc-barra i{position:absolute;left:0;top:0;bottom:0;background:#1e9e57;border-radius:4px 0 0 4px;}
.pc-barra b{position:absolute;top:0;bottom:0;background:#dc2626;}
.pc-leg{display:flex;gap:1rem;font-size:.78rem;color:var(--cor-texto-sec);flex-wrap:wrap;}
.pc-leg span::before{content:"";display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:.3rem;vertical-align:-1px;background:var(--c);}
.pc-corte{color:#dc2626;font-weight:700;}
.pc-ok{color:#15803d;font-weight:600;}
.pc-alerta{color:#b45309;font-weight:600;}
.pc-det summary{cursor:pointer;color:var(--cor-primaria-d);font-size:.85rem;}
.pc-det table{margin-top:.4rem;}
.pc-sub td{background:#f8fafc;font-size:.85rem;}
@media print{.pc-nao-imprime,.btn-al{display:none !important;} .pc-det{display:block} .pc-det[open] summary{display:none}}
@media(max-width:820px){.pc-esconde-mob{display:none;}}
.pc-alts{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.6rem;}
.pc-alt{display:flex;flex-direction:column;gap:.2rem;padding:.75rem .85rem;border:1px solid #e5e7eb;border-radius:12px;color:inherit;background:#fff;}
.pc-alt:hover{border-color:var(--cor-primaria);}
.pc-alt.sel{border:2px solid var(--cor-primaria);background:#f5f9ff;}
.pc-alt .t{font-weight:600;font-size:.88rem;}
.pc-alt .t em{font-style:normal;font-size:.7rem;background:var(--cor-primaria-d);color:#fff;border-radius:6px;padding:.05rem .35rem;margin-left:.25rem;vertical-align:1px;}
.pc-alt-n{font-size:1.35rem;font-variant-numeric:tabular-nums;}
.pc-alt-n small{font-size:.8rem;color:var(--cor-texto-sec);}
.pc-alt-l{font-size:.8rem;color:#4b5563;}
/* Celular: cada coordenador vira um cartao com os numeros em grade. */
@media(max-width:820px){
  .pc-tab > thead{display:none;}
  .pc-tab > tbody > tr.pc-lin{display:grid;grid-template-columns:repeat(5,1fr);gap:.2rem .4rem;padding:.6rem .2rem .2rem;border-top:1px solid #e5e7eb;}
  .pc-tab > tbody > tr.pc-lin > td{display:block;border:0;padding:0;text-align:left;}
  .pc-tab > tbody > tr.pc-lin > td.pc-nome{grid-column:1/-1;margin-bottom:.15rem;}
  .pc-tab > tbody > tr.pc-lin > td[data-l]::before{content:attr(data-l);display:block;font-size:.66rem;color:#6b7280;font-weight:400;text-transform:uppercase;letter-spacing:.3px;}
  .pc-tab > tbody > tr.pc-lin > td small{display:block;}
  .pc-tab > tbody > tr.pc-sub{display:block;} .pc-tab > tbody > tr.pc-sub > td{display:block;border:0;padding:.1rem .2rem .6rem;}
  .pc-tab, .pc-tab > tbody, .pc-tab > tfoot{display:block;}
  .pc-tab tfoot tr.pc-tot{display:grid;grid-template-columns:repeat(5,1fr);border-top:2px solid #d1d5db;}
  .pc-tab tfoot tr.pc-tot th{padding:.5rem .1rem;text-align:left;}
  .pc-tab tfoot tr.pc-tot th:last-child{display:none;}
  .pc-det table{display:table;width:100%;}
  .pc-tab > tbody > tr.pc-lin > td.pc-esconde-mob{display:none;}
}
</style>

<div class="pc-topo">
    <h1 class="al-page-title"><i class="fa-solid fa-scissors" style="color:var(--cor-primaria)"></i> Projeção de corte</h1>
    <div class="flex gap-1 pc-nao-imprime">
        <a href="<?= BASE_URL ?>/projecao-corte?<?= htmlspecialchars($qs(['formato' => 'csv'])) ?>" class="btn-al btn-al-outline btn-sm"><i class="fa-solid fa-file-csv"></i> Planilha</a>
        <button type="button" onclick="document.querySelectorAll('.pc-det').forEach(d=>d.open=true);window.print()" class="btn-al btn-al-secondary btn-sm"><i class="fa-solid fa-print"></i> Imprimir / PDF</button>
    </div>
</div>
<p class="text-mute small" style="margin:.15rem 0 1rem;">
    Planejamento com no máximo <strong><?= (int)$limite ?></strong> eleitores por fiscal &middot;
    <?= htmlspecialchars(mb_strtolower($nomesCrit[$criterio])) ?>
    &middot; só simulação, nada é apagado &middot; gerado em <?= htmlspecialchars($gerado_em) ?>
</p>

<!-- ===== PARAMETROS ===== -->
<div class="al-card pc-nao-imprime">
    <form method="get" action="<?= BASE_URL ?>/projecao-corte">
        <div class="pc-filtros">
            <div>
                <label class="t" for="pc-limite">Eleitores por fiscal</label>
                <input id="pc-limite" type="number" name="limite" min="1" max="100" value="<?= (int)$limite ?>" class="al-input" style="width:90px;">
            </div>
            <div>
                <label class="t" for="pc-crit">Critério do corte</label>
                <select id="pc-crit" name="criterio" class="al-select" onchange="this.form.submit()">
                    <?php foreach (['proporcional','teto','fixo'] as $k): ?>
                        <option value="<?= $k ?>" <?= $criterio === $k ? 'selected' : '' ?>><?= $k === 'fixo' ? 'Tirar X eleitores de cada fiscal' : $nomesCrit[$k] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="t" for="pc-tirar">Tirar de cada fiscal</label>
                <input id="pc-tirar" type="number" name="tirar" min="1" max="100" value="<?= $tirar !== null ? (int)$tirar : '' ?>"
                       placeholder="—" class="al-input" style="width:90px;" title="Em branco: alternativa desligada"
                       oninput="var s=document.getElementById('pc-crit'); if(this.value!=='') s.value='fixo'; else if(s.value==='fixo') s.value='proporcional';">
            </div>
            <div><button class="btn-al btn-al-primary btn-sm"><i class="fa-solid fa-calculator"></i> Recalcular</button></div>
        </div>
        <?php if ($ehSup): ?>
        <div class="pc-coords" aria-label="Coordenadores na conta">
            <span class="text-mute">Coordenadores na conta:</span>
            <?php $ord = $todos; uasort($ord, fn($a, $b) => strcasecmp($a['nome'], $b['nome'])); ?>
            <?php foreach ($ord as $c): $dentro = !in_array($c['id'], $fora, true); ?>
                <label>
                    <input type="checkbox" <?= $dentro ? 'checked' : '' ?>
                           onchange="var h=this.nextElementSibling; h.disabled=this.checked;">
                    <input type="hidden" name="fora[]" value="<?= (int)$c['id'] ?>" <?= $dentro ? 'disabled' : '' ?>>
                    <?= htmlspecialchars($c['nome']) ?>
                </label>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </form>
</div>

<!-- ===== NUMEROS ===== -->
<div class="pc-cards">
    <div class="pc-card"><div class="n"><?= $n0($totais['eleitores']) ?></div><div class="l">Eleitores ativos hoje</div></div>
    <div class="pc-card"><div class="n"><?= $n0($totais['fiscais']) ?></div><div class="l">Fiscais ativos (<?= (int)$totais['coordenadores'] ?> coord.)</div></div>
    <div class="pc-card"><div class="n"><?= $n1($totais['media_atual']) ?></div><div class="l">Média hoje por fiscal</div></div>
    <div class="pc-card"><div class="n"><?= $n0($totais['meta']) ?></div><div class="l">Meta (<?= (int)$limite ?> × fiscais)</div></div>
    <div class="pc-card corte"><div class="n"><?= $n0($totais['corte']) ?></div><div class="l">Corte (<?= $n1($totais['pct']) ?>% da base)</div></div>
    <div class="pc-card fica"><div class="n"><?= $n0($totais['fica']) ?></div><div class="l">Eleitores que ficam</div></div>
</div>

<div class="al-card">
    <p class="pc-como">
        <strong>Como a conta é feita.</strong>
        <?php if ($criterio === 'proporcional'): ?>
            Com <?= (int)$limite ?> eleitores por fiscal, os <?= $n0($totais['fiscais']) ?> fiscais comportam <?= $n0($totais['meta']) ?> eleitores.
            Hoje são <?= $n0($totais['eleitores']) ?>, então saem <?= $n0($totais['corte']) ?>. Cada coordenador corta
            <strong><?= $n1($totais['pct']) ?>%</strong> da própria base: quem tem mais eleitores corta mais.
            Dentro de cada equipe, o corte sai primeiro dos fiscais com mais cadastros.
            A coluna “Fiscais” mostra se a equipe fica com fiscais sobrando ou faltando para manter todos em até <?= (int)$limite ?>.
        <?php elseif ($criterio === 'fixo'): ?>
            Sai o mesmo número de eleitores de todo fiscal: <strong><?= (int)$tirar ?></strong> de cada um
            (quem tem menos que isso fica com zero). Como todos perdem igual, o corte de cada coordenador
            acompanha o tamanho da equipe, não o tamanho da base. Fiscais que continuam acima de <?= (int)$limite ?>
            aparecem em laranja.
        <?php else: ?>
            Cada fiscal fica com no máximo <?= (int)$limite ?> eleitores; sai só o que passa disso. Fiscais abaixo do limite não perdem ninguém.
            O corte de cada coordenador é a soma do excedente dos seus fiscais.
        <?php endif; ?>
    </p>
</div>

<!-- ===== COMPARATIVO DAS ALTERNATIVAS ===== -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><i class="fa-solid fa-code-compare" style="color:var(--cor-primaria)"></i> Comparar alternativas</h2>
        <span class="text-mute small">mesmos coordenadores e fiscais</span>
    </div>
    <div class="pc-alts">
        <?php foreach ($comparativo as $k => $a): ?>
            <a class="pc-alt <?= $k === $criterio ? 'sel' : '' ?>" href="<?= BASE_URL ?>/projecao-corte?<?= htmlspecialchars($qs(['criterio' => $k])) ?>">
                <span class="t"><?= htmlspecialchars($nomesCrit[$k]) ?><?= $k === $criterio ? ' <em>em uso</em>' : '' ?></span>
                <span class="pc-alt-n"><b class="pc-corte">−<?= $n0($a['corte']) ?></b> <small>(<?= $n1($a['pct']) ?>%)</small></span>
                <span class="pc-alt-l">ficam <b><?= $n0($a['fica']) ?></b> · média <?= $n1($a['media']) ?>/fiscal</span>
                <span class="pc-alt-l"><?= $a['acima'] ? '<span class="pc-alerta">' . (int)$a['acima'] . ' fiscais acima de ' . (int)$limite . '</span>' : '<span class="pc-ok">ninguém acima de ' . (int)$limite . '</span>' ?><?= $a['zerados'] ? ' · ' . (int)$a['zerados'] . ' zerados pelo corte' : '' ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- ===== POR COORDENADOR ===== -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><i class="fa-solid fa-sitemap" style="color:var(--cor-primaria)"></i> Corte por coordenador</h2>
        <div class="pc-leg"><span style="--c:#1e9e57">Ficam</span><span style="--c:#dc2626">Corte</span></div>
    </div>
    <?php if (!$coords): ?>
        <p class="text-mute" style="text-align:center;padding:1rem 0;">Nenhum coordenador na conta.</p>
    <?php else: ?>
    <div class="al-table-wrap">
    <table class="al-table pc-tab">
        <thead><tr>
            <th>Coordenador</th>
            <th class="pc-num">Fiscais</th>
            <th class="pc-num">Eleitores</th>
            <th class="pc-num pc-esconde-mob">% da base</th>
            <th class="pc-num">Corte</th>
            <th class="pc-num">Ficam</th>
            <th class="pc-num pc-esconde-mob">Média hoje → depois</th>
            <th class="pc-esconde-mob"></th>
            <th class="pc-num">Fiscais</th>
        </tr></thead>
        <tbody>
        <?php foreach ($coords as $c): ?>
            <tr class="pc-lin">
                <td class="pc-nome"><strong><?= htmlspecialchars($c['nome']) ?></strong></td>
                <td class="pc-num" data-l="Fiscais"><?= (int)$c['qtd_fiscais'] ?></td>
                <td class="pc-num" data-l="Eleitores"><?= $n0($c['eleitores']) ?></td>
                <td class="pc-num pc-esconde-mob"><?= $n1($c['pct_base']) ?>%</td>
                <td class="pc-num pc-corte" data-l="Corte">−<?= $n0($c['corte']) ?> <small class="text-mute" style="font-weight:400">(<?= $n1($c['pct_corte']) ?>%)</small></td>
                <td class="pc-num pc-ok" data-l="Ficam"><?= $n0($c['fica']) ?></td>
                <td class="pc-num pc-esconde-mob"><?= $n1($c['media_atual']) ?> → <strong><?= $n1($c['media_depois']) ?></strong></td>
                <td class="pc-esconde-mob">
                    <?php $w = $maxE ? $c['eleitores'] / $maxE * 100 : 0; $wf = $maxE ? $c['fica'] / $maxE * 100 : 0; ?>
                    <div class="pc-barra" title="<?= $n0($c['fica']) ?> ficam, <?= $n0($c['corte']) ?> saem">
                        <i style="width:<?= round($wf, 1) ?>%"></i><b style="left:<?= round($wf, 1) ?>%;width:<?= round($w - $wf, 1) ?>%"></b>
                    </div>
                </td>
                <td class="pc-num" data-l="Com <?= (int)$limite ?>/fiscal">
                    <?php if ($c['saldo_fiscais'] > 0): ?>
                        <span class="pc-ok" title="Com <?= (int)$limite ?> por fiscal bastam <?= (int)$c['fiscais_neces'] ?>">sobram <?= (int)$c['saldo_fiscais'] ?></span>
                    <?php elseif ($c['saldo_fiscais'] < 0): ?>
                        <span class="pc-alerta" title="Para ficar com <?= (int)$limite ?> por fiscal precisa de <?= (int)$c['fiscais_neces'] ?>">faltam <?= (int)-$c['saldo_fiscais'] ?></span>
                    <?php else: ?>
                        <span class="text-mute">exato</span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr class="pc-sub">
                <td colspan="9">
                    <details class="pc-det">
                        <summary>Ver os <?= (int)$c['qtd_fiscais'] ?> fiscais<?= $c['acima_limite'] ? ' · ' . (int)$c['acima_limite'] . ' ainda acima de ' . (int)$limite : '' ?></summary>
                        <table class="al-table">
                            <thead><tr><th>Fiscal</th><th class="pc-num">Hoje</th><th class="pc-num">Corte</th><th class="pc-num">Fica</th></tr></thead>
                            <tbody>
                            <?php foreach ($c['fiscais'] as $f): ?>
                                <tr>
                                    <td><?= htmlspecialchars($f['nome']) ?></td>
                                    <td class="pc-num"><?= (int)$f['atual'] ?></td>
                                    <td class="pc-num <?= $f['corte'] ? 'pc-corte' : 'text-mute' ?>"><?= $f['corte'] ? '−' . (int)$f['corte'] : '0' ?></td>
                                    <td class="pc-num <?= $f['fica'] > $limite ? 'pc-alerta' : 'pc-ok' ?>"><?= (int)$f['fica'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </details>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <?php if (count($coords) > 1): ?>
        <tfoot><tr class="pc-tot">
            <th>Total</th>
            <th class="pc-num"><?= $n0($totais['fiscais']) ?></th>
            <th class="pc-num"><?= $n0($totais['eleitores']) ?></th>
            <th class="pc-num pc-esconde-mob">100%</th>
            <th class="pc-num pc-corte">−<?= $n0($totais['corte']) ?></th>
            <th class="pc-num pc-ok"><?= $n0($totais['fica']) ?></th>
            <th class="pc-num pc-esconde-mob"><?= $n1($totais['media_atual']) ?> → <?= $n1($totais['fiscais'] ? $totais['fica'] / $totais['fiscais'] : 0) ?></th>
            <th class="pc-esconde-mob"></th>
            <th></th>
        </tr></tfoot>
        <?php endif; ?>
    </table>
    </div>
    <?php endif; ?>
</div>
