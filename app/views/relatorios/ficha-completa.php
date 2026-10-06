<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Relatorio "Ficha completa dos cadastros" + conferencia dos titulos no TSE.
 *
 * A tela carrega SEMPRE em blocos (nunca a base inteira): o servidor manda o
 * primeiro bloco e o botao "carregar mais" pede o proximo. Sem JS o mesmo
 * botao vira link e abre a proxima pagina.
 *
 * Variaveis: $usuario, $colunas, $linhas, $ultimo_id, $tem_mais, $por_bloco,
 *            $antes_de, $total, $tse, $filtros, $situacao, $liderancas,
 *            $delegados, $bairros, $regioes, $zonas, $pesquisas, $imprimir,
 *            $gerado_em
 */
$url    = BASE_URL . '/relatorios/ficha-completa';
$sitTse = situacoes_tse();

// Monta querystring preservando os filtros (para links de exportacao,
// atalhos de conferencia e "carregar mais" sem JS).
$qs = function (array $extra = []) use ($filtros, $situacao, $por_bloco) {
    $p = array_filter([
        'nome'         => $filtros['nome'],
        'bairro'       => $filtros['bairro'],
        'cidade'       => $filtros['cidade'],
        'zona'         => $filtros['zona'],
        'secao'        => $filtros['secao'],
        'lideranca_id' => $filtros['lideranca_id'],
        'delegado_id'  => $filtros['delegado_id'],
        'status'       => $filtros['status'],
        'regiao_id'    => $filtros['regiao_id'],
        'pesquisa_id'  => $filtros['pesquisa_id'],
        'tse'          => $filtros['tse'],
        'alerta'       => $filtros['alerta'],
        'bio'          => $filtros['bio'] ?? '',
        'situacao'     => $situacao,
        'por_bloco'    => $por_bloco,
    ], fn($v) => $v !== '' && $v !== null);
    return http_build_query(array_merge($p, $extra));
};

$pct = $tse['total'] > 0 ? round($tse['conferidos'] / $tse['total'] * 100) : 0;

/**
 * ATALHO "Preencher no TSE" (bookmarklet).
 *
 * Nenhum site pode digitar dentro de outro site - o navegador proibe, e e
 * essa regra que impede uma pagina qualquer de operar o seu banco. O jeito
 * legitimo de automatizar e um atalho que roda DENTRO da pagina do TSE,
 * acionado pela propria pessoa. Ele:
 *   1) pega o numero do titulo do endereco (camp_titulo) ou da area de
 *      transferencia, que o botao "Consultar no TSE" ja preencheu;
 *   1b) se a tela de consulta ainda nao estiver aberta, CLICA no cartao do
 *      servico sozinho - assim ninguem precisa navegar antes. O cartao certo
 *      certo e "SITUACAO DO TITULO" (a tela que diz regular/suspenso e a
 *      biometria). O vizinho "Consultar por titulo" faz outra coisa - achar
 *      o numero pelo nome - e nao serve para conferir. Por isso a busca e
 *      pelo NOME do servico; a posicao so vale se o texto confirmar;
 *   2) escreve no campo do titulo pelo setter nativo do input - o Angular do
 *      TSE so reconhece o valor assim, atribuir .value direto ele ignora;
 *   3) dispara Enter / envia o formulario.
 */
$bookmarklet = <<<'JS'
javascript:(function(){var AL=/SITUA[CÇ][AÃ]O\s*(DO)?\s*T[ÍI]TULO/i;var XS=['//*[@id="content"]/app-root/div[1]/app-home-nova/div/div[4]/div[3]/div[2]/div[3]/div/span','//app-home-nova//div[4]/div[3]/div[2]/div[3]//span','//app-home-nova//div[3]/div[2]/div[3]//span'];var CS=['#titulo-cpf-nome','input[id*="titulo" i]','input[name*="titulo" i]','input[formcontrolname*="titulo" i]','input[placeholder*="tulo" i]','input[placeholder*="CPF" i]'];function campo(){for(var i=0;i<CS.length;i++){var e=document.querySelector(CS[i]);if(e&&e.offsetParent!==null&&!e.disabled)return e;}return null;}function px(x){try{return document.evaluate(x,document,null,9,null).singleNodeValue;}catch(e){return null;}}function clicar(el){(el.closest('a,button,[role=button],[class*=card],[class*=servico],[class*=item]')||el).click();return true;}function guardar(t){try{localStorage.setItem('camp_rotulo_servico',t);}catch(e){}}function abrirServico(){var n=document.querySelectorAll('span,a,button,h3,h4,p');for(var i=0;i<n.length;i++){var t=(n[i].textContent||'').trim();if(t.length<60&&AL.test(t)&&n[i].children.length<3){guardar(t);return clicar(n[i]);}}for(var j=0;j<XS.length;j++){var el=px(XS[j]);if(el&&AL.test((el.textContent||'').trim())){guardar((el.textContent||'').trim());return clicar(el);}}var alvo='';try{alvo=localStorage.getItem('camp_rotulo_servico')||'';}catch(e){}if(alvo){for(var k=0;k<n.length;k++){if((n[k].textContent||'').trim()===alvo)return clicar(n[k]);}}return false;}function preencher(v){var i=campo();if(!i)return false;var s=Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype,'value').set;s.call(i,v);i.dispatchEvent(new Event('input',{bubbles:true}));i.dispatchEvent(new Event('change',{bubbles:true}));i.focus();setTimeout(function(){['keydown','keypress','keyup'].forEach(function(t){i.dispatchEvent(new KeyboardEvent(t,{key:'Enter',code:'Enter',keyCode:13,which:13,bubbles:true}));});var f=i.closest('form');if(f){try{f.requestSubmit?f.requestSubmit():f.dispatchEvent(new Event('submit',{bubbles:true,cancelable:true}));}catch(e){}}},150);return true;}function comValor(v){if(!v)return;if(campo())return preencher(v);abrirServico();var ate=Date.now()+8000;(function espera(){if(campo())return preencher(v);if(Date.now()>ate)return alert('Nao achei o servico "Situacao do titulo". Abra-o voce mesmo e use o atalho de novo - o numero '+v+' esta copiado.');setTimeout(espera,300);})();}var m=location.href.match(/camp_titulo=(\d+)/);if(m)return comValor(m[1]);if(navigator.clipboard&&navigator.clipboard.readText){navigator.clipboard.readText().then(function(t){var n=(t||'').replace(/\D+/g,'');n?comValor(n):alert('Copie o numero do titulo no sistema antes.');},function(){var v=prompt('Cole o numero do titulo:');if(v)comValor(v.replace(/\D+/g,''));});return;}var v=prompt('Cole o numero do titulo:');if(v)comValor(v.replace(/\D+/g,''));})();
JS;
?>
<div class="flex-between" style="flex-wrap:wrap; gap:.5rem;">
    <h1 class="al-page-title">
        <i class="fa-solid fa-id-card" style="color:var(--cor-primaria)"></i>
        Ficha completa dos cadastros
    </h1>
    <div class="flex gap-1 no-print">
        <a href="<?= BASE_URL ?>/relatorios" class="btn-al btn-al-outline btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Relatórios
        </a>
        <a href="<?= Controller::e(TSE_CONSULTA_URL) ?>" target="_blank" rel="noopener"
           class="btn-al btn-al-secondary btn-sm">
            <i class="fa-solid fa-up-right-from-square"></i> Abrir site do TSE
        </a>
    </div>
