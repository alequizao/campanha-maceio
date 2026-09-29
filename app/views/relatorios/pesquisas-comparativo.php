<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/**
 * app/views/relatorios/pesquisas-comparativo.php
 * ---------------------------------------------------------------------------
 * COMPARATIVO DE PESQUISAS - as rodadas lado a lado.
 *
 * Duas leituras diferentes, e a confusao entre elas costuma custar caro:
 *   BASE BRUTA = tudo que ja foi cadastrado, incluindo quem saiu.
 *   BASE VIVA  = o que continua valendo hoje. E este o numero de campanha.
 *
 * A tabela de fiscais mostra em qual rodada cada um entrou na equipe e o que
 * produziu em cada uma delas.
 */
// Reorganiza o "por fiscal" em linhas: um fiscal, varias rodadas.
$fiscais = [];
foreach ($por_fiscal as $r) {
    $id = (int)$r['id'];
    if (!isset($fiscais[$id])) {
        $fiscais[$id] = [
            'nome'        => $r['nome'],
            'ativo'       => (int)$r['fiscal_ativo'],
            'entrou_em'   => $r['fiscal_pesquisa_numero'],
            'coordenador' => $r['coordenador_nome'],
            'rodadas'     => [],
            'tot_ativos'  => 0,
            'tot_exc'     => 0,
        ];
    }
    if (!empty($r['pesquisa_numero'])) {
        $fiscais[$id]['rodadas'][(int)$r['pesquisa_numero']] = [
            'ativos'    => (int)$r['ativos'],
            'excluidos' => (int)$r['excluidos'],
        ];
    }
    $fiscais[$id]['tot_ativos'] += (int)$r['ativos'];
    $fiscais[$id]['tot_exc']    += (int)$r['excluidos'];
}
$numeros = array_map(fn($c) => (int)$c['numero'], $comparativo);
sort($numeros);
?>
<h1 class="al-page-title">Comparativo de pesquisas</h1>

<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">Como ler estes números</h2>
        <button type="button" class="btn-al btn-al-secondary btn-sm" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Imprimir
        </button>
    </div>
    <div class="al-aviso-info" style="margin:0 1rem 1rem;">
        <i class="fa-solid fa-scale-balanced"></i>
        <div>
            <strong>Base bruta × base viva.</strong>
            <em>Cadastrados</em> é tudo o que já entrou naquela rodada, incluindo quem
            depois saiu. <em>Base viva</em> é o que continua valendo hoje — é este o
            número que vale para a campanha. A diferença entre os dois é exatamente o
            que foi corrigido: número que não existe, quem não atende, quem declarou
            voto em outro candidato.
            <br>
            <strong>Cadastros não mudam de rodada.</strong> Quem entrou na 1ª continua
            marcado como 1ª mesmo depois de virar a etapa — é isso que permite comparar.
        </div>
    </div>
    <p class="small text-mute" style="padding:0 1rem 1rem;">
        Gerado em <?= Controller::e($gerado_em) ?> por <?= Controller::e($usuario['nome']) ?>.
    </p>
</div>

<!-- ============ RODADAS ============ -->
<div class="al-card">
    <div class="al-card-header"><h2 class="al-card-title">Resultado de cada rodada</h2></div>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Rodada</th><th>Período</th>
                    <th>Cadastrados</th><th>Base viva</th><th>Perdidos</th>
                    <th>Confirmados</th><th>Fiscais</th><th>Ligações</th>
                    <th style="width:150px;">Aproveitamento</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($comparativo as $c):
                $cad  = (int)$c['cadastrados'];
                $viv  = (int)$c['ativos'];
                $pct  = $cad > 0 ? round($viv * 100 / $cad, 1) : 0;
            ?>
                <tr>
                    <td class="fw-bold">
                        <span class="al-tag-pesquisa <?= !empty($c['ativa']) ? 'atual' : '' ?>">
                            <?= (int)$c['numero'] ?>ª
                        </span>
                        <?= Controller::e($c['nome']) ?>
                        <?php if (!empty($c['ativa'])): ?>
                            <div class="small text-mute">em andamento</div>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <?= date('d/m/Y', strtotime($c['data_inicio'])) ?> →
                        <?= !empty($c['data_fim']) ? date('d/m/Y', strtotime($c['data_fim'])) : 'hoje' ?>
                    </td>
                    <td class="fw-bold"><?= number_format($cad, 0, ',', '.') ?></td>
                    <td><?= number_format($viv, 0, ',', '.') ?></td>
                    <td><?= number_format((int)$c['excluidos'], 0, ',', '.') ?></td>
                    <td><?= number_format((int)$c['confirmados'], 0, ',', '.') ?></td>
                    <td><?= (int)$c['fiscais'] ?></td>
                    <td><?= number_format((int)$c['contatos'], 0, ',', '.') ?></td>
                    <td>
                        <?= number_format($pct, 1, ',', '.') ?>%
                        <div class="al-barra">
                            <span class="viva"  style="width:<?= $pct ?>%"></span>
                            <span class="perda" style="width:<?= 100 - $pct ?>%"></span>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ============ FISCAIS POR RODADA ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">Fiscais: em que rodada entraram e o que produziram</h2>
    </div>
    <p class="small text-mute" style="padding:0 1rem;">
        A coluna <strong>Entrou na</strong> mostra em qual pesquisa o fiscal passou a
        fazer parte da equipe. As colunas seguintes mostram, para cada rodada, quantos
        eleitores dele continuam na base <span class="text-mute">(e, embaixo, quantos saíram)</span>.
    </p>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Fiscal</th><th>Coordenador</th>
                    <th style="white-space:nowrap;">Entrou na</th>
                    <?php foreach ($numeros as $n): ?>
                        <th style="text-align:center;"><?= $n ?>ª pesquisa</th>
                    <?php endforeach; ?>
                    <th style="text-align:center;">Base viva</th>
                    <th style="text-align:center;">Perdas</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($fiscais)): ?>
                <tr><td colspan="<?= 5 + count($numeros) ?>" class="text-center text-mute" style="padding:1.5rem;">
                    Nenhum fiscal encontrado.
                </td></tr>
            <?php else: foreach ($fiscais as $f): ?>
                <tr class="<?= $f['ativo'] ? '' : 'text-mute' ?>">
                    <td class="fw-bold">
                        <?= Controller::e($f['nome']) ?>
                        <?php if (!$f['ativo']): ?>
                            <div class="small">fiscal inativo</div>
                        <?php endif; ?>
                    </td>
                    <td><?= Controller::e($f['coordenador'] ?: '—') ?></td>
                    <td style="text-align:center;">
                        <?php if (!empty($f['entrou_em'])): ?>
                            <span class="al-tag-pesquisa"><?= (int)$f['entrou_em'] ?>ª</span>
                        <?php else: ?>
                            <span class="text-mute">—</span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($numeros as $n):
                        $r = $f['rodadas'][$n] ?? null; ?>
                        <td style="text-align:center;">
                            <?php if ($r && ($r['ativos'] || $r['excluidos'])): ?>
                                <strong><?= $r['ativos'] ?></strong>
                                <?php if ($r['excluidos']): ?>
                                    <div class="small" style="color:#C8102E;">
                                        −<?= $r['excluidos'] ?>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-mute">—</span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td style="text-align:center;" class="fw-bold"><?= $f['tot_ativos'] ?></td>
                    <td style="text-align:center;"><?= $f['tot_exc'] ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
