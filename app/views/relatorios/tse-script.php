<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Instalacao do script de conferencia POR COPIA E COLA.
 *
 * Existe porque o caminho "clicar no link e o Tampermonkey instala" falha em
 * varios computadores: o Chrome novo exige o Modo de Desenvolvedor ligado, e
 * as vezes o navegador simplesmente baixa o arquivo em vez de entregar para a
 * extensao. Copiar e colar funciona em todos os casos, sem depender de
 * configuracao nenhuma do navegador.
 * Variaveis: $usuario, $codigo (extensao), $console (console), $versao
 */
?>
<div class="flex-between" style="flex-wrap:wrap; gap:.5rem;">
    <h1 class="al-page-title">
        <i class="fa-solid fa-robot" style="color:#157347"></i>
        Instalar o script de conferência no TSE
    </h1>
    <a href="<?= BASE_URL ?>/relatorios/ficha-completa" class="btn-al btn-al-outline btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Voltar à ficha completa
    </a>
</div>
<p class="text-mute small" style="margin-top:-.5rem;">
    Versão <?= Controller::e($versao) ?> &middot; faça isto <strong>uma vez em cada computador</strong>
    que for conferir.
</p>

<!-- ===== OPCAO 1: CONSOLE (sem instalar nada) ===== -->
<div class="al-card" style="border-left:6px solid #157347;">
    <div class="al-card-header" style="flex-wrap:wrap; gap:.5rem;">
        <h2 class="al-card-title" style="margin:0;">
            <i class="fa-solid fa-terminal"></i> Opção 1 — Colar no console (sem instalar nada)
        </h2>
        <span style="background:#157347;color:#fff;font-size:.7rem;font-weight:700;padding:.2rem .55rem;border-radius:999px;">MAIS SIMPLES</span>
        <button type="button" id="btn-console" class="btn-al btn-al-primary btn-sm" style="margin-left:auto;">
            <i class="fa-regular fa-copy"></i> Copiar código do console
        </button>
    </div>
    <ol style="line-height:2; padding-left:1.2rem; margin:0 0 .8rem;">
        <li>Abra o <a href="<?= Controller::e(TSE_CONSULTA_URL) ?>" target="_blank" rel="noopener">autoatendimento do TSE</a> e vá até a tela de consulta por título.</li>
        <li>Aperte <kbd>F12</kbd> (ou <kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>J</kbd>) e abra a aba <strong>Console</strong>.</li>
        <li>Clique em <strong>Copiar código do console</strong> aqui em cima e cole lá com <kbd>Ctrl</kbd>+<kbd>V</kbd>, depois <kbd>Enter</kbd>.
            <span class="text-mute">Na primeira vez o Chrome pede para você digitar <code>allow pasting</code> e dar Enter — é proteção dele; digite e cole de novo.</span></li>
        <li>O painel aparece no canto. Clique em <strong>Ajustes</strong>, cole o token de escrita, e depois em <strong>Iniciar</strong>.</li>
    </ol>
    <p class="text-mute small" style="margin:0 0 .6rem; background:#fff8e6; border:1px solid #f3e0a8; border-radius:8px; padding:.6rem;">
        <i class="fa-solid fa-triangle-exclamation" style="color:#8a5f00"></i>
        <strong>Limite conhecido:</strong> o site do TSE proíbe que código rodando dentro da
        página dele se conecte a outros sites (é uma proteção do próprio TSE). Por isso, no
        console, ele consegue consultar e <strong>ler</strong> o resultado, mas pode
        <strong>não conseguir salvar</strong> no sistema — aparece
        <code>Refused to connect</code> no console. <strong>A extensão (Opção 2) não tem esse
        limite</strong>, porque roda por fora da página. Se for salvar automático, use a extensão.
    </p>
    <p class="text-mute small" style="margin:0 0 .6rem;">
        <strong>Detalhe importante:</strong> o console se apaga quando a página recarrega.
        Se isso acontecer, é só colar de novo — o que já foi conferido está salvo no sistema,
        nada se perde. Para trabalho longo, a extensão (Opção 2) sobrevive aos recarregamentos.
    </p>
    <textarea id="codigo-console" readonly spellcheck="false"
              style="width:100%; height:180px; font-family:ui-monospace,Menlo,monospace; font-size:11px;
                     line-height:1.45; border:1px solid #ddd; border-radius:8px; padding:.7rem;
                     background:#F5F7FA; color:#1e293b; white-space:pre; overflow:auto;"><?= Controller::e($console) ?></textarea>
    <p class="text-mute small" style="margin:.6rem 0 0;">
        <i class="fa-solid fa-shield-halved"></i>
        <strong>Regra de segurança que vale para sempre:</strong> só cole no console código que
        veio desta tela. Código colado ali tem o mesmo poder que você tem na página — golpistas
        usam exatamente esse caminho. Nunca cole nada que alguém mandar por WhatsApp ou e-mail.
    </p>
</div>

