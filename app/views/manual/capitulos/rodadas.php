<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<p class="man-lead">
    A campanha trabalha em etapas. Cada etapa é uma <strong>pesquisa</strong>:
    a 1ª montou a base, a 2ª está ligando e corrigindo, a 3ª virá depois.
</p>

<?php ilustracao('rodadas'); ?>

<h3>Como o sistema classifica</h3>
<p>
    Existe sempre uma rodada marcada como <strong>em andamento</strong>. Todo cadastro
    novo — de eleitor e de fiscal — recebe automaticamente o carimbo dessa rodada.
    Ninguém precisa escolher nada na hora de cadastrar.
</p>
<p>
    Na lista de eleitores esse carimbo aparece como um selo:
    <span class="al-tag-pesquisa">1ª</span> <span class="al-tag-pesquisa">2ª</span> —
    e ele diz em qual pesquisa aquela pessoa entrou na base.
</p>

<div class="man-nota">
    <strong>Cadastro não muda de rodada.</strong>
    Quem entrou na 1ª continua marcado como 1ª para sempre, mesmo depois de a campanha
    virar para a 2ª. Se o sistema reclassificasse tudo a cada etapa, seria impossível
    comparar uma pesquisa com a outra — e essa comparação é o ponto.
</div>

<?php if (in_array($perfil, ['supervisao','master'], true)): ?>
<h3>Trocar a etapa (só supervisão)</h3>
<ol class="man-passos">
    <li>Vá em <strong>Pesquisas</strong>, no menu lateral.</li>
    <li>Se a próxima rodada ainda não existe, crie no formulário do fim da página:
        informe o número (3, 4...) e a data de início.</li>
    <li>Clique em <strong>Ativar</strong> na rodada desejada e confirme.</li>
</ol>
<p>
    A rodada anterior é encerrada sozinha, com data de ontem, para o histórico não
    ficar com dois períodos abertos ao mesmo tempo. A partir daí, todo cadastro novo
    entra na rodada nova.
</p>
<?php endif; ?>
