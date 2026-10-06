<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Relatorio PROGRESSO DOS FISCAIS.
 * Variaveis: $usuario, $fiscais, $serie, $totais, $periodo, $ini, $fim,
 *            $situacao, $coordenador_id, $coordenadores, $gerado_em
 */
$ehSup = in_array($usuario['tipo'], ['supervisao','master'], true);
$qs = function (array $extra = []) use ($periodo, $ini, $fim, $situacao, $coordenador_id) {
    $p = array_merge([
        'periodo' => $periodo, 'ini' => $ini, 'fim' => $fim,
        'situacao' => $situacao, 'coordenador_id' => $coordenador_id ?: null,
    ], $extra);
    return http_build_query(array_filter($p, fn($v) => $v !== null && $v !== ''));
};
$maxSerie = $serie ? max($serie) : 0;
$rotulos = ['7'=>'Últimos 7 dias','15'=>'Últimos 15 dias','30'=>'Últimos 30 dias','60'=>'Últimos 60 dias','90'=>'Últimos 90 dias','tudo'=>'Desde o início','personalizado'=>'Período escolhido'];
?>
<style>
.pg-legenda{margin:.15rem 0 1rem;}
.pg-topo{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;}
@media(max-width:700px){.pg-topo{flex-direction:column;align-items:stretch;}.pg-topo h1{margin-bottom:.2rem;}.pg-topo .flex{justify-content:stretch;}.pg-topo .btn-al{flex:1;justify-content:center;}}
.pg-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.7rem;margin-bottom:1rem;}
.pg-card{background:#fff;border-radius:12px;padding:.8rem .9rem;box-shadow:0 1px 3px rgba(0,0,0,.08);border-left:5px solid var(--cor-primaria);}
.pg-card .n{font-size:1.6rem;font-weight:800;line-height:1.1;}
.pg-card .l{font-size:.72rem;color:var(--cor-texto-sec);text-transform:uppercase;letter-spacing:.4px;}
.pg-graf{display:flex;align-items:flex-end;gap:2px;height:110px;padding:.4rem 0;overflow-x:auto;}
.pg-graf div{flex:1 0 6px;background:var(--cor-primaria);border-radius:3px 3px 0 0;min-height:2px;opacity:.85;}
.pg-graf div:hover{opacity:1;}
.pg-spark{display:inline-flex;align-items:flex-end;gap:1px;height:26px;}
.pg-spark i{display:block;width:3px;background:#2563EB;border-radius:1px;min-height:1px;}
.pg-farol{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:.35rem;}
.pg-ativo{background:#1e9e57}.pg-parado{background:#e0a800}.pg-nada{background:#c0c4cc}
.pg-filtros{display:flex;flex-wrap:wrap;gap:.5rem;align-items:flex-end;}
.pg-meta-in{width:70px;padding:.25rem;border:1px solid #d7dae0;border-radius:6px;text-align:center;}
@media print{.pg-nao-imprime,.btn-al{display:none !important;}}
@media(max-width:820px){.pg-esconde-mob{display:none;}}
</style>

<div class="pg-topo">
    <h1 class="al-page-title"><i class="fa-solid fa-gauge-high" style="color:var(--cor-primaria)"></i> Progresso dos fiscais</h1>
    <div class="flex gap-1 pg-nao-imprime">
        <a href="<?= BASE_URL ?>/relatorios" class="btn-al btn-al-outline btn-sm"><i class="fa-solid fa-arrow-left"></i> Relatórios</a>
        <a href="<?= BASE_URL ?>/relatorios/progresso?<?= $qs(['formato'=>'csv']) ?>" class="btn-al btn-al-outline btn-sm"><i class="fa-solid fa-file-csv"></i> Planilha</a>
        <button onclick="window.print()" class="btn-al btn-al-secondary btn-sm"><i class="fa-solid fa-print"></i> Imprimir / PDF</button>
    </div>
</div>
<p class="text-mute small pg-legenda">
    <?= $rotulos[$periodo] ?? 'Período' ?> &middot; <?= date('d/m/Y', strtotime($ini)) ?> a <?= date('d/m/Y', strtotime($fim)) ?>
    &middot; gerado em <?= htmlspecialchars($gerado_em) ?>
</p>

<!-- ===== FILTROS ===== -->
<div class="al-card pg-nao-imprime">
    <form method="get" action="<?= BASE_URL ?>/relatorios/progresso" class="pg-filtros">
        <div>
            <label class="small text-mute" style="display:block;margin-bottom:.2rem;">Período</label><br>
            <select name="periodo" class="al-select" onchange="this.form.submit()">
                <?php foreach (['7','15','30','60','90','tudo','personalizado'] as $p): ?>
                    <option value="<?= $p ?>" <?= $periodo === $p ? 'selected' : '' ?>><?= $rotulos[$p] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="small text-mute" style="display:block;margin-bottom:.2rem;">De</label><br>
            <input type="date" name="ini" value="<?= htmlspecialchars($ini) ?>" class="al-input">
        </div>
        <div>
            <label class="small text-mute" style="display:block;margin-bottom:.2rem;">Até</label><br>
            <input type="date" name="fim" value="<?= htmlspecialchars($fim) ?>" class="al-input">
        </div>
        <?php if ($ehSup): ?>
        <div>
            <label class="small text-mute" style="display:block;margin-bottom:.2rem;">Coordenador</label><br>
            <select name="coordenador_id" class="al-select" onchange="this.form.submit()">
                <option value="0">Todos</option>
                <?php foreach ($coordenadores as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)$coordenador_id === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nome']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div>
            <label class="small text-mute" style="display:block;margin-bottom:.2rem;">Situação</label><br>
            <select name="situacao" class="al-select" onchange="this.form.submit()">
                <option value="todos"   <?= $situacao==='todos'?'selected':'' ?>>Todos os fiscais</option>
                <option value="ativos"  <?= $situacao==='ativos'?'selected':'' ?>>Só quem cadastrou no período</option>
                <option value="parados" <?= $situacao==='parados'?'selected':'' ?>>Só quem está parado</option>
                <option value="sem_meta"<?= $situacao==='sem_meta'?'selected':'' ?>>Sem meta definida</option>
            </select>
        </div>
        <div><button class="btn-al btn-al-primary btn-sm"><i class="fa-solid fa-filter"></i> Aplicar</button></div>
    </form>
</div>

<!-- ===== NUMEROS DO PERIODO ===== -->
<div class="pg-cards">
    <div class="pg-card"><div class="n"><?= (int)$totais['no_periodo'] ?></div><div class="l">Cadastros no período</div></div>
    <div class="pg-card"><div class="n"><?= $totais['media_dia'] ?></div><div class="l">Média por dia</div></div>
    <div class="pg-card" style="border-color:#157a42"><div class="n" style="color:#157a42"><?= (int)$totais['ativos'] ?></div><div class="l">Fiscais em atividade</div></div>
    <div class="pg-card" style="border-color:#e0a800"><div class="n" style="color:#8a6100"><?= (int)$totais['parados'] ?></div><div class="l">Parados no período</div></div>
    <div class="pg-card"><div class="n"><?= (int)$totais['total'] ?></div><div class="l">Base total</div></div>
    <?php if ($totais['pct_meta'] !== null): ?>
    <div class="pg-card"><div class="n"><?= $totais['pct_meta'] ?>%</div><div class="l">Da meta (<?= (int)$totais['meta'] ?>)</div></div>
    <?php endif; ?>
</div>

<!-- ===== LINHA DO TEMPO ===== -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><i class="fa-solid fa-chart-column" style="color:var(--cor-primaria)"></i> Cadastros por dia</h2>
        <span class="text-mute small">pico de <?= (int)$maxSerie ?> em um dia</span>
    </div>
    <?php if (!$serie): ?>
        <p class="text-mute" style="text-align:center;padding:1rem 0;">Nenhum cadastro no período.</p>
    <?php else: ?>
    <div class="pg-graf">
        <?php foreach ($serie as $dia => $qtd): ?>
            <div style="height:<?= $maxSerie > 0 ? max(2, (int)round($qtd / $maxSerie * 100)) : 2 ?>%;"
                 title="<?= date('d/m/Y', strtotime($dia)) ?>: <?= (int)$qtd ?> cadastro(s)"></div>
        <?php endforeach; ?>
    </div>
    <div class="flex-between small text-mute">
        <span><?= date('d/m', strtotime(array_key_first($serie))) ?></span>
        <span><?= date('d/m', strtotime(array_key_last($serie))) ?></span>
    </div>
    <?php endif; ?>
</div>

<!-- ===== META EM LOTE ===== -->
<?php if ($ehSup || $usuario['tipo'] === 'coordenador'): ?>
<div class="al-card pg-nao-imprime">
    <form method="post" action="<?= BASE_URL ?>/relatorios/progresso/meta" class="pg-filtros"
          onsubmit="return confirm('Definir esta meta para TODOS os fiscais listados?');">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($_SESSION['_csrf'] ?? '') ?>">
        <input type="hidden" name="alvo" value="todos">
        <input type="hidden" name="coordenador_id" value="<?= (int)$coordenador_id ?>">
        <input type="hidden" name="voltar" value="<?= BASE_URL ?>/relatorios/progresso?<?= htmlspecialchars($qs()) ?>">
        <div>
            <label class="small text-mute" style="display:block;margin-bottom:.2rem;">Meta de cadastros por fiscal</label><br>
            <input type="number" name="meta" min="0" value="0" class="al-input" style="width:120px;">
        </div>
        <div><button class="btn-al btn-al-outline btn-sm"><i class="fa-solid fa-bullseye"></i> Aplicar a todos</button></div>
        <span class="small text-mute">A meta de cada fiscal também pode ser digitada na tabela abaixo.</span>
    </form>
</div>
<?php endif; ?>

<!-- ===== TABELA ===== -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><i class="fa-solid fa-list-check" style="color:var(--cor-primaria)"></i> Andamento por fiscal</h2>
        <span class="text-mute small"><?= count($fiscais) ?> fiscal(is)</span>
    </div>
    <?php if (empty($fiscais)): ?>
        <p class="text-mute" style="text-align:center;padding:1rem 0;">Nenhum fiscal neste filtro.</p>
    <?php else: ?>
    <div class="al-table-wrap">
    <table class="al-table">
        <thead>
            <tr>
                <th>Fiscal</th>
                <th class="pg-esconde-mob">Coordenador</th>
                <th style="text-align:center;">No período</th>
                <th class="pg-esconde-mob" style="text-align:center;">Ritmo</th>
                <th style="text-align:center;">Total</th>
                <th class="pg-esconde-mob" style="text-align:center;">Confirm.</th>
                <th style="text-align:center;">Meta</th>
                <th style="text-align:center;">Progresso</th>
                <th style="text-align:center;">Parado há</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($fiscais as $f):
            $sMax = $f['serie'] ? max($f['serie']) : 0; ?>
            <tr>
                <td>
                    <span class="pg-farol <?= $f['ritmo']==='ativo'?'pg-ativo':($f['ritmo']==='parado'?'pg-parado':'pg-nada') ?>"
                          title="<?= $f['ritmo']==='ativo'?'Em atividade':($f['ritmo']==='parado'?'Parado no período':'Nunca cadastrou') ?>"></span>
                    <strong><?= htmlspecialchars($f['nome']) ?></strong>
                    <?php if ((int)$f['ativo'] !== 1): ?> <span class="al-status nao_apto">Inativo</span><?php endif; ?>
                    <?php if (!empty($f['telefone'])): ?>
                        <a class="small text-mute pg-nao-imprime" style="margin-left:.3rem;"
                           href="https://wa.me/55<?= preg_replace('/\D+/','',$f['telefone']) ?>" target="_blank"
                           title="Cobrar pelo WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                    <?php endif; ?>
                </td>
                <td class="pg-esconde-mob small"><?= htmlspecialchars($f['coordenador_nome'] ?? '—') ?></td>
                <td style="text-align:center;font-weight:800;font-size:1.05rem;"><?= (int)$f['no_periodo'] ?></td>
                <td class="pg-esconde-mob" style="text-align:center;">
                    <?php if ($f['serie']): ?>
                        <span class="pg-spark" title="cadastros por dia no período">
                        <?php foreach ($f['serie'] as $d => $q): ?>
                            <i style="height:<?= $sMax>0 ? max(2,(int)round($q/$sMax*26)) : 2 ?>px" title="<?= date('d/m',strtotime($d)) ?>: <?= (int)$q ?>"></i>
                        <?php endforeach; ?>
                        </span><br>
                        <span class="small text-mute"><?= $f['media_dia'] ?>/dia</span>
                    <?php else: ?><span class="text-mute">—</span><?php endif; ?>
                </td>
                <td style="text-align:center;font-weight:700;"><?= (int)$f['total'] ?>
                    <?php if ((int)$f['excluidos'] > 0): ?>
                        <div class="small" style="color:#C8102E;">−<?= (int)$f['excluidos'] ?></div>
                    <?php endif; ?>
                </td>
                <td class="pg-esconde-mob" style="text-align:center;color:#157a42;font-weight:700;"><?= (int)$f['confirmados'] ?></td>
                <td style="text-align:center;">
                    <?php if ($ehSup || $usuario['tipo']==='coordenador'): ?>
                    <form method="post" action="<?= BASE_URL ?>/relatorios/progresso/meta" style="display:inline;">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($_SESSION['_csrf'] ?? '') ?>">
                        <input type="hidden" name="fiscal_id" value="<?= (int)$f['id'] ?>">
                        <input type="hidden" name="voltar" value="<?= BASE_URL ?>/relatorios/progresso?<?= htmlspecialchars($qs()) ?>">
                        <input type="number" name="meta" min="0" value="<?= (int)$f['meta'] ?>" class="pg-meta-in"
                               onchange="this.form.submit()" title="Digite a meta e saia do campo para salvar">
                    </form>
                    <?php else: ?><?= (int)$f['meta'] ?><?php endif; ?>
                </td>
                <td style="text-align:center;min-width:120px;">
                    <?php if ($f['pct_meta'] === null): ?>
                        <span class="text-mute small">sem meta</span>
                    <?php else: ?>
                        <div class="al-progress" style="margin-bottom:.2rem;">
                            <div class="al-progress-bar" style="width:<?= $f['pct_meta'] ?>%;<?= $f['pct_meta']>=100?'background:#1e9e57;':'' ?>"></div>
                        </div>
                        <span class="small"><?= $f['pct_meta'] ?>%
                            <?php if ((int)$f['falta'] > 0): ?><span class="text-mute">· faltam <?= (int)$f['falta'] ?></span><?php endif; ?>
                        </span>
                        <?php if (!empty($f['dias_para_meta'])): ?>
                            <div class="small text-mute">~<?= (int)$f['dias_para_meta'] ?> dia(s) no ritmo atual</div>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
                <td style="text-align:center;">
                    <?php if ($f['dias_sem_cadastrar'] === null): ?>
                        <span class="text-mute small">nunca cadastrou</span>
                    <?php elseif ((int)$f['dias_sem_cadastrar'] <= 0): ?>
                        <span style="color:#157a42;font-weight:700;">hoje</span>
                    <?php else: $d=(int)$f['dias_sem_cadastrar']; ?>
                        <span style="<?= $d>=7?'color:#C8102E;font-weight:700;':($d>=3?'color:#8a6100;font-weight:700;':'') ?>"><?= $d ?> dia<?= $d>1?'s':'' ?></span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
