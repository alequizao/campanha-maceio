<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Relatorio "Contatos dos Fiscais".
 * Agenda telefonica dos fiscais de um coordenador, para a equipe ligar.
 * Variaveis: $usuario, $grupos, $delegados, $delegado_id, $coordenador_nome,
 *            $incluir_inativos, $total_fiscais, $sem_telefone, $gerado_em
 */

/** Digitos com DDI 55, para wa.me */
$telWa = function ($tel) {
    $d = preg_replace('/\D+/', '', (string)$tel);
    if ($d === '') return '';
    if (strlen($d) <= 11) $d = '55' . $d;
    return $d;
};

$qs = function (array $extra) use ($delegado_id, $incluir_inativos, $sem_eleitores) {
    $base = [
        'delegado_id'   => $delegado_id ?: '',
        'inativos'      => $incluir_inativos ? '1' : '',
        'sem_eleitores' => !empty($sem_eleitores) ? '1' : '',
    ];
    return http_build_query(array_filter(array_merge($base, $extra), fn($v) => $v !== '' && $v !== null));
};
/* PADRAO AJAX: com $ajax_parcial sai so o resultado (resumo + listas). */
$parcial = !empty($ajax_parcial);
if (!$parcial):
?>
<div class="flex-between" style="flex-wrap:wrap; gap:.5rem;">
    <h1 class="al-page-title">
        <i class="fa-solid fa-address-book" style="color:var(--cor-primaria)"></i>
        Contatos dos Fiscais
    </h1>
    <div class="flex gap-1 no-print" style="align-items:center; flex-wrap:wrap;">
        <label class="small" style="display:flex; align-items:center; gap:.4rem; cursor:pointer;"
               title="Marcada, esconde a coluna Eleitores da tela, da impressao e das exportacoes">
            <input type="checkbox" id="chk-ocultar-eleitores" <?= !empty($sem_eleitores) ? 'checked' : '' ?>>
            Ocultar eleitores
        </label>
        <a href="<?= BASE_URL ?>/relatorios" class="btn-al btn-al-outline btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Relatórios
        </a>
        <a href="<?= BASE_URL ?>/relatorios/contatos-fiscais?<?= $qs(['formato' => 'pdf']) ?>"
           target="_blank" class="btn-al btn-al-secondary btn-sm">
            <i class="fa-solid fa-file-pdf"></i> PDF
        </a>
        <a href="<?= BASE_URL ?>/relatorios/contatos-fiscais?<?= $qs(['formato' => 'excel']) ?>"
           class="btn-al btn-al-outline btn-sm">
            <i class="fa-solid fa-file-excel"></i> Excel
        </a>
        <a href="<?= BASE_URL ?>/relatorios/contatos-fiscais?<?= $qs(['formato' => 'csv']) ?>"
           class="btn-al btn-al-outline btn-sm">
            <i class="fa-solid fa-file-csv"></i> CSV
        </a>
    </div>
</div>
<p class="text-mute small" style="margin-top:-.5rem;">
    Gerado em <?= Controller::e($gerado_em) ?>
    <?php if ($coordenador_nome !== ''): ?>
        &middot; <strong>Coordenador:</strong> <?= Controller::e($coordenador_nome) ?>
    <?php else: ?>
        &middot; <strong>Todos os coordenadores</strong>
    <?php endif; ?>
    <?php if ($incluir_inativos): ?> &middot; incluindo fiscais inativos<?php endif; ?>
</p>

