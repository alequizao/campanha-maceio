<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/**
 * app/views/excluidos/bloqueios.php
 * ---------------------------------------------------------------------------
 * LISTA DE BLOQUEIO - as pessoas que nao podem voltar para a base.
 *
 * A diferenca para a tela de Excluidos: aqui a chave e a IDENTIDADE da pessoa
 * (titulo de eleitor e CPF), nao o cadastro. Por isso o bloqueio continua
 * valendo mesmo que o registro seja editado, mude de fiscal ou de telefone.
 */
$parcial = !empty($ajax_parcial);
if (!$parcial):
?>
<h1 class="al-page-title">Lista de bloqueio</h1>

<div class="al-aviso-perigo">
    <i class="fa-solid fa-ban"></i>
    <div>
        <strong>Quem está nesta lista não pode ser cadastrado.</strong>
        O sistema reconhece a pessoa pelo <strong>título de eleitor</strong> e pelo
        <strong>CPF</strong> — se qualquer fiscal tentar cadastrá-la, o salvamento é
        recusado com o motivo na tela. Telefone repetido <em>não</em> bloqueia, apenas
        avisa, porque famílias dividem o mesmo número.
        <br>
        Entram aqui automaticamente os motivos definitivos:
        <strong>vota em outro candidato</strong>, <strong>pediu para sair</strong>,
        <strong>falecido</strong> e <strong>cadastro duplicado</strong>.
    </div>
</div>

<div class="al-cards-motivo" style="margin-bottom:1rem;">
    <div class="al-card-motivo perigo">
        <div class="n"><?= number_format($total, 0, ',', '.') ?></div>
        <div class="r">pessoas bloqueadas</div>
    </div>
    <?php foreach ($por_motivo as $m): ?>
    <div class="al-card-motivo">
        <div class="n"><?= number_format((int)$m['qtd'], 0, ',', '.') ?></div>
        <div class="r"><?= Controller::e(rotulo_motivo($m['motivo'])) ?></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="al-card">
    <div class="al-card-header"><h2 class="al-card-title">Filtros</h2></div>
    <form method="get" action="<?= BASE_URL ?>/bloqueios"
          data-ajax data-ajax-lista="#lista-bloqueios">
        <div class="al-form-row">
            <div class="al-form-group">
                <label>Buscar</label>
                <input type="text" name="busca" class="al-input" data-ajax-busca
                       value="<?= Controller::e($filtros['busca']) ?>"
                       placeholder="Nome, título ou telefone">
            </div>
            <div class="al-form-group">
                <label>Motivo</label>
                <select name="motivo" class="al-select" data-ajax-auto>
                    <option value="">Todos</option>
                    <?php foreach ($motivos as $chave => $m):
                          if (!$m['definitivo']) continue; ?>
                        <option value="<?= Controller::e($chave) ?>"
                            <?= ($filtros['motivo'] === $chave ? 'selected' : '') ?>>
                            <?= Controller::e($m['rotulo']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="al-form-group">
                <label>Situação</label>
                <select name="ativo" class="al-select" data-ajax-auto>
                    <option value="1"     <?= ($filtros['ativo'] === '1' ? 'selected' : '') ?>>Bloqueios em vigor</option>
                    <option value="0"     <?= ($filtros['ativo'] === '0' ? 'selected' : '') ?>>Já liberados</option>
                    <option value="todos" <?= ($filtros['ativo'] === 'todos' ? 'selected' : '') ?>>Todos</option>
                </select>
            </div>
        </div>
        <div class="flex gap-1" style="margin-top:.5rem;">
            <button type="submit" class="btn-al btn-al-primary">Filtrar</button>
            <a href="<?= BASE_URL ?>/bloqueios" class="btn-al btn-al-outline">Limpar</a>
        </div>
    </form>
</div>
<?php endif; ?>

<?php if (!$parcial): ?><div id="lista-bloqueios" data-lista-alvo><?php endif; ?>
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><?= count($bloqueios) ?> registro(s)</h2>
    </div>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Título / CPF</th>
                    <th>Telefone</th>
                    <th>Motivo</th>
                    <th style="white-space:nowrap;">Quando / quem</th>
                    <th style="white-space:nowrap;">Pesquisa</th>
                    <th style="width:130px;">Ação</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($bloqueios)): ?>
                <tr><td colspan="7" class="text-center text-mute" style="padding:1.5rem;">
                    Nenhuma pessoa bloqueada com esses filtros.
                </td></tr>
            <?php else: foreach ($bloqueios as $b): ?>
                <tr class="<?= (int)$b['ativo'] === 0 ? 'text-mute' : '' ?>">
                    <td class="fw-bold">
                        <?= Controller::e($b['nome']) ?>
                        <?php if ((int)$b['ativo'] === 0): ?>
                            <div class="small"><i class="fa-solid fa-unlock"></i> bloqueio já liberado</div>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <?= Controller::e($b['numero_titulo'] ?: '—') ?>
                        <div class="small text-mute"><?= Controller::e($b['cpf'] ?: '') ?></div>
                    </td>
                    <td style="white-space:nowrap;"><?= Controller::e($b['telefone']) ?></td>
                    <td>
                        <strong><?= Controller::e(rotulo_motivo($b['motivo'])) ?></strong>
                        <?php if (!empty($b['detalhe'])): ?>
                            <div class="small text-mute" style="max-width:260px;">
                                <?= Controller::e($b['detalhe']) ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <?= date('d/m/Y', strtotime($b['criado_em'])) ?>
                        <div class="small text-mute"><?= Controller::e($b['criado_por_nome']) ?></div>
                    </td>
                    <td style="white-space:nowrap;">
                        <?php if (!empty($b['pesquisa_numero'])): ?>
                            <span class="al-tag-pesquisa"><?= (int)$b['pesquisa_numero'] ?>ª</span>
                        <?php else: ?>
                            <span class="text-mute">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <?php if ((int)$b['ativo'] === 1): ?>
                        <form method="post" action="<?= BASE_URL ?>/bloqueios/suspender"
                              style="display:inline;" data-ajax data-ajax-recarrega>
                            <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
                            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                            <button type="button" class="btn-al btn-al-outline btn-sm"
                                onclick="var j=prompt('Por que está liberando <?= addslashes(Controller::e($b['nome'])) ?>? (fica registrado)'); if(j!==null){ this.form.querySelector('[name=justificativa]').value=j; this.form.requestSubmit(); }">
                                Liberar
                            </button>
                            <input type="hidden" name="justificativa" value="">
                        </form>
                        <?php else: ?>
                            <span class="text-mute small">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php if (!$parcial): ?></div><?php endif; ?>
