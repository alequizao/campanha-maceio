<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Contatos dos Fiscais - folha para impressao / "Salvar como PDF".
 * Variaveis: $usuario, $grupos, $delegado_id, $coordenador_nome,
 *            $incluir_inativos, $total_fiscais, $sem_telefone, $gerado_em
 */
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Contatos dos Fiscais - <?= htmlspecialchars(APP_NAME) ?></title>
<style>
@page { size: A4; margin: 14mm 12mm 16mm 12mm; }
* { box-sizing: border-box; }
:root {
    --azul:     #0033A0;
    --vermelho: #C8102E;
    --texto:    #1F2937;
    --mute:     #6B7280;
    --linha:    #E1E5EA;
    --bg:       #F8FAFC;
}
html, body {
    margin: 0; padding: 0; background: #fff; color: var(--texto);
    font-family: 'Segoe UI', 'Helvetica Neue', Roboto, -apple-system, sans-serif;
    font-size: 10.5pt; line-height: 1.4;
    -webkit-print-color-adjust: exact; print-color-adjust: exact;
}
.topo {
    display: flex; align-items: flex-end; justify-content: space-between;
    border-bottom: 3px solid var(--azul); padding-bottom: 6px; margin-bottom: 10px;
}
.topo h1 { margin: 0; font-size: 16pt; color: var(--azul); }
.topo .sub { font-size: 9pt; color: var(--mute); text-align: right; }
.resumo { display: flex; gap: 8px; margin-bottom: 12px; }
.resumo div {
    flex: 1; background: var(--bg); border: 1px solid var(--linha);
    border-radius: 6px; padding: 6px 8px;
}
.resumo .rot { font-size: 7.5pt; text-transform: uppercase; letter-spacing: .4px; color: var(--mute); }
.resumo .val { font-size: 14pt; font-weight: 700; color: var(--azul); }

h2.coord {
    margin: 14px 0 6px; font-size: 11.5pt; color: #fff; background: var(--azul);
    padding: 4px 8px; border-radius: 4px;
}
h2.coord span { font-weight: 400; font-size: 9pt; opacity: .9; float: right; }

table { width: 100%; border-collapse: collapse; page-break-inside: auto; }
thead { display: table-header-group; }
tr { page-break-inside: avoid; }
th {
    background: #EEF2F8; border: 1px solid var(--linha); text-align: left;
    padding: 4px 6px; font-size: 8.5pt; text-transform: uppercase; letter-spacing: .3px;
}
td { border: 1px solid var(--linha); padding: 4px 6px; font-size: 9.5pt; vertical-align: top; }
td.num, th.num { text-align: center; width: 26px; color: var(--mute); }
td.tel { font-weight: 700; font-size: 10.5pt; }
td.qtd, th.qtd { text-align: center; width: 60px; }
.mail { color: var(--mute); font-size: 8pt; }
.inativo { color: var(--vermelho); font-size: 8pt; font-weight: 700; }
.repetido { background: var(--vermelho); color:#fff; font-size: 7pt; font-weight: 700;
            padding: 1px 5px; border-radius: 8px; text-transform: uppercase; letter-spacing:.3px; }
.vazio { color: var(--mute); font-style: italic; }
.rodape {
    margin-top: 14px; padding-top: 6px; border-top: 1px solid var(--linha);
    font-size: 8pt; color: var(--mute); display: flex; justify-content: space-between;
}
.barra-print { text-align: center; margin-bottom: 12px; }
.barra-print button, .barra-print a {
    font: inherit; padding: 6px 14px; margin: 0 4px; border-radius: 6px;
    border: 1px solid var(--azul); background: var(--azul); color: #fff;
    cursor: pointer; text-decoration: none;
}
.barra-print a { background: #fff; color: var(--azul); }
@media print { .barra-print { display: none; } }
</style>
</head>
<body>

<div class="barra-print">
    <button onclick="window.print()">Salvar como PDF / Imprimir</button>
    <a href="<?= BASE_URL ?>/relatorios/contatos-fiscais">Voltar</a>
</div>

<div class="topo">
    <div>
        <h1>Contatos dos Fiscais</h1>
        <div style="font-size:9pt; color:var(--mute);">
            <?= $coordenador_nome !== '' ? 'Coordenador: <strong>' . htmlspecialchars($coordenador_nome) . '</strong>' : 'Todos os coordenadores' ?>
            <?= $incluir_inativos ? ' &middot; incluindo inativos' : '' ?>
        </div>
    </div>
    <div class="sub">
        <?= htmlspecialchars(APP_NAME) ?><br>
        Gerado em <?= htmlspecialchars($gerado_em) ?>
    </div>
</div>

<div class="resumo">
    <div><div class="rot">Fiscais</div><div class="val"><?= (int)$total_fiscais ?></div></div>
    <div><div class="rot">Coordenadores</div><div class="val"><?= count($grupos) ?></div></div>
    <div><div class="rot">Sem telefone</div><div class="val"><?= (int)$sem_telefone ?></div></div>
    <div><div class="rot">Telefone repetido</div><div class="val"><?= (int)$com_repetido ?></div></div>
</div>

<?php if (empty($grupos)): ?>
    <p class="vazio">Nenhum fiscal encontrado para este filtro.</p>
<?php endif; ?>

<?php foreach ($grupos as $g): ?>
<h2 class="coord">
    <?= htmlspecialchars($g['coordenador_nome']) ?>
    <span>
        <?= count($g['fiscais']) ?> fiscal(is)
        <?php if (!empty($g['coordenador_telefone'])): ?>
            &middot; <?= htmlspecialchars($g['coordenador_telefone']) ?>
        <?php endif; ?>
    </span>
</h2>
<table>
    <thead>
        <tr>
            <th class="num">#</th>
            <th>Fiscal</th>
            <th style="width:24%;">Telefone</th>
            <th style="width:28%;">Bairro / Cidade</th>
            <?php if (empty($sem_eleitores)): ?><th class="qtd">Eleitores</th><?php endif; ?>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($g['fiscais'] as $i => $f): ?>
        <?php $tel = trim((string)$f['telefone']); ?>
        <tr>
            <td class="num"><?= $i + 1 ?></td>
            <td>
                <?= htmlspecialchars($f['nome']) ?>
                <?php if ((int)$f['ativo'] !== 1): ?><span class="inativo"> (inativo)</span><?php endif; ?>
                <?php if (!empty($f['email'])): ?><div class="mail"><?= htmlspecialchars($f['email']) ?></div><?php endif; ?>
            </td>
            <td class="tel">
                <?= $tel !== '' ? htmlspecialchars($tel) : '<span class="vazio">sem telefone</span>' ?>
                <?php if (!empty($f['tel_repetido'])): ?>
                    <span class="repetido">repetido</span>
                    <div class="mail">também em:
                        <?= htmlspecialchars(implode(', ', array_map(
                            fn($o) => $o['nome'], $f['tel_iguais']
                        ))) ?></div>
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars(trim(($f['bairro'] ?? '') . ' / ' . ($f['cidade'] ?? ''), ' /')) ?: '-' ?></td>
            <?php if (empty($sem_eleitores)): ?><td class="qtd"><?= (int)$f['qtd_eleitores'] ?></td><?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endforeach; ?>

<div class="rodape">
    <span>Documento interno da campanha &middot; uso restrito da coordenação.</span>
    <span>Emitido por <?= htmlspecialchars($usuario['nome'] ?? '-') ?></span>
</div>

</body>
</html>