</div>
<p class="text-mute small" style="margin-top:-.5rem;">
    Todos os dados de cada pessoa cadastrada — e o lugar onde a equipe
    <strong>confere título por título no TSE</strong>: copie o número, consulte no
    site e marque aqui o resultado. Cada marcação grava <strong>quem conferiu e
    quando</strong>. Gerado em <?= Controller::e($gerado_em) ?>.
</p>

<!-- ===== PLACAR DA CONFERENCIA ===== -->
<div class="al-card" style="border-left:6px solid var(--cor-primaria);">
    <div class="al-card-header" style="flex-wrap:wrap; gap:.5rem;">
        <h2 class="al-card-title" style="margin:0;">
            <i class="fa-solid fa-list-check"></i> Andamento da conferência no TSE
        </h2>
        <span class="text-mute small" style="margin-left:auto;" id="fc-resumo">
            <?= (int)$tse['conferidos'] ?> de <?= (int)$tse['total'] ?> conferidos (<?= $pct ?>%)
        </span>
    </div>
    <div class="fc-barra" title="<?= $pct ?>% conferido">
        <div class="fc-barra-cheia" id="fc-barra-cheia" style="width:<?= $pct ?>%"></div>
    </div>
    <p class="text-mute small" style="margin:-.4rem 0 .7rem;">
        <i class="fa-solid fa-users"></i>
        Vários podem conferir ao mesmo tempo: a tela se atualiza sozinha a cada 15 segundos
        com o que os outros marcaram, para ninguém consultar o mesmo título duas vezes.
    </p>

    <?php /* ATALHOS: e daqui que a equipe tira a fila de trabalho do dia. */ ?>
    <div class="fc-atalhos no-print">
        <a href="<?= $url ?>?<?= $qs(['tse' => 'pendente']) ?>"
           class="fc-chip <?= $filtros['tse'] === 'pendente' ? 'ativo' : '' ?>">
            <i class="fa-solid fa-clock"></i> Falta conferir
            <strong id="fc-cnt-pendente"><?= (int)$tse['pendente'] ?></strong>
        </a>
        <a href="<?= $url ?>?<?= $qs(['tse' => 'conferidos']) ?>"
           class="fc-chip <?= $filtros['tse'] === 'conferidos' ? 'ativo' : '' ?>">
            <i class="fa-solid fa-circle-check"></i> Já conferidos
            <strong id="fc-cnt-conferidos"><?= (int)$tse['conferidos'] ?></strong>
        </a>
        <a href="<?= $url ?>?<?= $qs(['tse' => 'problemas']) ?>"
           class="fc-chip <?= $filtros['tse'] === 'problemas' ? 'ativo' : '' ?>" style="border-color:#C8102E; color:#C8102E;">
            <i class="fa-solid fa-triangle-exclamation"></i> Com problema
            <strong id="fc-cnt-problemas"><?= (int)$tse['problemas'] ?></strong>
        </a>
        <?php foreach ($sitTse as $cod => $s): ?>
            <a href="<?= $url ?>?<?= $qs(['tse' => $cod]) ?>"
               class="fc-chip <?= $filtros['tse'] === $cod ? 'ativo' : '' ?>"
               style="border-color:<?= $s['cor'] ?>; color:<?= $s['cor'] ?>;" title="<?= Controller::e($s['ajuda']) ?>">
                <i class="fa-solid <?= $s['icone'] ?>"></i> <?= Controller::e($s['rotulo']) ?>
                <strong id="fc-cnt-<?= $cod ?>"><?= (int)($tse['por_situacao'][$cod] ?? 0) ?></strong>
            </a>
        <?php endforeach; ?>
        <?php if ($filtros['tse'] !== '' || $filtros['alerta'] !== '' || ($filtros['bio'] ?? '') !== ''): ?>
            <a href="<?= $url ?>?<?= $qs(['tse' => null, 'alerta' => null, 'bio' => null]) ?>" class="fc-chip">
                <i class="fa-solid fa-xmark"></i> Ver todos
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- ===== PRE-CONFERENCIA AUTOMATICA (sem sair do sistema) ===== -->
<div class="al-card no-print" style="border-left:6px solid #F0A202;">
    <div class="al-card-header" style="flex-wrap:wrap; gap:.5rem;">
        <h2 class="al-card-title" style="margin:0;">
            <i class="fa-solid fa-robot" style="color:#F0A202"></i> O sistema já conferiu sozinho
        </h2>
        <span class="text-mute small" style="margin-left:auto;">Sem consultar o site do TSE · atualizado a cada abertura</span>
    </div>
    <p class="text-mute small" style="margin:0 0 .7rem;">
        Antes de gastar consulta no TSE, o sistema testa o que dá para testar sozinho:
        o <strong>dígito verificador</strong> do número do título (número digitado errado é
        matematicamente impossível) e a <strong>zona/seção contra a base oficial do TSE</strong>
        que já está importada aqui. Comece por estes — quase sempre é erro de digitação nosso,
        não problema do eleitor.
    </p>
    <div class="fc-atalhos">
        <a href="<?= $url ?>?<?= $qs(['alerta' => 'titulo']) ?>"
           class="fc-chip <?= $filtros['alerta'] === 'titulo' ? 'ativo' : '' ?>"
           style="border-color:#C8102E; color:#C8102E;"
           title="O numero nao passa no calculo do digito verificador do TSE">
            <i class="fa-solid fa-hashtag"></i> Título impossível
            <strong id="fc-alerta-titulo"><?= (int)$alertas['titulo'] ?></strong>
        </a>
        <a href="<?= $url ?>?<?= $qs(['alerta' => 'secao']) ?>"
           class="fc-chip <?= $filtros['alerta'] === 'secao' ? 'ativo' : '' ?>"
           style="border-color:#F0A202; color:#8a5f00;"
           title="Zona/secao que nao existe na base oficial do TSE">
            <i class="fa-solid fa-location-crosshairs"></i> Zona/seção inexistente
            <strong id="fc-alerta-secao"><?= (int)$alertas['secao'] ?></strong>
        </a>
        <a href="<?= $url ?>?<?= $qs(['bio' => 'falta', 'alerta' => null, 'tse' => null]) ?>"
           class="fc-chip <?= ($filtros['bio'] ?? '') === 'falta' ? 'ativo' : '' ?>"
           style="border-color:#8B5CF6; color:#8B5CF6;"
           title="Cadastros marcados com biometria pendente">
            <i class="fa-solid fa-fingerprint"></i> Falta biometria
            <strong id="fc-alerta-biometria"><?= (int)($alertas['biometria'] ?? 0) ?></strong>
        </a>
        <a href="<?= $url ?>?<?= $qs(['alerta' => 'fora_maceio']) ?>"
           class="fc-chip <?= $filtros['alerta'] === 'fora_maceio' ? 'ativo' : '' ?>"
           style="border-color:#0033A0; color:#0033A0;"
           title="A zona/secao pertence a outro municipio">
            <i class="fa-solid fa-location-dot"></i> Vota fora de Maceió
            <strong id="fc-alerta-fora_maceio"><?= (int)$alertas['fora_maceio'] ?></strong>
        </a>
    </div>
