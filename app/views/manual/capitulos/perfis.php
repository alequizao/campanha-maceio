<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<p class="man-lead">
    Cada pessoa enxerga apenas o que está abaixo dela. Isso não é desconfiança:
    é o que evita que um fiscal mexa, sem querer, na lista de outro.
</p>

<?php ilustracao('hierarquia'); ?>

<div class="man-tabela-wrap">
<table class="al-table man-tabela">
    <thead>
        <tr><th>Perfil</th><th>O que enxerga</th><th>O que pode fazer</th></tr>
    </thead>
    <tbody>
        <tr>
            <td class="fw-bold">Fiscal</td>
            <td>Apenas os eleitores que ele mesmo cadastrou.</td>
            <td>Cadastrar (até <?= LIMITE_ELEITORES_LIDERANCA ?> ativos), editar os seus,
                ligar e registrar o resultado, e excluir da própria lista informando o motivo.</td>
        </tr>
        <tr>
            <td class="fw-bold">Coordenador</td>
            <td>Todos os fiscais da equipe dele e os eleitores desses fiscais.</td>
            <td>Tudo o que o fiscal faz, mais: cadastrar fiscais para a sua equipe,
                remanejar eleitores entre os seus fiscais e ver os relatórios da equipe.</td>
        </tr>
        <tr>
            <td class="fw-bold">Admin de eleitores</td>
            <td>Todos os eleitores, sem acesso à parte de equipe.</td>
            <td>Cadastrar, editar, excluir e remanejar eleitores. É o perfil de apoio
                administrativo, para quem só digita e organiza a base.</td>
        </tr>
        <tr>
            <td class="fw-bold">Supervisão</td>
            <td>Absolutamente tudo.</td>
            <td>Tudo o que está acima, mais o que só ela pode:
                <strong>reativar</strong> um excluído, <strong>liberar</strong> alguém da lista
                de bloqueio e <strong>trocar a rodada</strong> de pesquisa.</td>
        </tr>
        <tr>
            <td class="fw-bold">Master</td>
            <td>Tudo, mais as telas técnicas.</td>
            <td>Perfil do suporte/desenvolvedor. Além de tudo o que a supervisão faz,
                acessa a API e o histórico de versões.</td>
        </tr>
    </tbody>
</table>
</div>

<div class="man-nota">
    <strong>Se um botão não aparece para você, não é defeito.</strong>
    A verificação é feita no servidor, não só escondendo o botão na tela — então não
    adianta tentar chegar pela URL. Precisando da ação, peça a quem tem o perfil.
</div>