<?php if ($usuario['tipo'] !== 'coordenador'): ?>
<!-- ===== FILTRO ===== -->
<div class="al-card no-print">
    <form method="get" action="<?= BASE_URL ?>/relatorios/contatos-fiscais" class="al-form-row" style="align-items:end;"
          data-ajax data-ajax-lista="#lista-contatos">
        <input type="hidden" name="sem_eleitores" id="inp-sem-eleitores"
               value="<?= !empty($sem_eleitores) ? '1' : '' ?>">
        <div class="al-form-group">
            <label>Coordenador</label>
            <select name="delegado_id" class="al-select" data-ajax-auto>
                <option value="">Todos os coordenadores</option>
                <?php foreach ($delegados as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= (int)$delegado_id === (int)$d['id'] ? 'selected' : '' ?>>
                        <?= Controller::e($d['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="al-form-group" style="flex:0 0 auto;">
            <label>Situação</label>
            <label class="small" style="display:flex; align-items:center; gap:.4rem; height:38px;">
                <input type="checkbox" name="inativos" value="1" <?= $incluir_inativos ? 'checked' : '' ?>>
                Incluir inativos
            </label>
        </div>
        <div class="al-form-group" style="flex:0 0 auto;">
            <label>&nbsp;</label>
            <button type="submit" class="btn-al btn-al-primary"><i class="fa-solid fa-filter"></i> Filtrar</button>
        </div>
        <div class="al-form-group" style="flex:0 0 auto;">
            <label>&nbsp;</label>
            <a href="<?= BASE_URL ?>/relatorios/contatos-fiscais" class="btn-al btn-al-outline">Limpar</a>
        </div>
    </form>
    <p class="text-mute small" style="margin:.6rem 0 0;">
        Selecione o coordenador para receber a lista com <strong>todos os fiscais dele e os telefones</strong>,
        pronta para a equipe entrar em contato. Clique no número para ligar ou abrir o WhatsApp.
    </p>
</div>
<?php endif; ?>
<?php endif; /* fim do cabecalho + filtro */ ?>

<?php if (!$parcial): ?><div id="lista-contatos" data-lista-alvo><?php endif; ?>
<!-- ===== RESUMO ===== -->
<div class="al-stats-grid">
    <div class="al-stat">
        <div class="label">Fiscais na lista</div>
        <div class="value"><?= (int)$total_fiscais ?></div>
    </div>
    <div class="al-stat">
        <div class="label">Coordenadores</div>
        <div class="value"><?= count($grupos) ?></div>
    </div>
    <div class="al-stat <?= $sem_telefone > 0 ? 'warning' : 'success' ?>">
        <div class="label">Sem telefone</div>
        <div class="value"><?= (int)$sem_telefone ?></div>
    </div>
    <div class="al-stat <?= $com_repetido > 0 ? 'danger' : 'success' ?>">
        <div class="label">Com telefone repetido</div>
        <div class="value"><?= (int)$com_repetido ?></div>
    </div>
</div>

<?php if (!empty($repetidos)): ?>
<!-- ===== TELEFONES REPETIDOS ===== -->
<div class="al-card" style="border-left:5px solid var(--al-vermelho);">
    <div class="al-card-header" style="display:flex; align-items:center; gap:.6rem; flex-wrap:wrap;">
        <h2 class="al-card-title" style="color:var(--al-vermelho); margin:0;">
            <i class="fa-solid fa-triangle-exclamation"></i> Telefones repetidos
        </h2>
        <span class="small text-mute" style="margin-left:auto;">
            <?= count($repetidos) ?> número(s) usados por mais de um fiscal
        </span>
    </div>
    <p class="text-mute small" style="margin-top:0;">
        Conferido em <strong>toda a base de fiscais</strong> (não só neste filtro), então aparecem
        aqui inclusive fiscais de outros coordenadores. O mesmo número em dois cadastros costuma
        ser erro de digitação, cadastro duplicado da mesma pessoa ou parente informando o telefone
        de outro. Números digitados com e sem o nono dígito contam como iguais.
    </p>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th style="width:22%;">Telefone</th>
                    <th>Fiscais que usam este número</th>
                    <th style="text-align:center; width:80px;">Qtd.</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($repetidos as $grupoTel): ?>
                <tr>
                    <td><strong><?= Controller::e($grupoTel[0]['telefone']) ?></strong></td>
                    <td>
                        <?php foreach ($grupoTel as $o): ?>
                            <div>
                                <?= Controller::e($o['nome']) ?>
                                <span class="text-mute small">— <?= Controller::e($o['coordenador']) ?></span>
                                <?php if ((int)$o['ativo'] !== 1): ?>
                                    <span class="badge badge-danger">inativo</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </td>
                    <td style="text-align:center;"><strong><?= count($grupoTel) ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if (empty($grupos)): ?>
    <div class="al-card">
        <p class="text-mute" style="margin:0;">Nenhum fiscal encontrado para este filtro.</p>
    </div>
<?php endif; ?>

<?php foreach ($grupos as $g): ?>
<div class="al-card">
    <div class="al-card-header" style="display:flex; align-items:center; gap:.6rem; flex-wrap:wrap;">
        <h2 class="al-card-title" style="margin:0;">
            <i class="fa-solid fa-user-tie" style="color:var(--cor-primaria)"></i>
            <?= Controller::e($g['coordenador_nome']) ?>
        </h2>
        <?php if (!empty($g['coordenador_telefone'])): ?>
            <span class="small text-mute">
                Coord.: <a href="tel:<?= preg_replace('/\D+/', '', $g['coordenador_telefone']) ?>"><?= Controller::e($g['coordenador_telefone']) ?></a>
            </span>
        <?php endif; ?>
        <span class="small text-mute" style="margin-left:auto;">
            <?= count($g['fiscais']) ?> fiscal(is)
        </span>
    </div>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th style="width:34px;">#</th>
                    <th>Fiscal</th>
                    <th style="width:22%;">Telefone</th>
                    <th>Bairro / Cidade</th>
                    <th class="col-eleitores" style="text-align:center; width:90px;">Eleitores</th>
                    <th style="width:120px;" class="no-print">Contato</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($g['fiscais'] as $i => $f): ?>
                <?php $tel = trim((string)$f['telefone']); ?>
                <tr>
                    <td class="text-mute small"><?= $i + 1 ?></td>
                    <td>
                        <strong><?= Controller::e($f['nome']) ?></strong>
                        <?php if ((int)$f['ativo'] !== 1): ?>
                            <span class="badge badge-danger" style="margin-left:.35rem;">inativo</span>
                        <?php endif; ?>
                        <?php if (!empty($f['email'])): ?>
                            <div class="text-mute small"><?= Controller::e($f['email']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($tel !== ''): ?>
                            <a href="tel:<?= preg_replace('/\D+/', '', $tel) ?>"><strong><?= Controller::e($tel) ?></strong></a>
                            <?php if (!empty($f['tel_repetido'])): ?>
                                <span class="badge badge-danger" title="Este número aparece em mais de um cadastro de fiscal">
                                    <i class="fa-solid fa-triangle-exclamation"></i> repetido
                                </span>
                                <div class="text-mute small" style="margin-top:.2rem;">
                                    também em:
                                    <?= Controller::e(implode(', ', array_map(
                                        fn($o) => $o['nome'] . ' (' . $o['coordenador'] . ')',
                                        $f['tel_iguais']
                                    ))) ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($f['tel_do_coord'])): ?>
                                <div class="text-mute small">mesmo número do coordenador</div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-mute">— sem telefone —</span>
                        <?php endif; ?>
                    </td>
                    <td class="small">
                        <?= Controller::e(trim(($f['bairro'] ?? '') . ' / ' . ($f['cidade'] ?? ''), ' /')) ?: '-' ?>
                    </td>
                    <?php /* v2.5: a contagem passou a ser da BASE VIVA. Quando o
                            fiscal tem gente excluida, mostramos embaixo - e o sinal
                            de que a lista dele precisa de atencao. */ ?>
                    <td class="col-eleitores" style="text-align:center;">
                        <?= (int)$f['qtd_eleitores'] ?>
                        <?php if (!empty($f['qtd_excluidos'])): ?>
                            <div class="small" style="color:#C8102E;"
                                 title="Eleitores deste fiscal que sairam da base">
                                −<?= (int)$f['qtd_excluidos'] ?> excl.
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="no-print">
                        <?php if ($tel !== ''): ?>
                            <a class="btn-al btn-al-outline btn-sm" target="_blank" rel="noopener"
                               href="https://wa.me/<?= Controller::e($telWa($tel)) ?>">
                                <i class="fa-brands fa-whatsapp"></i> WhatsApp
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endforeach; ?>
<?php if (!$parcial): ?></div><?php endif; ?>

<?php if (!$parcial): ?>
<style>
/* Coluna Eleitores escondida pela caixa de selecao (vale tambem na impressao) */
html.sem-eleitores .col-eleitores { display: none !important; }
</style>
<script>
/* Ocultar/exibir a coluna "Eleitores" sem recarregar a pagina.
   A classe fica no <html>, entao continua valendo depois do filtro AJAX.
   O estado tambem vai na querystring, para PDF/Excel/CSV sairem iguais. */
(function () {
    var chk = document.getElementById('chk-ocultar-eleitores');
    if (!chk) return;
    var LS = 'relContatosFiscaisSemEleitores';

    function links() {
        return document.querySelectorAll('a[href*="/relatorios/contatos-fiscais"]');
    }
    function aplicar(oculto, salvar) {
        document.documentElement.classList.toggle('sem-eleitores', oculto);
        var inp = document.getElementById('inp-sem-eleitores');
        if (inp) inp.value = oculto ? '1' : '';
        links().forEach(function (a) {
            try {
                var u = new URL(a.href, window.location.origin);
                if (!u.searchParams.has('formato') && !u.searchParams.has('csv')) return;
                if (oculto) u.searchParams.set('sem_eleitores', '1');
                else u.searchParams.delete('sem_eleitores');
                a.href = u.toString();
            } catch (e) {}
        });
        if (salvar) {
            try { localStorage.setItem(LS, oculto ? '1' : '0'); } catch (e) {}
        }
    }

    // Sem parametro na URL, vale a ultima escolha do usuario
    var url = new URL(window.location.href);
    if (!url.searchParams.has('sem_eleitores')) {
        try { if (localStorage.getItem(LS) === '1') chk.checked = true; } catch (e) {}
    }
    aplicar(chk.checked, false);
    chk.addEventListener('change', function () { aplicar(chk.checked, true); });
})();
</script>
<?php endif; ?>
