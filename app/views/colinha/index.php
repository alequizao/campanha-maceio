<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Colinha da campanha (publica, standalone, sem layout do sistema).
 * Variaveis: $candidatos (ColinhaController::CANDIDATOS), $opcionais, $lista, $logado
 */
$v    = '1.1.0';
$img  = BASE_URL . '/assets/colinha/';
$url  = 'https://campanhamaceio.com/colinha';
$h    = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$fed  = $candidatos[0];
$est  = $candidatos[1];
$zap  = "🗳️ *Minha colinha · 4 de outubro*\n\n"
      . "Deputada Federal: *{$fed['numero']}* · {$fed['nome']} ({$fed['sigla']})\n"
      . "Deputado Estadual: *{$est['numero']}* · {$est['nome']} ({$est['sigla']})\n\n"
      . "Treine na urna e imprima a sua: $url";
$cells = function (string $num, string $cls = '') use ($h) {
    $o = '<span class="cells">';
    foreach (str_split($num) as $d) $o .= '<span class="cell ' . $cls . '">' . $h($d) . '</span>';
    return $o . '</span>';
};
$cartao = function (array $c) use ($h, $img, $cells) {
    return '<article class="cc">'
        . '<img class="cc__foto" src="' . $img . $h($c['foto']) . '" alt="Foto de ' . $h($c['nome']) . '" width="84" height="112">'
        . '<div class="cc__meio"><span class="cc__cargo">' . $h($c['cargo']) . '</span>'
        . $cells($c['numero'], 'xl')
        . '<strong class="cc__nome">' . $h($c['nome']) . '</strong></div>'
        . '<div class="cc__part"><img src="' . $img . $h($c['logo']) . '" alt="' . $h($c['sigla']) . '" width="56" height="56"><span>' . $h($c['sigla']) . '</span></div>'
        . '</article>';
};
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Colinha: Samyra do Basto 5544 e André Silva 15444 · Campanha Maceió</title>
<meta name="description" content="Sua colinha para 4 de outubro: Deputada Federal Samyra do Basto 5544 (PSD) e Deputado Estadual André Silva 15444 (MDB). Treine na urna e imprima.">
<meta name="theme-color" content="#FFFFFF">
<meta name="color-scheme" content="light">
<meta property="og:type" content="website">
<meta property="og:title" content="Minha colinha: 5544 e 15444">
<meta property="og:description" content="Deputada Federal Samyra do Basto 5544 · Deputado Estadual André Silva 15444. Treine na urna e imprima a sua.">
<meta property="og:image" content="https://campanhamaceio.com/assets/colinha/og.jpg?v=<?= $v ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:url" content="<?= $url ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" type="image/png" sizes="32x32" href="<?= BASE_URL ?>/icons/favicon-32.png">
<link rel="apple-touch-icon" href="<?= BASE_URL ?>/icons/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&family=JetBrains+Mono:wght@700;800&display=swap" rel="stylesheet">
<style>
:root{--az:#2563EB;--az-d:#1d4ed8;--az-e:#1e3a8a;--bg:#f1f5f9;--card:#fff;--txt:#0f172a;--mut:#526077;--bd:#e2e8f0;--ok:#16a34a;--mono:"JetBrains Mono",ui-monospace,monospace}
*{box-sizing:border-box}
html,body{margin:0}
body{font-family:Inter,system-ui,sans-serif;background:var(--bg);color:var(--txt);-webkit-font-smoothing:antialiased;overflow-x:hidden}
button{font:inherit;cursor:pointer;border:0;background:none;color:inherit}
a{color:inherit}
.wrap{max-width:560px;margin:0 auto;padding:0 16px 40px}
.topo{background:linear-gradient(135deg,var(--az-e),var(--az-d) 55%,var(--az));color:#fff;padding:18px 0 88px;position:relative;overflow:hidden}
.topo::after{content:"";position:absolute;right:-60px;top:-60px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,.07)}
.marca{display:flex;align-items:center;gap:10px;font-weight:800}
.marca .m{width:38px;height:38px;border-radius:10px;background:#fff;color:var(--az-d);display:grid;place-items:center;font-weight:900;font-size:20px}
.marca small{display:block;font-weight:600;opacity:.8;font-size:12px}
.marca .voltar{margin-left:auto;font-size:13px;font-weight:700;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.3);padding:7px 12px;border-radius:9px;text-decoration:none}
.topo h1{font-size:30px;line-height:1.08;letter-spacing:-.8px;margin:26px 0 8px;font-weight:900}
.topo p{margin:0;opacity:.9;font-size:15px;line-height:1.5}
.data{display:inline-flex;align-items:center;gap:8px;margin-top:14px;background:#fff;color:var(--az-d);font-weight:800;font-size:13px;padding:7px 12px;border-radius:999px}
.sobe{margin-top:-66px;position:relative;z-index:2}
.cc{background:var(--card);border-radius:20px;padding:16px 14px;display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:12px;align-items:center;box-shadow:0 12px 30px rgba(15,23,42,.10);margin-bottom:14px;border:1px solid var(--bd)}
.cc__foto{width:72px;height:96px;border-radius:14px;object-fit:cover;background:var(--bd)}
.cc__meio{text-align:center;display:flex;flex-direction:column;align-items:center;gap:8px;min-width:0}
.cc__cargo{font-size:12px;font-weight:800;color:var(--az-d);text-transform:uppercase;letter-spacing:.8px}
.cc__nome{font-size:16px;font-weight:900;letter-spacing:-.2px;line-height:1.15}
.cc__part{display:flex;flex-direction:column;align-items:center;gap:5px;width:56px}
.cc__part img{width:52px;height:52px;border-radius:12px;object-fit:contain;background:#fff;border:1px solid var(--bd)}
.cc__part span{font-size:11px;font-weight:800;color:var(--mut)}
.cells{display:flex;gap:5px}
.cell{width:36px;height:48px;border:2.5px solid var(--txt);border-radius:10px;display:grid;place-items:center;font-family:var(--mono);font-weight:800;font-size:28px;background:#f8fafc;box-shadow:inset 0 -3px 0 rgba(0,0,0,.06)}
.cc .cells:has(.cell:nth-child(5)) .cell{width:31px;height:44px;font-size:24px}
.ordem{display:flex;gap:10px;align-items:flex-start;background:#eff6ff;border:1px solid #bfdbfe;color:var(--az-e);border-radius:14px;padding:12px 14px;font-size:14px;line-height:1.45;margin:4px 0 18px}
.ordem b{font-weight:800}
.btns{display:grid;gap:10px}
.btn{height:54px;border-radius:14px;display:flex;align-items:center;justify-content:center;gap:10px;font-weight:800;font-size:16px;text-decoration:none;transition:transform .1s,filter .15s}
.btn:active{transform:scale(.985)}
.btn svg{width:21px;height:21px}
.btn--az{background:var(--az);color:#fff;box-shadow:0 8px 20px rgba(37,99,235,.3)}
.btn--zap{background:#0f7a3e;color:#fff}
.btn--cl{background:#fff;border:1px solid var(--bd);color:var(--txt)}
.dupla{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.dupla .btn{font-size:14px}
h2{font-size:22px;letter-spacing:-.4px;margin:34px 0 6px;font-weight:900}
.sub{color:var(--mut);font-size:14px;margin:0 0 14px;line-height:1.5}
/* urna */
.urna{background:#171717;border-radius:22px;padding:14px;box-shadow:0 14px 30px rgba(0,0,0,.18)}
.urna__rot{display:flex;justify-content:space-between;align-items:center;color:#d4d4d4;font-size:11px;font-weight:700;letter-spacing:1.4px;margin:0 4px 10px;text-transform:uppercase}
.urna__rot span:last-child{font-family:var(--mono)}
.tela{background:#f4f4ef;color:#111;border-radius:10px;min-height:250px;font-family:Arial,Helvetica,sans-serif;display:flex;flex-direction:column;position:relative;overflow:hidden}
.tela__ini{margin:auto;text-align:center;font-size:14px;line-height:2;padding:16px}
.tela__voto{flex:1;display:flex;flex-direction:column;padding:14px 12px 0}
.tela__seu{font-size:12px;font-weight:700}
.tela__cargo{text-align:center;font-size:19px;font-weight:700;margin:6px 0 10px}
.tela__corpo{display:flex;gap:10px;flex:1}
.tela__info{flex:1;font-size:14px;line-height:1.65;min-width:0}
.tela__num{display:flex;align-items:center;gap:6px;margin-bottom:6px;flex-wrap:wrap}
.q{width:24px;height:31px;border:1.5px solid #111;display:grid;place-items:center;font-size:20px;font-weight:700;background:#fff}
.q.pisca{animation:pisca 1s steps(1) infinite}
@keyframes pisca{50%{background:#111}}
.tela__foto{width:74px;height:98px;border:1px solid #999;object-fit:cover;background:#ddd}
.tela__rod{border-top:1.5px solid #111;font-size:11px;padding:5px 2px 7px;line-height:1.45;margin-top:10px}
.tela__aviso{color:#b91c1c;font-weight:700}
.tela__fim{margin:auto;text-align:center;font-size:84px;font-weight:700;letter-spacing:4px}
.tela__fim small{display:block;font-size:13px;letter-spacing:0;font-weight:400;color:#444}
.teclado{display:grid;grid-template-columns:repeat(3,1fr) 1.25fr;gap:8px;margin-top:12px;background:#0a0a0a;padding:12px;border-radius:14px}
.tecla{height:52px;border-radius:9px;background:#2a2a2d;color:#fff;font-family:var(--mono);font-size:26px;font-weight:800;display:grid;place-items:center;box-shadow:inset 0 -3px 0 rgba(0,0,0,.45);transition:transform .06s,filter .1s;touch-action:manipulation}
.tecla:active,.tecla.aperta{transform:translateY(2px);filter:brightness(1.35)}
.tecla.z{grid-column:2}
.tecla.fx{font-size:12px;letter-spacing:.4px;color:#111}
.tecla.br{background:#f5f5f5;grid-column:4;grid-row:1}
.tecla.co{background:#ea6a1f;grid-column:4;grid-row:2}
.tecla.cf{background:#3fa34d;grid-column:4;grid-row:3/5;height:auto;font-size:14px}
.dica{margin-top:12px;border:1.5px dashed #93c5fd;background:#fff;border-radius:14px;padding:11px 13px;display:flex;align-items:center;gap:12px;font-size:13px;color:var(--mut)}
.dica b{color:var(--txt);display:block;font-size:14px}
.dica img{width:40px;height:52px;border-radius:8px;object-fit:cover}
.dica .cells .cell{width:23px;height:31px;font-size:17px;border-width:1.8px;border-radius:6px}
.dica .t{flex:1;min-width:0}
.rodape{text-align:center;color:var(--mut);font-size:12px;line-height:1.6;margin-top:34px}
.toast{position:fixed;left:50%;bottom:22px;transform:translateX(-50%);background:var(--txt);color:#fff;padding:12px 18px;border-radius:12px;font-weight:700;font-size:14px;z-index:9;max-width:90vw;text-align:center}
#impressao{display:none}
/* votos que o eleitor escolhe */
.mais{margin:22px 0 6px}
.mais h2{margin:0 0 4px}
.slot{width:100%;background:var(--card);border:1.5px dashed #cbd5e1;border-radius:16px;padding:12px;display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:12px;align-items:center;text-align:left;margin-bottom:10px;transition:border-color .15s}
.slot.ok{border:1px solid var(--bd);box-shadow:0 6px 16px rgba(15,23,42,.06)}
.slot:hover{border-color:var(--az)}
.slot__f{width:46px;height:60px;border-radius:10px;object-fit:cover;background:#eef2ff;display:grid;place-items:center;color:var(--az);font-size:24px;font-weight:900}
.slot__t{min-width:0}
.slot__t small{display:block;font-size:11px;font-weight:800;color:var(--az-d);text-transform:uppercase;letter-spacing:.7px}
.slot__t b{display:block;font-size:15px;font-weight:900;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.slot__t span{font-size:12.5px;color:var(--mut)}
.slot .cells .cell{width:26px;height:36px;font-size:19px;border-width:2px;border-radius:7px}
.slot__esc{font-size:13px;font-weight:800;color:var(--az);white-space:nowrap}
.limpar{font-size:13px;font-weight:700;color:var(--mut);text-decoration:underline;margin:0 auto 4px;display:block}
.fundo{position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:20;display:flex;align-items:flex-end;justify-content:center}
.folha{background:#fff;width:100%;max-width:560px;max-height:88vh;border-radius:20px 20px 0 0;display:flex;flex-direction:column;overflow:hidden}
.folha__top{padding:14px 16px 10px;border-bottom:1px solid var(--bd)}
.folha__top div{display:flex;align-items:center;justify-content:space-between;gap:10px}
.folha__top h3{margin:0;font-size:18px;font-weight:900}
.folha__x{width:36px;height:36px;border-radius:10px;background:var(--bg);font-size:20px;font-weight:700}
.folha__top input{width:100%;margin-top:10px;height:44px;border:1px solid var(--bd);border-radius:12px;padding:0 14px;font:inherit;font-size:15px}
.folha__l{overflow-y:auto;padding:6px 10px 16px;-webkit-overflow-scrolling:touch}
.op{width:100%;display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:12px;align-items:center;padding:9px 8px;border-radius:12px;text-align:left}
.op:hover,.op.on{background:#eff6ff}
.op img.f{width:42px;height:54px;border-radius:9px;object-fit:cover;background:var(--bd)}
.op b{display:block;font-size:14.5px;font-weight:800}
.op span.s{font-size:12.5px;color:var(--mut)}
.op .nn{font-family:var(--mono);font-weight:800;font-size:20px;color:var(--az-e)}
.op.dis{opacity:.4;pointer-events:none}
.folha__vz{padding:24px;text-align:center;color:var(--mut)}
@media (min-width:600px){.fundo{align-items:center}.folha{border-radius:20px}}
@media (max-width:370px){.cell{width:30px;height:42px;font-size:23px}.cc .cells:has(.cell:nth-child(5)) .cell{width:26px;height:38px;font-size:20px}.cc__foto{width:58px;height:78px}.cc__part{width:46px}.cc__part img{width:44px;height:44px}}
@media (min-width:900px){.wrap{max-width:1040px}.grid2{display:grid;grid-template-columns:1fr 1fr;gap:34px;align-items:start}.topo h1{font-size:44px}.col-urna{padding-top:84px}.col-urna h2{margin-top:0}}
@media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
/* impressão: 1 colinha grande ou 8 por folha para recortar */
@media print{
  @page{size:A4;margin:8mm}
  body{background:#fff}
  body>*:not(#impressao){display:none!important}
  #impressao{display:grid;gap:0}
  #impressao.oito{grid-template-columns:1fr 1fr}
  .imp__card{border:1px dashed #555;padding:4mm 5mm;page-break-inside:avoid;-webkit-print-color-adjust:exact;print-color-adjust:exact}
  #impressao.uma .imp__card{width:120mm;margin:0 auto;border-radius:4mm;padding:7mm}
  .imp__top{display:flex;justify-content:space-between;align-items:baseline;border-bottom:1.6mm solid #1d4ed8;padding-bottom:1.5mm;margin-bottom:1mm}
  .imp__top b{font-size:13pt;font-weight:900;color:#1d4ed8}
  .imp__top span{font-size:7.5pt;font-weight:700}
  .imp__l{display:flex;align-items:center;gap:2.5mm;padding:2mm 0;border-bottom:.3mm solid #ccc}
  .imp__l .f{width:11mm;height:14.5mm;object-fit:cover;border-radius:1.2mm;display:block;flex:none}
  .imp__l span.f{border:.3mm dashed #aaa}
  .imp__l .t{flex:1;min-width:0}
  .imp__l .t small{display:block;font-size:6.5pt;font-weight:700;color:#1d4ed8;text-transform:uppercase}
  .imp__l .t b{font-size:9.5pt;font-weight:900}
  .imp__l .lg{display:flex;flex-direction:column;align-items:center;width:9mm}
  .imp__l .lg img{width:8mm;height:8mm;object-fit:contain}
  .imp__l .lg small{font-size:5.5pt;font-weight:800}
  .imp__l .n{display:flex;gap:.8mm}
  .imp__l .n i{font-style:normal;width:5.6mm;height:7.6mm;border:.45mm solid #000;border-radius:1.2mm;display:grid;place-items:center;font-family:var(--mono);font-weight:800;font-size:13pt}
  .imp__pe{font-size:6.5pt;margin-top:1.5mm;color:#333}
  #impressao.uma .imp__l .f{width:16mm;height:21mm}
  /* 8 por folha: 6 votos em ~68 mm de altura */
  #impressao.oito .imp__card{padding:2.2mm 3.5mm;height:70mm;overflow:hidden}
  #impressao.oito .imp__top{border-bottom-width:.9mm;padding-bottom:.8mm;margin-bottom:0}
  #impressao.oito .imp__top b{font-size:10pt}
  #impressao.oito .imp__top span{font-size:6.5pt}
  #impressao.oito .imp__l{padding:.55mm 0;gap:2mm}
  #impressao.oito .imp__l .f{width:6.4mm;height:8.4mm;border-radius:.8mm}
  #impressao.oito .imp__l .t small{font-size:5.3pt}
  #impressao.oito .imp__l .t b{font-size:8pt}
  #impressao.oito .imp__l .lg{width:7mm}
  #impressao.oito .imp__l .lg img{width:5.5mm;height:5.5mm}
  #impressao.oito .imp__l .lg small{font-size:4.6pt}
  #impressao.oito .imp__l .n i{width:4.6mm;height:6.4mm;font-size:10.5pt;border-width:.35mm;border-radius:.9mm}
  #impressao.oito .imp__pe{font-size:5.5pt;margin-top:.6mm}
  #impressao.uma .imp__l .t b{font-size:13pt}
  #impressao.uma .imp__l .n i{width:8mm;height:11mm;font-size:19pt}
}
</style>
</head>
<body>
<header class="topo">
  <div class="wrap">
    <div class="marca"><span class="m">M</span><span>Campanha Maceió<small>Eleições 2026</small></span>
      <?php if ($logado): ?><a class="voltar" href="<?= BASE_URL ?>/dashboard">← Painel</a><?php endif; ?></div>
    <h1>Sua colinha pronta para a urna</h1>
    <p>Leve estes números no dia da eleição. Treine aqui na urna e imprima a sua.</p>
    <span class="data">🗓️ Domingo, 4 de outubro · 8h às 17h</span>
  </div>
</header>

<main class="wrap sobe">
  <div class="grid2">
    <section class="col-cola" aria-label="Colinha">
      <?= $cartao($fed) ?>
      <?= $cartao($est) ?>
      <div class="ordem"><span>☝️</span><span>Na urna, <b>primeiro</b> vem Deputado Federal: digite <b><?= $fed['numero'] ?></b>. <b>Depois</b>, Deputado Estadual: digite <b><?= $est['numero'] ?></b>. Em seguida vêm Senador (2 votos), Governador e Presidente. Confira a foto e aperte <b>CONFIRMA</b>.</span></div>
      <div class="mais" id="mais">
        <h2>Complete sua colinha</h2>
        <p class="sub">Escolha também seus candidatos a Senador, Governador e Presidente. Fica só no seu celular e entra na impressão, no WhatsApp e no treino da urna.</p>
        <div id="slots"></div>
        <button class="limpar" id="b-limpar" hidden>Limpar minhas escolhas</button>
      </div>
      <div class="btns">
        <a class="btn btn--zap" id="b-zap" href="https://wa.me/?text=<?= rawurlencode($zap) ?>" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .1-3.3-.7-2.8-1.1-4.5-3.9-4.7-4.1-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.1.3.7 1.1 1.4 1.8 1 .9 1.8 1.1 2 1.3.3.1.4.1.6-.1l.8-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.8-.1 1.5z"/></svg>
          Mandar no WhatsApp</a>
        <button class="btn btn--az" id="b-treinar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><rect x="7" y="6" width="10" height="5" rx="1"/><path d="M8 15h.01M12 15h.01M16 15h.01M8 18h.01M12 18h.01M16 18h.01"/></svg>Treinar na urna</button>
        <div class="dupla">
          <button class="btn btn--cl" data-imp="uma">🖨️ Imprimir</button>
          <button class="btn btn--cl" data-imp="oito">✂️ 8 por folha</button>
        </div>
        <button class="btn btn--cl" id="b-copiar">🔗 Copiar link</button>
      </div>
    </section>

    <section class="col-urna" id="urna" aria-label="Simulador de urna">
      <h2>Treine na urna</h2>
      <p class="sub">Mesma ordem e mesmas teclas da urna de verdade: os 6 votos, até Presidente. Nada do que você digita é enviado.</p>
      <div class="urna">
        <div class="urna__rot"><span>Justiça Eleitoral · treino</span><span id="u-ct">0/6</span></div>
        <div class="tela" id="tela" aria-live="polite"></div>
        <div class="teclado" id="tec">
          <?php for ($i = 1; $i <= 9; $i++): ?><button class="tecla" data-t="<?= $i ?>"><?= $i ?></button><?php endfor; ?>
          <button class="tecla z" data-t="0">0</button>
          <button class="tecla fx br" data-t="B">BRANCO</button>
          <button class="tecla fx co" data-t="C">CORRIGE</button>
          <button class="tecla fx cf" data-t="OK">CONFIRMA</button>
        </div>
      </div>
      <div class="dica" id="dica"></div>
    </section>
  </div>

  <footer class="rodape">Números conferidos no TSE (candidaturas deferidas) · Eleições 2026<br>campanhamaceio.com/colinha</footer>
</main>

<div id="impressao" aria-hidden="true"></div>

<script>
(function () {
  'use strict';
  var FIXOS = <?= json_encode(array_map(fn($c) => ['cargo' => $c['cargo'], 'urna' => $c['cargo_urna'], 'nome' => $c['nome'], 'num' => $c['numero'],
            'sigla' => $c['sigla'], 'foto' => $img . $c['foto'], 'logo' => $img . $c['logo']], $candidatos), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  var OPC = <?= json_encode($opcionais, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  var LISTA = <?= json_encode($lista, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  var IMG = '<?= $img ?>', BASE_TSE = 'https://alequizao.com/colinha', URL_PUB = '<?= $url ?>', CHAVE = 'cm-colinha-v1';
  var $ = function (s) { return document.querySelector(s); };
  function toast(m) { var t = $('.toast'); if (t) t.remove(); t = document.createElement('div'); t.className = 'toast'; t.textContent = m; document.body.appendChild(t); setTimeout(function () { t.remove(); }, 2400); }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (x) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[x]; }); }
  function fotoDe(c) { return c.foto || BASE_TSE + '/f/' + c.sq + '.jpg'; }
  function logoDe(sigla) {
    var s = String(sigla || '').toLowerCase().replace(/[^a-z0-9-]/g, '');
    return s === 'psd' || s === 'mdb' ? IMG + s + '.jpg' : BASE_TSE + '/l/' + s + '.jpg';
  }
  function cand(cargo, num) { return (LISTA[cargo] || []).filter(function (c) { return c.num === num; })[0] || null; }
  function cargoNome(o, c) {
    var r = o.rot;
    if (c && c.fem) r = r.replace('Senador', 'Senadora').replace('Governador', 'Governadora').replace('Presidente', 'Presidenta');
    return r;
  }

  /* escolhas do eleitor: link (?s1=111&s2=151&gov=15&pres=13) > aparelho */
  var ESC = {};
  try { ESC = JSON.parse(localStorage.getItem(CHAVE) || '{}') || {}; } catch (e) { ESC = {}; }
  var qs = new URLSearchParams(location.search), veioLink = false;
  OPC.forEach(function (o) { var n = qs.get(o.k); if (n && cand(o.cargo, n)) { ESC[o.k] = n; veioLink = true; } });
  OPC.forEach(function (o) { if (ESC[o.k] && !cand(o.cargo, ESC[o.k])) delete ESC[o.k]; });
  if (ESC.s1 && ESC.s1 === ESC.s2) delete ESC.s2;
  function grava() { try { localStorage.setItem(CHAVE, JSON.stringify(ESC)); } catch (e) {} atualiza(); }

  /* os 6 votos na ordem da urna */
  function votos() {
    var v = FIXOS.map(function (c) { return {rot: c.cargo, urna: c.urna, c: c, fixo: true}; });
    OPC.forEach(function (o) {
      var c = ESC[o.k] ? cand(o.cargo, ESC[o.k]) : null;
      v.push({k: o.k, rot: cargoNome(o, c), urna: o.urna, cargo: o.cargo, dig: o.dig, c: c});
    });
    return v;
  }
  function linkCola() {
    var p = OPC.filter(function (o) { return ESC[o.k]; }).map(function (o) { return o.k + '=' + ESC[o.k]; });
    return URL_PUB + (p.length ? '?' + p.join('&') : '');
  }
  function cells(n) { return '<span class="cells">' + n.split('').map(function (x) { return '<span class="cell">' + x + '</span>'; }).join('') + '</span>'; }

  function atualiza() {
    $('#slots').innerHTML = OPC.map(function (o) {
      var c = ESC[o.k] ? cand(o.cargo, ESC[o.k]) : null;
      if (!c) return '<button class="slot" data-k="' + o.k + '"><span class="slot__f">+</span><span class="slot__t"><small>' + esc(o.rot) + '</small><b>Escolher candidato</b><span>' +
        (LISTA[o.cargo] || []).length + ' candidatos</span></span><span class="slot__esc">Escolher ›</span></button>';
      return '<button class="slot ok" data-k="' + o.k + '"><img class="slot__f" src="' + fotoDe(c) + '" alt="" loading="lazy" onerror="this.style.visibility=\'hidden\'">' +
        '<span class="slot__t"><small>' + esc(cargoNome(o, c)) + '</small><b>' + esc(c.nome) + '</b><span>' + esc(c.sigla) + ' · trocar</span></span>' + cells(c.num) + '</button>';
    }).join('');
    $('#b-limpar').hidden = !Object.keys(ESC).length;
    var t = '🗳️ *Minha colinha · 4 de outubro*\n\n';
    votos().forEach(function (v) { if (v.c) t += v.rot.replace(/ \(.*\)/, '') + ': *' + v.c.num + '* · ' + v.c.nome + ' (' + v.c.sigla + ')\n'; });
    $('#b-zap').href = 'https://wa.me/?text=' + encodeURIComponent(t + '\nTreine na urna e imprima a sua: ' + linkCola());
    if (estado === 'ini') { V = votos(); desenha(); }
  }

  /* escolher candidato */
  function abrir(k) {
    var o = OPC.filter(function (x) { return x.k === k; })[0], outro = k === 's1' ? ESC.s2 : k === 's2' ? ESC.s1 : null;
    var box = document.createElement('div'); box.className = 'fundo';
    box.innerHTML = '<div class="folha" role="dialog" aria-modal="true" aria-label="' + esc(o.rot) + '"><div class="folha__top"><div><h3>' + esc(o.rot) + '</h3><button class="folha__x" aria-label="Fechar">×</button></div>' +
      '<input type="search" placeholder="Buscar por nome, número ou partido" autocomplete="off"></div><div class="folha__l"></div></div>';
    document.body.appendChild(box); document.body.style.overflow = 'hidden';
    var lista = box.querySelector('.folha__l'), inp = box.querySelector('input');
    function sem(s) { return s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase(); }
    function pinta() {
      var q = sem(inp.value.trim());
      var l = (LISTA[o.cargo] || []).filter(function (c) { return !q || sem(c.nome + ' ' + c.sigla).indexOf(q) >= 0 || c.num.indexOf(q) === 0; });
      lista.innerHTML = (ESC[k] ? '<button class="op" data-n=""><span class="slot__f">×</span><span><b>Tirar da colinha</b><span class="s">Deixar este voto sem candidato</span></span><span></span></button>' : '') +
        (l.length ? l.map(function (c) {
          var dis = c.num === outro;
          return '<button class="op' + (c.num === ESC[k] ? ' on' : '') + (dis ? ' dis' : '') + '" data-n="' + c.num + '"><img class="f" src="' + fotoDe(c) + '" alt="" loading="lazy" onerror="this.style.visibility=\'hidden\'">' +
            '<span><b>' + esc(c.nome) + '</b><span class="s">' + esc(c.sigla) + (dis ? ' · já na outra vaga' : '') + '</span></span><span class="nn">' + c.num + '</span></button>';
        }).join('') : '<div class="folha__vz">Nenhum candidato encontrado.</div>');
    }
    function fecha() { box.remove(); document.body.style.overflow = ''; document.removeEventListener('keydown', tecEsc); }
    function tecEsc(e) { if (e.key === 'Escape') fecha(); }
    document.addEventListener('keydown', tecEsc);
    inp.oninput = pinta; pinta();
    box.addEventListener('click', function (e) {
      if (e.target === box || e.target.closest('.folha__x')) return fecha();
      var b = e.target.closest('.op'); if (!b) return;
      if (b.dataset.n) ESC[k] = b.dataset.n; else delete ESC[k];
      fecha(); grava(); if (b.dataset.n) toast('Adicionado à sua colinha');
    });
  }
  $('#slots').addEventListener('click', function (e) { var b = e.target.closest('.slot'); if (b) abrir(b.dataset.k); });
  $('#b-limpar').onclick = function () { ESC = {}; grava(); toast('Escolhas apagadas'); };

  /* copiar / imprimir */
  $('#b-copiar').onclick = function () {
    var u = linkCola();
    (navigator.clipboard ? navigator.clipboard.writeText(u) : Promise.reject()).then(function () { toast('Link copiado'); }).catch(function () { prompt('Copie o link:', u); });
  };
  function cartaoImp() {
    var o = '<div class="imp__card"><div class="imp__top"><b>Minha colinha</b><span>4 de outubro · Maceió/AL</span></div>';
    votos().forEach(function (v, i) {
      var c = v.c, n = '';
      if (c) c.num.split('').forEach(function (d) { n += '<i>' + d + '</i>'; });
      else for (var j = 0; j < v.dig; j++) n += '<i></i>';
      o += '<div class="imp__l">' + (c ? '<img class="f" src="' + fotoDe(c) + '" alt="">' : '<span class="f"></span>') +
        '<span class="t"><small>' + (i + 1) + 'º na urna · ' + esc(v.rot) + '</small><b>' + (c ? esc(c.nome) : '&nbsp;') + '</b></span>' +
        '<span class="lg">' + (c ? '<img src="' + logoDe(c.sigla) + '" alt="" onerror="this.remove()"><small>' + esc(c.sigla) + '</small>' : '') + '</span>' +
        '<span class="n">' + n + '</span></div>';
    });
    return o + '<div class="imp__pe">Colinha em papel pode na cabine; celular não.</div></div>';
  }
  document.querySelectorAll('[data-imp]').forEach(function (b) {
    b.onclick = function () {
      var modo = b.dataset.imp, box = $('#impressao'), card = cartaoImp();
      box.className = modo; box.innerHTML = modo === 'oito' ? new Array(9).join(card) : card;
      var imgs = [].slice.call(box.querySelectorAll('img')).filter(function (i) { return !i.complete; });
      Promise.race([Promise.all(imgs.map(function (i) { return new Promise(function (r) { i.onload = i.onerror = r; }); })), new Promise(function (r) { setTimeout(r, 4000); })])
        .then(function () { window.print(); });
    };
  });
  $('#b-treinar').onclick = function () { $('#urna').scrollIntoView({behavior: 'smooth', block: 'start'}); };

  /* urna: 6 votos (federal, estadual, senador x2, governador, presidente) */
  var V = votos(), passo = -1, dig = '', estado = 'ini', tela = $('#tela'), ac;
  function som(tipo) {
    try {
      var A = window.AudioContext || window.webkitAudioContext; if (!A) return;
      ac = ac || new A(); var o = ac.createOscillator(), g = ac.createGain();
      o.type = 'square'; o.frequency.value = tipo === 'fim' ? 1100 : 900; g.gain.value = .05; o.connect(g); g.connect(ac.destination); o.start();
      if (tipo === 'fim') [0.15, 0.3, 0.45].forEach(function (t) { g.gain.setValueAtTime(0, ac.currentTime + t); g.gain.setValueAtTime(.05, ac.currentTime + t + .05); });
      o.stop(ac.currentTime + (tipo === 'fim' ? 1.1 : tipo === 'ok' ? .35 : .06));
    } catch (e) {}
  }
  function tam(v) { return v.c ? v.c.num.length : v.dig; }
  function achado(v) { return v.c ? (dig === v.c.num ? v.c : null) : cand(v.cargo, dig); }
  function tecla(t, b) {
    if (b) { b.classList.add('aperta'); setTimeout(function () { b.classList.remove('aperta'); }, 120); }
    try { navigator.vibrate && navigator.vibrate(8); } catch (e) {}
    if (estado === 'fim') { if (t === 'OK') { passo = -1; estado = 'ini'; desenha(); } return; }
    if (estado === 'ini') { if (t === 'OK') { som('ok'); V = votos(); passo = 0; novo(); } return; }
    var v = V[passo];
    if (/^\d$/.test(t)) { if (estado !== 'dig' || dig.length >= tam(v)) return; som('t'); dig += t; desenha(); }
    else if (t === 'C') { som('t'); novo(); }
    else if (t === 'B') { if (dig) return; som('t'); estado = 'branco'; desenha(); }
    else if (t === 'OK') {
      if (estado === 'branco' || dig.length === tam(v)) {
        if (estado !== 'branco' && v.c && dig !== v.c.num) { toast('Esse não é o número de ' + nomeCurto(v.c) + '. Aperte CORRIGE.'); return; }
        passo++;
        if (passo >= V.length) { estado = 'fim'; som('fim'); desenha(); return; }
        som('ok'); novo();
      }
    }
  }
  function nomeCurto(c) { var p = c.nome.split(' ')[0]; return p.charAt(0) + p.slice(1).toLowerCase(); }
  function novo() { dig = ''; estado = 'dig'; desenha(); }
  var rod = '<div class="tela__rod">Aperte a tecla:<br><b>CONFIRMA</b> para CONFIRMAR este voto<br><b>CORRIGE</b> para REINICIAR este voto</div>';
  function desenha() {
    $('#u-ct').textContent = Math.max(0, Math.min(passo, V.length)) + '/' + V.length;
    var v = V[passo], d = $('#dica');
    if (v && estado !== 'fim') {
      d.hidden = false;
      d.innerHTML = v.c ? '<img src="' + fotoDe(v.c) + '" alt=""><span class="t">Digite agora<b>' + esc(v.rot) + ': ' + esc(v.c.nome) + '</b></span>' + cells(v.c.num)
        : '<span class="t">Agora é <b style="display:inline">' + esc(v.rot) + '</b>: você não escolheu na colinha. Digite o número de quem quiser (' + v.dig + ' dígitos) ou aperte BRANCO.</span>';
    } else if (estado === 'ini') {
      d.hidden = false; d.innerHTML = '<span class="t">Aperte <b style="display:inline">CONFIRMA</b> na urna para começar o treino.</span>';
    } else d.hidden = true;
    if (estado === 'ini') { tela.innerHTML = '<div class="tela__ini"><b>Urna pronta</b><br>Treino dos 6 votos, até Presidente<br>Aperte <b>CONFIRMA</b> para começar</div>'; return; }
    if (estado === 'fim') { tela.innerHTML = '<div class="tela__fim">FIM<small>Pronto! No dia 4, é só repetir.<br>Aperte CONFIRMA para treinar de novo.</small></div>'; return; }
    if (estado === 'branco') { tela.innerHTML = '<div class="tela__voto"><div class="tela__seu">SEU VOTO PARA</div><div class="tela__cargo">' + v.urna + '</div><div class="tela__info" style="text-align:center;font-size:24px;font-weight:700;margin-top:18px">VOTO EM BRANCO</div>' +
      (v.c ? '<p class="tela__aviso" style="text-align:center;font-size:13px">No treino, aperte CORRIGE e digite ' + v.c.num + '.</p>' : '') + rod + '</div>'; return; }
    var q = '', n = tam(v);
    for (var i = 0; i < n; i++) q += '<span class="q' + (i === dig.length ? ' pisca' : '') + '">' + (dig[i] || '') + '</span>';
    var completo = dig.length === n, c = completo ? achado(v) : null, info = '', foto = '';
    if (c) {
      info = 'Nome: <b>' + esc(c.nome) + '</b><br>Partido: ' + esc(c.sigla);
      foto = '<img class="tela__foto" src="' + fotoDe(c) + '" alt="">';
    } else if (completo && v.c) {
      info = '<span class="tela__aviso">Número diferente do da colinha.<br>Aperte CORRIGE e digite ' + v.c.num + '.</span>';
    } else if (completo) {
      info = '<b>NÚMERO ERRADO</b><br><span style="font-size:20px;font-weight:700">VOTO NULO</span>';
    } else if (v.c && dig.length >= 2 && dig === v.c.num.slice(0, dig.length)) {
      info = 'Partido: ' + esc(v.c.sigla);
    }
    tela.innerHTML = '<div class="tela__voto"><div class="tela__seu">SEU VOTO PARA</div><div class="tela__cargo">' + v.urna + '</div>' +
      '<div class="tela__corpo"><div class="tela__info"><div class="tela__num">Número: ' + q + '</div>' + info + '</div>' + foto + '</div>' + (completo ? rod : '') + '</div>';
  }
  $('#tec').addEventListener('click', function (e) { var b = e.target.closest('[data-t]'); if (b) tecla(b.dataset.t, b); });
  document.addEventListener('keydown', function (e) {
    if (e.target.closest && e.target.closest('input')) return;
    if (/^\d$/.test(e.key)) tecla(e.key); else if (e.key === 'Enter') tecla('OK'); else if (e.key === 'Backspace') tecla('C');
  });
  atualiza(); desenha();
  if (veioLink) { grava(); toast('Colinha recebida com todos os votos'); }
})();
</script>
</body>
</html>
