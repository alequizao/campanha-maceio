<?php
/** Rádio Campanha — painel do administrador (/radio/admin). Casca estática; dados via api/admin.php. */
$v = require __DIR__ . '/_app/version.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<base href="/radio/">
<title>Rádio — Administração</title>
<meta name="theme-color" content="#2563EB">
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/png" sizes="32x32" href="icons/favicon-32.png?v=<?= $v ?>">
<link rel="apple-touch-icon" href="icons/apple-touch-icon.png?v=<?= $v ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/radio.css?v=<?= $v ?>">
</head>
<body>

<section id="view-login" class="login hidden">
  <form class="card" id="login-form">
    <div class="logo"><img src="icons/icon-192.png?v=<?= $v ?>" alt=""><h1>Administração</h1><p>Rádio</p></div>
    <div class="err hidden" id="login-err" role="alert"></div>
    <div class="field"><label for="a-user">Usuário</label><input id="a-user" autocomplete="username" autocapitalize="none" spellcheck="false" required></div>
    <div class="field"><label for="a-pass">Senha</label><input id="a-pass" type="password" autocomplete="current-password" required></div>
    <button class="btn primary block" id="login-btn" type="submit">Entrar</button>
    <p class="foot"><a href="./">← Voltar ao rádio</a></p>
  </form>
</section>

<section id="view-admin" class="hidden">
<header class="topbar">
  <div class="brand"><img src="icons/icon-192.png?v=<?= $v ?>" alt=""><div style="min-width:0"><b>Administração</b><small id="who">Rádio</small></div></div>
  <button class="icon-btn" id="pw-btn" aria-label="Trocar minha senha" title="Trocar minha senha"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></button>
  <button class="icon-btn" id="out-btn" aria-label="Sair" title="Sair"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg></button>
</header>
<div class="banner offline hidden" id="net-banner">Sem conexão com a internet — as alterações precisam de rede.</div>
<main class="wrap">
  <div class="tabs" role="tablist">
    <button class="active" data-tab="online" role="tab">Agora <span id="n-online"></span></button>
    <button data-tab="users" role="tab">Usuários <span id="n-users"></span></button>
    <button data-tab="channels" role="tab">Canais <span id="n-channels"></span></button>
  </div>
  <section class="card" id="tab-online">
    <div class="row-head"><h2 style="font-size:16px">No rádio agora</h2><button class="btn" id="reload">Atualizar</button></div>
    <div class="list" id="online"></div>
  </section>
  <section class="card hidden" id="tab-users">
    <div class="row-head"><h2 style="font-size:16px">Usuários</h2><button class="btn primary" id="new-user">+ Novo</button></div>
    <p class="hint" style="margin:0 0 10px">A pessoa entra no rádio digitando só o <b>usuário</b> (sem senha; maiúsculas e acentos não importam).</p>
    <div class="per" id="per" role="tablist" aria-label="Período do uso">
      <button data-p="hoje" class="on">Hoje</button><button data-p="7">7 dias</button><button data-p="30">30 dias</button><button data-p="tudo">Tudo</button>
    </div>
    <div class="resumo" id="resumo"></div>
    <button class="csv" id="csv" type="button">⬇ Baixar planilha</button>
    <div class="field" style="margin-bottom:10px"><input id="q" placeholder="Buscar por nome ou usuário" aria-label="Buscar"></div>
    <div class="list" id="users"></div>
  </section>
  <section class="card hidden" id="tab-channels">
    <div class="row-head"><h2 style="font-size:16px">Canais</h2><button class="btn primary" id="new-channel">+ Novo</button></div>
    <p class="hint" style="margin:0 0 12px">Todos podem trocar de canal livremente. Marque “restrito” só se quiser um canal fechado para membros escolhidos.</p>
    <div class="list" id="channels"></div>
  </section>
</main>
</section>