<!-- ===== OPCAO 2: EXTENSAO ===== -->
<div class="al-card" style="border-left:6px solid #0033A0;">
    <h2 class="al-card-title" style="margin-top:0;">
        <i class="fa-solid fa-puzzle-piece"></i> Opção 2 — Extensão Tampermonkey (para uso contínuo)
    </h2>
    <p class="text-mute small" style="margin-top:0;">
        Dá mais trabalho para instalar, mas é a única que <strong>salva o resultado sozinha</strong>
        no sistema (roda por fora da página do TSE, sem esbarrar na proteção dele). Também
        sobrevive a recarregar a página e volta toda vez que você abrir o site do TSE.
    </p>
    <p class="text-mute small" style="margin:0 0 .8rem; background:#eefaf1; border:1px solid #bfe6cd; border-radius:8px; padding:.6rem;">
        <i class="fa-solid fa-bolt" style="color:#157347"></i>
        <strong>Com ela instalada, conferir um cadastro vira 2 cliques:</strong> na ficha completa,
        clique em <strong>Consultar no TSE</strong> na linha da pessoa; lá, o painel mostra o botão
        <strong>“Conferir Fulano e marcar no sistema”</strong>. Ele abre o serviço
        <em>Situação do título</em>, digita, lê o resultado, registra
        <strong>situação e biometria</strong> e pronto — a linha atualiza sozinha na outra aba.
    </p>
    <ol style="line-height:2; padding-left:1.2rem; margin:0;">
        <li>
            Instale a extensão <strong>Tampermonkey</strong> no navegador
            (<a href="https://www.tampermonkey.net/" target="_blank" rel="noopener">tampermonkey.net</a>)
            e <strong>reinicie o navegador</strong>.
        </li>
        <li>
            <strong>No Chrome e no Edge</strong>, ligue o <strong>Modo de desenvolvedor</strong>:
            menu de extensões → <em>Gerenciar extensões</em> → chave <em>Modo de desenvolvedor</em>
            no canto superior direito.
            <span class="text-mute">Sem isso o navegador bloqueia scripts e a instalação falha —
            é a causa mais comum do erro.</span>
        </li>
        <li>
            Clique no ícone do Tampermonkey → <strong>Painel de controle</strong> →
            aba <strong>+</strong> (criar novo script).
        </li>
        <li>
            <strong>Apague tudo</strong> o que já estiver na caixa de texto, cole o código abaixo
            e salve com <kbd>Ctrl</kbd>+<kbd>S</kbd>.
        </li>
        <li>
            Abra o <a href="<?= Controller::e(TSE_CONSULTA_URL) ?>" target="_blank" rel="noopener">autoatendimento do TSE</a>.
            O painel aparece no canto inferior direito. Clique em <strong>Ajustes</strong>, cole o
            token da API e depois em <strong>Iniciar</strong>.
        </li>
    </ol>
</div>

<div class="al-card">
    <div class="al-card-header" style="flex-wrap:wrap; gap:.5rem;">
        <h2 class="al-card-title" style="margin:0;">Código para a extensão (Opção 2)</h2>
        <button type="button" id="btn-copiar" class="btn-al btn-al-primary btn-sm" style="margin-left:auto;">
            <i class="fa-regular fa-copy"></i> Copiar tudo
        </button>
        <a href="<?= BASE_URL ?>/relatorios/tse-script/arquivo" class="btn-al btn-al-outline btn-sm">
            <i class="fa-solid fa-download"></i> Baixar o arquivo
        </a>
    </div>
    <p class="text-mute small" style="margin-top:0;">
        Clique em <strong>Copiar tudo</strong> e cole no Tampermonkey. Não edite nada aqui —
        as configurações (token, endereço, tempo de espera) ficam no painel do próprio script.
    </p>
    <textarea id="codigo" readonly spellcheck="false"
              style="width:100%; height:340px; font-family:ui-monospace,Menlo,monospace; font-size:11px;
                     line-height:1.45; border:1px solid #ddd; border-radius:8px; padding:.7rem;
                     background:#fbfbfd; color:#222; white-space:pre; overflow:auto;"><?= Controller::e($codigo) ?></textarea>
</div>

<div class="al-card" style="border-left:6px solid #F0A202;">
    <h2 class="al-card-title" style="margin-top:0;">Se ainda der erro</h2>
    <ul class="text-mute small" style="line-height:1.9; margin:0; padding-left:1.2rem;">
        <li><strong>"Este tipo de arquivo pode prejudicar o computador" / baixou em vez de instalar:</strong>
            é o navegador tratando o arquivo como download. Use o copiar e colar acima — não depende disso.</li>
        <li><strong>Firefox:</strong> não precisa de Modo de desenvolvedor; se o clique no link não abrir a
            extensão, use o copiar e colar do mesmo jeito.</li>
        <li><strong>O painel não aparece no site do TSE:</strong> confira se o Tampermonkey está ativado
            para o site (ícone da extensão) e recarregue a página com <kbd>Ctrl</kbd>+<kbd>F5</kbd>.</li>
        <li><strong>"Não consegui falar com o sistema":</strong> o token está errado, é de leitura
            (precisa ser de <strong>escrita</strong>) ou o endereço em Ajustes está diferente de
            <code><?= Controller::e(BASE_URL !== '' ? BASE_URL : 'https://campanhamaceio.com') ?></code>.</li>
    </ul>
</div>

<script>
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
function ligarCopia(idBotao, idTexto) {
    var btn = document.getElementById(idBotao);
    if (!btn) return;
    btn.addEventListener('click', function () {
    var ta = document.getElementById(idTexto);
    var original = btn.innerHTML;
    var pronto = function () {
        btn.innerHTML = '<i class="fa-solid fa-check"></i> Copiado!';
        setTimeout(function () { btn.innerHTML = original; }, 2500);
    };
    /* select() antes de tudo: se a API moderna falhar (site sem HTTPS, por
       exemplo), o texto ja fica selecionado para um Ctrl+C manual. */
    ta.focus(); ta.select();
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(ta.value).then(pronto, function () {
            alert('Não consegui copiar sozinho. O texto está selecionado: use Ctrl+C.');
        });
    } else {
        try { document.execCommand('copy'); pronto(); }
        catch (e) { alert('Use Ctrl+C — o texto já está selecionado.'); }
    }
    });
}
ligarCopia('btn-console', 'codigo-console');
ligarCopia('btn-copiar',  'codigo');
</script>
