<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */ $editando = !empty($registro); ?>

<h1 class="al-page-title"><?= $editando ? 'Editar Eleitor' : 'Novo Eleitor' ?></h1>

<div class="al-card">
    <form method="post" action="<?= BASE_URL ?>/eleitores/salvar" data-ajax>
        <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
        <?php if ($editando): ?>
            <input type="hidden" name="id" value="<?= (int)$registro['id'] ?>">
        <?php endif; ?>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Nome completo <span class="req">*</span></label>
                <input type="text" name="nome" class="al-input" required maxlength="150"
                       value="<?= Controller::e($registro['nome'] ?? '') ?>">
            </div>
            <div class="al-form-group">
                <label>CPF</label>
                <input type="text" name="cpf" class="al-input" data-mask="cpf"
                       value="<?= Controller::e($registro['cpf'] ?? '') ?>"
                       placeholder="000.000.000-00">
            </div>
        </div>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Numero do titulo de eleitor <span class="req">*</span></label>
                <input type="text" name="numero_titulo" class="al-input" data-mask="titulo"
                       required maxlength="14" inputmode="numeric"
                       value="<?= Controller::e($registro['numero_titulo'] ?? '') ?>"
                       placeholder="0000 0000 0000">
                <small class="text-mute">12 digitos (sem traco/ponto)</small>
            </div>
        </div>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Telefone 1 (WhatsApp) <span class="req">*</span></label>
                <input type="text" name="telefone" class="al-input" required
                       data-mask="telefone" maxlength="20"
                       value="<?= Controller::e($registro['telefone'] ?? '') ?>"
                       placeholder="(82) 99999-9999">
            </div>
            <div class="al-form-group">
                <label>Telefone 2 (opcional)</label>
                <input type="text" name="telefone2" class="al-input"
                       data-mask="telefone" maxlength="20"
                       value="<?= Controller::e($registro['telefone2'] ?? '') ?>"
                       placeholder="(82) 99999-9999">
            </div>
        </div>

        <div class="al-form-group">
            <label>Endereço</label>
            <input type="text" name="endereco" class="al-input"
                   value="<?= Controller::e($registro['endereco'] ?? '') ?>">
        </div>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Cidade <span class="small text-mute">(TSE)</span></label>
                <input type="text" name="cidade" id="cidade" class="al-input"
                       value="<?= Controller::e($registro['cidade'] ?? 'Maceio') ?>"
                       readonly
                       style="background:#f1f3f5; color:#4b5563; cursor:not-allowed;">
            </div>
            <div class="al-form-group">
                <label>Bairro</label>
                <input type="text" name="bairro" class="al-input"
                       list="lst-bairros"
                       value="<?= Controller::e($registro['bairro'] ?? '') ?>">
                <datalist id="lst-bairros">
                    <?php foreach ($bairros as $b): ?>
                        <option value="<?= Controller::e($b['nome']) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
        </div>

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Zona Eleitoral <span class="req">*</span></label>
                <input type="text" name="zona_eleitoral" id="zona_eleitoral"
                       class="al-input" maxlength="10" required
                       list="lst-zonas" inputmode="numeric"
                       value="<?= Controller::e($registro['zona_eleitoral'] ?? '') ?>">
                <datalist id="lst-zonas">
                    <?php foreach ($zonas as $z): ?>
                        <option value="<?= Controller::e($z['numero']) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="al-form-group">
                <label>Secao <span class="req">*</span></label>
                <input type="text" name="secao" id="secao" class="al-input" maxlength="10" required
                       inputmode="numeric"
                       list="lst-secoes"
                       value="<?= Controller::e($registro['secao'] ?? '') ?>">
                <datalist id="lst-secoes"></datalist>
            </div>
        </div>

        <!-- Feedback TSE: confirma zona/secao -->
        <div id="tse-feedback" class="al-tse-box" style="display:none;"></div>

        <!-- Auto-preenchido pela base TSE (somente leitura) -->
        <div class="al-form-row">
            <div class="al-form-group" style="flex:2;">
                <label>Local de votacao <span class="small text-mute">(auto-preenchido)</span></label>
                <input type="text" id="local_votacao" class="al-input"
                       value="<?= Controller::e($registro['local_votacao'] ?? '') ?>"
                       readonly
                       placeholder="Sera preenchido ao informar zona e secao"
                       style="background:#f1f3f5; color:#4b5563; cursor:not-allowed;">
            </div>
            <div class="al-form-group" style="flex:1;">
                <label>Eleitores na secao</label>
                <input type="text" id="qtd_secao" class="al-input" readonly
                       placeholder="-"
                       style="background:#f1f3f5; color:#4b5563; cursor:not-allowed;">
            </div>
        </div>

        <div class="al-form-row">
            <?php if ($usuario['tipo'] !== 'fiscal'): ?>
            <div class="al-form-group">
                <label>Fiscal responsavel <span class="req">*</span></label>
                <select name="lideranca_id" class="al-select" required>
                    <option value="">Selecione...</option>
                    <?php foreach ($liderancas as $l):
                        $cheia = (int)$l['qtd_eleitores'] >= LIMITE_ELEITORES_LIDERANCA;
                        $sel = ((int)($registro['lideranca_id'] ?? 0) === (int)$l['id']);
                    ?>
                        <option value="<?= (int)$l['id'] ?>"
                            <?= $sel ? 'selected' : '' ?>
                            <?= ($cheia && !$sel) ? 'disabled' : '' ?>>
                            <?= Controller::e($l['nome']) ?>
                            (<?= (int)$l['qtd_eleitores'] ?>/<?= LIMITE_ELEITORES_LIDERANCA ?>)
                            <?= $cheia ? ' - LOTADA' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="al-form-group">
                <label>Status</label>
                <select name="status" class="al-select">
                    <?php foreach (['confirmado' => 'Confirmado', 'indeciso' => 'Indeciso', 'nao_apto' => 'Nao apto'] as $k => $v): ?>
                        <option value="<?= $k ?>" <?= (($registro['status'] ?? 'indeciso') === $k ? 'selected' : '') ?>>
                            <?= $v ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Aptidao eleitoral: estadual / federal -->
        <div class="al-form-group" style="background:#f8f9fb; padding:.85rem 1rem; border-left:4px solid var(--al-azul); border-radius:6px;">
            <label style="font-weight:700; color:var(--al-azul); margin-bottom:.5rem; display:block;">
                Aptidao eleitoral (vota em qual esfera?)
            </label>
            <div style="display:flex; flex-wrap:wrap; gap:1.5rem; margin-top:.25rem;">
                <label style="display:inline-flex; align-items:center; gap:.5rem; cursor:pointer; font-weight:500;">
                    <input type="checkbox" name="estadual" value="1"
                           <?= !empty($registro['estadual']) ? 'checked' : '' ?>
                           style="width:18px; height:18px; accent-color: var(--al-azul);">
                    Estadual
                </label>
                <label style="display:inline-flex; align-items:center; gap:.5rem; cursor:pointer; font-weight:500;">
                    <input type="checkbox" name="federal" value="1"
                           <?= !empty($registro['federal']) ? 'checked' : '' ?>
                           style="width:18px; height:18px; accent-color: var(--al-azul);">
                    Federal
                </label>
            </div>
        </div>

        <div class="al-form-group">
            <label>Observações</label>
            <textarea name="observacoes" class="al-textarea"
                      placeholder="Informacoes relevantes sobre o eleitor..."><?= Controller::e($registro['observacoes'] ?? '') ?></textarea>
        </div>

        <div class="flex gap-1" style="margin-top:1rem;">
            <button type="submit" class="btn-al btn-al-primary">
                <?= $editando ? 'Atualizar' : 'Cadastrar' ?>
            </button>
            <a href="<?= BASE_URL ?>/eleitores" class="btn-al btn-al-outline">Cancelar</a>
        </div>
    </form>
</div>

<?php include VIEW_PATH . '/layouts/tse_feedback_js.php'; ?>
