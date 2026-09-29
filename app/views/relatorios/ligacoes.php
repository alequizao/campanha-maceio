<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/**
 * app/views/relatorios/ligacoes.php
 * ---------------------------------------------------------------------------
 * RELATORIO DE LIGACOES - o trabalho de contato de cada fiscal.
 *
 * Este relatorio existe porque cadastrar nao e o trabalho: falar com a pessoa
 * e. Um fiscal com 25 cadastros e 2 ligacoes nao entregou a rodada. O numero
 * que mais importa e a TAXA DE CONVERSA (quantas tentativas viraram conversa).
 */
$somaTentativas = array_sum($totais);
?>
<h1 class="al-page-title">Relatório de ligações</h1>

<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">Rodada</h2>
        <button type="button" class="btn-al btn-al-secondary btn-sm" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Imprimir
        </button>
    </div>
    <form method="get" action="<?= BASE_URL ?>/relatorios/ligacoes">
        <div class="al-form-row">
            <div class="al-form-group">
                <label>Pesquisa</label>
                <select name="pesquisa_id" class="al-select" onchange="this.form.submit()">
                    <option value="">Todas as rodadas</option>
                    <?php foreach ($pesquisas as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"
                            <?= ((int)$pesquisa_id === (int)$p['id'] ? 'selected' : '') ?>>
                            <?= (int)$p['numero'] ?>ª — <?= Controller::e($p['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <noscript><button type="submit" class="btn-al btn-al-primary">Aplicar</button></noscript>
    </form>
    <p class="small text-mute" style="margin-top:.6rem;">
        Gerado em <?= Controller::e($gerado_em) ?> por <?= Controller::e($usuario['nome']) ?>.
    </p>
</div>

<?php if ($somaTentativas === 0): ?>
<div class="al-aviso-info">
    <i class="fa-solid fa-circle-info"></i>
    <div>
        <strong>Nenhuma ligação registrada ainda nesta rodada.</strong>
        As ligações são registradas na tela de Eleitores: clique no ícone de relógio
        <i class="fa-solid fa-clock-rotate-left"></i> na linha do eleitor, escolha o que
        aconteceu na ligação e salve. É a partir daí que o sistema passa a sugerir
        quem já pode sair da lista.
    </div>
</div>
<?php else: ?>

<div class="al-cards-motivo" style="margin-bottom:1rem;">
    <?php foreach (resultados_contato() as $chave => $rot):
        $qtd   = (int)($totais[$chave] ?? 0);
        $classe = $chave === 'atendeu' ? 'ok'
                : (in_array($chave, ['numero_inexistente','recusou'], true) ? 'perigo' : 'info'); ?>
    <div class="al-card-motivo <?= $classe ?>">
        <div class="n"><?= number_format($qtd, 0, ',', '.') ?></div>
        <div class="r"><?= Controller::e($rot) ?></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="al-card">
    <div class="al-card-header"><h2 class="al-card-title">Por fiscal</h2></div>
    <p class="small text-mute" style="padding:0 1rem;">
        <strong>Taxa de conversa</strong> = quantas tentativas viraram conversa de
        verdade. Taxa muito baixa costuma ser lista com telefone ruim, não falta de
        esforço — cruze com a coluna <em>número não existe</em> antes de cobrar.
    </p>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Fiscal</th>
                    <th style="width:100px;">Tentativas</th>
                    <th style="width:100px;">Pessoas</th>
                    <th style="width:100px;">Atenderam</th>
                    <th style="width:110px;">Sem resposta</th>
                    <th style="width:120px;">Nº não existe</th>
                    <th style="width:150px;">Taxa de conversa</th>
                    <th style="white-space:nowrap;">Última ligação</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($por_fiscal as $f):
                $tent = (int)$f['tentativas'];
                $at   = (int)$f['atendeu'];
                $pct  = $tent > 0 ? round($at * 100 / $tent, 1) : 0;
            ?>
                <tr>
                    <td class="fw-bold"><?= Controller::e($f['nome'] ?: 'Usuário removido') ?></td>
                    <td><?= number_format($tent, 0, ',', '.') ?></td>
                    <td><?= number_format((int)$f['eleitores_tocados'], 0, ',', '.') ?></td>
                    <td><?= $at ?></td>
                    <td><?= (int)$f['sem_resposta'] ?></td>
                    <td><?= (int)$f['inexistente'] ?></td>
                    <td>
                        <?= number_format($pct, 1, ',', '.') ?>%
                        <div class="al-barra">
                            <span class="viva"  style="width:<?= $pct ?>%"></span>
                            <span class="perda" style="width:<?= 100 - $pct ?>%"></span>
                        </div>
                    </td>
                    <td style="white-space:nowrap;">
                        <?= !empty($f['ultimo']) ? date('d/m/Y H:i', strtotime($f['ultimo'])) : '—' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
