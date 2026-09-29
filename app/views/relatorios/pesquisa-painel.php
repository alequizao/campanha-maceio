<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/**
 * app/views/relatorios/pesquisa-painel.php
 * ---------------------------------------------------------------------------
 * PAINEL DE PESQUISA - a tela de trabalho da rodada, com visual de app iOS.
 *
 * DUAS TELAS, DOIS PROPOSITOS (o seletor no topo alterna entre elas):
 *   PAINEL  (esta)  - para usar na mao, ligando para as pessoas. Cada
 *                     marcacao GRAVA NO BANCO na hora.
 *   FOLHA   (?modo=impressao) - o papel A4 para levar na prancheta. O que se
 *                     escreve a caneta nao volta para o sistema, obviamente.
 *
 * Por que o visual iOS so aqui: esta e a unica tela usada com o polegar, na
 * rua. Lista agrupada, alvos de toque grandes e acao principal ao alcance
 * resolvem isso melhor que uma tabela. O resto do sistema segue o padrao
 * Designi Alequizao. O CSS vive escopado em .al-painel-ios (style.css).
 *
 * Sem internet as marcacoes entram numa fila no aparelho e sobem sozinhas.
 */
$parcial = !empty($ajax_parcial);

$fmtTel = function ($t) {
    $d = preg_replace('/\D/', '', (string)$t);
    if (strlen($d) === 11) return '(' . substr($d,0,2) . ') ' . substr($d,2,5) . '-' . substr($d,7);
    if (strlen($d) === 10) return '(' . substr($d,0,2) . ') ' . substr($d,2,4) . '-' . substr($d,6);
    return $t;
};
$soDig = fn($t) => preg_replace('/\D/', '', (string)$t);
$ini   = fn($n) => mb_strtoupper(mb_substr(trim((string)$n), 0, 1), 'UTF-8');

// Query base preservada nos links, para o filtro nao se perder ao abrir/fechar
$baseQuery = array_filter([
    'delegado_id' => $filtros['delegado_id'] ?: null,
    'zona'        => $filtros['zona']        ?: null,
    'secao'       => $filtros['secao']       ?: null,
    'situacao'    => $filtros['situacao']    ?: null,
    'busca'       => $filtros['busca']       ?: null,
]);

if (!$parcial):
?>
<div class="al-painel-ios">

<!-- ============ SELETOR PAINEL / FOLHA ============ -->
<div class="ios-seg" role="group" aria-label="Modo de uso">
    <button type="button" aria-pressed="true">
        <i class="fa-solid fa-mobile-screen"></i> Painel
    </button>
    <button type="button" aria-pressed="false"
            onclick="window.open('<?= BASE_URL ?>/relatorios/pesquisa?modo=impressao&<?= Controller::e(http_build_query($baseQuery)) ?>','_blank')">
        <i class="fa-solid fa-print"></i> Folha para imprimir
    </button>
</div>

<h1 class="ios-titulo">Pesquisa</h1>
<p class="ios-sub">
    <?php if (!empty($pesquisa)): ?>
        <?= (int)$pesquisa['numero'] ?>ª rodada · <?= Controller::e($pesquisa['nome']) ?> ·
        marque o resultado e o sistema grava na hora
    <?php else: ?>
        Nenhuma rodada ativa — as ligações ficarão sem classificação de pesquisa
    <?php endif; ?>
</p>

