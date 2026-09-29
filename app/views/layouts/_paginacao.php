<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Partial: rodape de paginacao reutilizavel.
 * Espera as variaveis $pg (array com keys: pagina, por_pagina, total, total_paginas)
 * e $pgQuery (array de filtros atuais para preservar querystring).
 *
 * Uso:
 *   <?php $pg = $paginacao; $pgQuery = $filtros; include VIEW_PATH . '/layouts/_paginacao.php'; ?>
 */
if (empty($pg) || (int)($pg['total'] ?? 0) === 0) return;

$pgAtual   = max(1, (int)$pg['pagina']);
$pgTotal   = max(1, (int)$pg['total_paginas']);
$total     = (int)$pg['total'];
$porPag    = (int)$pg['por_pagina'];
$inicio    = $total > 0 ? (($pgAtual - 1) * $porPag) + 1 : 0;
$fim       = min($pgAtual * $porPag, $total);
$base      = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');

// PADRAO AJAX: quem inclui este partial pode definir $pgAjaxAlvo (ex.:
// '#lista-eleitores'). Com isso os links de pagina trocam so a lista,
// sem recarregar. Sem a variavel, a paginacao funciona do jeito classico.
$pgAjax = !empty($pgAjaxAlvo)
    ? ' data-ajax-lista="' . htmlspecialchars($pgAjaxAlvo, ENT_QUOTES) . '"'
    : '';

$mkUrl = function (int $p, ?int $per = null) use ($base, $pgQuery, $porPag) {
    $q = array_filter($pgQuery, function ($v) { return $v !== '' && $v !== null; });
    $q['page']     = $p;
    $q['per_page'] = $per ?? $porPag;
    return $base . '?' . http_build_query($q);
};

// Sequencia "janela" de paginas (1 ... atual-2,-1,0,+1,+2 ... ultima)
$paginas = [];
$janela  = 2;
$ini = max(1, $pgAtual - $janela);
$end = min($pgTotal, $pgAtual + $janela);
if ($ini > 1) {
    $paginas[] = 1;
    if ($ini > 2) $paginas[] = '...';
}
for ($p = $ini; $p <= $end; $p++) $paginas[] = $p;
if ($end < $pgTotal) {
    if ($end < $pgTotal - 1) $paginas[] = '...';
    $paginas[] = $pgTotal;
}
?>
<div class="al-pag">
    <div class="al-pag-info">
        Mostrando <strong><?= number_format($inicio, 0, ',', '.') ?>-<?= number_format($fim, 0, ',', '.') ?></strong>
        de <strong><?= number_format($total, 0, ',', '.') ?></strong>
    </div>

    <nav class="al-pag-nav" aria-label="Paginacao">
        <a href="<?= $pgAtual > 1 ? htmlspecialchars($mkUrl($pgAtual - 1)) : '#' ?>"
           class="al-pag-btn <?= $pgAtual <= 1 ? 'is-disabled' : '' ?>"<?= $pgAtual > 1 ? $pgAjax : '' ?>
           rel="prev">&laquo; Anterior</a>

        <?php foreach ($paginas as $p):
            if ($p === '...') { echo '<span class="al-pag-elip">&hellip;</span>'; continue; }
            $ativa = ((int)$p === $pgAtual); ?>
            <a href="<?= $ativa ? '#' : htmlspecialchars($mkUrl((int)$p)) ?>"
               class="al-pag-btn <?= $ativa ? 'is-active' : '' ?>"<?= $ativa ? '' : $pgAjax ?>
               <?= $ativa ? 'aria-current="page"' : '' ?>><?= (int)$p ?></a>
        <?php endforeach; ?>

        <a href="<?= $pgAtual < $pgTotal ? htmlspecialchars($mkUrl($pgAtual + 1)) : '#' ?>"
           class="al-pag-btn <?= $pgAtual >= $pgTotal ? 'is-disabled' : '' ?>"<?= $pgAtual < $pgTotal ? $pgAjax : '' ?>
           rel="next">Proxima &raquo;</a>
    </nav>

    <div class="al-pag-perpage">
        <label for="al-perpage">Por pagina:</label>
        <select id="al-perpage" class="al-select" data-pg-alvo="<?= htmlspecialchars($pgAjaxAlvo ?? '', ENT_QUOTES) ?>"
                onchange="if (this.dataset.pgAlvo && window.alCarregarLista) { window.alCarregarLista(this.value, this.dataset.pgAlvo); } else { location.href = this.value; }">
            <?php foreach ([25, 50, 100, 200] as $opt): ?>
                <option value="<?= htmlspecialchars($mkUrl(1, $opt)) ?>"
                    <?= $porPag === $opt ? 'selected' : '' ?>><?= $opt ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>
