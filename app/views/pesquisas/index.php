<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/**
 * app/views/pesquisas/index.php
 * ---------------------------------------------------------------------------
 * RODADAS DE PESQUISA - e aqui que a supervisao diz em que etapa a campanha
 * esta. A rodada ATIVA carimba automaticamente todo cadastro novo (eleitor e
 * fiscal), sem ninguem precisar escolher nada na hora de cadastrar.
 */
$parcial = !empty($ajax_parcial);
if (!$parcial):
?>
<h1 class="al-page-title">Rodadas de pesquisa</h1>

<div class="al-aviso-info">
    <i class="fa-solid fa-layer-group"></i>
    <div>
        <strong>Como funciona.</strong>
        A campanha trabalha em etapas: monta a base, liga para todo mundo, corrige,
        liga de novo. Cada etapa é uma <em>pesquisa</em>.
        A rodada marcada como <strong>EM ANDAMENTO</strong> é a que carimba todo
        cadastro novo — eleitor e fiscal nascem sabendo se entraram na 1ª, 2ª, 3ª...
        Quando a etapa virar, é só clicar em <strong>Ativar</strong> na próxima: a
        anterior é encerrada sozinha e o que vier depois já entra classificado.
        <br>
        <strong>Nada é reclassificado para trás</strong> — quem entrou na 1ª continua
        na 1ª para sempre, senão o histórico perderia o sentido.
    </div>
</div>

<?php if (empty($ativa)): ?>
<div class="al-aviso-perigo">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <div>
        <strong>Nenhuma rodada está ativa.</strong>
        Os cadastros novos vão entrar sem classificação de pesquisa. Ative uma rodada
        abaixo.
    </div>
</div>
<?php endif; ?>
<?php endif; ?>

<?php if (!$parcial): ?><div id="lista-pesquisas" data-lista-alvo><?php endif; ?>

<!-- ============ COMPARATIVO ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">O que cada rodada produziu</h2>
        <a href="<?= BASE_URL ?>/relatorios/pesquisas" class="btn-al btn-al-outline btn-sm">
            <i class="fa-solid fa-chart-column"></i> Relatório completo
        </a>
    </div>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Rodada</th>
                    <th>Período</th>
                    <th title="Total cadastrado nessa rodada, incluindo quem já saiu">Cadastrados</th>
                    <th title="Ainda na lista de trabalho">Base viva</th>
                    <th title="Cadastrados nessa rodada que já saíram">Perdidos</th>
                    <th title="Saídas que aconteceram durante essa rodada, de qualquer safra">Saídas na rodada</th>
                    <th>Confirmados</th>
                    <th>Fiscais</th>
                    <th>Ligações</th>
                    <th style="width:120px;">Situação</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($comparativo as $c):
                $cad   = (int)$c['cadastrados'];
                $viv   = (int)$c['ativos'];
                $per   = (int)$c['excluidos'];
                $pctV  = $cad > 0 ? round($viv * 100 / $cad) : 0;
            ?>
                <tr>
                    <td class="fw-bold">
                        <span class="al-tag-pesquisa <?= !empty($c['ativa']) ? 'atual' : '' ?>">
                            <?= (int)$c['numero'] ?>ª
                        </span>
                        <?= Controller::e($c['nome']) ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <?= date('d/m/Y', strtotime($c['data_inicio'])) ?>
                        →
                        <?= !empty($c['data_fim']) ? date('d/m/Y', strtotime($c['data_fim'])) : 'hoje' ?>
                    </td>
                    <td class="fw-bold"><?= number_format($cad, 0, ',', '.') ?></td>
                    <td>
                        <?= number_format($viv, 0, ',', '.') ?>
                        <?php if ($cad > 0): ?>
                            <div class="al-barra" title="<?= $pctV ?>% da safra continua na base">
                                <span class="viva"  style="width:<?= $pctV ?>%"></span>
                                <span class="perda" style="width:<?= 100 - $pctV ?>%"></span>
                            </div>
                            <div class="small text-mute"><?= $pctV ?>% continua</div>
                        <?php endif; ?>
                    </td>
                    <td><?= number_format($per, 0, ',', '.') ?></td>
                    <td><?= number_format((int)$c['saidas_na_rodada'], 0, ',', '.') ?></td>
                    <td><?= number_format((int)$c['confirmados'], 0, ',', '.') ?></td>
                    <td>
                        <?= (int)$c['fiscais'] ?>
                        <?php if ((int)$c['coordenadores'] > 0): ?>
                            <div class="small text-mute"><?= (int)$c['coordenadores'] ?> coord.</div>
                        <?php endif; ?>
                    </td>
                    <td><?= number_format((int)$c['contatos'], 0, ',', '.') ?></td>
                    <td>
                        <?php if (!empty($c['ativa'])): ?>
                            <span class="al-status confirmado">EM ANDAMENTO</span>
                        <?php else: ?>
                            <form method="post" action="<?= BASE_URL ?>/pesquisas/ativar"
                                  style="display:inline;" data-ajax data-ajax-recarrega>
                                <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <button type="button" class="btn-al btn-al-outline btn-sm"
                                    onclick="if(confirm('Colocar a <?= (int)$c['numero'] ?>ª pesquisa em andamento?\n\nTodo cadastro novo passa a entrar nesta rodada e a rodada atual será encerrada. Os cadastros antigos NÃO mudam de rodada.')) this.form.requestSubmit();">
                                    Ativar
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php if (!$parcial): ?></div><?php endif; ?>

<?php if (!$parcial): ?>
<!-- ============ NOVA / EDITAR ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">Abrir ou editar uma rodada</h2>
    </div>
    <form method="post" action="<?= BASE_URL ?>/pesquisas/salvar" data-ajax>
        <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
        <p class="small text-mute">
            Informe o número da rodada. Se ele já existir, os dados dela são atualizados;
            se não existir, uma rodada nova é criada (e fica parada até você clicar em
            <em>Ativar</em>).
        </p>
        <div class="al-form-row">
            <div class="al-form-group" style="flex:0 0 110px;">
                <label>Número *</label>
                <input type="number" name="numero" class="al-input" min="1" required
                       value="<?= (int)(($pesquisas[0]['numero'] ?? 0) + 1) ?>">
            </div>
            <div class="al-form-group">
                <label>Nome</label>
                <input type="text" name="nome" class="al-input" maxlength="120"
                       placeholder="ex.: 3a Pesquisa">
            </div>
            <div class="al-form-group" style="flex:2 1 300px;">
                <label>Descrição</label>
                <input type="text" name="descricao" class="al-input" maxlength="255"
                       placeholder="O que é feito nesta etapa">
            </div>
            <div class="al-form-group">
                <label>Início *</label>
                <input type="date" name="data_inicio" class="al-input" required
                       value="<?= date('Y-m-d') ?>">
            </div>
            <div class="al-form-group">
                <label>Encerramento</label>
                <input type="date" name="data_fim" class="al-input">
                <span class="small text-mute">deixe vazio se ainda está aberta</span>
            </div>
        </div>
        <button type="submit" class="btn-al btn-al-primary">Salvar rodada</button>
    </form>
</div>
<?php endif; ?>