<!-- ============ BUSCA E FILTROS ============ -->
<form method="get" action="<?= BASE_URL ?>/relatorios/pesquisa"
      data-ajax data-ajax-lista="#painel-pesquisa">

    <div class="ios-busca">
        <span class="lupa"><i class="fa-solid fa-magnifying-glass"></i></span>
        <input type="search" name="busca" data-ajax-busca
               value="<?= Controller::e($filtros['busca']) ?>"
               placeholder="Buscar eleitor por nome ou telefone">
    </div>

    <?php /* Segmentado de situacao: radios de verdade, para funcionar sem JS. */ ?>
    <div class="ios-seg">
        <?php foreach ([
            ''          => 'Todos',
            'pendente'  => 'Falta ligar',
            'contatado' => 'Contatados',
        ] as $valor => $rot): ?>
            <button type="submit" name="situacao" value="<?= Controller::e($valor) ?>"
                    aria-pressed="<?= ($filtros['situacao'] === $valor ? 'true' : 'false') ?>">
                <?= Controller::e($rot) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <div class="ios-grupo">
        <?php if (eh_supervisao($usuario)): ?>
        <div class="ios-campo">
            <label for="f-coord">Coordenador</label>
            <select id="f-coord" name="delegado_id" data-ajax-auto>
                <option value="">Todos</option>
                <?php foreach ($delegados as $d): ?>
                    <option value="<?= (int)$d['id'] ?>"
                        <?= ((int)$filtros['delegado_id'] === (int)$d['id'] ? 'selected' : '') ?>>
                        <?= Controller::e($d['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>

        <div class="ios-campo">
            <label for="f-fiscal">Fiscal</label>
            <select id="f-fiscal" name="lideranca_id" data-ajax-auto>
                <option value="">Todos</option>
                <?php foreach ($liderancas as $l): ?>
                    <option value="<?= (int)$l['id'] ?>"
                        <?= ((int)$filtros['lideranca_id'] === (int)$l['id'] ? 'selected' : '') ?>>
                        <?= Controller::e($l['nome']) ?> (<?= (int)$l['qtd_eleitores'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="ios-campo">
            <label for="f-zona">Zona</label>
            <select id="f-zona" name="zona" data-ajax-auto>
                <option value="">Todas</option>
                <?php foreach ($zonas as $z): ?>
                    <option value="<?= Controller::e($z['zona']) ?>"
                        <?= ((string)$filtros['zona'] === (string)$z['zona'] ? 'selected' : '') ?>>
                        Zona <?= Controller::e($z['zona']) ?> — <?= Controller::e($z['cidade'] ?? 'Maceio') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="ios-campo">
            <label for="f-secao">Seção</label>
            <select id="f-secao" name="secao" data-ajax-auto>
                <option value="">Todas</option>
                <?php foreach ($secoes as $s): ?>
                    <option value="<?= Controller::e($s['secao']) ?>"
                        <?= ((string)$filtros['secao'] === (string)$s['secao'] ? 'selected' : '') ?>>
                        Seção <?= Controller::e($s['secao']) ?> (Z<?= Controller::e($s['zona']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <noscript><button type="submit" class="ios-acao">Aplicar filtros</button></noscript>
</form>
<?php endif; ?>

<?php if (!$parcial): ?><div id="painel-pesquisa" data-lista-alvo><?php endif; ?>
<?php
$totGeral = array_sum(array_column($grupos, 'total'));
$conGeral = array_sum(array_column($grupos, 'contatados'));
$pctGeral = $totGeral > 0 ? round($conGeral * 100 / $totGeral) : 0;
?>

<div class="ios-secao-rot">
    <?= count($grupos) ?> fiscal(is) ·
    <?= number_format($conGeral, 0, ',', '.') ?> de
    <?= number_format($totGeral, 0, ',', '.') ?> contatados (<?= $pctGeral ?>%)
</div>
<div class="ios-grupo" style="padding:.8rem .9rem;">
    <div class="ios-prog"><span style="width:<?= $pctGeral ?>%"></span></div>
</div>

<?php if (empty($grupos)): ?>
    <div class="ios-grupo" style="padding:2rem 1rem; text-align:center; color:var(--ios-txt2);">
        <?= $buscando
            ? 'Nenhum eleitor encontrado com esse nome ou telefone.'
            : 'Nenhum fiscal encontrado com esses filtros.' ?>
    </div>
<?php endif; ?>

<?php foreach ($grupos as $g):
    $pct  = $g['total'] > 0 ? round($g['contatados'] * 100 / $g['total']) : 0;
    $telF = $soDig($g['telefone']);
    $qAbrir  = http_build_query($baseQuery + ['abrir' => $g['id']]);
    $qFechar = http_build_query($baseQuery);
?>
<div class="ios-grupo" id="fiscal-<?= (int)$g['id'] ?>">
    <div class="ios-fiscal">
        <span class="ios-avatar"><?= Controller::e($ini($g['lideranca'])) ?></span>

        <div class="ios-fiscal-txt">
            <div class="ios-fiscal-nome"><?= Controller::e($g['lideranca']) ?></div>
            <div class="ios-fiscal-sub">
                <?= Controller::e($g['coordenador']) ?>
                <?php if ($telF): ?>
                    · <a href="tel:<?= $telF ?>"><?= Controller::e($fmtTel($g['telefone'])) ?></a>
                <?php endif; ?>
                · <?= $g['contatados'] ?>/<?= $g['total'] ?> contatados
            </div>
            <div class="ios-prog" title="<?= $pct ?>% contatados">
                <span style="width:<?= $pct ?>%"></span>
            </div>
        </div>

        <?php if ($g['carregado']): ?>
            <a href="<?= BASE_URL ?>/relatorios/pesquisa?<?= Controller::e($qFechar) ?>"
               class="ios-acao cinza" data-ajax-lista="#painel-pesquisa">
                <i class="fa-solid fa-chevron-up"></i> Fechar
            </a>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/relatorios/pesquisa?<?= Controller::e($qAbrir) ?>"
               class="ios-acao" data-ajax-lista="#painel-pesquisa">
                Visualizar <i class="fa-solid fa-chevron-right"></i>
            </a>
        <?php endif; ?>
    </div>

    <?php if ($g['carregado']): ?>
    <div class="ios-eleitores">
        <?php if (empty($g['eleitores'])): ?>
            <p style="padding:1rem; text-align:center; color:var(--ios-txt2); font-size:.88rem;">
                Nenhum eleitor deste fiscal com os filtros aplicados.
            </p>
        <?php endif; ?>

        <?php foreach ($g['eleitores'] as $e):
            $ult  = $e['ultimo_contato'] ?? null;
            $tel1 = $soDig($e['telefone']);
            $tel2 = $soDig($e['telefone2'] ?? '');
        ?>
        <div class="ios-eleitor <?= $ult ? 'feito' : '' ?>" data-eleitor="<?= (int)$e['id'] ?>">
            <div class="ios-el-topo">
                <div style="min-width:0;">
                    <div class="ios-el-nome"><?= Controller::e($e['nome']) ?></div>
                    <div class="ios-el-meta">
                        Zona <?= Controller::e($e['zona_eleitoral']) ?> ·
                        Seção <?= Controller::e($e['secao']) ?>
                        <?php if (!empty($e['bairro'])): ?>
                            · <?= Controller::e($e['bairro']) ?>
                        <?php endif; ?>
                        <?php if (!empty($e['pesquisa_numero'])): ?>
                            · <?= (int)$e['pesquisa_numero'] ?>ª pesq.
                        <?php endif; ?>
                    </div>
                </div>
                <span class="ios-el-estado <?= $ult ? 'ok' : '' ?>" data-estado>
                    <?php if ($ult): ?>
                        <i class="fa-solid fa-circle-check"></i>
                        <?= Controller::e($resultados[$ult['resultado']] ?? $ult['resultado']) ?><br>
                        <?= date('d/m H:i', strtotime($ult['criado_em'])) ?>
                    <?php endif; ?>
                </span>
            </div>

            <div class="ios-tels">
                <?php foreach ([$tel1, $tel2] as $t): if (!$t) continue; ?>
                    <a class="ios-btn-tel" href="tel:<?= $t ?>">
                        <i class="fa-solid fa-phone"></i> <?= Controller::e($fmtTel($t)) ?>
                    </a>
                    <a class="ios-btn-wa" target="_blank" rel="noopener"
                       href="https://wa.me/55<?= $t ?>" aria-label="WhatsApp">
                        <i class="fa-brands fa-whatsapp"></i>
                    </a>
                <?php endforeach; ?>
                <?php if (!$tel1 && !$tel2): ?>
                    <span style="font-size:.83rem; color:var(--ios-verm); font-weight:600;">
                        <i class="fa-solid fa-triangle-exclamation"></i> Sem telefone cadastrado
                    </span>
                <?php endif; ?>
                <a class="ios-btn-ico" href="<?= BASE_URL ?>/eleitores/form?id=<?= (int)$e['id'] ?>"
                   title="Abrir cadastro" aria-label="Editar cadastro">
                    <i class="fa-solid fa-pen"></i>
                </a>
            </div>

            <div class="ios-chips">
                <span class="ios-chip-rot">Apto para</span>
                <button type="button" class="ios-chip apt" data-apt="estadual"
                        aria-pressed="<?= !empty($e['estadual']) ? 'true' : 'false' ?>">Estadual</button>
                <button type="button" class="ios-chip apt" data-apt="federal"
                        aria-pressed="<?= !empty($e['federal']) ? 'true' : 'false' ?>">Federal</button>
            </div>

            <div class="ios-chips">
                <span class="ios-chip-rot">Resultado da ligação</span>
                <?php foreach ($resultados as $chave => $rot): ?>
                    <button type="button" class="ios-chip res" data-res="<?= Controller::e($chave) ?>"
                            aria-pressed="<?= ($ult && $ult['resultado'] === $chave) ? 'true' : 'false' ?>">
                        <?= Controller::e($rot) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <textarea class="ios-obs" rows="1" maxlength="255"
                      placeholder="Observação da ligação (salva ao sair do campo)"><?= Controller::e($ult['observacao'] ?? '') ?></textarea>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>

<?php if (!$parcial): ?></div><?php endif; ?>

<?php if (!$parcial): ?>
<div class="ios-fila" id="aviso-fila" hidden>
    <i class="fa-solid fa-cloud-arrow-up fa-lg"></i>
    <div>
        <strong><span id="aviso-fila-n">0</span> marcação(ões) aguardando internet.</strong><br>
        Pode continuar — elas sobem sozinhas quando a conexão voltar.
    </div>
</div>

</div><!-- /.al-painel-ios -->

<script>
/* ---------------------------------------------------------------------------
   PAINEL DE PESQUISA - gravacao no servidor.
   Antes da v2.5 as marcacoes ficavam so no localStorage e morriam no aparelho.
   Agora cada toque vira um POST. Sem internet, o pedido entra numa FILA local
   e sobe assim que a conexao volta - o fiscal na rua nao pode perder o
   trabalho por causa de sinal ruim.
   --------------------------------------------------------------------------- */
(function () {
    'use strict';

    var FILA = 'pesq_fila_v25';

    function csrf() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute('content') : '';
    }
    function lerFila() {
        try { return JSON.parse(localStorage.getItem(FILA) || '[]'); } catch (e) { return []; }
    }
    function gravarFila(f) {
        try { localStorage.setItem(FILA, JSON.stringify(f)); } catch (e) {}
    }
    function post(url, dados) {
        var corpo = new URLSearchParams(dados);
        corpo.append('_csrf', csrf());
        return fetch(BASE_URL + url, {
            method: 'POST', body: corpo,
            headers: { 'X-Requested-With': 'XMLHttpRequest',
                       'Content-Type': 'application/x-www-form-urlencoded' },
            credentials: 'same-origin'
        });
    }

    function selo(el, estado) {
        if (!el) return;
        if (estado === 'ok') {
            el.className = 'ios-el-estado ok';
            el.innerHTML = '<i class="fa-solid fa-circle-check"></i> salvo';
        } else if (estado === 'enviando') {
            el.className = 'ios-el-estado';
            el.innerHTML = '<i class="fa-solid fa-arrows-rotate"></i> salvando...';
        } else {
            el.className = 'ios-el-estado pendente';
            el.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> sem internet';
        }
    }

    function enviar(url, dados, alvoSelo) {
        selo(alvoSelo, 'enviando');
        return post(url, dados)
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.ok) throw new Error(d.msg || 'erro');
                selo(alvoSelo, 'ok');
            })
            .catch(function () {
                var f = lerFila();
                f.push({ url: url, dados: dados });
                gravarFila(f);
                selo(alvoSelo, 'pendente');
                avisoFila();
            });
    }

    function avisoFila() {
        var n  = lerFila().length;
        var el = document.getElementById('aviso-fila');
        if (!el) return;
        el.hidden = n === 0;
        var c = document.getElementById('aviso-fila-n');
        if (c) c.textContent = n;
    }

    /* Sobe o que ficou pendente. Roda ao abrir a tela e quando a rede volta. */
    function escoarFila() {
        var f = lerFila();
        if (!f.length) return;
        gravarFila([]);                     // evita reenvio duplicado
        var restantes = [];
        Promise.all(f.map(function (item) {
            return post(item.url, item.dados)
                   .catch(function () { restantes.push(item); });
        })).then(function () {
            if (restantes.length) gravarFila(restantes);
            avisoFila();
        });
    }

    window.addEventListener('online', escoarFila);
    escoarFila();
    avisoFila();

    /* ------------------------- toques ------------------------- */
    document.addEventListener('click', function (ev) {
        var chip = ev.target.closest('.ios-chip');
        if (!chip) return;

        var card = chip.closest('[data-eleitor]');
        if (!card) return;

        var id     = card.getAttribute('data-eleitor');
        var alvo   = card.querySelector('[data-estado]');
        var ligado = chip.getAttribute('aria-pressed') === 'true';

        // Estadual / Federal: independentes, ligam e desligam.
        if (chip.classList.contains('apt')) {
            chip.setAttribute('aria-pressed', ligado ? 'false' : 'true');
            var d = { id: id };
            d[chip.getAttribute('data-apt')] = ligado ? 0 : 1;
            enviar('/eleitores/aptidao', d, alvo);
            return;
        }

        // Resultado: escolha unica. Clicar no mesmo NAO desmarca - desmarcar
        // seria apagar a ligacao, e ligacao feita nao se apaga; registra-se
        // outra por cima.
        if (chip.classList.contains('res')) {
            if (ligado) return;
            Array.prototype.forEach.call(card.querySelectorAll('.ios-chip.res'), function (o) {
                o.setAttribute('aria-pressed', 'false');
            });
            chip.setAttribute('aria-pressed', 'true');
            card.classList.add('feito');

            var obs = card.querySelector('.ios-obs');
            enviar('/eleitores/contato', {
                eleitor_id: id,
                resultado:  chip.getAttribute('data-res'),
                canal:      'ligacao',
                observacao: obs ? obs.value : ''
            }, alvo);
        }
    });

    /* Observacao: grava ao sair do campo, e so se ja houver resultado
       marcado - a observacao pertence a uma ligacao, nao ao cadastro. */
    document.addEventListener('focusout', function (ev) {
        var ta = ev.target;
        if (!ta.classList || !ta.classList.contains('ios-obs')) return;

        var card    = ta.closest('[data-eleitor]');
        var marcado = card && card.querySelector('.ios-chip.res[aria-pressed="true"]');
        if (!marcado) return;
        if (ta.value === ta.defaultValue) return;
        ta.defaultValue = ta.value;

        enviar('/eleitores/contato', {
            eleitor_id: card.getAttribute('data-eleitor'),
            resultado:  marcado.getAttribute('data-res'),
            canal:      'ligacao',
            observacao: ta.value
        }, card.querySelector('[data-estado]'));
    }, true);
})();
</script>
<?php endif; ?>
