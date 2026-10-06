<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Relatorio de desempenho (ranking).
 * Variaveis: $usuario, $fiscais, $coordenadores, $gerado_em
 */
function _taxa($c, $q) { return $q > 0 ? round($c / $q * 100) : 0; }
function _medalha($i) {
    if ($i === 0) return '🥇'; if ($i === 1) return '🥈'; if ($i === 2) return '🥉';
    return '<span class="text-mute">'.($i+1).'º</span>';
}
?>
<div class="flex-between" style="flex-wrap:wrap; gap:.5rem;">
    <h1 class="al-page-title"><i class="fa-solid fa-ranking-star" style="color:var(--cor-primaria)"></i> Desempenho da equipe</h1>
    <div class="flex gap-1">
        <a href="<?= BASE_URL ?>/relatorios" class="btn-al btn-al-outline btn-sm"><i class="fa-solid fa-arrow-left"></i> Relatórios</a>
        <button onclick="window.print()" class="btn-al btn-al-secondary btn-sm"><i class="fa-solid fa-print"></i> Imprimir / PDF</button>
    </div>
</div>
<p class="text-mute small" style="margin-top:-.5rem;">Gerado em <?= htmlspecialchars($gerado_em) ?></p>

<?php if (!empty($coordenadores)): ?>
<!-- ===== RANKING COORDENADORES ===== -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><i class="fa-solid fa-user-tie" style="color:var(--cor-primaria)"></i> Ranking de Coordenadores</h2>
    </div>
    <div class="al-table-wrap">
    <table class="al-table">
        <thead>
            <tr>
                <th style="width:50px;">#</th>
                <th>Coordenador</th>
                <th style="text-align:center;">Fiscais</th>
                <th style="text-align:center;">Eleitores</th>
                <th style="text-align:center;">Confirmados</th>
                <th style="text-align:center;">Taxa</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($coordenadores as $i => $c):
            $q = (int)$c['qtd']; $cf = (int)$c['confirmados']; $tx = _taxa($cf, $q); ?>
            <tr>
                <td style="font-size:1.1rem;"><?= _medalha($i) ?></td>
                <td><strong><?= htmlspecialchars($c['nome']) ?></strong><?php if ((int)$c['ativo'] !== 1): ?> <span class="al-status nao_apto">Inativo</span><?php endif; ?></td>
                <td style="text-align:center;"><?= (int)$c['qtd_fiscais'] ?></td>
                <td style="text-align:center; font-weight:700;"><?= $q ?></td>
                <td style="text-align:center; color:#157a42; font-weight:700;"><?= $cf ?></td>
                <td style="text-align:center;">
                    <div class="al-progress" style="margin-bottom:.2rem;"><div class="al-progress-bar" style="width:<?= $tx ?>%;"></div></div>
                    <span class="small"><?= $tx ?>%</span>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<!-- ===== RANKING FISCAIS ===== -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><i class="fa-solid fa-user" style="color:var(--cor-primaria)"></i> Ranking de Fiscais</h2>
        <span class="text-mute small"><?= count($fiscais) ?> fiscal(is)</span>
    </div>
    <?php if (empty($fiscais)): ?>
        <p class="text-mute" style="text-align:center; padding:1rem 0;">Nenhum fiscal cadastrado ainda.</p>
    <?php else: ?>
    <div class="al-table-wrap">
    <table class="al-table">
        <thead>
            <tr>
                <th style="width:50px;">#</th>
                <th>Fiscal</th>
                <th>Coordenador</th>
                <th style="text-align:center;">Eleitores</th>
                <th style="text-align:center;">Confirmados</th>
                <th style="text-align:center;">Taxa</th>
                <?php /* v2.5: a coluna Eleitores agora e BASE VIVA (excluido nao
                        entra). Esta coluna mostra quanto cada fiscal perdeu, para
                        o numero de cima nao esconder o retrabalho. */ ?>
                <th style="text-align:center;" title="Eleitores deste fiscal que sairam da base">Excluídos</th>
                <th>Último cadastro</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($fiscais as $i => $f):
            $q = (int)$f['qtd']; $cf = (int)$f['confirmados']; $tx = _taxa($cf, $q); ?>
            <tr>
                <td style="font-size:1.1rem;"><?= _medalha($i) ?></td>
                <td><strong><?= htmlspecialchars($f['nome']) ?></strong><?php if ((int)$f['ativo'] !== 1): ?> <span class="al-status nao_apto">Inativo</span><?php endif; ?></td>
                <td><?= htmlspecialchars($f['coordenador_nome'] ?? '—') ?></td>
                <td style="text-align:center; font-weight:700;"><?= $q ?></td>
                <td style="text-align:center; color:#157a42; font-weight:700;"><?= $cf ?></td>
                <td style="text-align:center;">
                    <div class="al-progress" style="margin-bottom:.2rem;"><div class="al-progress-bar" style="width:<?= $tx ?>%;"></div></div>
                    <span class="small"><?= $tx ?>%</span>
                </td>
                <td style="text-align:center;">
                    <?php $ex = (int)($f['excluidos'] ?? 0); ?>
                    <?php if ($ex > 0): ?>
                        <a href="<?= BASE_URL ?>/excluidos?lideranca_id=<?= (int)$f['id'] ?>"
                           style="color:#C8102E; font-weight:700; text-decoration:none;"
                           title="Ver quem saiu da lista deste fiscal"><?= $ex ?></a>
                        <div class="small text-mute"><?= _taxa($ex, $ex + $q) ?>%</div>
                    <?php else: ?>
                        <span class="text-mute">—</span>
                    <?php endif; ?>
                </td>
                <td><?= !empty($f['ultimo_cadastro']) ? date('d/m/Y H:i', strtotime($f['ultimo_cadastro'])) : '<span class="text-mute small">—</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