<div class="sheet hidden" id="sheet-user" role="dialog" aria-modal="true" aria-labelledby="su-title">
  <form class="panel" id="form-user">
    <h3 id="su-title">Novo usuário</h3>
    <div class="err hidden" id="su-err"></div>
    <input type="hidden" id="u-id">
    <div class="field"><label for="u-login">Usuário (o que a pessoa digita para entrar)</label><input id="u-login" maxlength="40" autocapitalize="none" spellcheck="false" required placeholder="ex.: maria.centro"></div>
    <div class="field"><label for="u-name">Nome que aparece no rádio</label><input id="u-name" maxlength="40" required placeholder="ex.: Maria (Centro)"></div>
    <label class="switch"><input type="checkbox" id="u-vf"> Verificado <svg class="vf" viewBox="0 0 40 40" aria-hidden="true"><path fill="#0095F6" fill-rule="evenodd" d="M19.998 3.094 14.638 0l-2.972 5.15H5.432v6.354L0 14.64 3.094 20 0 25.359l5.432 3.137v5.905h5.975L14.638 40l5.36-3.094L25.358 40l3.232-5.6h6.162v-6.01L40 25.359 36.905 20 40 14.641l-5.248-3.03v-6.46h-6.419L25.358 0l-5.36 3.094Zm7.415 11.225 2.254 2.287-11.43 11.5-6.835-6.93 2.244-2.258 4.587 4.581 9.18-9.18Z"/></svg> <small style="color:#64748B">(selo azul ao lado do nome)</small></label>
    <div id="u-mod" class="hidden">
      <p class="hint" id="u-status" style="margin:0 0 10px"></p>
      <div class="two" style="margin-bottom:10px">
        <button type="button" class="btn" id="u-block">Bloquear</button>
        <button type="button" class="btn" id="u-unmute">Tirar silêncio/expulsão</button>
      </div>
    </div>
    <div class="btns"><button type="button" class="btn danger hidden" id="u-del">Apagar</button><button type="button" class="btn" data-close>Cancelar</button><button class="btn primary" type="submit">Salvar</button></div>
  </form>
</div>

<div class="sheet hidden" id="sheet-channel" role="dialog" aria-modal="true" aria-labelledby="sc-title">
  <form class="panel" id="form-channel">
    <h3 id="sc-title">Novo canal</h3>
    <div class="err hidden" id="sc-err"></div>
    <input type="hidden" id="c-id">
    <div class="field"><label for="c-name">Nome do canal</label><input id="c-name" maxlength="40" required placeholder="ex.: Equipe do Centro"></div>
    <div class="field"><label for="c-max">Tempo máximo de fala (segundos)</label><input id="c-max" type="number" min="10" max="300" value="60"></div>
    <label class="switch" id="c-restr-l"><input type="checkbox" id="c-restr"> Canal restrito (só membros escolhidos)</label>
    <div class="field hidden" id="c-members-f"><label>Membros</label><div class="checks" id="c-members"></div></div>
    <div class="btns"><button type="button" class="btn danger hidden" id="c-del">Apagar</button><button type="button" class="btn" data-close>Cancelar</button><button class="btn primary" type="submit">Salvar</button></div>
  </form>
</div>

<div class="sheet hidden" id="sheet-pw" role="dialog" aria-modal="true" aria-labelledby="sp-title">
  <form class="panel" id="form-pw">
    <h3 id="sp-title">Trocar minha senha</h3>
    <div class="err hidden" id="sp-err"></div>
    <div class="field"><label for="p-cur">Senha atual</label><input id="p-cur" type="password" autocomplete="current-password" required></div>
    <div class="field"><label for="p-new">Nova senha (mín. 10)</label><input id="p-new" type="password" autocomplete="new-password" minlength="10" required></div>
    <div class="btns"><button type="button" class="btn" data-close>Cancelar</button><button class="btn primary" type="submit">Salvar</button></div>
  </form>
</div>

<div id="toasts" aria-live="polite"></div>
<script>window.RADIO = { v: '<?= $v ?>' };</script>
<script src="assets/js/admin.js?v=<?= $v ?>"></script>
</body>
</html>
