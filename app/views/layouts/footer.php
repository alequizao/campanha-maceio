<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->

</main>

<footer style="text-align:center; padding:1.25rem 1rem; color:var(--cor-texto-sec); font-size:.82rem; border-top:.5px solid var(--cor-borda);">
    &copy; <?= date('Y') ?> &middot; <?= APP_NAME ?>
    <span style="display:inline-block; width:6px; height:6px; background:var(--cor-primaria); border-radius:50%; margin: 0 .35rem;"></span>
    v<?= APP_VERSION ?>
</footer>

<?php
/* ============ BARRA DE ABAS (so no celular) ============
   Estilo iOS: os 4 destinos mais usados no alcance do polegar + Menu.
   Some no desktop por CSS. O botao Menu reaproveita o mesmo toggle da
   sidebar que ja existe no header - nao duplica logica de navegacao. */
$_u = $_SESSION['usuario'] ?? null;
if ($_u):
    $_r = $_SERVER['REQUEST_URI'] ?? '';
    $_at = fn(string $p) => strpos($_r, $p) !== false ? 'ativo' : '';
    $_abas = [];
    if ($_u['tipo'] === 'admin_eleitores') {
        $_abas[] = ['/eleitores',  'fa-users',        'Eleitores'];
        $_abas[] = ['/excluidos',  'fa-user-slash',   'Excluídos'];
        $_abas[] = ['/manual',     'fa-circle-question','Manual'];
    } else {
        $_abas[] = ['/dashboard',  'fa-gauge',        'Início'];
        $_abas[] = ['/eleitores',  'fa-users',        'Eleitores'];
        $_abas[] = ['/relatorios', 'fa-chart-line',   'Relatórios'];
        $_abas[] = ['/indicacoes', 'fa-bullhorn',     'Indicações'];
    }
?>
<nav class="ios-tabbar" aria-label="Navegação rápida">
    <?php foreach ($_abas as [$_href, $_ic, $_lb]): ?>
        <a href="<?= BASE_URL . $_href ?>" class="<?= $_at($_href) ?>">
            <i class="fa-solid <?= $_ic ?>"></i><span><?= $_lb ?></span>
        </a>
    <?php endforeach; ?>
    <button type="button" onclick="var t=document.querySelector('.al-nav-toggle'); if(t) t.click();">
        <i class="fa-solid fa-bars"></i><span>Menu</span>
    </button>
</nav>
<?php endif; ?>

<?php /* ============ SCRIPTS DO SISTEMA ============
   O app.js (menu sanduiche, confirmacoes, edicao inline de status) e o
   ajax.js (formularios sem recarregar) nao estavam sendo carregados em
   nenhuma tela - por isso o menu de tres tracinhos nao abria. Ficam aqui,
   no fim do corpo, com cache-buster pelo mtime do arquivo. */ ?>
<script src="<?= BASE_URL ?>/assets/js/app.js?v=<?= _assetVer('assets/js/app.js') ?>" defer></script>
<script src="<?= BASE_URL ?>/assets/js/ajax.js?v=<?= _assetVer('assets/js/ajax.js') ?>" defer></script>
