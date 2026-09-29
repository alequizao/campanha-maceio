<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Partial: meta tags / links de PWA reutilizaveis.
 * Inclua em qualquer <head> do sistema com:
 *    <?php include VIEW_PATH . '/layouts/pwa_meta.php'; ?>
 */
?>
<!-- PWA - manifest, theme e cores -->
<link rel="manifest" href="<?= BASE_URL ?>/manifest.json">
<meta name="theme-color" content="#2563EB" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#2563EB" media="(prefers-color-scheme: dark)">
<meta name="color-scheme" content="light">
<meta name="application-name" content="Pesquisa">
<meta name="description" content="Sistema de gestao de campanha politica em Maceio - eleitores, fiscais e relatorios">

<!-- Favicons -->
<link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/icons/icon.svg">
<link rel="icon" type="image/png" sizes="32x32" href="<?= BASE_URL ?>/icons/favicon-32.png">
<link rel="icon" type="image/png" sizes="16x16" href="<?= BASE_URL ?>/icons/favicon-16.png">
<link rel="shortcut icon" href="<?= BASE_URL ?>/icons/favicon-32.png">

<!-- iOS / Safari -->
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Pesquisa">
<link rel="apple-touch-icon" sizes="180x180" href="<?= BASE_URL ?>/icons/apple-touch-icon.png">
<link rel="apple-touch-icon" sizes="167x167" href="<?= BASE_URL ?>/icons/apple-touch-icon-167.png">
<link rel="apple-touch-icon" sizes="152x152" href="<?= BASE_URL ?>/icons/apple-touch-icon-152.png">
<link rel="apple-touch-icon" sizes="120x120" href="<?= BASE_URL ?>/icons/apple-touch-icon-120.png">

<!-- iOS splash screens -->
<link rel="apple-touch-startup-image" href="<?= BASE_URL ?>/icons/splash-1290x2796.png" media="(device-width: 430px) and (device-height: 932px) and (-webkit-device-pixel-ratio: 3)">
<link rel="apple-touch-startup-image" href="<?= BASE_URL ?>/icons/splash-1179x2556.png" media="(device-width: 393px) and (device-height: 852px) and (-webkit-device-pixel-ratio: 3)">
<link rel="apple-touch-startup-image" href="<?= BASE_URL ?>/icons/splash-1170x2532.png" media="(device-width: 390px) and (device-height: 844px) and (-webkit-device-pixel-ratio: 3)">
<link rel="apple-touch-startup-image" href="<?= BASE_URL ?>/icons/splash-1242x2208.png" media="(device-width: 414px) and (device-height: 736px) and (-webkit-device-pixel-ratio: 3)">
<link rel="apple-touch-startup-image" href="<?= BASE_URL ?>/icons/splash-750x1334.png"  media="(device-width: 375px) and (device-height: 667px) and (-webkit-device-pixel-ratio: 2)">
<link rel="apple-touch-startup-image" href="<?= BASE_URL ?>/icons/splash-1668x2388.png" media="(device-width: 834px) and (device-height: 1194px) and (-webkit-device-pixel-ratio: 2)">

<!-- Microsoft Tiles -->
<meta name="msapplication-TileColor" content="#2563EB">
<meta name="msapplication-TileImage" content="<?= BASE_URL ?>/icons/icon-192.png">
