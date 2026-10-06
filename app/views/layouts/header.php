<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/** Header global - layout Designi Alequizao (sidebar fixa + topbar) */
$rotaAtual = $_SERVER['REQUEST_URI'] ?? '';
$user = $_SESSION['usuario'] ?? null;

function _ativa(string $needle, string $rota): string {
    return strpos($rota, $needle) !== false ? 'active' : '';
}

/**
 * Cache-buster baseado no mtime do asset.
 */
function _assetVer(string $rel): string {
    $path = BASE_PATH . '/public/' . ltrim($rel, '/');
    return file_exists($path) ? (string)filemtime($path) : '0';
}

$primeiroNome = $user ? trim(explode(' ', trim($user['nome']))[0]) : '';
$inicial      = $user ? strtoupper(substr($user['nome'], 0, 1)) : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['_csrf'] ?? '', ENT_QUOTES) ?>">
<title><?= APP_NAME ?></title>
<?php include VIEW_PATH . '/layouts/pwa_meta.php'; ?>
<!-- Designi Alequizao: Inter + Font Awesome -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= _assetVer('assets/css/style.css') ?>">
<script>const BASE_URL = '<?= BASE_URL ?>';</script>
<?php include VIEW_PATH . '/layouts/pwa_install.php'; ?>
</head>
<body class="al-app">

<?php if ($user): ?>
<!-- ============ SIDEBAR ============ -->
<aside id="al-nav-mobile" class="al-nav al-sidebar" aria-label="Menu lateral">
    <a href="<?= BASE_URL ?>/dashboard" class="al-brand">
        <span class="al-logo-m" aria-hidden="true">M</span>
        <span class="al-brand-txt">
            Campanha
            <small>Maceió · AL</small>
        </span>
    </a>

    <nav class="al-menu">
        <?php if ($user['tipo'] === 'admin_eleitores'): ?>
            <a href="<?= BASE_URL ?>/eleitores" class="<?= _ativa('/eleitores', $rotaAtual) ?>"><i class="fa-solid fa-users"></i> Eleitores</a>
            <a href="<?= BASE_URL ?>/excluidos" class="<?= _ativa('/excluidos', $rotaAtual) ?>"><i class="fa-solid fa-user-slash"></i> Excluídos</a>
            <a href="<?= BASE_URL ?>/manual"    class="<?= _ativa('/manual', $rotaAtual) ?>"><i class="fa-solid fa-circle-question"></i> Manual</a>
            <a href="<?= BASE_URL ?>/colinha" class="<?= _ativa('/colinha', $rotaAtual) ?>"><i class="fa-solid fa-check-to-slot"></i> Colinha</a>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/dashboard"        class="<?= _ativa('/dashboard', $rotaAtual) ?>"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            <a href="<?= BASE_URL ?>/colinha" class="<?= _ativa('/colinha', $rotaAtual) ?>"><i class="fa-solid fa-check-to-slot"></i> Colinha</a>
            <a href="<?= BASE_URL ?>/apuracao" class="<?= _ativa('/apuracao', $rotaAtual) ?>"><i class="fa-solid fa-square-poll-vertical"></i> Apuração</a>
            <?php if (in_array($user['tipo'], ['supervisao','master'], true)): ?>
                <a href="<?= BASE_URL ?>/mapa-ra"      class="<?= _ativa('/mapa-ra', $rotaAtual) ?>"><i class="fa-solid fa-map-location-dot"></i> Mapa RA</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/eleitores"        class="<?= _ativa('/eleitores', $rotaAtual) ?>"><i class="fa-solid fa-users"></i> Eleitores</a>

            <?php /* Excluidos: quem administra ve o que saiu da base e por que. */ ?>
            <?php if (in_array($user['tipo'], ['supervisao','coordenador','master','admin_eleitores'], true)): ?>
                <a href="<?= BASE_URL ?>/excluidos" class="<?= _ativa('/excluidos', $rotaAtual) ?>"><i class="fa-solid fa-user-slash"></i> Excluídos</a>
            <?php endif; ?>

            <a href="<?= BASE_URL ?>/indicacoes"       class="<?= _ativa('/indicacoes', $rotaAtual) ?>"><i class="fa-solid fa-bullhorn"></i> Indicações</a>

            <?php if (in_array($user['tipo'], ['supervisao','coordenador','master'], true)): ?>
                <a href="<?= BASE_URL ?>/usuarios" class="<?= _ativa('/usuarios', $rotaAtual) ?>"><i class="fa-solid fa-user-gear"></i> Usuários</a>
            <?php endif; ?>

            <?php if (in_array($user['tipo'], ['supervisao','master'], true)): ?>
                <a href="<?= BASE_URL ?>/pesquisas" class="<?= _ativa('/pesquisas', $rotaAtual) ?>"><i class="fa-solid fa-layer-group"></i> Pesquisas</a>
                <a href="<?= BASE_URL ?>/bloqueios" class="<?= _ativa('/bloqueios', $rotaAtual) ?>"><i class="fa-solid fa-ban"></i> Bloqueios</a>
            <?php endif; ?>

            <a href="<?= BASE_URL ?>/relatorios" class="<?= _ativa('/relatorios', $rotaAtual) ?>"><i class="fa-solid fa-chart-line"></i> Relatórios</a>
            <?php if (in_array($user['tipo'], ['supervisao','coordenador','master'], true)): ?>
                <a href="<?= BASE_URL ?>/projecao-corte" class="<?= _ativa('/projecao-corte', $rotaAtual) ?>"><i class="fa-solid fa-scissors"></i> Projeção de corte</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/manual"     class="<?= _ativa('/manual', $rotaAtual) ?>"><i class="fa-solid fa-circle-question"></i> Manual</a>

            <?php /* Area tecnica: visivel apenas para o perfil master. */ ?>
            <?php if ($user['tipo'] === 'master'): ?>
                <div class="al-menu-sep">Master</div>
                <a href="<?= BASE_URL ?>/api"     class="<?= _ativa('/api', $rotaAtual) ?>"><i class="fa-solid fa-plug"></i> API</a>
                <?php /* Versoes: so aparece para a conta do desenvolvedor. */ ?>
                <?php if (ehDev($user)): ?>
                    <a href="<?= BASE_URL ?>/versoes" class="<?= _ativa('/versoes', $rotaAtual) ?>"><i class="fa-solid fa-code-branch"></i> Versões</a>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </nav>

    <div class="al-sidebar-foot">
        <button type="button" data-pwa-install class="al-pwa-install-btn" hidden
                title="Instalar como aplicativo">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2.4"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3v12"></path><path d="M7 10l5 5 5-5"></path><path d="M5 21h14"></path>
            </svg>
            <span>Instalar app</span>
        </button>
        <a href="<?= BASE_URL ?>/logout" class="al-logout"><i class="fa-solid fa-right-from-bracket"></i> Sair</a>
        <span class="al-ver">Versão: <?= APP_VERSION ?></span>
    </div>
