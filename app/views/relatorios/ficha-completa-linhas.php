<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Linhas da ficha completa. Renderizada na primeira carga E devolvida sozinha
 * no "carregar mais" (AJAX) - por isso vive num arquivo separado: a tela e o
 * bloco seguinte usam exatamente o mesmo HTML.
 * Variaveis: $usuario, $linhas
 */
$csrf     = $_SESSION['_csrf'] ?? '';
$sitTse   = situacoes_tse();
// Para onde volta quem esta SEM JavaScript depois de marcar: a mesma tela,
// com os mesmos filtros. 'ajax' fica de fora de proposito - senao o retorno
// seria um JSON na cara do usuario.
parse_str((string)($_SERVER['QUERY_STRING'] ?? ''), $qsVoltar);
unset($qsVoltar['ajax']);
$voltar = '/relatorios/ficha-completa' . ($qsVoltar ? '?' . http_build_query($qsVoltar) : '');
// Os rotulos vem do controller (colunasFichaCompleta), NUNCA copiados para
// ca: as posicoes do array sao usadas por indice logo abaixo, e uma lista
// duplicada fatalmente sai de sincronia quando uma coluna nova entra no meio.
$colunas = $colunas ?? [];

// Posicoes usadas por nome, para o dia em que a ordem mudar de novo.
$COL = array_flip($colunas);
?>
<?php foreach ($linhas as $l):
    $id     = (int)$l[$COL['ID']];
    $atual  = $l['_tse'] ?? null;
    $cor    = $atual ? ($sitTse[$atual]['cor'] ?? '#666') : '#8a8a8a';
    $icone  = $atual ? ($sitTse[$atual]['icone'] ?? 'fa-circle') : 'fa-clock';
