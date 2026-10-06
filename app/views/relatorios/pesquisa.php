<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/views/relatorios/pesquisa.php
 * --------------------------------------------------------------
 * Folha "Resumo de Pesquisa" - documento operacional para telefonista.
 *
 * A tela tem DOIS modos, independentes:
 *
 *   1) MODO CELULAR (padrao em @media screen) - 90% do uso.
 *      Cada eleitor vira um card vertical com o telefone como botao
 *      (liga / WhatsApp), marcacoes com alvo de toque grande, busca,
 *      filtro por situacao e barra de progresso. As marcacoes ficam
 *      salvas APENAS neste aparelho (localStorage) - nao vao ao banco.
 *
 *   2) MODO IMPRESSAO (@media print) - A4 paisagem, identico ao
 *      template original: cabecalho azul "RESUMO DE PESQUISA",
 *      linha COORDENADOR / FISCAL / CONTATO e tabela de 4 colunas.
 *
 * Variaveis disponiveis:
 *   $usuario, $folhas, $liderancas, $lideranca_id, $gerado_em
 *
 * Cada item de $folhas e:
 *   ['coordenador', 'lideranca', 'lideranca_tel', 'eleitores',
 *    'linhas_extras', 'pagina', 'total_paginas', 'numero_inicial']
 */

/** Formata telefone BR (10 ou 11 digitos) -> (DD) NNNNN-NNNN */
$formatTel = function ($t) {
    $t = preg_replace('/\D+/', '', (string)$t);
    if (strlen($t) === 11) return sprintf('(%s) %s-%s', substr($t,0,2), substr($t,2,5), substr($t,7));
    if (strlen($t) === 10) return sprintf('(%s) %s-%s', substr($t,0,2), substr($t,2,4), substr($t,6));
    return $t;
};

/** So os digitos, para href="tel:" */
$telDigits = function ($t) {
    return preg_replace('/\D+/', '', (string)$t);
};

/** Digitos com DDI 55, para wa.me */
$telWa = function ($t) {
    $d = preg_replace('/\D+/', '', (string)$t);
    if ($d === '') return '';
    if (strlen($d) <= 11) $d = '55' . $d;
    return $d;
};

/** Iniciais do nome, para o avatar do card */
$iniciais = function ($nome) {
    $partes = preg_split('/\s+/', trim((string)$nome));
    $partes = array_values(array_filter($partes, function ($p) { return $p !== ''; }));
    if (empty($partes)) return '?';
    $a = mb_substr($partes[0], 0, 1, 'UTF-8');
    $b = count($partes) > 1 ? mb_substr($partes[count($partes) - 1], 0, 1, 'UTF-8') : '';
    return mb_strtoupper($a . $b, 'UTF-8');
};

/* ---- Agrupa as folhas por fiscal para o modo celular ----
   No papel a quebra em paginas importa; na tela, nao: a telefonista
   quer a lista corrida do fiscal, rolando. */
$porFiscal = [];
foreach ($folhas as $folha) {
    $chave = $folha['lideranca'] . '|' . $folha['coordenador'];
    if (!isset($porFiscal[$chave])) {
        $porFiscal[$chave] = [
            'coordenador'   => $folha['coordenador'],
            'lideranca'     => $folha['lideranca'],
            'lideranca_tel' => $folha['lideranca_tel'] ?? '',
            'eleitores'     => [],
        ];
    }
    foreach ($folha['eleitores'] as $e) {
        $porFiscal[$chave]['eleitores'][] = $e;
    }
}
$porFiscal = array_values($porFiscal);

