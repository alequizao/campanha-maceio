<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/**
 * APURACAO DE VOTOS - resultado oficial do TSE (UF, municipio, zona e secao) x eleitores cadastrados.
 * Variaveis: $aba, $abas, $usuario, $gerado_em, $carga + as de cada aba.
 */
$n0 = fn($v) => number_format((float)$v, 0, ',', '.');
$n2 = fn($v) => number_format((float)$v, 2, ',', '.');
$pc = fn($a, $b) => $b > 0 ? number_format($a * 100 / $b, 2, ',', '.') . '%' : '—';
$e  = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$ehSup = in_array($usuario['tipo'], ['supervisao', 'master'], true);
$escopo = $ehSup ? '' : ($usuario['tipo'] === 'coordenador' ? 'Eleitores da sua equipe' : 'Seus eleitores');
$sem = function (?float $cob) { [$cl, $rot] = ApuracaoController::semaforo($cob); return '<span class="ap-sem ' . $cl . '">' . ($cob === null ? '—' : number_format($cob * 100, 0, ',', '.') . '% · ' . $rot) . '</span>'; };
$f0 = fn($x) => number_format((float)$x, 0, ',', '.');
$lk = fn(array $q = []) => BASE_URL . '/apuracao?' . http_build_query($q);
?>
<style>
.ap-topo{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;}
.ap-abas{display:flex;gap:.3rem;overflow-x:auto;margin:.5rem 0 1rem;padding-bottom:.2rem;border-bottom:1px solid #e5e7eb;}
.ap-abas a{white-space:nowrap;padding:.5rem .9rem;border-radius:10px 10px 0 0;color:#4b5563;font-weight:600;font-size:.9rem;text-decoration:none;}
.ap-abas a.on{background:var(--cor-primaria-d,#1d4ed8);color:#fff;}
.ap-status{display:flex;flex-wrap:wrap;gap:.4rem 1.2rem;font-size:.85rem;color:#4b5563;margin:.15rem 0 1rem;}
.ap-status b{color:#111827;}
.ap-grade{display:grid;grid-template-columns:repeat(auto-fit,minmax(310px,1fr));gap:1rem;}
.ap-card{background:#fff;border-radius:14px;box-shadow:0 1px 3px rgba(0,0,0,.08);overflow:hidden;border-top:5px solid var(--cor-primaria);}
.ap-card.eleito{border-top-color:#1e9e57;}
.ap-cab{display:flex;gap:.9rem;align-items:center;padding:1rem 1rem .6rem;}
.ap-cab img{width:76px;height:76px;border-radius:50%;object-fit:cover;object-position:top;border:3px solid #e5e7eb;flex:none;}
.ap-cab h2{margin:0;font-size:1.15rem;line-height:1.2;}
.ap-cab small{color:#59616e;display:block;margin-top:.15rem;}
.ap-sit{display:inline-block;margin-top:.35rem;font-size:.75rem;font-weight:700;padding:.15rem .6rem;border-radius:999px;background:#fef3c7;color:#92400e;}
.ap-sit.ok{background:#dcfce7;color:#166534;}
.ap-votos{padding:.2rem 1rem 0;}
.ap-votos .n{font-size:2.6rem;font-weight:800;line-height:1;font-variant-numeric:tabular-nums;color:var(--cor-primaria-d, #0033A0);}
.ap-votos .l{font-size:.78rem;color:#59616e;text-transform:uppercase;letter-spacing:.4px;}
.ap-itens{display:grid;grid-template-columns:1fr 1fr;gap:.6rem .8rem;padding:.9rem 1rem 1rem;}
.ap-it .v{font-weight:700;font-size:1.05rem;font-variant-numeric:tabular-nums;}
.ap-it .k{font-size:.7rem;color:#59616e;text-transform:uppercase;letter-spacing:.3px;}
.ap-dif{margin:0 1rem 1rem;padding:.6rem .8rem;border-radius:10px;background:#f8fafc;font-size:.85rem;line-height:1.45;color:#374151;}
.ap-barra{height:8px;border-radius:4px;background:#e5e7eb;margin:.4rem 0 0;overflow:hidden;}
.ap-barra i{display:block;height:100%;background:var(--cor-primaria);}
.ap-aviso{background:#fef3c7;color:#92400e;border-radius:10px;padding:.6rem .8rem;font-size:.85rem;margin-bottom:1rem;}
.ap-nota{background:#eff6ff;color:#1e3a8a;border-radius:10px;padding:.6rem .8rem;font-size:.84rem;margin:0 0 1rem;line-height:1.45;}
.ap-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.7rem;margin:1rem 0;}
.ap-kpi{background:#fff;border-radius:12px;padding:.8rem .9rem;box-shadow:0 1px 3px rgba(0,0,0,.08);border-left:5px solid var(--cor-primaria);}
.ap-kpi .n{font-size:1.5rem;font-weight:800;line-height:1.1;font-variant-numeric:tabular-nums;}
.ap-kpi .l{font-size:.72rem;color:#59616e;text-transform:uppercase;letter-spacing:.4px;}
.ap-kpi small{display:block;font-size:.75rem;color:#59616e;margin-top:.15rem;}
.ap-filtros{display:flex;flex-wrap:wrap;gap:.6rem;align-items:flex-end;}
.ap-filtros label.t{display:block;font-size:.78rem;color:#59616e;margin-bottom:.2rem;}
.ap-tab{width:100%;border-collapse:collapse;font-size:.88rem;}
.ap-tab th{background:#f3f4f6;text-align:left;padding:.5rem .55rem;font-size:.74rem;text-transform:uppercase;letter-spacing:.3px;color:#4b5563;white-space:nowrap;}
.ap-tab td{padding:.5rem .55rem;border-top:1px solid #eef0f3;vertical-align:top;}
.ap-tab .num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap;}
.ap-tab tr.zero td.v{color:#dc2626;font-weight:700;}
.ap-tab small{color:#59616e;display:block;}
.ap-rolagem{overflow-x:auto;}
.ap-pag{display:flex;gap:.4rem;align-items:center;justify-content:center;margin:1rem 0;flex-wrap:wrap;}
.ap-fontes{margin-top:1.5rem;font-size:.82rem;line-height:1.5;color:#374151;}
.ap-fontes h3{font-size:.95rem;margin:0 0 .4rem;}
.ap-fontes ul{margin:.2rem 0 .6rem 1.1rem;padding:0;}
.ap-fontes a{word-break:break-all;}
.ap-fontes code{background:#f3f4f6;padding:.05rem .3rem;border-radius:4px;font-size:.78rem;word-break:break-all;}
.ap-det summary{cursor:pointer;color:var(--cor-primaria-d,#0033A0);font-size:.85rem;}
.ap-sem{display:inline-block;font-size:.72rem;font-weight:700;padding:.1rem .5rem;border-radius:999px;white-space:nowrap;background:#e5e7eb;color:#374151;}
.ap-sem.verde{background:#dcfce7;color:#166534;}.ap-sem.amarelo{background:#fef3c7;color:#92400e;}.ap-sem.vermelho{background:#fee2e2;color:#991b1b;}
.ap-ver{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:.8rem;margin:0 0 1rem;}
.ap-ver-it{border-radius:12px;padding:.8rem 1rem;display:flex;flex-direction:column;gap:.15rem;border-left:6px solid #9ca3af;background:#f3f4f6;}
.ap-ver-it.sim{background:#dcfce7;border-color:#16a34a;color:#14532d;}
.ap-ver-it.nao{background:#fee2e2;border-color:#dc2626;color:#7f1d1d;}
.ap-ver-it .nm{font-weight:700;font-size:.95rem;}.ap-ver-it strong{font-size:1.35rem;line-height:1.15;}.ap-ver-it small{font-size:.8rem;opacity:.85;}
.ap-bal{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:1rem;margin:.5rem 0 1rem;}
.ap-bal .al-card h3{margin:0 0 .5rem;font-size:.95rem;display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;}
.ap-bal dl{display:grid;grid-template-columns:1fr auto;gap:.3rem .8rem;margin:0;font-size:.88rem;}
.ap-bal dt{color:#4b5563;}.ap-bal dd{margin:0;font-weight:700;text-align:right;font-variant-numeric:tabular-nums;}
@media(max-width:420px){.ap-votos .n{font-size:2.2rem;}.ap-cab img{width:64px;height:64px;}}
.btn-al-outline{color:var(--cor-primaria-d,#1d4ed8);border-color:var(--cor-primaria-d,#1d4ed8);}
.text-mute,.ap-fontes .text-mute,.ap-fontes code,.small.text-mute{color:#59616e !important;}
.ap-fontes code{background:#f3f4f6;}
.ap-card,.ap-kpi{background:var(--cor-card,#fff);}
</style>

<div class="ap-topo">
    <h1 class="al-page-title"><i class="fa-solid fa-square-poll-vertical" style="color:var(--cor-primaria)"></i> Apuração de votos</h1>
    <?php if ($aba === 'resumo'): ?><button type="button" id="ap-atualizar" class="btn-al btn-al-outline btn-sm"><i class="fa-solid fa-rotate"></i> Atualizar</button><?php endif; ?>
</div>
<nav class="ap-abas" aria-label="Seções da apuração">
    <?php foreach ($abas as $k => $rot): ?>
        <a href="<?= $lk(['aba' => $k]) ?>" class="<?= $aba === $k ? 'on' : '' ?>"><?= $e($rot) ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($aba === 'eleitores'): ?>
    <div class="ap-nota" style="background:#fef3c7;color:#92400e;"><strong>Atenção:</strong> cada linha mostra o balanço da <em>seção</em> do eleitor — o mesmo número para todos que votam nela. Isso <strong>não indica como a pessoa votou</strong> (o voto é secreto) e não deve ser usado para cobrar ou pressionar ninguém. Serve para ver onde a seção foi bem ou mal.</div>
<?php endif; ?>
<?php if ($carga['pendentes'] && $aba !== 'fontes'): $eleP = array_sum(array_column($carga['pendentes'], 'eleitores')); ?>
    <div class="ap-aviso"><i class="fa-solid fa-hourglass-half"></i> <strong><?= count($carga['pendentes']) ?> seção(ões) ainda sem boletim de urna no TSE</strong>
        (<?= $n0($eleP) ?> eleitor(es) cadastrado(s) nelas) — os votos delas ainda não entram nas somas por zona/seção. Quando o TSE publicar, rode
        <code>php app/cli/apuracao_sync.php --pendentes</code>. <a href="<?= $lk(['aba' => 'fontes']) ?>#pendentes">Ver quais</a></div>
<?php endif; ?>
<?php if ($aba !== 'resumo' && $aba !== 'fontes' && !$carga['secoes']): ?>
    <div class="ap-aviso">Ainda não há dados por seção importados. Rode <code>php app/cli/apuracao_sync.php</code> no servidor.</div>
<?php endif; ?>
<?php if ($aba !== 'resumo' && $aba !== 'fontes'): ?>
    <div class="ap-nota">
        <strong>Como ler:</strong> o voto é secreto, então o TSE só informa os votos de cada <em>seção</em> — não de cada eleitor.
        Aqui os votos das seções (do boletim de urna) são cruzados com a zona e a seção dos eleitores <strong>ativos</strong> cadastrados<?= $escopo ? ' (' . $e(mb_strtolower($escopo)) . ')' : '' ?>.
        Samyra = Dep. Federal 5544 · André = Dep. Estadual 15444. Eleitores de <em>seção agregada</em> votam na urna da seção principal, então entram nela. “% da seção” é sobre os votos válidos da seção (nominais + legenda). <strong>Aptos</strong> = todos os eleitores ativos cadastrados (todos foram cadastrados para votar nos dois candidatos). <strong>Cobertura</strong> = votos do candidato ÷ cadastrados, seção a seção; <strong>mín. sem voto</strong> = cadastrados que, com certeza, não estão entre os votos dele. É estimativa por seção — nunca diz o voto de uma pessoa.
        <?php if ($carga['secoes_em']): ?>Dados por seção baixados do TSE em <strong><?= $e(date('d/m/Y H:i', strtotime($carga['secoes_em']))) ?></strong>.<?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($aba === 'resumo'): ?>
<?php
$ref = $resultados[0] ?? [];
?>
<div class="ap-status">
    <span>Eleição <b>04/10/2026</b> · 1º turno · Alagoas</span>
    <?php if (!empty($ref['ok'])): ?>
        <span>Seções apuradas: <b><?= $n0($ref['secoes_apur']) ?> de <?= $n0($ref['secoes_total']) ?> (<?= $e($ref['secoes_pct']) ?>%)</b></span>
        <span>TSE atualizado em <b><?= $e($ref['atualizado']) ?></b></span>
    <?php endif; ?>
    <span>Consultado às <span id="ap-hora"><?= $e(substr($gerado_em, 11)) ?></span></span>
</div>
<?php foreach ($resultados as $r): if (!empty($r['antigo'])): ?>
    <div class="ap-aviso"><i class="fa-solid fa-triangle-exclamation"></i> O TSE não respondeu agora; mostrando a última cópia salva.</div>
<?php break; endif; endforeach; ?>

<div class="ap-ver">
<?php foreach ($resultados as $r): if (empty($r['ok'])) continue; ?>
    <div class="ap-ver-it <?= $r['eleito'] ? 'sim' : 'nao' ?>">
        <span class="nm"><?= $e($r['nome']) ?> <small>(<?= $e($r['cargo']) ?>)</small></span>
        <?php if ($r['eleito']): ?>
            <strong>ELEITO(A)</strong><small><?= $e($r['situacao']) ?></small>
        <?php else: ?>
            <strong>NÃO ELEITO(A)</strong><small><?= (int)$r['suplencia'] ?>º suplente do <?= $e($r['partido']) ?> · o partido elegeu <?= (int)$r['eleitos_agr'] ?> de <?= (int)$r['vagas'] ?> vagas em AL</small>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
</div>
<p class="small text-mute" style="margin:-.4rem 0 1rem;">Situação segundo a totalização do TSE (<?= $e($ref['atualizado'] ?? '') ?>, 100% das seções). Suplente assume se algum eleito do partido deixar a vaga; a proclamação e a diplomação são da Justiça Eleitoral.</p>
<div class="ap-grade" id="ap-grade">
<?php foreach ($resultados as $r): ?>
    <?php if (empty($r['ok'])): ?>
        <div class="ap-card"><div class="ap-cab"><div><h2><?= $e($r['nome']) ?></h2><small><?= $e($r['cargo']) ?> · <?= $e($r['numero']) ?></small></div></div>
            <div class="ap-dif">Resultado indisponível no momento. Tente atualizar em instantes.</div></div>
        <?php continue; endif; ?>
    <?php $dif = $r['ultimo_eleito'] ? $r['ultimo_eleito']['votos'] - $r['votos'] : 0; ?>
    <article class="ap-card <?= $r['eleito'] ? 'eleito' : '' ?>">
        <div class="ap-cab">
            <img src="<?= BASE_URL ?>/assets/colinha/<?= $e($r['foto']) ?>" alt="<?= $e($r['nome']) ?>">
            <div>
                <h2><?= $e($r['nome']) ?></h2>
                <small><?= $e($r['cargo']) ?> · <?= $e($r['numero']) ?> · <?= $e($r['partido']) ?></small>
                <span class="ap-sit <?= $r['eleito'] ? 'ok' : '' ?>"><?= $e($r['situacao']) ?></span>
            </div>
        </div>
        <div class="ap-votos">
            <div class="n"><?= $n0($r['votos']) ?></div>
            <div class="l">votos nominais · <?= $e($r['pct']) ?>% dos válidos</div>
            <div class="ap-barra"><i style="width:<?= min(100, (float)str_replace(',', '.', $r['pct']) * 10) ?>%"></i></div>
        </div>
        <div class="ap-itens">
            <div class="ap-it"><div class="v"><?= (int)$r['posicao'] ?>º <small style="display:inline;font-weight:400">de <?= (int)$r['total_cand'] ?></small></div><div class="k">Posição geral</div></div>
            <div class="ap-it"><div class="v"><?= (int)$r['pos_partido'] ?>º <small style="display:inline;font-weight:400">de <?= (int)$r['cand_partido'] ?></small></div><div class="k">No <?= $e($r['partido']) ?></div></div>
            <div class="ap-it"><div class="v"><?= $n0($r['partido_votos']) ?></div><div class="k">Votos do partido</div></div>
            <div class="ap-it"><div class="v"><?= (int)$r['vagas'] ?></div><div class="k">Vagas em AL</div></div>
        </div>
        <?php if ($r['ultimo_eleito']): ?>
        <div class="ap-dif">
            <?php if ($r['eleito']): ?>
                Eleito(a). Eleito com menos votos: <b><?= $e($r['ultimo_eleito']['nome']) ?></b> (<?= $e($r['ultimo_eleito']['sigla']) ?>) com <b><?= $n0($r['ultimo_eleito']['votos']) ?></b> votos.
            <?php else: ?>
                Eleito com menos votos: <b><?= $e($r['ultimo_eleito']['nome']) ?></b> (<?= $e($r['ultimo_eleito']['sigla']) ?>) com <b><?= $n0($r['ultimo_eleito']['votos']) ?></b> votos —
                <?php if ($dif > 0): ?>faltaram <b><?= $n0($dif) ?></b> votos para igualar.
                <?php else: ?>este candidato teve <b><?= $n0(abs($dif)) ?></b> votos a mais, mas o partido não alcançou vaga para ele (sistema proporcional: vale o total da legenda).<?php endif; ?>
            <?php endif; ?>
            <br>Mais votado: <b><?= $e($r['lider']['nome']) ?></b> (<?= $e($r['lider']['sigla']) ?>) com <b><?= $n0($r['lider']['votos']) ?></b>.
            Quociente eleitoral: <b><?= $n0($r['quociente']) ?></b>.
        </div>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
</div>

<?php if (!empty($kpi) && (int)$kpi['secoes'] > 0): ?>
<h2 style="font-size:1.05rem;margin:1.5rem 0 .2rem;">Nas seções dos eleitores cadastrados<?= $escopo ? ' <small style="font-weight:400;color:#59616e">(' . $e($escopo) . ')</small>' : '' ?></h2>
<p class="text-mute small" style="margin:0 0 .5rem;">Votos que cada candidato teve nas seções onde há eleitores ativos cadastrados (não é o voto dos cadastrados — o voto é secreto).</p>
<div class="ap-kpis">
    <div class="ap-kpi"><div class="n"><?= $n0($kpi['secoes']) ?></div><div class="l">Seções com eleitores</div><small><?= $n0($kpi['eleitores']) ?> eleitores cadastrados</small></div>
    <div class="ap-kpi"><div class="n"><?= $n0($kpi['v6']) ?></div><div class="l">Samyra nessas seções</div><small><?= $pc($kpi['v6'], $kpi['val6']) ?> dos válidos · <?= $n2($kpi['v6'] / $kpi['secoes']) ?> por seção</small></div>
    <div class="ap-kpi"><div class="n"><?= $n0($kpi['v7']) ?></div><div class="l">André nessas seções</div><small><?= $pc($kpi['v7'], $kpi['val7']) ?> dos válidos · <?= $n2($kpi['v7'] / $kpi['secoes']) ?> por seção</small></div>
    <div class="ap-kpi"><div class="n"><?= $n0($kpi['zero6']) ?> / <?= $n0($kpi['zero7']) ?></div><div class="l">Seções com 0 voto</div><small>Samyra / André</small></div>
</div>
<?php
$bal = [['nome' => 'Samyra (Dep. Federal)', 'cad' => $kpi['cad6'], 'cob' => $kpi['cob6'], 'min' => $kpi['min6'], 'falta' => $kpi['falta6'], 'v' => $kpi['v6']],
        ['nome' => 'André (Dep. Estadual)',  'cad' => $kpi['cad7'], 'cob' => $kpi['cob7'], 'min' => $kpi['min7'], 'falta' => $kpi['falta7'], 'v' => $kpi['v7']]];
?>
<h2 style="font-size:1.05rem;margin:1.2rem 0 .2rem;">Os cadastrados votaram neles? <small style="font-weight:400;color:#59616e">(estimativa por seção)</small></h2>
<div class="ap-bal">
<?php foreach ($bal as $b): $cobPct = $b['cad'] > 0 ? $b['cob'] / $b['cad'] : null; $outro = max($b['min'] - $b['falta'], 0); ?>
    <div class="al-card">
        <h3><?= $e($b['nome']) ?> <?= $sem($cobPct) ?></h3>
        <dl>
            <dt>Eleitores cadastrados (todos votam nos dois)</dt><dd><?= $f0($b['cad']) ?></dd>
            <dt>Votos dele nas seções deles</dt><dd><?= $f0($b['v']) ?></dd>
            <dt>Cadastrados “cobertos” pelos votos</dt><dd><?= $f0($b['cob']) ?> (<?= $cobPct === null ? '—' : $n2($cobPct * 100) . '%' ?>)</dd>
            <dt>Mínimo que <strong>não votou</strong> nele</dt><dd><?= $f0($b['min']) ?></dd>
            <dt>— provavelmente faltaram à votação</dt><dd>~<?= $f0($b['falta']) ?></dd>
            <dt>— compareceram e votaram em outro (estim.)</dt><dd>~<?= $f0($outro) ?></dd>
        </dl>
    </div>
<?php endforeach; ?>
</div>
<p class="small text-mute" style="margin:0 0 1rem;">“Faltaram” = cadastrados × (1 − comparecimento da seção), limitado ao mínimo sem voto. Em seção que o candidato teve mais votos que cadastrados, o mínimo é zero (o excesso é voto de gente de fora da base e não “compensa” outra seção). Veja o semáforo por fiscal na aba <a href="<?= $lk(['aba' => 'equipe']) ?>">Equipe</a>.</p>
<?php if ($sem_dado): ?><div class="ap-aviso"><?= $n0($sem_dado) ?> seção(ões) de eleitores não existem na apuração do TSE (zona/seção possivelmente digitada errada — veja a conferência de zona/seção nos cadastros).</div><?php endif; ?>

<div class="ap-grade">
    <div class="al-card">
        <h3 style="margin:0 0 .5rem;font-size:.95rem;">Seções com eleitores onde o candidato teve 0 voto</h3>
        <?php if ($zeros): ?><div class="ap-rolagem"><table class="ap-tab">
            <tr><th>Município</th><th>Zona/Seção</th><th class="num">Eleitores</th><th class="num">Samyra</th><th class="num">André</th></tr>
            <?php foreach ($zeros as $z): ?><tr><td><?= $e($z['nm_municipio']) ?></td><td><?= (int)$z['zona'] ?>/<?= (int)$z['secao'] ?></td><td class="num"><?= (int)$z['n'] ?></td>
                <td class="num" style="<?= $z['v6'] == 0 ? 'color:#dc2626;font-weight:700' : '' ?>"><?= (int)$z['v6'] ?></td><td class="num" style="<?= $z['v7'] == 0 ? 'color:#dc2626;font-weight:700' : '' ?>"><?= (int)$z['v7'] ?></td></tr><?php endforeach; ?>
        </table></div><p class="small text-mute" style="margin:.4rem 0 0;">Mostrando as 15 com mais eleitores. <a href="<?= $lk(['aba' => 'secoes', 'ord' => 'eleitores']) ?>">Ver todas as seções</a></p>
        <?php else: ?><p class="small text-mute">Nenhuma — os dois tiveram voto em todas as seções com eleitores cadastrados.</p><?php endif; ?>
    </div>
    <div class="al-card">
        <h3 style="margin:0 0 .5rem;font-size:.95rem;">10 seções com eleitores onde mais votaram neles</h3>
        <div class="ap-rolagem"><table class="ap-tab">
            <tr><th>Município</th><th>Zona/Seção</th><th class="num">Eleitores</th><th class="num">Samyra</th><th class="num">André</th></tr>
            <?php foreach ($top as $z): ?><tr><td><?= $e($z['nm_municipio']) ?></td><td><?= (int)$z['zona'] ?>/<?= (int)$z['secao'] ?></td><td class="num"><?= (int)$z['n'] ?></td><td class="num"><?= (int)$z['v6'] ?></td><td class="num"><?= (int)$z['v7'] ?></td></tr><?php endforeach; ?>
        </table></div>
    </div>
</div>
<?php endif; ?>

<script>
// Atualiza sozinho a cada 60 s (o servidor guarda o arquivo do TSE por 60 s).
(function(){
  var b = document.getElementById('ap-atualizar');
  if (b) b.addEventListener('click', function(){ location.reload(); });
  setInterval(function(){ if(!document.hidden) location.reload(); }, 60000);
})();
</script>

<?php elseif ($aba === 'zonas'): ?>
<div class="al-card">
    <div class="ap-rolagem"><table class="ap-tab">
        <tr><th>Zona</th><th>Município(s)</th><th class="num">Seções</th><th class="num">Compareceram</th><th class="num">Eleitores cadastrados</th>
            <th class="num">Samyra (Fed.)</th><th class="num">% válidos</th><th class="num">André (Est.)</th><th class="num">% válidos</th></tr>
        <?php $t = ['s'=>0,'c'=>0,'el'=>0,'v6'=>0,'val6'=>0,'v7'=>0,'val7'=>0]; foreach ($linhas as $l):
            $t['s'] += $l['secoes']; $t['c'] += $l['comp']; $t['el'] += $l['eleitores']; $t['v6'] += $l['v6']; $t['val6'] += $l['val6']; $t['v7'] += $l['v7']; $t['val7'] += $l['val7']; ?>
        <tr>
            <td><b><?= (int)$l['zona'] ?></b></td>
            <td><?= $e(mb_strimwidth($l['municipios'], 0, 70, '…')) ?></td>
            <td class="num"><?= $n0($l['secoes']) ?><small><?= (int)$l['secoes_com'] ?> com eleitores</small></td>
            <td class="num"><?= $n0($l['comp']) ?></td>
            <td class="num"><b><?= $n0($l['eleitores']) ?></b></td>
            <td class="num"><b><?= $n0($l['v6']) ?></b></td><td class="num"><?= $pc($l['v6'], $l['val6']) ?></td>
            <td class="num"><b><?= $n0($l['v7']) ?></b></td><td class="num"><?= $pc($l['v7'], $l['val7']) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr style="font-weight:700;background:#f8fafc"><td>Total</td><td></td><td class="num"><?= $n0($t['s']) ?></td><td class="num"><?= $n0($t['c']) ?></td><td class="num"><?= $n0($t['el']) ?></td>
            <td class="num"><?= $n0($t['v6']) ?></td><td class="num"><?= $pc($t['v6'], $t['val6']) ?></td><td class="num"><?= $n0($t['v7']) ?></td><td class="num"><?= $pc($t['v7'], $t['val7']) ?></td></tr>
    </table></div>
    <p class="small text-mute" style="margin:.6rem 0 0;">Votos da zona inteira (todas as seções), não só das seções com eleitores. Clique numa zona na aba “Por seção” para detalhar.</p>
</div>

<?php elseif ($aba === 'secoes'): ?>
<?php
$qsBase = array_filter(['aba' => 'secoes', 'mun' => $f['mun'] ?: null, 'zona' => $f['zona'] ?: null, 'q' => $f['q'] ?: null, 'todas' => $f['todas'] ? 1 : null, 'ord' => $f['ord'], 'fiscal' => $f['fiscal'] ?: null], fn($v) => $v !== null);
$totPag = max(1, (int)ceil($tot['secoes'] / $por_pag));
?>
<?php if ($fiscal_nome): ?><div class="ap-nota">Mostrando só as seções dos eleitores do fiscal <strong><?= $e($fiscal_nome) ?></strong>. <a href="<?= $lk(['aba' => 'secoes']) ?>">Limpar</a></div><?php endif; ?>
<div class="al-card">
    <form method="get" action="<?= BASE_URL ?>/apuracao" class="ap-filtros">
        <input type="hidden" name="aba" value="secoes"><?php if ($f['fiscal']): ?><input type="hidden" name="fiscal" value="<?= (int)$f['fiscal'] ?>"><?php endif; ?>
        <div><label class="t">Município</label><select name="mun" class="al-select" onchange="this.form.submit()"><option value="0">Todos</option>
            <?php foreach ($muns as $m): ?><option value="<?= (int)$m['cd_municipio'] ?>" <?= $f['mun'] == $m['cd_municipio'] ? 'selected' : '' ?>><?= $e($m['nm_municipio']) ?></option><?php endforeach; ?></select></div>
        <div><label class="t">Zona</label><select name="zona" class="al-select" onchange="this.form.submit()"><option value="0">Todas</option>
            <?php foreach ($zonas as $z): ?><option value="<?= (int)$z ?>" <?= $f['zona'] == $z ? 'selected' : '' ?>><?= (int)$z ?></option><?php endforeach; ?></select></div>
        <div><label class="t">Ordenar por</label><select name="ord" class="al-select" onchange="this.form.submit()">
            <?php foreach (['eleitores' => 'Mais eleitores cadastrados', 'fed' => 'Votos Samyra', 'est' => 'Votos André', 'pctfed' => '% Samyra', 'pctest' => '% André', 'secao' => 'Zona/Seção'] as $k => $r): ?>
                <option value="<?= $k ?>" <?= $f['ord'] === $k ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select></div>
        <div><label class="t">Buscar (local, município ou nº da seção)</label><input type="search" name="q" value="<?= $e($f['q']) ?>" class="al-input" style="min-width:200px"></div>
        <?php if (!$f['fiscal']): ?><label style="display:inline-flex;gap:.3rem;align-items:center;font-size:.85rem"><input type="checkbox" name="todas" value="1" <?= $f['todas'] ? 'checked' : '' ?> onchange="this.form.submit()"> Incluir seções sem eleitores</label><?php endif; ?>
        <button class="btn-al btn-al-secondary btn-sm" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Filtrar</button>
        <a class="btn-al btn-al-outline btn-sm" href="<?= $lk($qsBase + ['formato' => 'csv']) ?>"><i class="fa-solid fa-file-csv"></i> Planilha</a>
    </form>
</div>
<div class="ap-kpis">
    <div class="ap-kpi"><div class="n"><?= $n0($tot['secoes']) ?></div><div class="l">Seções</div><small><?= $n0($tot['eleitores']) ?> eleitores cadastrados</small></div>
    <div class="ap-kpi"><div class="n"><?= $n0($tot['v6']) ?></div><div class="l">Samyra</div><small><?= $pc($tot['v6'], $tot['val6']) ?> dos válidos</small></div>
    <div class="ap-kpi"><div class="n"><?= $n0($tot['v7']) ?></div><div class="l">André</div><small><?= $pc($tot['v7'], $tot['val7']) ?> dos válidos</small></div>
    <div class="ap-kpi"><div class="n" style="font-size:1.1rem"><?= $sem($tot['cad6'] > 0 ? $tot['cob6'] / $tot['cad6'] : null) ?></div><div class="l">Cobertura Samyra</div><small>mín. <?= $n0($tot['min6']) ?> de <?= $n0($tot['cad6']) ?> sem voto</small></div>
    <div class="ap-kpi"><div class="n" style="font-size:1.1rem"><?= $sem($tot['cad7'] > 0 ? $tot['cob7'] / $tot['cad7'] : null) ?></div><div class="l">Cobertura André</div><small>mín. <?= $n0($tot['min7']) ?> de <?= $n0($tot['cad7']) ?> sem voto</small></div>
</div>
<div class="al-card">
    <div class="ap-rolagem"><table class="ap-tab">
        <tr><th>Município</th><th>Zona/Seção e local</th><th class="num">Aptos</th><th class="num">Compar.</th><th class="num">Eleitores cadastr.</th>
            <th class="num">Samyra</th><th class="num">% seção</th><th class="num">André</th><th class="num">% seção</th><th>Fonte</th></tr>
        <?php foreach ($linhas as $l): ?>
        <tr class="<?= ($l['eleitores'] > 0 && ($l['v6'] == 0 || $l['v7'] == 0)) ? 'zero' : '' ?>">
            <td><?= $e($l['nm_municipio']) ?></td>
            <td><b><?= (int)$l['zona'] ?>/<?= (int)$l['secao'] ?></b><small><?= $e($l['nm_local_votacao']) ?></small><?php if ($l['n_agr'] > 0): ?><small style="color:#b45309"><?= (int)$l['n_agr'] ?> eleitor(es) de seção agregada (votam nesta urna)</small><?php endif; ?></td>
            <td class="num"><?= $n0($l['aptos']) ?></td><td class="num"><?= $n0($l['comparecimento']) ?></td>
            <td class="num"><b><?= (int)$l['eleitores'] ?></b></td>
            <?php $b6 = ApuracaoController::balanco((float)$l['cad6'], (float)$l['v6'], (float)$l['taxa']); $b7 = ApuracaoController::balanco((float)$l['cad7'], (float)$l['v7'], (float)$l['taxa']); ?>
            <td class="num v"><b><?= (int)$l['v6'] ?></b><?php if ($l['eleitores'] > 0): ?><small><?= $sem($b6['cob']) ?></small><small>de <?= (int)$l['cad6'] ?> cadastrados · mín. <?= $f0($b6['min']) ?> sem voto</small><?php endif; ?></td><td class="num"><?= $pc($l['v6'], $l['val6']) ?></td>
            <td class="num v"><b><?= (int)$l['v7'] ?></b><?php if ($l['eleitores'] > 0): ?><small><?= $sem($b7['cob']) ?></small><small>de <?= (int)$l['cad7'] ?> cadastrados · mín. <?= $f0($b7['min']) ?> sem voto</small><?php endif; ?></td><td class="num"><?= $pc($l['v7'], $l['val7']) ?></td>
            <td><a href="<?= $e(ApuracaoController::urlBu((int)$l['cd_municipio'], (int)$l['zona'], (int)$l['secao'], $l['hash_bu'])) ?>" target="_blank" rel="noopener" title="Boletim de urna no TSE">BU</a></td>
        </tr>
        <?php endforeach; if (!$linhas): ?><tr><td colspan="10" class="small text-mute">Nenhuma seção para esse filtro.</td></tr><?php endif; ?>
    </table></div>
</div>
<?php if ($totPag > 1): ?><div class="ap-pag">
    <?php if ($pag > 1): ?><a class="btn-al btn-al-outline btn-sm" href="<?= $lk($qsBase + ['pag' => $pag - 1]) ?>">‹ Anterior</a><?php endif; ?>
    <span class="small">Página <?= (int)$pag ?> de <?= (int)$totPag ?></span>
    <?php if ($pag < $totPag): ?><a class="btn-al btn-al-outline btn-sm" href="<?= $lk($qsBase + ['pag' => $pag + 1]) ?>">Próxima ›</a><?php endif; ?>
</div><?php endif; ?>

<?php elseif ($aba === 'eleitores'): ?>
<?php
$qsE = array_filter(['aba' => 'eleitores', 'nome' => $fe['nome'] ?: null, 'fiscal' => $fe['lideranca_id'] ?: null, 'zona' => $fe['zona'] ?: null, 'secao' => $fe['secao'] ?: null, 'apur' => $fe['apur'] ?: null], fn($x) => $x !== null);
$totPagE = max(1, (int)ceil($total_el / $por_pag));
$opsApur = ['baixa6' => 'Baixa cobertura — Samyra (< 50%)', 'baixa7' => 'Baixa cobertura — André (< 50%)', 'excesso6' => 'Mais votos que cadastrados — Samyra',
            'excesso7' => 'Mais votos que cadastrados — André', 'pendente' => 'Seção sem boletim no TSE'];
?>
<div class="al-card">
    <form method="get" action="<?= BASE_URL ?>/apuracao" class="ap-filtros">
        <input type="hidden" name="aba" value="eleitores">
        <div><label class="t">Nome</label><input type="search" name="nome" value="<?= $e($fe['nome']) ?>" class="al-input" style="min-width:180px"></div>
        <div><label class="t">Fiscal</label><select name="fiscal" class="al-select" onchange="this.form.submit()"><option value="0">Todos</option>
            <?php foreach ($fiscais as $fx): ?><option value="<?= (int)$fx['id'] ?>" <?= (int)$fe['lideranca_id'] === (int)$fx['id'] ? 'selected' : '' ?>><?= $e($fx['nome']) ?> (<?= (int)$fx['qtd_eleitores'] ?>)</option><?php endforeach; ?></select></div>
        <div><label class="t">Zona</label><select name="zona" class="al-select" onchange="this.form.submit()"><option value="0">Todas</option>
            <?php foreach ($zonas as $z): ?><option value="<?= (int)$z ?>" <?= (int)$fe['zona'] === (int)$z ? 'selected' : '' ?>><?= (int)$z ?></option><?php endforeach; ?></select></div>
        <div><label class="t">Seção</label><input type="number" name="secao" value="<?= $fe['secao'] ?: '' ?>" class="al-input" style="width:90px" min="1"></div>
        <div><label class="t">Apuração da seção</label><select name="apur" class="al-select" onchange="this.form.submit()"><option value="">Todas</option>
            <?php foreach ($opsApur as $k => $rot): ?><option value="<?= $k ?>" <?= $fe['apur'] === $k ? 'selected' : '' ?>><?= $e($rot) ?></option><?php endforeach; ?></select></div>
        <button class="btn-al btn-al-secondary btn-sm" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Filtrar</button>
        <a class="btn-al btn-al-outline btn-sm" href="<?= $lk($qsE + ['formato' => 'csv']) ?>"><i class="fa-solid fa-file-csv"></i> Planilha</a>
    </form>
</div>
<div class="ap-kpis"><div class="ap-kpi"><div class="n"><?= $n0($total_el) ?></div><div class="l">Eleitores ativos</div><small>com os filtros acima</small></div></div>
<div class="al-card">
    <div class="ap-rolagem"><table class="ap-tab">
        <tr><th>Eleitor</th><th>Fiscal</th><th>Zona/Seção e local</th><th class="num">Cadastr. na seção</th><th>Samyra na seção</th><th>André na seção</th></tr>
        <?php foreach ($itens as $el): $b = $bal[(int)$el['id']] ?? null; ?>
        <tr>
            <td><b><?= $e($el['nome']) ?></b><small><?= $e($el['bairro']) ?><?= $el['cidade'] ? ' · ' . $e($el['cidade']) : '' ?></small></td>
            <td><?= $e($el['lideranca_nome']) ?></td>
            <td><b><?= $e($el['zona_eleitoral']) ?>/<?= $e($el['secao']) ?></b><small><?= $e($loc[(int)$el['id']] ?? '') ?></small></td>
            <?php if ($b && $b['pendente']): ?>
                <td colspan="3"><span class="ap-sem">Seção sem boletim no TSE ainda</span></td>
            <?php elseif ($b && $b['tem']):
                $b6 = ApuracaoController::balanco((float)$b['cad'], (float)$b['v6'], $b['taxa']); $b7 = ApuracaoController::balanco((float)$b['cad'], (float)$b['v7'], $b['taxa']); ?>
                <td class="num"><?= (int)$b['cad'] ?></td>
                <td><b><?= (int)$b['v6'] ?></b> voto(s) <?= $sem($b6['cob']) ?><?= $b['v6'] > $b['cad'] ? ' <small>↑ acima dos cadastrados</small>' : '<small>mín. ' . $f0($b6['min']) . ' sem voto nele</small>' ?></td>
                <td><b><?= (int)$b['v7'] ?></b> voto(s) <?= $sem($b7['cob']) ?><?= $b['v7'] > $b['cad'] ? ' <small>↑ acima dos cadastrados</small>' : '<small>mín. ' . $f0($b7['min']) . ' sem voto nele</small>' ?></td>
            <?php else: ?>
                <td colspan="3"><span class="ap-sem">Seção não encontrada na apuração</span> <small>zona/seção possivelmente digitada errada</small></td>
            <?php endif; ?>
        </tr>
        <?php endforeach; if (!$itens): ?><tr><td colspan="6" class="small text-mute">Nenhum eleitor para esse filtro.</td></tr><?php endif; ?>
    </table></div>
</div>
<?php if ($totPagE > 1): ?><div class="ap-pag">
    <?php if ($pag > 1): ?><a class="btn-al btn-al-outline btn-sm" href="<?= $lk($qsE + ['pag' => $pag - 1]) ?>">‹ Anterior</a><?php endif; ?>
    <span class="small">Página <?= (int)$pag ?> de <?= (int)$totPagE ?></span>
    <?php if ($pag < $totPagE): ?><a class="btn-al btn-al-outline btn-sm" href="<?= $lk($qsE + ['pag' => $pag + 1]) ?>">Próxima ›</a><?php endif; ?>
</div><?php endif; ?>

<?php elseif ($aba === 'municipios'): ?>
<div class="al-card">
    <div class="ap-rolagem"><table class="ap-tab">
        <tr><th>Município</th><th class="num">Eleitores cadastrados</th><th class="num">Seções apuradas</th><th class="num">Compareceram</th>
            <th class="num">Samyra</th><th class="num">% válidos</th><th class="num">André</th><th class="num">% válidos</th><th>Fonte (JSON)</th></tr>
        <?php $t = ['el'=>0,'v6'=>0,'v7'=>0]; foreach ($linhas as $l): $t['el'] += $l['eleitores']; $t['v6'] += $l['v6']; $t['v7'] += $l['v7']; ?>
        <tr>
            <td><b><?= $e($l['nm_municipio']) ?></b><small>TSE: <?= $e($l['atualizado_tse']) ?></small></td>
            <td class="num"><b><?= $n0($l['eleitores']) ?></b></td>
            <td class="num"><?= $n0($l['secoes_apur']) ?>/<?= $n0($l['secoes_total']) ?></td>
            <td class="num"><?= $n0($l['comp']) ?></td>
            <td class="num"><b><?= $n0($l['v6']) ?></b></td><td class="num"><?= $n2($l['p6']) ?>%</td>
            <td class="num"><b><?= $n0($l['v7']) ?></b></td><td class="num"><?= $n2($l['p7']) ?>%</td>
            <td><a href="<?= $e(ApuracaoController::urlMun((int)$l['cd_municipio'], 6)) ?>" target="_blank" rel="noopener">Fed.</a> ·
                <a href="<?= $e(ApuracaoController::urlMun((int)$l['cd_municipio'], 7)) ?>" target="_blank" rel="noopener">Est.</a></td>
        </tr>
        <?php endforeach; ?>
        <tr style="font-weight:700;background:#f8fafc"><td>Total (<?= count($linhas) ?> municípios)</td><td class="num"><?= $n0($t['el']) ?></td><td></td><td></td>
            <td class="num"><?= $n0($t['v6']) ?></td><td></td><td class="num"><?= $n0($t['v7']) ?></td><td></td><td></td></tr>
    </table></div>
</div>

<?php elseif ($aba === 'equipe'): ?>
<p class="text-mute small" style="margin:0 0 .8rem;">Para cada coordenador e fiscal: quantos eleitores ativos cadastrou, em quantas seções eles votam e quantos votos cada candidato teve <em>nessas seções</em>. O semáforo mede a <strong>cobertura</strong> (votos ÷ cadastrados aptos, seção a seção): verde ≥ 80%, amarelo 50–80%, vermelho &lt; 50%. “Mín. sem voto” é quantos cadastrados com certeza não estão nos votos dele; “faltaram” é a parte estimada pela abstenção da seção. “%” é a fatia do candidato nos votos válidos dessas mesmas seções. Clique no fiscal para ver as seções dele.</p>
<?php if (!$coords): ?><div class="al-card"><p class="small text-mute">Nenhum eleitor ativo cadastrado.</p></div><?php endif; ?>
<?php if (count($coords) > 0): ?>
<div class="al-card" style="margin-bottom:1rem;">
    <h3 style="margin:0 0 .5rem;font-size:1rem;">Resumo por coordenador</h3>
    <p class="small text-mute" style="margin:0 0 .6rem;"><strong>% válidos</strong> = fatia do candidato nos votos válidos das seções do coordenador. <strong>Cobertura</strong> = votos ÷ eleitores cadastrados (seção a seção).</p>
    <div class="ap-rolagem"><table class="ap-tab">
        <tr><th>Coordenador</th><th class="num">Eleitores</th><th class="num">Seções</th>
            <th class="num">Samyra</th><th class="num">% válidos</th><th>Cobertura</th>
            <th class="num">André</th><th class="num">% válidos</th><th>Cobertura</th></tr>
        <?php foreach ($coords as $c): ?>
        <tr>
            <td><b><?= $e($c['nome']) ?></b></td><td class="num"><?= $n0($c['eleitores']) ?></td><td class="num"><?= $n0($c['secoes']) ?></td>
            <td class="num"><b><?= $n0($c['v6']) ?></b></td><td class="num"><?= $pc($c['v6'], $c['val6']) ?></td><td><?= $sem($c['cad6'] > 0 ? $c['cob6'] / $c['cad6'] : null) ?></td>
            <td class="num"><b><?= $n0($c['v7']) ?></b></td><td class="num"><?= $pc($c['v7'], $c['val7']) ?></td><td><?= $sem($c['cad7'] > 0 ? $c['cob7'] / $c['cad7'] : null) ?></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
</div>
<?php endif; ?>
<?php foreach ($coords as $c): ?>
<div class="al-card" style="margin-bottom:1rem;">
    <h3 style="margin:0 0 .5rem;font-size:1rem;"><?= $e($c['nome']) ?>
        <small style="font-weight:400;color:#59616e"> · <?= $n0($c['eleitores']) ?> eleitores · <?= $n0($c['secoes']) ?> seções · Samyra <?= $n0($c['v6']) ?> (<?= $pc($c['v6'], $c['val6']) ?>) · André <?= $n0($c['v7']) ?> (<?= $pc($c['v7'], $c['val7']) ?>)</small>
        &nbsp;<?= $sem($c['cad6'] > 0 ? $c['cob6'] / $c['cad6'] : null) ?> <span class="small text-mute">Samyra</span> &nbsp;<?= $sem($c['cad7'] > 0 ? $c['cob7'] / $c['cad7'] : null) ?> <span class="small text-mute">André</span></h3>
    <div class="ap-rolagem"><table class="ap-tab">
        <tr><th>Fiscal</th><th class="num">Eleitores</th><th class="num">Seções</th><th class="num">Samyra nas seções</th><th class="num">% Samyra</th><th>Cobertura Samyra</th><th class="num">Mín. sem voto</th><th class="num">André nas seções</th><th class="num">% André</th><th>Cobertura André</th><th class="num">Mín. sem voto</th></tr>
        <?php foreach ($c['fiscais'] as $f): ?>
        <tr>
            <td><a href="<?= $lk(['aba' => 'secoes', 'fiscal' => (int)$f['fiscal_id']]) ?>"><?= $e($f['fiscal']) ?></a><?php if ($f['sem_dado']): ?><small style="color:#b45309"><?= (int)$f['sem_dado'] ?> seção(ões) sem apuração</small><?php endif; ?></td>
            <td class="num"><b><?= $n0($f['eleitores']) ?></b></td><td class="num"><?= $n0($f['secoes']) ?></td>
            <td class="num"><b><?= $n0($f['v6']) ?></b><small>de <?= $f0($f['cad6']) ?> cadastrados</small></td>
            <td class="num"><b><?= $pc($f['v6'], $f['val6']) ?></b></td>
            <td><?= $sem($f['cad6'] > 0 ? $f['cob6'] / $f['cad6'] : null) ?></td><td class="num"><?= $f0($f['min6']) ?><small>~<?= $f0($f['falta6']) ?> faltaram</small></td>
            <td class="num"><b><?= $n0($f['v7']) ?></b><small>de <?= $f0($f['cad7']) ?> cadastrados</small></td>
            <td class="num"><b><?= $pc($f['v7'], $f['val7']) ?></b></td>
            <td><?= $sem($f['cad7'] > 0 ? $f['cob7'] / $f['cad7'] : null) ?></td><td class="num"><?= $f0($f['min7']) ?><small>~<?= $f0($f['falta7']) ?> faltaram</small></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php if (!empty($c['cidades'])): ?>
    <details style="margin-top:.7rem;" open><summary style="cursor:pointer;font-weight:600;font-size:.9rem;">Votos por cidade</summary>
    <div class="ap-rolagem"><table class="ap-tab">
        <tr><th>Cidade</th><th class="num">Eleitores</th><th class="num">Seções</th><th class="num">Samyra</th><th class="num">% válidos</th><th>Cobertura</th><th class="num">André</th><th class="num">% válidos</th><th>Cobertura</th></tr>
        <?php foreach ($c['cidades'] as $cd): ?>
        <tr>
            <td><?= $e($cd['cidade']) ?></td><td class="num"><?= $n0($cd['eleitores']) ?></td><td class="num"><?= $n0($cd['secoes']) ?></td>
            <td class="num"><b><?= $n0($cd['v6']) ?></b></td><td class="num"><?= $pc($cd['v6'], $cd['val6']) ?></td><td><?= $sem($cd['eleitores'] > 0 ? $cd['cob6'] / $cd['eleitores'] : null) ?></td>
            <td class="num"><b><?= $n0($cd['v7']) ?></b></td><td class="num"><?= $pc($cd['v7'], $cd['val7']) ?></td><td><?= $sem($cd['eleitores'] > 0 ? $cd['cob7'] / $cd['eleitores'] : null) ?></td>
        </tr>
        <?php endforeach; ?>
    </table></div></details>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php if ($coords): ?><p class="small text-mute">Se dois fiscais têm eleitores na mesma seção, os votos dessa seção aparecem para os dois (e o total do coordenador soma duas vezes). Use a aba “Por seção” para o total real.</p><?php endif; ?>
<?php endif; ?>

<?php /* ===== FONTES: aparece em todas as abas ===== */ ?>
<section class="ap-fontes al-card" id="fontes">
    <h3><i class="fa-solid fa-link"></i> De onde vêm os dados</h3>
    <p style="margin:0 0 .4rem;">Tudo é do site oficial de resultados do TSE (<a href="https://resultados.tse.jus.br/oficial/app/index.html#/eleicao;e=e6259/dados-de-urna/boletim-de-urna" target="_blank" rel="noopener">resultados.tse.jus.br</a>) — eleição ordinária estadual 2026, 1º turno (04/10/2026), código 6259, pleito 3220.</p>
    <strong>JSON de totalização — estado (aba Resumo, atualiza a cada 60 s):</strong>
    <ul>
        <li>Dep. Federal (Samyra): <a href="<?= $e(ApuracaoController::urlUf(6)) ?>" target="_blank" rel="noopener"><?= $e(ApuracaoController::urlUf(6)) ?></a></li>
        <li>Dep. Estadual (André): <a href="<?= $e(ApuracaoController::urlUf(7)) ?>" target="_blank" rel="noopener"><?= $e(ApuracaoController::urlUf(7)) ?></a></li>
    </ul>
    <strong>JSON de totalização — município (aba Por município):</strong>
    <ul>
        <li>Modelo: <code>https://resultados.tse.jus.br/oficial/ele2026/6259/dados/al/al&lt;código do município, 5 dígitos&gt;-c&lt;0006 federal | 0007 estadual&gt;-e006259-u.json</code></li>
        <li>Exemplo, Maceió (27855): <a href="<?= $e(ApuracaoController::urlMun(27855, 6)) ?>" target="_blank" rel="noopener"><?= $e(ApuracaoController::urlMun(27855, 6)) ?></a></li>
    </ul>
    <strong>Boletim de urna por seção (abas Por zona, Por seção, Equipe):</strong>
    <ul>
        <li>Lista de todas as seções recebidas: <a href="<?= $e(self_cs()) ?>" target="_blank" rel="noopener"><?= $e(self_cs()) ?></a></li>
        <li>Índice da seção (traz o hash): <code>https://resultados.tse.jus.br/oficial/ele2026/arquivo-urna/3220/dados/al/&lt;município&gt;/&lt;zona, 4 dígitos&gt;/&lt;seção, 4 dígitos&gt;/p003220-al-m&lt;município&gt;-z&lt;zona&gt;-s&lt;seção&gt;-aux.json</code> —
            exemplo: <a href="<?= $e(ApuracaoController::urlAux(27855, 1, 1)) ?>" target="_blank" rel="noopener">Maceió, zona 1, seção 1</a></li>
        <li>Boletim de urna (BU, formato binário ASN.1 que o sistema decodifica): <code>…/&lt;mesmo caminho&gt;/&lt;hash&gt;/o03220al&lt;município&gt;&lt;zona&gt;&lt;seção&gt;-bu.dat</code> — o link “BU” de cada linha da aba Por seção abre o arquivo exato daquela seção.</li>
    </ul>
    <?php if ($carga['pendentes']): ?>
    <strong id="pendentes">Seções ainda sem boletim no TSE (<?= count($carga['pendentes']) ?>):</strong>
    <ul>
        <?php foreach ($carga['pendentes'] as $pp): ?><li><?= $e($pp['nm_municipio']) ?> — zona <?= (int)$pp['zona'] ?>, seção <?= (int)$pp['secao'] ?> · <?= (int)$pp['eleitores'] ?> eleitor(es) cadastrado(s) ·
            <a href="<?= $e(ApuracaoController::urlAux(27855, (int)$pp['zona'], (int)$pp['secao'])) ?>" target="_blank" rel="noopener">checar no TSE</a></li><?php endforeach; ?>
    </ul>
    <p style="margin:0 0 .6rem;" class="text-mute">Para importar quando saírem: <code>php app/cli/apuracao_sync.php --pendentes</code> (busca só o que falta e atualiza os municípios).</p>
    <?php endif; ?>
    <p style="margin:0;" class="text-mute">Importação: <code>php app/cli/apuracao_sync.php</code> (baixa os JSON dos 102 municípios e os boletins das 7.246 seções e grava nas tabelas <code>apuracao_municipios</code> e <code>apuracao_secoes</code>).
    <?php if ($carga['secoes_em']): ?> Última importação: <?= $e(date('d/m/Y H:i', strtotime($carga['secoes_em']))) ?> — <?= $n0($carga['secoes']) ?> seções, <?= (int)$carga['municipios'] ?> municípios.<?php endif; ?></p>
</section>
<?php
function self_cs(): string { return 'https://resultados.tse.jus.br/oficial/ele2026/arquivo-urna/3220/config/al/al-p003220-cs.json'; }