</div>

<!-- ===== ATALHO DE PREENCHIMENTO NO TSE ===== -->
<details class="al-card no-print fc-atalho-tse">
    <summary>
        <i class="fa-solid fa-wand-magic-sparkles" style="color:#0033A0"></i>
        <strong>Preencher o título automaticamente no TSE</strong>
        <span class="text-mute small">— instalação de 10 segundos, feita uma vez por computador</span>
    </summary>
    <div style="padding-top:.8rem;">
        <p class="text-mute small" style="margin-top:0;">
            O botão <strong>Consultar no TSE</strong> já copia o número e abre o site na tela certa.
            Se quiser que ele <strong>digite e dê Enter sozinho</strong>, arraste o botão azul abaixo
            para a <strong>barra de favoritos</strong> do navegador. Depois, na página do TSE,
            é só clicar nele: o número entra no campo e a consulta roda.
        </p>
        <p style="margin:.6rem 0;">
            <a href="<?= Controller::e($bookmarklet) ?>" class="btn-al btn-al-primary"
               onclick="return false;" draggable="true"
               title="Arraste este botão para a barra de favoritos do navegador">
                <i class="fa-solid fa-hand-pointer"></i> Preencher no TSE
            </a>
            <span class="text-mute small" style="margin-left:.5rem;">← arraste para os favoritos (clicar aqui não faz nada)</span>
        </p>
        <ol class="text-mute small" style="margin:.4rem 0 0; padding-left:1.2rem; line-height:1.7;">
            <li>Mostre a barra de favoritos: <kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>B</kbd> (no Mac, <kbd>⌘</kbd>+<kbd>Shift</kbd>+<kbd>B</kbd>).</li>
            <li>Arraste o botão azul para dentro dela.</li>
            <li>Na lista, clique em <strong>Consultar no TSE</strong> — abre o site do TSE.</li>
            <li>Já na página do TSE, clique no favorito <strong>Preencher no TSE</strong>.</li>
            <li>Volte para cá e marque o resultado no cadastro.</li>
        </ol>
        <?php if (eh_supervisao($usuario)): ?>
        <hr style="border:0; border-top:1px solid #eee; margin:1rem 0;">
        <p style="margin:0 0 .4rem;">
            <strong><i class="fa-solid fa-robot" style="color:#157347"></i>
            Conferir em série, sozinho</strong>
            <span class="text-mute small">— para quem vai conferir centenas</span>
        </p>
        <p class="text-mute small" style="margin:0 0 .6rem;">
            Instalando a extensão <strong>Tampermonkey</strong> (Chrome/Edge/Firefox) e o script abaixo,
            o computador faz o ciclo inteiro: pega a fila daqui, consulta cada título no TSE,
            lê o resultado, <strong>marca no sistema</strong> e vai para o próximo — com uma pausa
            de alguns segundos entre um e outro. Se o TSE pedir verificação, ele <strong>para e
            chama você</strong>; resolve e ele continua. Dá para deixar rodando de fundo.
        </p>
        <p style="margin:0 0 .6rem;">
            <a href="<?= BASE_URL ?>/relatorios/tse-script" class="btn-al btn-al-secondary btn-sm">
                <i class="fa-solid fa-robot"></i> Instalar o script de conferência
            </a>
            <span class="text-mute small" style="margin-left:.5rem;">
                passo a passo + código para colar (funciona mesmo quando o navegador bloqueia a instalação por link)
            </span>
        </p>
        <p class="text-mute small" style="margin:0 0 .8rem;">
            Ele precisa de um <strong>token de escrita</strong> da API
            (<a href="<?= BASE_URL ?>/api">/api</a> → gerar token) colado uma vez em “Ajustes”.
            <strong>Na primeira vez, confira 5 ou 6 na mão e compare</strong> — a tela de resultado do
            TSE muda de tempos em tempos e talvez a leitura precise de um ajuste fino.
        </p>
        <?php endif; ?>

        <p class="text-mute small" style="margin:.7rem 0 0;">
            <i class="fa-solid fa-circle-info"></i>
            Por segurança, nenhum site consegue digitar dentro de outro site — por isso o
            preenchimento precisa desse atalho rodando na própria página do TSE. Ele não envia
            nada para lugar nenhum: só escreve o número no campo. <strong>No celular</strong> a barra de
            favoritos não existe: lá o caminho continua sendo copiar e colar (um toque cada).
        </p>
    </div>
</details>