$totalFolhas   = count($folhas);
$totalEleitores = 0;
foreach ($porFiscal as $g) { $totalEleitores += count($g['eleitores']); }
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#FFFFFF">
<meta name="color-scheme" content="light">
<title>Resumo de Pesquisa - <?= htmlspecialchars(APP_NAME) ?></title>
<style>
    /* ========== Configuracao da pagina PDF ========== */
    @page {
        size: A4 landscape;
        margin: 10mm 10mm 10mm 10mm;
    }

    * { box-sizing: border-box; }

    /* ========== Tokens ========== */
    :root {
        --azul:      #0033A0;
        --azul-2:    #1B4FC4;
        --azul-suave:#EEF3FD;
        --azul-cab:  #0033A0;  /* escuro: imprime bem em P&B */
        --vermelho:  #C8102E;
        --verde:     #157347;
        --verde-bg:  #EAF6EE;
        --wa:        #25D366;
        --linha:     #000000;
        --bg-cab:    #DCE9F7;
        --zebra:     #F4F7FB;

        --fundo:     #EDF1F6;
        --superf:    #FFFFFF;
        --texto:     #16202E;
        --texto-2:   #47566B;
        --mute:      #7B889B;
        --borda:     #DDE3EC;

        --r-sm: 8px;
        --r:    12px;
        --r-lg: 16px;

        --sombra-1: 0 1px 2px rgba(16,24,40,.05), 0 1px 3px rgba(16,24,40,.06);
        --sombra-2: 0 4px 12px rgba(16,24,40,.10);
        --sombra-topo: 0 2px 12px rgba(0,26,80,.28);
    }

    /* Modo escuro: a telefonista costuma trabalhar a noite. */
    @media not all { /* dark desativado */
        :root {
            --fundo:   #0F1520;
            --superf:  #18202D;
            --texto:   #EAF0F8;
            --texto-2: #AEBBCC;
            --mute:    #8492A6;
            --borda:   #2A3546;
            --azul-suave: #1C2740;
            --verde-bg:   #14261C;
            --sombra-1: 0 1px 2px rgba(0,0,0,.4);
            --sombra-2: 0 4px 14px rgba(0,0,0,.5);
        }
    }

    html, body {
        margin: 0;
        padding: 0;
        font-family: 'Inter', 'Segoe UI', 'Helvetica Neue', Roboto, -apple-system, sans-serif;
        color: var(--texto);
        font-size: 11pt;
        background: #fff;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        -webkit-text-size-adjust: 100%;
    }

    /* =========================================================
       MODO CELULAR (tela) - 90% do uso
       ========================================================= */
    @media screen {
        body {
            background: var(--fundo);
            font-size: 16px;
            line-height: 1.45;
        }
        /* A folha A4 nao existe na tela - so na impressao. */
        .folha { display: none !important; }
    }

    /* ---------- Barra fixa do topo ---------- */
    .topo {
        position: sticky;
        top: 0;
        z-index: 999;
        background: linear-gradient(180deg, var(--azul-2), var(--azul));
        color: #fff;
        padding: calc(.75rem + env(safe-area-inset-top, 0px)) 1rem .75rem;
        box-shadow: var(--sombra-topo);
    }
    .topo .interno { max-width: 720px; margin: 0 auto; }
    .topo .linha1 {
        display: flex;
        align-items: center;
        gap: .75rem;
    }
    .topo .tit {
        margin-right: auto;
        min-width: 0;
    }
    .topo .tit h1 {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 700;
        letter-spacing: -.01em;
        line-height: 1.2;
    }
    .topo .tit .sub {
        font-size: .76rem;
        opacity: .82;
        margin-top: .15rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .btn-topo {
        background: rgba(255,255,255,.14);
        color: #fff;
        border: 1px solid rgba(255,255,255,.32);
        border-radius: var(--r-sm);
        min-width: 44px;
        min-height: 44px;
        padding: 0 .8rem;
        font-weight: 600;
        font-size: .85rem;
        text-decoration: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .35rem;
        transition: background .15s ease, transform .1s ease;
        -webkit-tap-highlight-color: transparent;
    }
    .btn-topo:active { transform: scale(.96); }
    .btn-topo:hover  { background: rgba(255,255,255,.24); }

    /* Progresso geral */
    .progresso {
        margin-top: .7rem;
    }
    .progresso .barra {
        height: 6px;
        border-radius: 99px;
        background: rgba(255,255,255,.22);
        overflow: hidden;
    }
    .progresso .barra span {
        display: block;
        height: 100%;
        width: 0;
        border-radius: 99px;
        background: #6FE3A0;
        transition: width .3s ease;
    }
    .progresso .txt {
        font-size: .74rem;
        opacity: .9;
        margin-top: .3rem;
        display: flex;
        justify-content: space-between;
    }

    /* ---------- Busca + filtros ---------- */
    .ferramentas {
        background: var(--fundo);
        padding: .7rem 1rem .5rem;
        border-bottom: 1px solid var(--borda);
    }
    .ferramentas .interno { max-width: 720px; margin: 0 auto; }
    .busca {
        position: relative;
    }
    .busca input {
        width: 100%;
        min-height: 46px;
        padding: .6rem .9rem .6rem 2.3rem;
        border: 1.5px solid var(--borda);
        border-radius: var(--r-sm);
        background: var(--superf);
        color: var(--texto);
        font-family: inherit;
        font-size: 1rem;
        -webkit-appearance: none;
    }
    .busca input:focus {
        outline: none;
        border-color: var(--azul);
        box-shadow: 0 0 0 3px rgba(27,79,196,.18);
    }
    .busca .lupa {
        position: absolute;
        left: .75rem; top: 50%;
        transform: translateY(-50%);
        color: var(--mute);
        font-size: .95rem;
        pointer-events: none;
    }
    .filtros {
        display: flex;
        gap: .4rem;
        margin-top: .5rem;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        padding-bottom: .15rem;
    }
    .filtros::-webkit-scrollbar { display: none; }
    .filtro {
        flex: 0 0 auto;
        min-height: 40px;
        padding: .45rem .9rem;
        border: 1.5px solid var(--borda);
        border-radius: 99px;
        background: var(--superf);
        color: var(--texto-2);
        font-family: inherit;
        font-size: .85rem;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: background .15s ease, color .15s ease, border-color .15s ease;
        -webkit-tap-highlight-color: transparent;
    }
    .filtro[aria-pressed="true"] {
        background: var(--azul);
        border-color: var(--azul);
        color: #fff;
    }

    /* ---------- Aviso ---------- */
    .aviso-local {
        max-width: 720px;
        margin: .85rem auto 0;
        padding: .65rem .85rem;
        background: #FFF8E1;
        border: 1px solid #F0D48A;
        border-left: 4px solid #E0A800;
        border-radius: var(--r-sm);
        font-size: .82rem;
        color: #5C4400;
        line-height: 1.4;
    }
    @media screen and (min-width: 720px) { .aviso-local { margin-left: auto; margin-right: auto; } }
    @media screen and (max-width: 719px) { .aviso-local { margin-left: 1rem; margin-right: 1rem; } }
    @media not all { /* dark desativado */
        .aviso-local {
            background: #2A2312;
            border-color: #5A4A1E;
            border-left-color: #E0A800;
            color: #F2DFA8;
        }
    }

    /* ---------- Grupo (fiscal) ---------- */
    .grupo {
        max-width: 720px;
        margin: 1rem auto 0;
        padding: 0 1rem;
    }
    .grupo-cab {
        background: var(--superf);
        border: 1px solid var(--borda);
        border-radius: var(--r);
        padding: .95rem 1rem;
        margin-bottom: .8rem;
        box-shadow: var(--sombra-1);
    }
    .grupo-cab .quem {
        display: flex;
        align-items: center;
        gap: .7rem;
        margin-bottom: .85rem;
    }
    .grupo-cab .selo {
        flex: 0 0 auto;
        width: 42px; height: 42px;
        border-radius: 50%;
        background: var(--azul-suave);
        color: var(--azul);
        font-weight: 700;
        font-size: .95rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .grupo-cab .rot {
        display: block;
        font-size: .67rem;
        text-transform: uppercase;
        letter-spacing: .07em;
        color: var(--mute);
        font-weight: 700;
    }
    .grupo-cab .val {
        display: block;
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--texto);
        line-height: 1.25;
        word-break: break-word;
    }
    .grupo-cab .coord {
        font-size: .82rem;
        color: var(--texto-2);
        margin-bottom: .85rem;
    }
    .grupo-cab .coord strong { color: var(--texto); font-weight: 600; }
    .grupo-cab .prog-fiscal {
        display: flex;
        align-items: center;
        gap: .6rem;
        margin-top: .85rem;
        font-size: .78rem;
        color: var(--texto-2);
    }
    .grupo-cab .prog-fiscal .barra {
        flex: 1;
        height: 6px;
        border-radius: 99px;
        background: var(--borda);
        overflow: hidden;
    }
    .grupo-cab .prog-fiscal .barra span {
        display: block; height: 100%; width: 0;
        background: var(--verde);
        border-radius: 99px;
        transition: width .3s ease;
    }

    /* ---------- Card do eleitor ---------- */
    .card {
        background: var(--superf);
        border: 1px solid var(--borda);
        border-radius: var(--r);
        padding: .9rem;
        margin-bottom: .75rem;
        box-shadow: var(--sombra-1);
        transition: box-shadow .2s ease, border-color .2s ease, background .2s ease;
    }
    .card.feito {
        border-color: rgba(21,115,71,.45);
        background: var(--verde-bg);
    }
    .card-topo {
        display: flex;
        align-items: center;
        gap: .7rem;
        margin-bottom: .8rem;
    }
    .card .avatar {
        flex: 0 0 auto;
        position: relative;
        width: 44px; height: 44px;
        border-radius: 50%;
        background: var(--azul-suave);
        color: var(--azul);
        font-weight: 700;
        font-size: .9rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .card.feito .avatar {
        background: var(--verde);
        color: #fff;
    }
    .card .avatar .ini { transition: opacity .15s ease; }
    .card.feito .avatar .ini { opacity: 0; }
    .card .avatar::after {
        content: '\2713';
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        font-weight: 700;
        opacity: 0;
        transition: opacity .15s ease;
    }
    .card.feito .avatar::after { opacity: 1; }
    .card .id-eleitor { min-width: 0; flex: 1; }
    .card .nome {
        font-size: 1.03rem;
        font-weight: 700;
        line-height: 1.25;
        word-break: break-word;
        letter-spacing: -.01em;
    }
    .card .zs {
        font-size: .76rem;
        color: var(--mute);
        margin-top: .15rem;
    }
    .card .seq {
        flex: 0 0 auto;
        align-self: flex-start;
        font-size: .72rem;
        font-weight: 700;
        color: var(--mute);
        background: var(--fundo);
        border-radius: 99px;
        padding: .15rem .5rem;
    }

    /* Telefone como botao - o ganho principal no celular */
    .tels {
        display: flex;
        flex-direction: column;
        gap: .45rem;
        margin-bottom: .8rem;
    }
    .tel-linha { display: flex; gap: .45rem; }
    .btn-tel {
        flex: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .45rem;
        min-height: 48px;
        padding: .5rem .8rem;
        border-radius: var(--r-sm);
        background: var(--azul);
        color: #fff;
        font-weight: 700;
        font-size: 1rem;
        text-decoration: none;
        letter-spacing: .01em;
        box-shadow: var(--sombra-1);
        transition: transform .1s ease, background .15s ease;
        -webkit-tap-highlight-color: transparent;
    }
    .btn-tel:active { transform: scale(.98); background: var(--azul-2); }
    .btn-wa {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 56px;
        min-height: 48px;
        padding: .5rem .75rem;
        border-radius: var(--r-sm);
        background: var(--wa);
        color: #06301A;
        font-weight: 700;
        font-size: .82rem;
        text-decoration: none;
        box-shadow: var(--sombra-1);
        transition: transform .1s ease;
    }
    .btn-wa:active { transform: scale(.98); }
    .sem-tel {
        min-height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1.5px dashed var(--borda);
        border-radius: var(--r-sm);
        color: var(--mute);
        font-size: .87rem;
    }

    /* Marcacoes com alvo de toque grande (>= 44px) */
    .marcacoes {
        display: flex;
        flex-wrap: wrap;
        gap: .4rem;
        margin-bottom: .7rem;
    }
    .marcacoes .rotulo {
        width: 100%;
        font-size: .67rem;
        text-transform: uppercase;
        letter-spacing: .07em;
        color: var(--mute);
        font-weight: 700;
        margin-bottom: .15rem;
    }
    .chip {
        flex: 1 1 auto;
        min-width: 92px;
        min-height: 46px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: .5rem .7rem;
        border: 1.5px solid var(--borda);
        border-radius: var(--r-sm);
        background: var(--superf);
        color: var(--texto-2);
        font-family: inherit;
        font-size: .88rem;
        font-weight: 600;
        cursor: pointer;
        user-select: none;
        transition: background .15s ease, color .15s ease, border-color .15s ease, transform .1s ease;
        -webkit-tap-highlight-color: transparent;
    }
    .chip:active { transform: scale(.97); }
    .chip[aria-pressed="true"] {
        background: var(--azul);
        border-color: var(--azul);
        color: #fff;
    }
    .chip.res[aria-pressed="true"] {
        background: var(--verde);
        border-color: var(--verde);
        color: #fff;
    }

    .card textarea {
        width: 100%;
        min-height: 62px;
        padding: .65rem .75rem;
        border: 1.5px solid var(--borda);
        border-radius: var(--r-sm);
        background: var(--superf);
        font-family: inherit;
        font-size: .95rem;
        color: var(--texto);
        resize: vertical;
    }
    .card textarea:focus {
        outline: none;
        border-color: var(--azul);
        box-shadow: 0 0 0 3px rgba(27,79,196,.18);
    }

    :focus-visible {
        outline: 2px solid var(--azul);
        outline-offset: 2px;
    }

    /* Nada encontrado na busca / filtro */
    .vazio-busca {
        max-width: 720px;
        margin: 2rem auto;
        padding: 2rem 1rem;
        text-align: center;
        color: var(--mute);
        font-size: .9rem;
    }

    .rodape-tela {
        text-align: center;
        color: var(--mute);
        font-size: .76rem;
        padding: 1.5rem 1rem calc(2.5rem + env(safe-area-inset-bottom, 0px));
        line-height: 1.6;
    }

    /* Voltar ao topo */
    .subir {
        position: fixed;
        right: 1rem;
        bottom: calc(1rem + env(safe-area-inset-bottom, 0px));
        width: 48px; height: 48px;
        border-radius: 50%;
        border: none;
        background: var(--azul);
        color: #fff;
        font-size: 1.2rem;
        box-shadow: var(--sombra-2);
        cursor: pointer;
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 997;
    }
    .subir.ver { display: flex; }

    @media (prefers-reduced-motion: reduce) {
        * { transition: none !important; }
    }

    /* =========================================================
       MODO IMPRESSAO - A4 paisagem (template original)
       ========================================================= */
    @media print {
        .topo, .ferramentas, .aviso-local, .grupo,
        .rodape-tela, .vazio-busca, .subir { display: none !important; }
        body { background: #fff; }

        .folha {
            page-break-after: always;
            padding: 0;
        }
        .folha:last-child { page-break-after: auto; }

        /* Borda externa preta unindo header + cabecalho + tabela + data. */
        .moldura {
            border: 2px solid var(--linha);
            border-radius: 4px;
            overflow: hidden;
        }

        .barra-titulo {
            background: var(--azul-cab);
            color: #fff;
            font-size: 15pt;
            font-weight: 700;
            text-align: center;
            padding: 6px 0;
            letter-spacing: .5px;
        }

        .linha-cabecalho {
            display: flex;
            border-top: 1px solid var(--linha);
            font-size: 10.5pt;
            background: #fff;
        }
        .linha-cabecalho .col {
            flex: 1;
            padding: 4px 14px;
            overflow: hidden;
            min-width: 0;
        }
        .linha-cabecalho .col + .col { border-left: 1px solid var(--linha); }
        /* Rotulo pequeno em cima, valor em destaque embaixo. */
        .linha-cabecalho .label {
            display: block;
            font-size: 7pt;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: #555;
            font-weight: 600;
        }
        .linha-cabecalho .valor {
            display: block;
            font-size: 11pt;
            font-weight: 700;
            color: #000;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .linha-cabecalho .col.tel { flex: 0 0 24%; }

        /* ========== Tabela ========== */
        table.pesq {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.pesq thead th {
            background: var(--bg-cab);
            color: #000;
            text-align: center;
            font-size: 9.5pt;
            font-weight: 700;
            padding: 5px 6px;
            border-top: 1px solid var(--linha);
            border-bottom: 1px solid var(--linha);
            text-transform: uppercase;
            letter-spacing: .3px;
        }
        table.pesq thead th + th { border-left: 1px solid var(--linha); }
        table.pesq tbody td {
            border-top: 1px solid var(--linha);
            padding: 2px 6px;
            vertical-align: middle;
            /* 11mm x 13 linhas = 143mm, o que sobra em A4 paisagem depois
               do cabecalho/rodape enxutos. Um fiscal lotado (25) sai em
               2 folhas e cada eleitor mantem 2 pautas de comentario. */
            height: 11mm;
        }
        table.pesq tbody td + td { border-left: 1px solid var(--linha); }
        /* Zebra: evita pular linha ao ler de longe, funciona em P&B. */
        table.pesq tbody tr:nth-child(even) td { background: var(--zebra); }
        /* Linhas vazias ficam visivelmente "para acrescentar". */
        table.pesq tbody tr.vazia td { background: #F0F0F0; }

        /* Larguras das colunas - calibradas para A4 paisagem */
        col.col-num    { width: 4%; }
        col.col-nome   { width: 30%; }
        col.col-estfed { width: 14%; }
        col.col-result { width: 52%; }

        /* Celula de observacoes: duas pautas para escrever a mao. */
        td.obs { padding: 3px 8px 2px; vertical-align: top; }
        td.obs .pauta {
            border-bottom: 1px dotted #9aa3ad;
            height: 4.5mm;
        }
        td.obs .pauta:last-child { border-bottom: 0; }

        table.pesq td.num {
            text-align: center;
            font-weight: 700;
            font-size: 9pt;
            color: #000;
            padding: 2px 2px;
        }
        table.pesq tr.vazia td.num { color: #666; font-weight: 600; }

        /* Caixas Estadual/Federal - 15px, confortavel para caneta */
        .apt-list {
            display: flex; flex-direction: row; gap: 14px;
            align-items: center; justify-content: center;
            font-size: 8.5pt; line-height: 1;
        }
        .apt {
            display: inline-flex; align-items: center; gap: 5px;
            font-weight: 600; white-space: nowrap; color: #000;
        }
        .apt .apt-box {
            width: 15px; height: 15px;
            border: 1.2px solid #000;
            background: #fff;
            flex: 0 0 15px;
        }

        /* Nome + numero compactos numa unica linha */
        .eleitor { font-size: 8.5pt; line-height: 1.15; }
        .eleitor .nm { font-weight: 700; color: #000; font-size: 9pt; }
        /* Preto em negrito: azul claro some em impressao P&B. */
        .eleitor .tel {
            color: #000;
            font-weight: 700;
            font-size: 8.5pt;
            letter-spacing: .2px;
        }
        .eleitor .extra { color: #444; font-size: 7.5pt; }

        /* Faixa final DENTRO da moldura */
        .data-manual {
            border-top: 1px solid var(--linha);
            padding: 5px 10px;
            font-size: 9.5pt;
            font-weight: 600;
            color: #000;
            display: flex;
            align-items: center;
            gap: 14px;
            background: #fff;
        }
        .data-manual .campo {
            flex: 1;
            border-bottom: 1.2px solid #000;
            height: 16px;
        }

        .pe-folha {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 4px;
            font-size: 8pt;
            color: #444;
            padding: 0 4px;
        }
        .pe-folha .marca-al {
            color: #000;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .pe-folha .marca-al .stripe {
            display: inline-block;
            width: 4px; height: 11px;
            background: var(--vermelho);
            vertical-align: middle;
            margin-right: 6px;
        }
    }

    /* Mensagem quando nao ha fiscais */
    .sem-dados {
        max-width: 700px;
        margin: 2rem auto;
        background: var(--superf);
        border: 1px solid var(--borda);
        border-left: 4px solid var(--vermelho);
        padding: 1.5rem;
        border-radius: var(--r);
        box-shadow: var(--sombra-1);
    }
    .sem-dados h3 { color: var(--azul); margin: 0 0 .5rem; }
    .sem-dados p  { margin: 0; color: var(--texto-2); }
</style>
</head>
<body>

<!-- ===== Barra fixa do topo (oculta no PDF) ===== -->
<div class="topo">
    <div class="interno">
        <div class="linha1">
            <div class="tit">
                <h1>Resumo de Pesquisa</h1>
                <div class="sub">
                    <?= count($porFiscal) ?> fiscal(is) &middot; <?= $totalEleitores ?> eleitor(es)
                    &middot; <?= $totalFolhas ?> folha(s)
                </div>
            </div>
            <button type="button" class="btn-topo" onclick="window.print()" title="Imprimir ou salvar em PDF">
                &#128424; <span class="rot-btn">PDF</span>
            </button>
            <a class="btn-topo" href="<?= BASE_URL ?>/relatorios" title="Voltar">&#8592;</a>
        </div>

        <?php if (!empty($folhas)): ?>
            <div class="progresso">
                <div class="barra"><span id="prog-geral"></span></div>
                <div class="txt">
                    <span id="prog-txt">0 de <?= $totalEleitores ?> contatados</span>
                    <span id="prog-pct">0%</span>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (empty($folhas)): ?>
    <div class="sem-dados">
        <h3>Nenhum fiscal encontrado</h3>
        <p>Cadastre fiscais em <a href="<?= BASE_URL ?>/usuarios">Usuarios</a> antes de gerar a folha de pesquisa.</p>
    </div>
<?php else: ?>

    <!-- ===== Busca e filtros ===== -->
    <div class="ferramentas">
        <div class="interno">
            <div class="busca">
                <span class="lupa">&#128269;</span>
                <input type="search" id="busca" placeholder="Buscar por nome ou telefone..."
                       autocomplete="off" aria-label="Buscar eleitor">
            </div>
            <div class="filtros">
                <button type="button" class="filtro" data-filtro="todos"     aria-pressed="true">Todos</button>
                <button type="button" class="filtro" data-filtro="pendentes" aria-pressed="false">Pendentes</button>
                <button type="button" class="filtro" data-filtro="feitos"    aria-pressed="false">Contatados</button>
            </div>
        </div>
    </div>

    <div class="aviso-local">
        Esta &eacute; a <strong>folha para impress&atilde;o</strong>. As marca&ccedil;&otilde;es
        feitas aqui ficam <strong>apenas neste aparelho</strong> e n&atilde;o v&atilde;o para o
        sistema. Para trabalhar com grava&ccedil;&atilde;o no banco, use o
        <a href="<?= BASE_URL ?>/relatorios/pesquisa"><strong>Painel de pesquisa</strong></a>.
    </div>

    <!-- ===== MODO CELULAR: um card por eleitor ===== -->
    <?php foreach ($porFiscal as $g): ?>
        <div class="grupo">
            <div class="grupo-cab">
                <div class="quem">
                    <span class="selo"><?= htmlspecialchars($iniciais($g['lideranca'])) ?></span>
                    <span>
                        <span class="rot">Fiscal</span>
                        <span class="val"><?= htmlspecialchars($g['lideranca']) ?></span>
                    </span>
                </div>

                <div class="coord">
                    Coordenador: <strong><?= htmlspecialchars($g['coordenador']) ?></strong>
                </div>

                <?php $fd = $telDigits($g['lideranca_tel']); ?>
                <?php if ($fd !== ''): ?>
                    <div class="tel-linha">
                        <a class="btn-tel" href="tel:<?= htmlspecialchars($fd) ?>">
                            &#9742; <?= htmlspecialchars($formatTel($g['lideranca_tel'])) ?>
                        </a>
                        <a class="btn-wa" target="_blank" rel="noopener"
                           href="https://wa.me/<?= htmlspecialchars($telWa($g['lideranca_tel'])) ?>">WhatsApp</a>
                    </div>
                <?php else: ?>
                    <div class="sem-tel">Fiscal sem telefone cadastrado</div>
                <?php endif; ?>

                <div class="prog-fiscal">
                    <span class="barra"><span></span></span>
                    <span class="txt">0/<?= count($g['eleitores']) ?></span>
                </div>
            </div>

            <?php $n = 1; ?>
            <?php foreach ($g['eleitores'] as $e): ?>
                <?php
                    $chaveCard = 'pesq:' . md5($g['lideranca'] . '|' . ($e['id'] ?? ($e['nome'] . $e['telefone'])));
                    $busca = mb_strtolower($e['nome'], 'UTF-8') . ' '
                           . $telDigits($e['telefone'] ?? '') . ' '
                           . $telDigits($e['telefone2'] ?? '');
                ?>
                <div class="card" data-chave="<?= htmlspecialchars($chaveCard) ?>"
                     data-busca="<?= htmlspecialchars($busca) ?>">
                    <div class="card-topo">
                        <span class="avatar"><span class="ini"><?= htmlspecialchars($iniciais($e['nome'])) ?></span></span>
                        <div class="id-eleitor">
                            <div class="nome"><?= htmlspecialchars($e['nome']) ?></div>
                            <?php if (!empty($e['zona_eleitoral']) || !empty($e['secao'])): ?>
                                <div class="zs">
                                    Zona <?= htmlspecialchars($e['zona_eleitoral']) ?>
                                    &middot; Se&ccedil;&atilde;o <?= htmlspecialchars($e['secao']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <span class="seq"><?= $n++ ?></span>
                    </div>

                    <div class="tels">
                        <?php foreach ([$e['telefone'] ?? '', $e['telefone2'] ?? ''] as $tel): ?>
                            <?php $d = $telDigits($tel); if ($d === '') continue; ?>
                            <div class="tel-linha">
                                <a class="btn-tel" href="tel:<?= htmlspecialchars($d) ?>">
                                    &#9742; <?= htmlspecialchars($formatTel($tel)) ?>
                                </a>
                                <a class="btn-wa" target="_blank" rel="noopener"
                                   href="https://wa.me/<?= htmlspecialchars($telWa($tel)) ?>">WhatsApp</a>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($telDigits($e['telefone'] ?? '') === '' && $telDigits($e['telefone2'] ?? '') === ''): ?>
                            <div class="sem-tel">Sem telefone cadastrado</div>
                        <?php endif; ?>
                    </div>

                    <div class="marcacoes">
                        <span class="rotulo">Est. / Fed.</span>
                        <button type="button" class="chip" data-marca="est" aria-pressed="false">Estadual</button>
                        <button type="button" class="chip" data-marca="fed" aria-pressed="false">Federal</button>
                    </div>

                    <div class="marcacoes">
                        <span class="rotulo">Resultado da liga&ccedil;&atilde;o</span>
                        <button type="button" class="chip res" data-marca="atendeu"     aria-pressed="false">Atendeu</button>
                        <button type="button" class="chip res" data-marca="nao_atendeu" aria-pressed="false">N&atilde;o atendeu</button>
                        <button type="button" class="chip res" data-marca="recado"      aria-pressed="false">Recado</button>
                        <button type="button" class="chip res" data-marca="errado"      aria-pressed="false">N&uacute;mero errado</button>
                    </div>

                    <textarea placeholder="Observa&ccedil;&otilde;es..." data-marca="obs"></textarea>
                </div>
            <?php endforeach; ?>

            <?php if (empty($g['eleitores'])): ?>
                <div class="card">
                    <div class="zs">Este fiscal ainda n&atilde;o tem eleitores cadastrados.</div>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="vazio-busca" id="vazio-busca" style="display:none">
        Nenhum eleitor encontrado com esse filtro.
    </div>

    <div class="rodape-tela">
        <?= htmlspecialchars(APP_NAME) ?> &middot; Documento Confidencial<br>
        Gerado em <?= htmlspecialchars($gerado_em) ?>
    </div>

    <button type="button" class="subir" id="subir" title="Voltar ao topo" aria-label="Voltar ao topo">&#8593;</button>

    <!-- ===== MODO IMPRESSAO: folhas A4 paisagem ===== -->
    <?php $numFolha = 0; ?>
    <?php foreach ($folhas as $folha): ?>
        <?php $numFolha++; ?>
        <section class="folha">
            <div class="moldura">
                <div class="barra-titulo">RESUMO DE PESQUISA</div>

                <div class="linha-cabecalho">
                    <div class="col">
                        <span class="label">Coordenador</span>
                        <span class="valor"><?= htmlspecialchars($folha['coordenador']) ?></span>
                    </div>
                    <div class="col">
                        <span class="label">Fiscal</span>
                        <span class="valor"><?= htmlspecialchars($folha['lideranca']) ?></span>
                    </div>
                    <div class="col tel">
                        <span class="label">Contato do fiscal</span>
                        <span class="valor">
                            &#9742; <?= htmlspecialchars($formatTel($folha['lideranca_tel'] ?? '') ?: '-') ?>
                        </span>
                    </div>
                </div>

                <table class="pesq">
                    <colgroup>
                        <col class="col-num">
                        <col class="col-nome">
                        <col class="col-estfed">
                        <col class="col-result">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>N&ordm;</th>
                            <th>Nome e Numero</th>
                            <th>Est. / Fed.</th>
                            <th>Resultado e Observacoes</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $n = (int)($folha['numero_inicial'] ?? 1); ?>
                    <?php foreach ($folha['eleitores'] as $e): ?>
                        <tr>
                            <td class="num"><?= $n++ ?></td>
                            <td class="eleitor">
                                <span class="nm"><?= htmlspecialchars($e['nome']) ?></span>
                                <span class="tel">&middot; <?= htmlspecialchars($formatTel($e['telefone'])) ?></span>
                                <?php if (!empty($e['telefone2'])): ?>
                                    <span class="tel">/ <?= htmlspecialchars($formatTel($e['telefone2'])) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($e['zona_eleitoral']) || !empty($e['secao'])): ?>
                                    <span class="extra">
                                        &middot; Z<?= htmlspecialchars($e['zona_eleitoral']) ?>/S<?= htmlspecialchars($e['secao']) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="apt-list">
                                    <span class="apt"><span class="apt-box"></span>Est</span>
                                    <span class="apt"><span class="apt-box"></span>Fed</span>
                                </div>
                            </td>
                            <td class="obs">
                                <div class="pauta"></div>
                                <div class="pauta"></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php for ($i = 0; $i < (int)$folha['linhas_extras']; $i++): ?>
                        <tr class="vazia">
                            <td class="num"><?= $n++ ?></td>
                            <td></td><td></td>
                            <td class="obs">
                                <div class="pauta"></div>
                                <div class="pauta"></div>
                            </td>
                        </tr>
                    <?php endfor; ?>
                    </tbody>
                </table>

                <div class="data-manual">
                    <span>DATA DA PESQUISA:</span>
                    <span class="campo">&nbsp;</span>
                    <span>RESPONSAVEL:</span>
                    <span class="campo">&nbsp;</span>
                </div>
            </div>

            <div class="pe-folha">
                <span class="marca-al">
                    <span class="stripe"></span> <?= htmlspecialchars(APP_NAME) ?>
                </span>
                <span>
                    <?php if ((int)$folha['total_paginas'] > 1): ?>
                        Folha <?= (int)$folha['pagina'] ?>/<?= (int)$folha['total_paginas'] ?> do fiscal
                        &middot;
                    <?php endif; ?>
                    P&aacute;gina <?= $numFolha ?> de <?= $totalFolhas ?>
                    &middot; Gerado em <?= htmlspecialchars($gerado_em) ?>
                </span>
                <span>Documento Confidencial</span>
            </div>
        </section>
    <?php endforeach; ?>

<?php endif; ?>

<script>
/* Modo celular: marcacoes, progresso, busca e filtro.
   As marcacoes ficam APENAS neste aparelho (localStorage) - nada vai
   para o banco. Se/quando existir gravacao no servidor, o bloco de
   persistencia vira um POST. */
(function () {
    var cards = Array.prototype.slice.call(document.querySelectorAll('.card[data-chave]'));
    if (!cards.length) return;

    var RESULTADOS = ['atendeu', 'nao_atendeu', 'recado', 'errado'];

    var temStorage = (function () {
        try {
            window.localStorage.setItem('__t', '1');
            window.localStorage.removeItem('__t');
            return true;
        } catch (e) { return false; }
    })();

    function ler(chave) {
        if (!temStorage) return {};
        try { return JSON.parse(window.localStorage.getItem(chave) || '{}'); }
        catch (e) { return {}; }
    }
    function gravar(chave, dados) {
        if (!temStorage) return;
        try { window.localStorage.setItem(chave, JSON.stringify(dados)); } catch (e) {}
    }
    function contatado(estado) {
        return RESULTADOS.some(function (k) { return !!estado[k]; });
    }

    /* ---------- Estado de cada card ---------- */
    cards.forEach(function (card) {
        var chave  = card.getAttribute('data-chave');
        var estado = ler(chave);
        card._estado = estado;

        Array.prototype.forEach.call(card.querySelectorAll('.chip'), function (chip) {
            var m = chip.getAttribute('data-marca');
            if (estado[m]) chip.setAttribute('aria-pressed', 'true');

            chip.addEventListener('click', function () {
                var ligado = chip.getAttribute('aria-pressed') === 'true';
                // Resultado e escolha unica; Est./Fed. sao independentes.
                if (chip.classList.contains('res') && !ligado) {
                    Array.prototype.forEach.call(card.querySelectorAll('.chip.res'), function (o) {
                        o.setAttribute('aria-pressed', 'false');
                        delete estado[o.getAttribute('data-marca')];
                    });
                }
                if (ligado) { delete estado[m]; } else { estado[m] = 1; }
                chip.setAttribute('aria-pressed', ligado ? 'false' : 'true');
                gravar(chave, estado);
                pintar(card);
                atualizarProgresso();
                aplicarFiltro();
            });
        });

        var ta = card.querySelector('textarea');
        if (ta) {
            if (estado.obs) ta.value = estado.obs;
            ta.addEventListener('input', function () {
                if (ta.value.trim() === '') delete estado.obs;
                else estado.obs = ta.value;
                gravar(chave, estado);
            });
        }

        pintar(card);
    });

    /* Card com resultado marcado ganha destaque verde e check no avatar. */
    function pintar(card) {
        if (contatado(card._estado)) card.classList.add('feito');
        else card.classList.remove('feito');
    }

    /* ---------- Progresso geral e por fiscal ---------- */
    var progGeral = document.getElementById('prog-geral');
    var progTxt   = document.getElementById('prog-txt');
    var progPct   = document.getElementById('prog-pct');

    function atualizarProgresso() {
        var feitos = cards.filter(function (c) { return contatado(c._estado); }).length;
        var pct = cards.length ? Math.round((feitos / cards.length) * 100) : 0;
        if (progGeral) progGeral.style.width = pct + '%';
        if (progTxt)   progTxt.textContent = feitos + ' de ' + cards.length + ' contatados';
        if (progPct)   progPct.textContent = pct + '%';

        Array.prototype.forEach.call(document.querySelectorAll('.grupo'), function (grupo) {
            var meus = Array.prototype.slice.call(grupo.querySelectorAll('.card[data-chave]'));
            if (!meus.length) return;
            var f = meus.filter(function (c) { return contatado(c._estado); }).length;
            var barra = grupo.querySelector('.prog-fiscal .barra span');
            var txt   = grupo.querySelector('.prog-fiscal .txt');
            if (barra) barra.style.width = Math.round((f / meus.length) * 100) + '%';
            if (txt)   txt.textContent = f + '/' + meus.length;
        });
    }

    /* ---------- Busca e filtro ---------- */
    var busca   = document.getElementById('busca');
    var vazio   = document.getElementById('vazio-busca');
    var filtros = Array.prototype.slice.call(document.querySelectorAll('.filtro'));
    var filtroAtual = 'todos';

    function normalizar(s) {
        s = (s || '').toLowerCase();
        // Remove acentos para a busca nao depender de digitacao exata.
        if (s.normalize) s = s.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        return s;
    }

    function aplicarFiltro() {
        var termo = normalizar(busca ? busca.value.trim() : '');
        var termoDigitos = termo.replace(/\D+/g, '');
        var visiveis = 0;

        cards.forEach(function (card) {
            var alvo = normalizar(card.getAttribute('data-busca'));
            var casaTermo = termo === ''
                || alvo.indexOf(termo) !== -1
                || (termoDigitos !== '' && alvo.indexOf(termoDigitos) !== -1);

            var feito = contatado(card._estado);
            var casaFiltro = filtroAtual === 'todos'
                || (filtroAtual === 'feitos' && feito)
                || (filtroAtual === 'pendentes' && !feito);

            var mostrar = casaTermo && casaFiltro;
            card.style.display = mostrar ? '' : 'none';
            if (mostrar) visiveis++;
        });

        // Esconde o bloco do fiscal que ficou sem nenhum card visivel.
        Array.prototype.forEach.call(document.querySelectorAll('.grupo'), function (grupo) {
            var meus = Array.prototype.slice.call(grupo.querySelectorAll('.card[data-chave]'));
            var algum = meus.some(function (c) { return c.style.display !== 'none'; });
            grupo.style.display = (meus.length && !algum) ? 'none' : '';
        });

        if (vazio) vazio.style.display = visiveis ? 'none' : '';
    }

    if (busca) busca.addEventListener('input', aplicarFiltro);
    filtros.forEach(function (b) {
        b.addEventListener('click', function () {
            filtros.forEach(function (o) { o.setAttribute('aria-pressed', 'false'); });
            b.setAttribute('aria-pressed', 'true');
            filtroAtual = b.getAttribute('data-filtro');
            aplicarFiltro();
        });
    });

    /* ---------- Voltar ao topo ---------- */
    var subir = document.getElementById('subir');
    if (subir) {
        window.addEventListener('scroll', function () {
            if (window.pageYOffset > 600) subir.classList.add('ver');
            else subir.classList.remove('ver');
        }, { passive: true });
        subir.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    atualizarProgresso();
    aplicarFiltro();
})();
</script>

</body>
</html>
