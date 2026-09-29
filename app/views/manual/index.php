<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/**
 * app/views/manual/index.php
 * ---------------------------------------------------------------------------
 * MANUAL DO SISTEMA - filtrado por perfil.
 *
 * Os capitulos ja chegam aqui filtrados pelo ManualController: o que nao e do
 * perfil de quem esta lendo nem e renderizado. Isso e de proposito - nao
 * adianta esconder com CSS um texto que ensina a fazer algo que a pessoa nao
 * tem permissao para fazer.
 *
 * A busca no topo filtra os capitulos ja carregados, sem ir ao servidor.
 */
require_once VIEW_PATH . '/manual/_ilustracoes.php';
?>

<div class="man-topo">
    <div>
        <h1 class="al-page-title" style="margin:0;">Manual do sistema</h1>
        <p class="text-mute small" style="margin:.2rem 0 0;">
            <?= Controller::e(APP_NAME) ?> · versão <?= Controller::e(APP_VERSION) ?> ·
            conteúdo para o perfil <strong><?= Controller::e($perfil_rot) ?></strong>
        </p>
    </div>
    <div class="flex gap-1">
        <?php if (!empty($pode_simular)): ?>
        <form method="get" action="<?= BASE_URL ?>/manual" class="man-vercomo">
            <label for="ver-como" class="small text-mute">Ver como</label>
            <select name="ver_como" id="ver-como" class="al-select" onchange="this.form.submit()">
                <?php foreach ($perfis as $chave => $rot): ?>
                    <option value="<?= Controller::e($chave) ?>" <?= ($perfil === $chave ? 'selected' : '') ?>>
                        <?= Controller::e($rot) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="btn-al btn-al-outline btn-sm">Ver</button></noscript>
        </form>
        <?php endif; ?>
        <button type="button" class="btn-al btn-al-secondary btn-sm" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Imprimir
        </button>
    </div>
</div>

<?php if (!empty($simulando)): ?>
<div class="al-aviso-info">
    <i class="fa-solid fa-eye"></i>
    <div>
        Você está lendo o manual <strong>como <?= Controller::e($perfil_rot) ?></strong>.
        Isto muda apenas o texto exibido — suas permissões continuam as mesmas.
        <a href="<?= BASE_URL ?>/manual">Voltar ao meu manual</a>.
    </div>
</div>
<?php endif; ?>

<div class="al-aviso-info">
    <i class="fa-solid fa-circle-info"></i>
    <div>
        <strong>Este manual mostra apenas o que o seu perfil pode fazer.</strong>
        Se alguém da equipe descrever uma tela que você não encontra, provavelmente
        ela é de outro perfil — fale com a supervisão.
    </div>
</div>

<!-- ============ BUSCA + SUMARIO ============ -->
<div class="al-card man-sumario">
    <div class="al-card-header">
        <h2 class="al-card-title">Sumário</h2>
        <span class="small text-mute"><?= count($capitulos) ?> capítulos</span>
    </div>
    <input type="search" id="man-busca" class="al-input"
           placeholder="Buscar no manual (ex.: excluir, bloqueio, limite de 25)"
           aria-label="Buscar no manual">
    <ol class="man-indice">
        <?php foreach ($capitulos as $i => $c): ?>
            <li>
                <a href="#<?= Controller::e($c['id']) ?>">
                    <i class="fa-solid <?= Controller::e($c['icone']) ?>"></i>
                    <?= Controller::e($c['titulo']) ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ol>
</div>

<!-- ============ CAPITULOS ============ -->
<?php foreach ($capitulos as $c):
    $arquivo = VIEW_PATH . '/manual/capitulos/' . $c['arquivo'] . '.php';
?>
<section class="al-card man-cap" id="<?= Controller::e($c['id']) ?>"
         data-busca="<?= Controller::e(mb_strtolower($c['titulo'], 'UTF-8')) ?>">
    <div class="al-card-header">
        <h2 class="al-card-title">
            <i class="fa-solid <?= Controller::e($c['icone']) ?>"></i>
            <?= Controller::e($c['titulo']) ?>
        </h2>
        <a href="#" class="small text-mute man-topo-link">voltar ao topo</a>
    </div>
    <div class="man-corpo">
        <?php
        if (file_exists($arquivo)) {
            include $arquivo;
        } else {
            echo '<p class="text-mute">Capítulo em preparação.</p>';
        }
        ?>
    </div>
</section>
<?php endforeach; ?>

<p class="text-mute small text-center" style="margin:2rem 0;">
    Manual gerado em <?= Controller::e($gerado_em) ?> ·
    <?= Controller::e(APP_NAME) ?> <?= Controller::e(APP_VERSION) ?>
</p>

<script>
/* Busca no manual: filtra os capitulos ja carregados, sem ir ao servidor -
   o manual inteiro ja esta na pagina, entao ir ao servidor so atrasaria. */
(function () {
    var campo = document.getElementById('man-busca');
    if (!campo) return;
    var caps = Array.prototype.slice.call(document.querySelectorAll('.man-cap'));

    campo.addEventListener('input', function () {
        var t = campo.value.trim().toLowerCase();
        caps.forEach(function (cap) {
            if (t === '') { cap.hidden = false; return; }
            var texto = (cap.getAttribute('data-busca') + ' ' + cap.textContent).toLowerCase();
            cap.hidden = texto.indexOf(t) === -1;
        });
        var achou = caps.some(function (c) { return !c.hidden; });
        var vazio = document.getElementById('man-vazio');
        if (vazio) vazio.hidden = achou;
    });
})();
</script>
<p id="man-vazio" class="text-center text-mute" hidden style="padding:2rem;">
    Nada encontrado no manual com esse termo.
</p>