<!-- ===== FILTROS ===== -->
<div class="al-card no-print">
    <form method="get" action="<?= $url ?>" id="fc-filtros" class="al-form-row" style="align-items:end;">
        <?php /* Nada de campo escondido com o 'tse' aqui: quem manda esse
                 filtro e o select "Conferencia TSE" mais abaixo. Os dois
                 juntos mandavam o parametro duas vezes na URL. */ ?>
        <div class="al-form-group">
            <label>Nome</label>
            <input type="text" name="nome" class="al-input" placeholder="Parte do nome"
                   value="<?= Controller::e($filtros['nome']) ?>">
        </div>
        <?php if (eh_supervisao($usuario) || $usuario['tipo'] === 'admin_eleitores'): ?>
        <div class="al-form-group">
            <label>Coordenador</label>
            <select name="delegado_id" class="al-select">
                <option value="">Todos</option>
                <?php foreach ($delegados as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= (int)($filtros['delegado_id'] ?: 0) === (int)$d['id'] ? 'selected' : '' ?>>
                        <?= Controller::e($d['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <?php if ($usuario['tipo'] !== 'fiscal'): ?>
        <div class="al-form-group">
            <label>Fiscal</label>
            <select name="lideranca_id" class="al-select">
                <option value="">Todos</option>
                <?php foreach ($liderancas as $l): ?>
                    <option value="<?= (int)$l['id'] ?>" <?= (int)($filtros['lideranca_id'] ?: 0) === (int)$l['id'] ? 'selected' : '' ?>>
                        <?= Controller::e($l['nome']) ?> (<?= (int)$l['qtd_eleitores'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="al-form-group">
            <label>Conferência TSE</label>
            <select name="tse" class="al-select">
                <option value="">Todos</option>
                <option value="pendente"   <?= $filtros['tse'] === 'pendente'   ? 'selected' : '' ?>>Só os que faltam conferir</option>
                <option value="conferidos" <?= $filtros['tse'] === 'conferidos' ? 'selected' : '' ?>>Só os já conferidos</option>
                <option value="problemas"  <?= $filtros['tse'] === 'problemas'  ? 'selected' : '' ?>>Só os com problema</option>
                <?php foreach ($sitTse as $cod => $s): ?>
                    <option value="<?= $cod ?>" <?= $filtros['tse'] === $cod ? 'selected' : '' ?>>— <?= Controller::e($s['rotulo']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="al-form-group">
            <label>Situação do cadastro</label>
            <select name="situacao" class="al-select">
                <option value="1"     <?= $situacao === '1'     ? 'selected' : '' ?>>Só quem está na base</option>
                <option value="0"     <?= $situacao === '0'     ? 'selected' : '' ?>>Só os excluídos</option>
                <option value="todos" <?= $situacao === 'todos' ? 'selected' : '' ?>>Tudo (base + excluídos)</option>
            </select>
        </div>
        <div class="al-form-group">
            <label>Status</label>
            <select name="status" class="al-select">
                <option value="">Todos</option>
                <?php foreach (['confirmado'=>'Confirmado','indeciso'=>'Indeciso','nao_apto'=>'Não apto'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $filtros['status'] === $k ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="al-form-group">
            <label>Região</label>
            <select name="regiao_id" class="al-select">
                <option value="">Todas</option>
                <?php foreach ($regioes as $r): ?>
                    <option value="<?= (int)$r['id'] ?>" <?= (int)($filtros['regiao_id'] ?: 0) === (int)$r['id'] ? 'selected' : '' ?>>
                        <?= Controller::e($r['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="al-form-group">
            <label>Bairro</label>
            <select name="bairro" class="al-select">
                <option value="">Todos</option>
                <?php foreach ($bairros as $b): ?>
                    <option value="<?= Controller::e($b['nome']) ?>" <?= $filtros['bairro'] === $b['nome'] ? 'selected' : '' ?>>
                        <?= Controller::e($b['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="al-form-group">
            <label>Zona</label>
            <select name="zona" class="al-select">
                <option value="">Todas</option>
                <?php foreach ($zonas as $z): ?>
                    <option value="<?= Controller::e($z['numero']) ?>" <?= (string)$filtros['zona'] === (string)$z['numero'] ? 'selected' : '' ?>>
                        <?= Controller::e($z['numero']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="al-form-group">
            <label>Seção</label>
            <input type="text" name="secao" class="al-input" placeholder="Ex.: 0123"
                   value="<?= Controller::e($filtros['secao']) ?>">
        </div>
        <?php if (!empty($pesquisas)): ?>
        <div class="al-form-group">
            <label>Rodada</label>
            <select name="pesquisa_id" class="al-select">
                <option value="">Todas</option>
                <?php foreach ($pesquisas as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= (int)($filtros['pesquisa_id'] ?: 0) === (int)$p['id'] ? 'selected' : '' ?>>
                        <?= Controller::e($p['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="al-form-group">
            <label>Linhas por bloco</label>
            <select name="por_bloco" class="al-select">
                <?php foreach ([50,100,200,500] as $n): ?>
                    <option value="<?= $n ?>" <?= (int)$por_bloco === $n ? 'selected' : '' ?>><?= $n ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="al-form-group" style="flex:0 0 auto;">
            <label>&nbsp;</label>
            <button type="submit" class="btn-al btn-al-primary"><i class="fa-solid fa-filter"></i> Filtrar</button>
        </div>
        <div class="al-form-group" style="flex:0 0 auto;">
            <label>&nbsp;</label>
            <a href="<?= $url ?>" class="btn-al btn-al-outline">Limpar</a>
        </div>
    </form>

    <div class="flex gap-1" style="flex-wrap:wrap; margin-top:.8rem; align-items:center;">
        <a href="<?= $url ?>?<?= $qs(['formato' => 'excel']) ?>" class="btn-al btn-al-secondary btn-sm">
            <i class="fa-solid fa-file-excel"></i> Baixar Excel (.xls)
        </a>
        <a href="<?= $url ?>?<?= $qs(['formato' => 'csv']) ?>" class="btn-al btn-al-outline btn-sm">
            <i class="fa-solid fa-file-csv"></i> Baixar CSV
        </a>
        <span class="small text-mute">
            A exportação leva <strong>todos</strong> os <?= (int)$total ?> cadastro(s) do filtro,
            com as <?= count($colunas) ?> colunas completas — inclusive a conferência do TSE.
            O download começa na hora e é gerado aos poucos, sem pesar no servidor.
        </span>
    </div>
</div>

<!-- ===== LISTA ===== -->
<div class="al-card">
    <div class="al-card-header" style="flex-wrap:wrap; gap:.5rem;">
        <h2 class="al-card-title"><i class="fa-solid fa-table-list"></i> Cadastros</h2>
        <span class="text-mute small" style="margin-left:auto;">
            <strong id="fc-mostrando"><?= count($linhas) ?></strong> na tela de <strong id="fc-total"><?= (int)$total ?></strong>
        </span>
    </div>

    <?php /* A tabela fica SEMPRE no HTML (mesmo vazia): filtrar por AJAX
             troca o miolo dela. O aviso de "nada encontrado" e um irmao que
             aparece e some conforme o resultado. */ ?>
    <p class="text-mute" id="fc-vazio" <?= empty($linhas) ? '' : 'style="display:none;"' ?>>
        Nenhum cadastro encontrado com esses filtros.
    </p>
    <div class="al-table-wrap" id="fc-lista" style="overflow-x:auto;">
        <table class="al-table fc-tabela">
            <thead>
                <tr>
                    <th style="min-width:230px;">Conferência no TSE</th>
                    <th>Nome</th>
                    <th>Nº do título</th>
                    <th class="text-center">Zona</th>
                    <th class="text-center">Seção</th>
                    <th>Telefone</th>
                    <th>Fiscal</th>
                    <th>Todos os dados</th>
                </tr>
            </thead>
            <tbody id="fc-corpo">
                <?php require VIEW_PATH . '/relatorios/ficha-completa-linhas.php'; ?>
            </tbody>
        </table>
    </div>

    <div class="no-print" style="text-align:center; margin-top:1rem;">
        <a href="<?= $url ?>?<?= $qs(['antes_de' => $ultimo_id]) ?>"
           id="fc-mais" class="btn-al btn-al-outline"
           data-url="<?= $url ?>?<?= $qs() ?>" data-ultimo="<?= (int)$ultimo_id ?>"
           <?= $tem_mais ? '' : 'style="display:none;"' ?>>
            <i class="fa-solid fa-angles-down"></i> Carregar mais <?= (int)$por_bloco ?>
        </a>
        <p class="text-mute small" id="fc-fim" style="margin:0; <?= $tem_mais ? 'display:none;' : '' ?>">
            Fim da lista.
        </p>
        <p class="text-mute small" style="margin:.5rem 0 0;">
            A lista carrega aos poucos de propósito: puxar milhares de linhas de uma vez
            travaria o navegador. Para a base inteira, use o botão de <strong>Excel/CSV</strong>.
        </p>
        <?php if ($antes_de > 0): ?>
            <p class="small" style="margin:.6rem 0 0;">
                <a href="<?= $url ?>?<?= $qs() ?>">&larr; Voltar ao começo da lista</a>
            </p>
        <?php endif; ?>
    </div>
</div>

<style>
/* =====================================================================
   DESKTOP: a tela e usada por horas seguidas, uma linha por vez. Entao
   ela e desenhada para o olho nao se perder: cabecalho que gruda no topo,
   linha inteira acesa no hover, faixa colorida na esquerda dizendo o
   resultado da conferencia e a coluna do titulo em destaque (e o dado que
   a pessoa vai copiar o tempo todo).
   ===================================================================== */
.fc-tabela { font-size:.88rem; border-collapse:separate; border-spacing:0; }
.fc-tabela td { vertical-align:middle; padding:.65rem .6rem; border-bottom:1px solid #eee; }
.fc-tabela thead th {
    position:sticky; top:0; z-index:3; background:#f7f8fa; border-bottom:2px solid #e2e5ea;
    font-size:.72rem; text-transform:uppercase; letter-spacing:.4px; color:#5a6472; padding:.6rem;
}
.fc-tabela tbody tr:nth-child(even) { background:#fcfcfd; }
.fc-tabela tbody tr:hover { background:#f2f7ff; }
.fc-nome { font-weight:600; min-width:190px; }
.fc-titulo {
    font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:.95rem; letter-spacing:1px;
    background:#eef2fb; border:1px solid #dde4f5; border-radius:6px; padding:.2rem .45rem;
    display:inline-block; color:#12233f;
}
.fc-vazio { color:#b00020; font-style:italic; font-size:.8rem; }
.fc-alertas { display:block; margin-top:.25rem; }
.fc-alerta { display:inline-flex; align-items:center; gap:.25rem; font-size:.68rem; font-weight:600;
             border:1px solid; border-radius:999px; padding:.05rem .45rem; margin-right:.25rem;
             background:#fff; cursor:help; }
.fc-badge { display:inline-flex; align-items:center; gap:.3rem; color:#fff; font-size:.7rem;
            font-weight:700; padding:.2rem .55rem; border-radius:999px; white-space:nowrap; }
.fc-quando { display:block; font-size:.68rem; color:#5b5b5b; margin-top:.2rem; }

/* Faixa a esquerda = resultado da conferencia, legivel de relance. */
.fc-conf { border-left:4px solid #d9dde3; }
.fc-linha[data-tse="ok"]              .fc-conf { border-left-color:#157347; }
.fc-linha[data-tse="divergente"]      .fc-conf { border-left-color:#F0A202; }
.fc-linha[data-tse="nao_encontrado"]  .fc-conf,
.fc-linha[data-tse="irregular"]       .fc-conf { border-left-color:#C8102E; }
.fc-linha[data-tse="outro_municipio"] .fc-conf { border-left-color:#0033A0; }
/* Ja conferido: os botoes recuam ate o mouse passar - a tela fica limpa e
   sobra atencao para o que ainda falta. */
.fc-linha[data-tse]:not([data-tse=""]) .fc-acoes { opacity:.35; transition:opacity .15s; }
.fc-linha:hover .fc-acoes, .fc-linha:focus-within .fc-acoes { opacity:1; }

.fc-acoes { display:flex; gap:.35rem; align-items:center; flex-wrap:wrap; margin-top:.45rem; }
.fc-btn { border:1px solid #ccc; background:#fff; border-radius:7px; padding:.32rem .6rem;
          font-size:.76rem; cursor:pointer; line-height:1.25; transition:all .12s;
          display:inline-flex; align-items:center; gap:.3rem; white-space:nowrap; }
.fc-btn:hover { background:#f2f2f2; }
.fc-btn:active { transform:translateY(1px); }
.fc-btn-ok { border-color:#157347; color:#157347; font-weight:700; }
.fc-btn-ok:hover { background:#157347; color:#fff; }
/* Biometria: apagado enquanto e so uma pergunta, roxo firme quando esta
   marcado como pendente - da para varrer a coluna e ver quem falta. */
.fc-btn-bio { color:#6d3fd6; border-color:#ddd0fb; background:#faf7ff; font-size:.72rem; }
.fc-btn-bio:hover { background:#8B5CF6; color:#fff; border-color:#8B5CF6; }
.fc-btn-bio.ativo { background:#8B5CF6; color:#fff; border-color:#8B5CF6; font-weight:700; }
.fc-form-bio { margin-top:-.2rem; }
.fc-linha[data-bio="falta"] .fc-form-bio .fc-acoes { opacity:1 !important; }
.fc-btn-copiar { color:#0033A0; border-color:#c9d5ee; background:#f4f7fd; }
.fc-btn-copiar:hover { background:#0033A0; color:#fff; }
.fc-btn-tse { color:#fff; background:#0033A0; border-color:#0033A0; font-weight:600; }
.fc-btn-tse:hover { background:#002a85; color:#fff; }
.fc-select { font-size:.74rem; padding:.3rem .35rem; border:1px solid #ccc; border-radius:7px;
             max-width:160px; background:#fff; }
.fc-linha.fc-salvando { opacity:.5; }
/* Linha que mudou na mao de OUTRA pessoa: pisca em azul, para a diferenca
   entre "fui eu" (verde) e "foi o colega" ser obvia. */
.fc-linha.fc-mudou td { animation: fcOutro 2.4s ease-out; }
@keyframes fcOutro { 0%,40% { background:#dbe9ff; } 100% { background:transparent; } }
/* Lista trocando de filtro: apaga um pouco em vez de sumir - a pessoa nao
   perde a referencia de onde estava. */
#fc-lista.fc-ocupado { opacity:.45; pointer-events:none; transition:opacity .1s; }
.fc-linha.fc-salvo td { animation: fcFlash 1.4s ease-out; }
@keyframes fcFlash { from { background:#d8f5dd; } to { background:transparent; } }
.fc-detalhe { font-size:.75rem; line-height:1.5; max-width:420px; white-space:normal; }
.fc-detalhe span { color:#5b5b5b; }
.fc-tudo details summary { cursor:pointer; color:var(--cor-primaria); font-size:.78rem; }
.fc-barra { height:10px; background:#e9e9e9; border-radius:999px; overflow:hidden; margin:.2rem 0 .8rem; }
.fc-barra-cheia { height:100%; background:linear-gradient(90deg,#157347,#34C759); }
.fc-atalhos { display:flex; gap:.4rem; flex-wrap:wrap; }
.fc-chip { display:inline-flex; align-items:center; gap:.35rem; border:1px solid #ccc; border-radius:999px;
           padding:.3rem .7rem; font-size:.78rem; text-decoration:none; color:#333; background:#fff; }
.fc-chip strong { background:rgba(0,0,0,.07); border-radius:999px; padding:0 .4rem; }
.fc-chip.ativo { background:var(--cor-primaria); color:#fff !important; border-color:var(--cor-primaria); }
.fc-chip.ativo strong { background:rgba(255,255,255,.25); }
/* Com JS ligado o "Salvar" some: marcar vira um clique so. */
.js-on .fc-btn-sem-js { display:none; }
.fc-so-mobile { display:none; }
.fc-atalho-tse > summary { cursor:pointer; list-style:none; display:flex; align-items:center;
                           gap:.5rem; flex-wrap:wrap; }
.fc-atalho-tse > summary::-webkit-details-marker { display:none; }
.fc-atalho-tse > summary::before { content:"\f0da"; font-family:"Font Awesome 6 Free"; font-weight:900;
                                   color:#6b7280; transition:transform .15s; }
.fc-atalho-tse[open] > summary::before { transform:rotate(90deg); }
.fc-atalho-tse kbd { background:#eee; border:1px solid #ccc; border-bottom-width:2px; border-radius:4px;
                     padding:0 .3rem; font-size:.75rem; }

/* =====================================================================
   CELULAR: tabela larga nao existe aqui. Cada cadastro vira um CARTAO,
   com o rotulo do campo do lado do valor (data-rot). O bloco da
   conferencia sobe para o topo do cartao, com botoes grandes - e o que
   a pessoa mais toca enquanto consulta os titulos no site do TSE.
   ===================================================================== */
@media (max-width: 820px) {
    .fc-so-mobile { display:inline; }
    .al-table-wrap { overflow-x:visible !important; }
    .fc-tabela, .fc-tabela tbody, .fc-tabela tr, .fc-tabela td { display:block; width:100%; }
    .fc-tabela thead { display:none; }
    .fc-tabela tbody tr:nth-child(even), .fc-tabela tbody tr:hover { background:#fff; }
    .fc-tabela tr.fc-linha {
        border:1px solid #e2e2e2; border-left:5px solid #d9dde3; border-radius:12px;
        margin-bottom:.9rem; padding:.7rem .8rem; background:#fff;
        box-shadow:0 1px 4px rgba(0,0,0,.06);
    }
    /* Mesma leitura de relance do desktop: a cor da borda do cartao diz
       como o titulo voltou do TSE. */
    .fc-tabela tr.fc-linha[data-tse="ok"]              { border-left-color:#157347; }
    .fc-tabela tr.fc-linha[data-tse="divergente"]      { border-left-color:#F0A202; }
    .fc-tabela tr.fc-linha[data-tse="nao_encontrado"],
    .fc-tabela tr.fc-linha[data-tse="irregular"]       { border-left-color:#C8102E; }
    .fc-tabela tr.fc-linha[data-tse="outro_municipio"] { border-left-color:#0033A0; }
    /* No celular os botoes NAO recuam: nao existe hover para trazer de volta. */
    .fc-linha[data-tse]:not([data-tse=""]) .fc-acoes { opacity:1; }
    .fc-tabela td {
        border:0 !important; padding:.3rem 0 !important;
        display:flex; gap:.6rem; align-items:baseline; justify-content:space-between;
        text-align:left !important;
    }
    .fc-tabela td::before {
        content: attr(data-rot);
        color:#5b5b5b; font-size:.72rem; font-weight:600; text-transform:uppercase;
        letter-spacing:.3px; flex:0 0 auto;
    }
    /* Nome grande no topo do cartao, sem rotulo: e o titulo do bloco. */
    .fc-tabela td.fc-nome {
        display:block; font-size:1.02rem; font-weight:700; order:-2;
        padding-bottom:.35rem !important; border-bottom:1px solid #f0f0f0 !important;
    }
    .fc-tabela td.fc-nome::before { content:none; }
    /* Conferencia logo abaixo do nome, ocupando a largura toda. */
    .fc-tabela td.fc-conf { display:block; order:-1; padding:.5rem 0 .6rem !important; }
    .fc-tabela td.fc-conf::before { display:block; margin-bottom:.3rem; }
    .fc-acoes { gap:.5rem; }
    .fc-acoes .fc-btn-ok { flex:1 1 auto; padding:.7rem .6rem; font-size:.95rem; }
    .fc-select { flex:1 1 100%; max-width:none; font-size:.9rem; padding:.6rem .5rem; }
    .fc-btn-copiar { padding:.45rem .7rem; font-size:.85rem; }
    .fc-titulo { font-size:1rem; }
    .fc-detalhe { max-width:none; }
    .fc-tabela td.fc-tudo { display:block; padding-top:.5rem !important; }
    .fc-tabela td.fc-tudo::before { content:none; }
    .fc-tudo details summary { font-size:.85rem; padding:.35rem 0; }
    /* Filtros e atalhos: um por linha, alvo de toque confortavel. */
    .al-form-row { flex-direction:column; align-items:stretch !important; }
    .al-form-row .al-form-group { width:100%; flex:1 1 auto !important; }
    .al-form-row .al-form-group label { margin-bottom:.15rem; }
    .al-form-row .btn-al { width:100%; }
    .al-select, .al-input { font-size:16px; } /* 16px evita o zoom automatico do iPhone */
    .fc-chip { font-size:.85rem; padding:.45rem .8rem; }
    .al-page-title { font-size:1.15rem; }
}
@media print {
    .no-print, .fc-acoes, .fc-btn-copiar { display:none !important; }
    @page { size: A4 landscape; margin: 8mm; }
    .fc-tabela { font-size: 7pt !important; }
}
</style>

<script>
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
(function () {
    'use strict';
    document.body.classList.add('js-on');

    var corpo = document.getElementById('fc-corpo');
    if (!corpo) return;

    function aviso(texto, erro) {
        var d = document.createElement('div');
        d.textContent = texto;
        d.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:9999;' +
            'padding:.6rem 1rem;border-radius:8px;color:#fff;font-size:.85rem;box-shadow:0 4px 14px rgba(0,0,0,.2);' +
            'background:' + (erro ? '#C8102E' : '#157347');
        document.body.appendChild(d);
        setTimeout(function () { d.remove(); }, 2600);
    }

    /* Escreve numa linha o resultado da conferencia - usada tanto pela
       marcacao de quem esta na tela quanto pela atualizacao automatica do
       que outra pessoa marcou. Um lugar so, para as duas nunca divergirem. */
    function aplicarEstado(tr, d) {
        var badge = tr.querySelector('.fc-badge');
        if (badge) {
            badge.textContent = d.rotulo;
            badge.style.background = CORES[d.s] || '#8a8a8a';
        }
        var quando = tr.querySelector('.fc-quando');
        var txt = (d.em || '') + (d.por ? ' · ' + d.por : '');
        if (!quando && d.em && badge) {
            quando = document.createElement('span');
            quando.className = 'fc-quando';
            badge.insertAdjacentElement('afterend', quando);
        }
        if (quando) quando.textContent = d.em ? txt : '';
        tr.dataset.tse = d.s || '';
        if (typeof d.bio !== 'undefined') aplicarBio(tr, d.bio);
    }

    /* Biometria e independente da conferencia - por isso tem funcao propria
       e nunca e tocada por aplicarEstado sem vir do servidor. */
    function aplicarBio(tr, valor) {
        tr.dataset.bio = valor || '';
        var b = tr.querySelector('.fc-btn-bio');
        if (!b) return;
        var pendente = (valor === 'falta');
        b.classList.toggle('ativo', pendente);
        var txt = b.querySelector('.fc-bio-txt');
        if (txt) txt.textContent = pendente ? 'Falta biometria' : 'Falta biometria?';
        b.title = pendente ? 'Desmarcar: a biometria não está mais pendente'
                           : 'Marcar que falta fazer a biometria';
    }

    /* ---- Marcar a conferencia sem recarregar a tela -------------------- */
    function salvar(form, situacao) {
        var tr = form.closest('tr');
        var dados = new FormData(form);
        dados.delete('tse_confere');
        dados.set('tse_situacao', situacao);
        tr.classList.add('fc-salvando');

        fetch(form.action + '?ajax=1', {
            method: 'POST',
            body: dados,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            tr.classList.remove('fc-salvando');
            if (!j.ok) { aviso(j.msg || 'Nao foi possivel salvar.', true); return; }
            aplicarEstado(tr, {
                s: j.tse_situacao, rotulo: j.rotulo,
                em: j.conferido_em, por: j.conferido_por
            });
            tr.classList.add('fc-salvo');
            setTimeout(function () { tr.classList.remove('fc-salvo'); }, 1400);
            aviso(j.msg);
            /* Marcou: o placar e os atalhos mudam na hora, e de quebra
               chegam as marcacoes que os colegas fizeram nesse meio tempo. */
            sincronizar();
        })
        .catch(function () {
            tr.classList.remove('fc-salvando');
            aviso('Sem conexao. A marcacao nao foi salva.', true);
        });
    }

    var CORES = <?= json_encode(array_map(fn($s) => $s['cor'], $sitTse), JSON_UNESCAPED_UNICODE) ?>;

    /* Um listener para a tabela toda (nao um por linha): a lista cresce a
       cada bloco carregado e nada precisa ser religado. */
    /* Copia texto funcionando tambem fora de HTTPS (onde a API moderna de
       area de transferencia nao existe): cai no textarea + execCommand. */
    function copiarTexto(txt) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(txt);
        }
        return new Promise(function (resolve, reject) {
            var t = document.createElement('textarea');
            t.value = txt;
            t.style.cssText = 'position:fixed;top:-1000px;opacity:0;';
            document.body.appendChild(t);
            t.select();
            try { document.execCommand('copy') ? resolve() : reject(); } catch (e) { reject(e); }
            t.remove();
        });
    }

    corpo.addEventListener('click', function (ev) {
        /* "Consultar no TSE": copia o titulo e abre o site na mesma acao.
           A aba e aberta ANTES do copiar (dentro do clique) para o
           navegador nao tratar como popup bloqueado. */
        var irTse = ev.target.closest('.fc-btn-tse');
        if (irTse) {
            var num = (irTse.dataset.copiar || '').replace(/\D+/g, '');
            /* O numero vai junto no endereco (camp_titulo). O TSE ignora,
               mas o "Preencher no TSE" (atalho da barra de favoritos) le
               dali e digita no campo sozinho. Sem o atalho, o numero ja
               esta copiado: e so colar. */
            /* Vai tudo o que a extensao precisa para conferir e marcar
               sozinha: quem e, qual titulo e o que temos de zona/secao (para
               ela apontar divergencia). Sem extensao, esses extras sao
               ignorados pelo TSE e o fluxo continua sendo copiar e colar. */
            var alvo = irTse.dataset.tseUrl + (num ? '&camp_titulo=' + num : '')
                     + '&camp_id='    + encodeURIComponent(irTse.dataset.id    || '')
                     + '&camp_nome='  + encodeURIComponent(irTse.dataset.nome  || '')
                     + '&camp_zona='  + encodeURIComponent(irTse.dataset.zona  || '')
                     + '&camp_secao=' + encodeURIComponent(irTse.dataset.secao || '');
            window.open(alvo, '_blank', 'noopener');
            copiarTexto(num).then(
                function () { aviso('Título ' + num + ' copiado — é só colar no TSE.'); },
                function () { aviso('Abri o TSE. Copie o título: ' + num, true); }
            );
            return;
        }
        var copiar = ev.target.closest('.fc-btn-copiar');
        if (copiar) {
            var txt = copiar.dataset.copiar || '';
            copiarTexto(txt).then(
                function () { aviso('Título ' + txt + ' copiado.'); },
                function () { aviso('Não consegui copiar.', true); }
            );
            return;
        }
        var btn = ev.target.closest('.fc-btn-ok');
        if (btn) { ev.preventDefault(); salvar(btn.closest('form'), 'ok'); }

        /* Biometria: liga/desliga num clique, sem tocar na conferencia. */
        var bio = ev.target.closest('.fc-btn-bio');
        if (bio) {
            ev.preventDefault();
            var trB = bio.closest('tr');
            var dados = new FormData(bio.closest('form'));
            dados.set('bio', (trB.dataset.bio === 'falta') ? '' : 'falta');
            bio.disabled = true;
            fetch(bio.closest('form').action + '?ajax=1', {
                method: 'POST', body: dados,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                bio.disabled = false;
                if (!j.ok) { aviso(j.msg || 'Nao foi possivel salvar.', true); return; }
                aplicarBio(trB, j.bio);
                aviso(j.msg);
                sincronizar();
            })
            .catch(function () { bio.disabled = false; aviso('Sem conexão. Não salvou.', true); });
        }
    });

    corpo.addEventListener('change', function (ev) {
        var sel = ev.target.closest('.fc-select');
        if (!sel || sel.value === '') return;
        var valor = sel.value === '__limpar' ? '' : sel.value;
        salvar(sel.closest('form'), valor);
        sel.value = '';
    });

    /* ===================================================================
       DAQUI PARA BAIXO: a tela sem recarregar.
       Filtrar, trocar de atalho e carregar mais usam a MESMA rota da
       pagina, so que pedindo JSON. Os links e o formulario continuam
       existindo de verdade no HTML - com o JS desligado tudo funciona
       recarregando, como sempre funcionou.
       =================================================================== */
    var URL_BASE   = '<?= $url ?>';
    var mostrando  = document.getElementById('fc-mostrando');
    var carregando = false;
    var filtroAtual = <?= json_encode($qs(), JSON_UNESCAPED_UNICODE) ?>;

    function elem(sel) { return document.querySelector(sel); }

    /* Atualiza os numeros do placar e dos alertas. Vem em toda resposta,
       entao ninguem fica olhando contador velho enquanto outra pessoa
       confere do outro lado. */
    function pintarContadores(j) {
        if (!j) return;
        if (typeof j.total !== 'undefined') {
            var t = elem('#fc-total'); if (t) t.textContent = j.total;
        }
        if (j.tse) {
            var pct = j.tse.total > 0 ? Math.round(j.tse.conferidos / j.tse.total * 100) : 0;
            var barra = elem('#fc-barra-cheia'); if (barra) barra.style.width = pct + '%';
            var res = elem('#fc-resumo');
            if (res) res.textContent = j.tse.conferidos + ' de ' + j.tse.total + ' conferidos (' + pct + '%)';
            ['pendente', 'conferidos', 'problemas'].forEach(function (k) {
                var el = elem('#fc-cnt-' + k); if (el) el.textContent = j.tse[k];
            });
            Object.keys(j.tse.por_situacao || {}).forEach(function (k) {
                var el = elem('#fc-cnt-' + k); if (el) el.textContent = j.tse.por_situacao[k];
            });
            /* Situacao que zerou nao aparece em por_situacao: zera na mao. */
            Object.keys(CORES).forEach(function (k) {
                if (!(k in (j.tse.por_situacao || {}))) {
                    var el = elem('#fc-cnt-' + k); if (el) el.textContent = '0';
                }
            });
        }
        if (j.alertas) {
            ['titulo', 'secao', 'fora_maceio'].forEach(function (k) {
                var el = elem('#fc-alerta-' + k); if (el) el.textContent = j.alertas[k];
            });
        }
    }

    /* Troca a lista inteira (filtrou ou clicou num atalho) ou acrescenta o
       proximo bloco (carregar mais). */
    function carregar(qs, acrescentar, antesDe) {
        if (carregando) return;
        carregando = true;
        var tabela = elem('#fc-lista');
        if (tabela) tabela.classList.add('fc-ocupado');

        var alvo = URL_BASE + '?' + qs + '&ajax=1' + (antesDe ? '&antes_de=' + antesDe : '');
        return fetch(alvo, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            carregando = false;
            if (tabela) tabela.classList.remove('fc-ocupado');
            if (!j.ok) { aviso('Não consegui atualizar a lista.', true); return; }

            if (acrescentar) {
                corpo.insertAdjacentHTML('beforeend', j.html);
            } else {
                corpo.innerHTML = j.html;
                filtroAtual = qs;
                /* A barra de endereco acompanha o filtro: F5, favorito e
                   link copiado continuam caindo na mesma lista. */
                history.replaceState(null, '', URL_BASE + (qs ? '?' + qs : ''));
                marcarAtalhoAtivo(qs);
                if (elem('#fc-vazio')) elem('#fc-vazio').style.display = j.qtd ? 'none' : '';
            }
            pintarContadores(j);

            var mais = elem('#fc-mais');
            if (mais) {
                mais.dataset.ultimo = j.ultimo_id;
                mais.style.display = j.tem_mais ? '' : 'none';
            }
            var fim = elem('#fc-fim');
            if (fim) fim.style.display = j.tem_mais ? 'none' : '';
            if (mostrando) mostrando.textContent = corpo.querySelectorAll('tr.fc-linha').length;
        })
        .catch(function () {
            carregando = false;
            if (tabela) tabela.classList.remove('fc-ocupado');
            aviso('Sem conexão. Tente de novo.', true);
        });
    }

    /* Deixa aceso o atalho que corresponde ao filtro em uso. */
    function marcarAtalhoAtivo(qs) {
        var p = new URLSearchParams(qs);
        document.querySelectorAll('.fc-chip').forEach(function (a) {
            var q = new URLSearchParams((a.getAttribute('href') || '').split('?')[1] || '');
            var casa = (q.get('tse') || '') === (p.get('tse') || '') &&
                       (q.get('alerta') || '') === (p.get('alerta') || '');
            a.classList.toggle('ativo', casa && (q.has('tse') || q.has('alerta')));
        });
    }

    /* ---- Atalhos (Falta conferir / Já conferidos / alertas...) --------- */
    document.addEventListener('click', function (ev) {
        var chip = ev.target.closest('.fc-chip');
        if (!chip) return;
        ev.preventDefault();
        carregar((chip.getAttribute('href') || '').split('?')[1] || '', false);
    });

    /* ---- Formulario de filtros ---------------------------------------- */
    var formFiltro = document.getElementById('fc-filtros');
    if (formFiltro) {
        formFiltro.addEventListener('submit', function (ev) {
            ev.preventDefault();
            var d = new FormData(formFiltro);
            var p = new URLSearchParams();
            d.forEach(function (v, k) { if (String(v).trim() !== '') p.append(k, v); });
            carregar(p.toString(), false);
        });
        /* Mexeu num select, ja filtra - ninguem precisa procurar o botao. */
        formFiltro.addEventListener('change', function (ev) {
            if (ev.target.tagName === 'SELECT') formFiltro.requestSubmit
                ? formFiltro.requestSubmit()
                : formFiltro.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        });
    }

    /* ---- Carregar mais: so o proximo bloco, sob demanda ---------------- */
    document.addEventListener('click', function (ev) {
        var mais = ev.target.closest('#fc-mais');
        if (!mais) return;
        ev.preventDefault();
        carregar(filtroAtual, true, mais.dataset.ultimo);
    });

    /* ===================================================================
       VARIAS PESSOAS CONFERINDO AO MESMO TEMPO.
       De tempos em tempos a tela pergunta ao servidor o estado SO das
       linhas que estao a vista e atualiza as que mudaram na mao de outra
       pessoa - assim ninguem consulta no TSE um titulo que o colega ja
       conferiu. So roda com a aba aberta na frente (document.hidden), para
       nao ficar batendo no servidor com a tela esquecida em segundo plano.
       =================================================================== */
    var INTERVALO_MS = 15000;

    function sincronizar() {
        if (document.hidden || carregando) return;
        var linhas = corpo.querySelectorAll('tr.fc-linha');
        if (!linhas.length) return;

        var ids = [];
        linhas.forEach(function (tr) { ids.push(tr.dataset.id); });

        fetch(URL_BASE + '/estado?' + filtroAtual + '&ids=' + ids.join(',') + '&ajax=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            if (!j.ok) return;
            var mudou = 0;
            Object.keys(j.itens || {}).forEach(function (id) {
                var tr = document.getElementById('fc-' + id);
                if (!tr || tr.classList.contains('fc-salvando')) return;
                var novo = j.itens[id];
                var mudouTse = (tr.dataset.tse || '') !== (novo.s || '');
                var mudouBio = (tr.dataset.bio || '') !== (novo.bio || '');
                if (!mudouTse && !mudouBio) return;
                aplicarEstado(tr, novo);
                tr.classList.add('fc-mudou');
                setTimeout(function () { tr.classList.remove('fc-mudou'); }, 2500);
                mudou++;
            });
            pintarContadores(j);
            if (mudou) {
                aviso(mudou === 1
                    ? '1 cadastro foi conferido por outra pessoa agora.'
                    : mudou + ' cadastros foram conferidos por outras pessoas agora.');
            }
        })
        .catch(function () { /* silencio: e atualizacao de fundo, nao acao do usuario */ });
    }

    setInterval(sincronizar, INTERVALO_MS);
    /* Voltou para a aba: atualiza na hora, sem esperar o proximo ciclo. */
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) sincronizar();
    });

    /* A aba de retorno do TSE (/relatorios/tse-retorno) avisa por aqui assim
       que grava. Se esta tela ainda estiver em segundo plano, o proprio
       visibilitychange acima cobre quando ela voltar para a frente. */
    window.addEventListener('storage', function (ev) {
        if (ev.key === 'fc_tse_atualizado') setTimeout(sincronizar, 300);
    });
})();
</script>

<?php if (!empty($imprimir)): ?>
<script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif; ?>
