<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<p class="man-lead">
    Excluir aqui <strong>não apaga nada</strong>. Tira a pessoa da lista de trabalho,
    guarda o motivo e libera a vaga do fiscal.
</p>

<?php ilustracao('fluxo_exclusao'); ?>

<h3>Como excluir</h3>
<ol class="man-passos">
    <li>Na lista de <strong>Eleitores</strong>, clique em <strong>Excluir</strong> na
        linha da pessoa.</li>
    <li>Escolha o <strong>motivo</strong> — é obrigatório.</li>
    <li>Escreva na <strong>observação</strong> o que aconteceu. É opcional, mas é o que
        vai comprovar o trabalho daqui a dois meses.</li>
    <li>Confirme.</li>
</ol>

<h3>Os motivos, e o que cada um provoca</h3>
<div class="man-tabela-wrap">
<table class="al-table man-tabela">
    <thead><tr><th>Motivo</th><th>Quando usar</th><th>Efeito</th></tr></thead>
    <tbody>
    <?php foreach (motivos_saida() as $chave => $m):
          if ($chave === 'removido_antes_do_sistema') continue; ?>
        <tr>
            <td class="fw-bold"><?= Controller::e($m['rotulo']) ?></td>
            <td class="small"><?= Controller::e($m['ajuda']) ?></td>
            <td>
                <?php if ($m['definitivo']): ?>
                    <span class="al-tag-bloqueado"><i class="fa-solid fa-ban"></i> BLOQUEIA</span>
                    <div class="small text-mute">não pode ser recadastrado</div>
                <?php else: ?>
                    <span class="small text-mute">
                        <i class="fa-solid fa-rotate-left"></i> reversível pela supervisão
                    </span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<div class="man-nota man-nota-alerta">
    <strong>Cuidado com os motivos que bloqueiam.</strong>
    "Vota em outro candidato", "pediu para sair", "falecido" e "duplicado" colocam a
    pessoa na lista de bloqueio: <u>nenhum fiscal</u> conseguirá cadastrá-la de novo,
    em nenhuma rodada. O sistema avisa em vermelho antes de você confirmar. Na dúvida,
    use um motivo reversível — dá para endurecer depois, mas destravar dá trabalho.
</div>

<h3>O que some e o que continua aparecendo</h3>
<div class="man-tabela-wrap">
<table class="al-table man-tabela">
    <thead><tr><th>Some de</th><th>Continua aparecendo em</th></tr></thead>
    <tbody>
        <tr><td>Lista de Eleitores (padrão)</td><td>Tela <strong>Excluídos</strong>, com motivo e autor</td></tr>
        <tr><td>Dashboard e contagens</td><td><strong>Relatório de Exclusões</strong></td></tr>
        <tr><td>Exportação CSV e metas</td><td><strong>Ficha do eleitor</strong> (histórico e ligações)</td></tr>
        <tr><td>Limite de <?= LIMITE_ELEITORES_LIDERANCA ?> do fiscal</td><td><strong>Comparativo de pesquisas</strong></td></tr>
        <tr><td>Relatórios operacionais</td><td>Lista de Eleitores com <strong>"Mostrar excluídos"</strong> marcado</td></tr>
    </tbody>
</table>
</div>
