<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/views/relatorios/tse-retorno.php
 * --------------------------------------------------------------
 * O que o atalho "Preencher no TSE" LEU na tela do TSE, formatado, para a
 * pessoa conferir e confirmar. Aba pequena: abre, confirma, fecha - e a
 * ficha completa atras se atualiza sozinha.
 *
 * A tela nunca grava sozinha: a leitura de uma pagina de terceiro erra, e
 * conferencia no TSE e prestacao de contas. Quem assina e a pessoa.
 *
 * Variaveis: $usuario, $eleitor, $situacao, $bio, $obs
 * --------------------------------------------------------------
 */
$csrf   = $_SESSION['_csrf'] ?? '';
$lido   = $lido ?? '';
$sitTse = situacoes_tse();
$sitBio = situacoes_biometria();
$info   = $situacao !== '' ? ($sitTse[$situacao] ?? null) : null;
?>
<h1 class="al-page-title">
    <i class="fa-solid fa-file-import" style="color:var(--cor-primaria)"></i>
    Retorno do TSE
</h1>

<?php if (!$eleitor): ?>
    <div class="al-card">
        <p><strong>Não achei esse cadastro</strong> — ou ele não é seu para conferir.</p>
        <p class="text-mute small">
            Volte para a ficha completa e clique em <strong>Consultar no TSE</strong> na
            linha da pessoa antes de usar o atalho.
        </p>
        <a href="<?= BASE_URL ?>/relatorios/ficha-completa" class="btn-al btn-al-outline btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Ficha completa
        </a>
    </div>
<?php else: ?>

<div class="al-card" style="border-left:6px solid <?= $info ? Controller::e($info['cor']) : '#8a8a8a' ?>; max-width:640px;">
    <div class="al-card-header">
        <h2 class="al-card-title" style="margin:0;">
            <?= Controller::e($eleitor['nome']) ?>
        </h2>
    </div>

    <p class="text-mute small" style="margin-top:-.3rem;">
        Título <strong><?= Controller::e($eleitor['numero_titulo'] ?: '—') ?></strong>
        &middot; cadastro: zona <strong><?= Controller::e((string)$eleitor['zona_eleitoral']) ?></strong>,
        seção <strong><?= Controller::e((string)$eleitor['secao']) ?></strong>
    </p>

    <?php if ($situacao === '' && $bio === ''): ?>
        <p style="margin:.6rem 0;">
            <i class="fa-solid fa-triangle-exclamation" style="color:#F0A202"></i>
            <strong>Não entendi a tela do TSE.</strong> Marque você mesmo abaixo o que
            apareceu lá — nada foi gravado ainda.
        </p>
        <?php if (!empty($lido)): ?>
            <details class="text-mute small" style="margin:.2rem 0 .6rem;">
                <summary>Ver o que o atalho leu na tela</summary>
                <p style="background:#f6f6f6; padding:.5rem; border-radius:6px; margin:.4rem 0 0;">
                    <?= Controller::e($lido) ?>
                </p>
            </details>
        <?php endif; ?>
    <?php else: ?>
        <p style="margin:.6rem 0;">
            <i class="fa-solid fa-eye"></i> Foi isto que o atalho <strong>leu</strong> na
            tela do TSE. Confira antes de confirmar:
        </p>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/relatorios/tse-retorno" id="tse-retorno-form">
        <input type="hidden" name="_csrf" value="<?= Controller::e($csrf) ?>">
        <input type="hidden" name="id" value="<?= (int)$eleitor['id'] ?>">

        <label class="al-label-forte" for="tse_situacao">Situação do título</label>
        <select name="tse_situacao" id="tse_situacao" class="al-input" required>
            <option value="">— escolha —</option>
            <?php foreach ($sitTse as $k => $s): ?>
                <option value="<?= Controller::e($k) ?>" <?= $k === $situacao ? 'selected' : '' ?>>
                    <?= Controller::e($s['rotulo']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label class="al-label-forte" for="bio" style="margin-top:.7rem;">Biometria</label>
        <select name="bio" id="bio" class="al-input">
            <option value="">— não mexer —</option>
            <?php foreach ($sitBio as $k => $b): ?>
                <option value="<?= Controller::e($k) ?>" <?= $k === $bio ? 'selected' : '' ?>>
                    <?= Controller::e(is_array($b) ? ($b['rotulo'] ?? $k) : (string)$b) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label class="al-label-forte" for="tse_observacao" style="margin-top:.7rem;">Observação</label>
        <input type="text" name="tse_observacao" id="tse_observacao" class="al-input"
               maxlength="255" value="<?= Controller::e($obs) ?>">

        <div class="flex gap-1" style="margin-top:1rem; flex-wrap:wrap;">
            <button type="submit" class="btn-al btn-al-primary">
                <i class="fa-solid fa-check"></i> Confirmar e gravar
            </button>
            <a href="<?= BASE_URL ?>/relatorios/ficha-completa" class="btn-al btn-al-outline">
                Cancelar
            </a>
        </div>
    </form>
</div>

<script>
/* PADRAO AJAX PROGRESSIVO: com JS a aba grava, avisa a ficha completa que
   ficou aberta atras e se fecha. Sem JS, o form acima POSTa normalmente e
   volta para a ficha - o caminho continua inteiro. */
(function () {
    'use strict';
    var form = document.getElementById('tse-retorno-form');
    if (!form) return;

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var btn = form.querySelector('button[type=submit]');
        btn.disabled = true;

        fetch(form.action + '?ajax=1', {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (!d.ok) { alert(d.msg || 'Não consegui gravar.'); btn.disabled = false; return; }

            /* A ficha completa ja se atualiza sozinha a cada 15s; o aviso
               abaixo so adianta o relogio para a linha mudar na hora. */
            try {
                localStorage.setItem('fc_tse_atualizado', String(d.id) + ':' + Date.now());
                if (window.opener && !window.opener.closed) window.opener.focus();
            } catch (e) {}

            btn.innerHTML = '<i class="fa-solid fa-check"></i> Gravado';
            setTimeout(function () { window.close(); }, 700);
        })
        .catch(function () {
            btn.disabled = false;
            alert('Falha de conexão. Tente de novo.');
        });
    });
})();
</script>

<?php endif; ?>