</aside>
<div class="al-nav-backdrop" hidden></div>

<!-- ============ CONTEUDO ============ -->
<div class="al-content">
    <header class="al-topbar">
        <button type="button"
                class="al-nav-toggle"
                aria-label="Abrir menu"
                aria-expanded="false"
                aria-controls="al-nav-mobile">
            <span class="al-nav-toggle-bar"></span>
            <span class="al-nav-toggle-bar"></span>
            <span class="al-nav-toggle-bar"></span>
        </button>

        <div class="al-topbar-title">
            Olá, <?= htmlspecialchars($primeiroNome) ?>!
            <small>Bem-vindo(a) ao painel da campanha</small>
        </div>

        <span class="al-user-badge">
            <span class="al-avatar"><?= htmlspecialchars($inicial) ?></span>
            <?= htmlspecialchars($user['nome']) ?>
            <span class="al-utipo">· <?= htmlspecialchars(strtoupper(str_replace('_',' ',$user['tipo']))) ?></span>
        </span>
    </header>

<main class="al-main">

<?php else: ?>
<main class="al-main">
<?php endif; ?>

<?php
/** Renderiza mensagens flash, se houver */
if (!empty($_SESSION['flash'])):
    foreach ($_SESSION['flash'] as $f): ?>
        <div class="al-flash <?= htmlspecialchars($f['tipo']) ?>">
            <?= htmlspecialchars($f['msg']) ?>
        </div>
<?php endforeach;
    unset($_SESSION['flash']);
endif;
?>
