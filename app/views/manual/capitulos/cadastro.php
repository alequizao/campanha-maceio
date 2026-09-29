<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<h3>Como cadastrar</h3>
<ol class="man-passos">
    <li>Vá em <strong>Eleitores</strong> e clique em <strong>+ Novo Eleitor</strong>.</li>
    <li>Preencha <strong>nome</strong>, <strong>telefone</strong>,
        <strong>número do título</strong>, <strong>zona</strong> e <strong>seção</strong>.
        Esses cinco são obrigatórios.</li>
    <li>Ao digitar zona e seção, o sistema consulta a base do TSE e preenche sozinho o
        <em>município</em> e o <em>local de votação</em>. Se aparecer erro, confira os
        números no e-Título — quase sempre é dígito trocado.</li>
    <li>Marque <strong>Estadual</strong> e <strong>Federal</strong> conforme a pessoa
        se comprometer.</li>
    <li>Salve.</li>
</ol>

<h3>As regras que o sistema aplica sozinho</h3>

<div class="man-tabela-wrap">
<table class="al-table man-tabela">
    <thead><tr><th>Regra</th><th>O que acontece</th></tr></thead>
    <tbody>
        <tr>
            <td class="fw-bold">Limite de <?= LIMITE_ELEITORES_LIDERANCA ?> por fiscal</td>
            <td>Cada fiscal pode ter até <?= LIMITE_ELEITORES_LIDERANCA ?> eleitores
                <strong>ativos</strong>. Excluído não ocupa vaga.</td>
        </tr>
        <tr>
            <td class="fw-bold">Título não repete</td>
            <td>Cada título de eleitor só existe uma vez na base. Isso vale
                <strong>inclusive contra os excluídos</strong> — é o que impede
                recadastrar quem já saiu.</td>
        </tr>
        <tr>
            <td class="fw-bold">Telefone pode repetir</td>
            <td>Famílias dividem o mesmo celular. O sistema apenas <strong>avisa</strong>
                em amarelo e deixa salvar.</td>
        </tr>
        <tr>
            <td class="fw-bold">Lista de bloqueio</td>
            <td>Se a pessoa saiu por motivo definitivo, o cadastro é
                <strong>recusado</strong>, com a explicação na tela.</td>
        </tr>
        <tr>
            <td class="fw-bold">Zona e seção têm que existir</td>
            <td>São conferidas contra a base do TSE de Alagoas.</td>
        </tr>
    </tbody>
</table>
</div>

<?php ilustracao('limite_25'); ?>

<div class="man-nota">
    <strong>"Minha lista está cheia e eu tenho mais gente para cadastrar."</strong>
    Antes de pedir aumento de limite, olhe a sua lista: número que não existe e quem
    nunca atende deveriam ter saído. Exclua com o motivo certo e as vagas se abrem
    sozinhas — sem perder o histórico do que você já tinha feito.
</div>