?>
<tr id="fc-<?= $id ?>" class="fc-linha" data-id="<?= $id ?>" data-tse="<?= Controller::e((string)$atual) ?>" data-bio="<?= Controller::e((string)($l['_bio'] ?? '')) ?>">
    <!-- ===== CONFERENCIA NO TSE ===== -->
    <td class="fc-conf" data-rot="Conferência no TSE">
        <span class="fc-badge" style="background:<?= $cor ?>">
            <i class="fa-solid <?= $icone ?>"></i> <?= Controller::e($l[$COL['Conferencia TSE']]) ?>
        </span>
        <?php if ($l[$COL['Conferido em']] !== ''): ?>
            <span class="fc-quando"><?= Controller::e($l[$COL['Conferido em']]) ?><?= $l[$COL['Conferido por']] !== '' ? ' &middot; ' . Controller::e($l[$COL['Conferido por']]) : '' ?></span>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/eleitores/tse" class="fc-form">
            <input type="hidden" name="_csrf" value="<?= Controller::e($csrf) ?>">
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="voltar" value="<?= Controller::e($voltar) ?>">
            <div class="fc-acoes">
                <?php /* Nome diferente do select de propósito: os dois vivem no
                        mesmo form e o navegador enviaria os dois campos. */ ?>
                <button type="submit" name="tse_confere" value="ok"
                        class="fc-btn fc-btn-ok" title="Marcar que o titulo confere no TSE">
                    <i class="fa-solid fa-check"></i> Confere
                </button>
                <select name="tse_situacao" class="fc-select" aria-label="Outro resultado da consulta">
                    <option value="">Outro resultado…</option>
                    <?php foreach ($sitTse as $cod => $s): if ($cod === 'ok') continue; ?>
                        <option value="<?= $cod ?>" <?= $atual === $cod ? 'selected' : '' ?>><?= Controller::e($s['rotulo']) ?></option>
                    <?php endforeach; ?>
                    <?php if ($atual): ?><option value="__limpar">↺ Voltar para pendente</option><?php endif; ?>
                </select>
                <button type="submit" class="fc-btn fc-btn-sem-js">Salvar</button>
            </div>
        </form>

        <?php /* BIOMETRIA em formulario proprio: a consulta do TSE mostra as
                duas coisas, mas elas sao independentes (titulo regular +
                biometria pendente e o caso mais comum). Separado assim, uma
                marcacao nunca apaga a outra. */
              $bio = $l['_bio'] ?? null; ?>
        <form method="post" action="<?= BASE_URL ?>/eleitores/biometria" class="fc-form fc-form-bio">
            <input type="hidden" name="_csrf" value="<?= Controller::e($csrf) ?>">
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="voltar" value="<?= Controller::e($voltar) ?>">
            <div class="fc-acoes">
                <button type="submit" name="bio" value="<?= $bio === 'falta' ? '__limpar' : 'falta' ?>"
                        class="fc-btn fc-btn-bio <?= $bio === 'falta' ? 'ativo' : '' ?>"
                        data-bio="<?= Controller::e((string)$bio) ?>"
                        title="<?= $bio === 'falta'
                                ? 'Desmarcar: a biometria nao esta mais pendente'
                                : 'Marcar que falta fazer a biometria' ?>">
                    <i class="fa-solid fa-fingerprint"></i>
                    <span class="fc-bio-txt"><?= $bio === 'falta' ? 'Falta biometria' : 'Falta biometria?' ?></span>
                </button>
            </div>
        </form>
    </td>

    <!-- ===== O QUE A EQUIPE USA PARA CONSULTAR =====
         O data-rot e o rotulo que aparece no CELULAR: no telefone a tabela
         vira cartao (uma pessoa por bloco) e cada campo mostra o proprio
         nome, porque nao existe cabecalho de coluna a vista. -->
    <td class="fc-nome" data-rot="Nome">
        <?= Controller::e($l[$COL['Nome']]) ?>
        <?php /* PRE-CONFERENCIA: o que o sistema ja sabe sem consultar o TSE.
                Serve de fila de prioridade - linha com alerta e a que vale a
                pena consultar (e quase sempre erro de digitacao nosso). */ ?>
        <?php if (!empty($l['_alertas'])): ?>
            <span class="fc-alertas">
                <?php foreach ($l['_alertas'] as $a): ?>
                    <span class="fc-alerta" style="color:<?= $a['cor'] ?>; border-color:<?= $a['cor'] ?>;"
                          title="<?= Controller::e($a['ajuda']) ?>">
                        <i class="fa-solid fa-triangle-exclamation"></i> <?= Controller::e($a['texto']) ?>
                    </span>
                <?php endforeach; ?>
            </span>
        <?php endif; ?>
    </td>
    <td data-rot="Nº do título">
        <?php if ($l[$COL['Numero do titulo']] !== ''): ?>
            <span class="fc-titulo" id="tit-<?= $id ?>"><?= Controller::e($l[$COL['Numero do titulo']]) ?></span>
            <button type="button" class="fc-btn fc-btn-copiar" data-copiar="<?= Controller::e($l[$COL['Numero do titulo']]) ?>"
                    title="Copiar o numero do titulo">
                <i class="fa-regular fa-copy"></i> <span class="fc-so-mobile">Copiar</span>
            </button>
            <?php /* O TSE nao aceita o titulo pela URL (o autoatendimento e um
                    aplicativo com validacao propria). Entao o botao faz o
                    caminho mais curto possivel: copia o numero E abre o site
                    ja na aba certa - a pessoa so cola. */ ?>
            <button type="button" class="fc-btn fc-btn-tse" data-copiar="<?= Controller::e($l[$COL['Numero do titulo']]) ?>"
                    data-tse-url="<?= Controller::e(TSE_CONSULTA_URL) ?>"
                    data-id="<?= $id ?>"
                    data-nome="<?= Controller::e($l[$COL['Nome']]) ?>"
                    data-zona="<?= Controller::e($l[$COL['Zona']]) ?>"
                    data-secao="<?= Controller::e($l[$COL['Secao']]) ?>"
                    title="Copia o titulo e abre o site do TSE para colar">
                <i class="fa-solid fa-up-right-from-square"></i> Consultar no TSE
            </button>
        <?php else: ?>
            <span class="fc-vazio">sem título</span>
        <?php endif; ?>
    </td>
    <td class="text-center" data-rot="Zona"><?= Controller::e($l[$COL['Zona']]) ?></td>
    <td class="text-center" data-rot="Seção"><?= Controller::e($l[$COL['Secao']]) ?></td>
    <td data-rot="Telefone">
        <?php if (trim($l[$COL['Telefone 1']]) !== ''): ?>
            <a href="tel:<?= Controller::e(preg_replace('/\D+/', '', $l[$COL['Telefone 1']])) ?>"><?= Controller::e($l[$COL['Telefone 1']]) ?></a>
        <?php endif; ?>
    </td>
    <td data-rot="Fiscal"><?= Controller::e($l[$COL['Fiscal']]) ?></td>
    <td class="fc-tudo" data-rot="Ficha">
        <details>
            <summary>ver tudo</summary>
            <div class="fc-detalhe">
                <?php foreach ($colunas as $i => $c):
                    $v = (string)($l[$i] ?? '');
                    if ($v === '') continue; ?>
                    <div><span><?= Controller::e($c) ?>:</span> <?= Controller::e($v) ?></div>
                <?php endforeach; ?>
            </div>
        </details>
    </td>
</tr>
<?php endforeach; ?>
