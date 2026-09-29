<?php
/**
 * Rádio Campanha — app PTT independente do sistema campanhamaceio.com.
 * Esta página é só a "casca" (sem dados do usuário), para poder ser guardada
 * pelo service worker e abrir mesmo sem internet.
 */
$v = require __DIR__ . '/_app/version.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: microphone=(self), camera=()');
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Rádio</title>
<meta name="description" content="Rádio comunicador (aperte e fale) da equipe.">
<meta name="theme-color" content="#2563EB">
<meta name="robots" content="noindex, nofollow">
<link rel="manifest" href="manifest.webmanifest?v=<?= $v ?>">
<link rel="icon" type="image/png" sizes="32x32" href="icons/favicon-32.png?v=<?= $v ?>">
<link rel="apple-touch-icon" href="icons/apple-touch-icon.png?v=<?= $v ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="Rádio">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/radio.css?v=<?= $v ?>">
</head>
<body>

<!-- ============ LOGIN ============ -->
<section id="view-login" class="login hidden">
  <form class="card" id="login-form" autocomplete="on">
    <div class="logo">
      <img src="icons/icon-192.png?v=<?= $v ?>" alt="">
      <h1>Rádio</h1>
      <p>Aperte e fale com a equipe</p>
    </div>
    <div class="err hidden" id="login-err" role="alert"></div>
    <div class="field">
      <label for="l-user">Usuário</label>
      <input id="l-user" name="username" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="60" required placeholder="Digite seu usuário">
    </div>
    <button class="btn primary block" id="login-btn" type="submit">Entrar no rádio</button>
    <p class="foot">Não tem usuário? Peça ao administrador.<br>Este aparelho fica lembrado até você tocar em “Sair”.</p>
  </form>
</section>

<!-- ============ RÁDIO ============ -->
<section id="view-radio" class="hidden">
  <header class="topbar">
    <div class="brand">
      <img src="icons/icon-192.png?v=<?= $v ?>" alt="">
      <div style="min-width:0">
        <b>Rádio</b>
        <small><span class="dot" id="conn-dot"></span><span id="conn-text">Conectando…</span></small>
      </div>
    </div>
    <button class="icon-btn" id="menu-btn" aria-label="Menu" aria-haspopup="true" aria-expanded="false">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <nav class="menu" id="menu">
      <div class="who"><b id="me-name">—</b><span id="me-role"></span></div>
      <button id="menu-push"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10 21h4"/></svg><span id="push-label">Ativar alertas no celular</span></button>
      <button id="menu-install" class="hidden"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>Instalar app</button>
      <a id="menu-admin" href="admin"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5z"/><path d="m9 12 2 2 4-4"/></svg>Área admin</a>
      <button id="menu-logout"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>Sair</button>
    </nav>
  </header>

  <div class="banner offline hidden" id="net-banner" role="status">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 2l20 20M8.5 16.5a5 5 0 0 1 7 0M5 13a10 10 0 0 1 5.2-2.8M19 13a10 10 0 0 0-2.2-1.6M2 8.8a15 15 0 0 1 4.2-2.6M22 8.8A15 15 0 0 0 10.7 5M12 20h.01"/></svg>
    <span class="grow">Sem conexão com a internet. O rádio volta sozinho quando a rede voltar.</span>
  </div>
  <div class="banner install hidden" id="install-banner">
    <img src="icons/icon-192.png?v=<?= $v ?>" alt="" width="28" height="28" style="border-radius:7px">
    <span class="grow" id="install-text">Instale o Rádio na tela inicial para abrir mais rápido.</span>
    <button class="b-ok" id="install-ok">Instalar</button>
    <button class="b-no" id="install-no" aria-label="Fechar">Agora não</button>
  </div>

  <main class="wrap">
    <div class="channels" id="channels" role="tablist" aria-label="Canais"></div>
    <div class="grid" style="margin-top:10px">
      <div class="card stage">
        <div class="onair" id="onair" aria-live="polite">
          <span class="bars"><i></i><i></i><i></i><i></i></span>
          <div class="who"><b id="onair-name">Canal livre</b><small id="onair-sub">Ninguém falando</small></div>
        </div>
        <div class="ptt-zone" id="ptt-zone">
          <span class="ring"></span>
          <button class="ptt" id="ptt" aria-label="Segure para falar" disabled>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10a7 7 0 0 0 14 0M12 17v5M8 22h8"/></svg>
            <span id="ptt-label">SEGURE PARA FALAR</span>
          </button>
        </div>
        <div class="timer" id="timer"></div>
        <p class="hint" id="hint">Conectando ao rádio…</p>
        <div class="actions">
          <button class="btn attn" id="attn-btn" disabled>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/></svg>
            <span>Chamar atenção <small id="attn-cd"></small></span>
          </button>
          <button class="btn toggle" id="snd-btn" aria-label="Sons de aviso" title="Sons de aviso">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 5 6 9H2v6h4l5 4zM15.5 8.5a5 5 0 0 1 0 7M19 5a10 10 0 0 1 0 14"/></svg>
          </button>
          <button class="btn toggle" id="vib-btn" aria-label="Vibração" title="Vibração">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="7" y="3" width="10" height="18" rx="2"/><path d="M3 8v8M21 8v8"/></svg>
          </button>
        </div>
        <div class="vol-row">
          <label class="vol"><span>Volume</span><input type="range" id="vol" min="0" max="1" step="0.05" value="1" aria-label="Volume de quem fala"></label>
          <button class="btn mudo" id="mudo-btn" aria-pressed="false" title="Parar de ouvir as conversas (só no seu aparelho)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 5 6 9H2v6h4l5 4z"/><path class="m-on" d="M15.5 8.5a5 5 0 0 1 0 7"/><path class="m-off" d="m23 9-6 6M17 9l6 6"/></svg>
            <span id="mudo-lbl">Mudo</span>
          </button>
        </div>
      </div>

      <div class="side grid" style="grid-template-columns:minmax(0,1fr)">
        <section class="card">
          <h2>Fila para falar <span class="count" id="queue-count">0</span></h2>
          <ul class="people" id="queue"></ul>
        </section>
        <section class="card">
          <h2>No canal agora <span class="count" id="online-count">0</span></h2>
          <ul class="people" id="online"></ul>
        </section>
      </div>
    </div>
  </main>
</section>

<!-- Tocar para entrar (destrava áudio/microfone num gesto do usuário) -->
<div class="overlay hidden" id="start-ov">
  <div class="box">
    <img src="icons/icon-192.png?v=<?= $v ?>" alt="">
    <h3 id="start-title">Entrar no rádio</h3>
    <p id="start-text">Toque para ligar o som e o microfone.</p>
    <button class="btn primary block" id="start-btn">Ligar rádio</button>
  </div>
</div>

<div class="overlay attention hidden" id="attn-ov" role="alert">
  <div><div class="big">⚠️</div><h3 id="attn-title">Atenção!</h3><p id="attn-text"></p></div>
</div>

<div id="toasts" aria-live="polite"></div>
<div id="audio-pool" class="sr"></div>

<script>window.RADIO = { v: '<?= $v ?>', ws: '/radio-ws' };</script>
<script src="assets/js/radio.js?v=<?= $v ?>"></script>
</body>
</html>
