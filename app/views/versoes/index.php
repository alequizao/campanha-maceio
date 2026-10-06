<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/views/versoes/index.php
 * --------------------------------------------------------------
 * Historico de versoes - prestacao de contas com o cliente.
 * Exclusivo do perfil master.
 * --------------------------------------------------------------
 */

$rotulosTipo = [
    'novo'     => 'Novo',
    'melhoria' => 'Melhoria',
    'correcao' => 'Correcao',
];
?>
<h1 class="al-page-title">Versões &mdash; prestação de contas</h1>

<div class="al-stats-grid">
    <div class="al-stat">
        <span class="value"><?= (int)$resumo['total_versoes'] ?></span>
        <span class="label">Versões entregues</span>
    </div>
    <div class="al-stat success">
        <span class="value"><?= (int)$resumo['entregas'] ?></span>
        <span class="label">Itens entregues</span>
    </div>
    <div class="al-stat">
        <span class="value"><?= (int)$resumo['por_tipo']['novo'] ?></span>
        <span class="label">Novidades</span>
    </div>
    <div class="al-stat warning">
        <span class="value"><?= (int)$resumo['por_tipo']['correcao'] ?></span>
        <span class="label">Correções</span>
    </div>
</div>

<?php if (!empty($resumo['primeira'])): ?>
    <p style="color:#47566B;margin:-.4rem 0 1rem;">
        Do primeiro registro em <strong><?= date('d/m/Y', strtotime($resumo['primeira'])) ?></strong>
        até <strong><?= date('d/m/Y', strtotime($resumo['ultima'])) ?></strong>.
    </p>
<?php endif; ?>

<!-- ============ Linha do tempo ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">Histórico</h2>
        <button type="button" class="btn-al btn-al-primary" onclick="abrirForm()">
            + Registrar versão
        </button>
    </div>

    <?php if (empty($versoes)): ?>
        <p style="color:#5F6773;margin:0;">Nenhuma versão registrada ainda.</p>
    <?php else: ?>
        <ol class="ver-linha">
        <?php foreach ($versoes as $v): ?>
            <li class="ver-item">
                <div class="ver-marca"><?= Controller::e($v['versao']) ?></div>
                <div class="ver-corpo">
                    <div class="ver-cab">
                        <h3><?= Controller::e($v['titulo']) ?></h3>
                        <span class="ver-data"><?= date('d/m/Y', strtotime($v['lancada_em'])) ?></span>
                    </div>

                    <?php if ($v['origem'] === 'estimada'): ?>
                        <div class="ver-aviso">
                            Data e conteúdo <strong>reconstruídos</strong> a partir do código &mdash;
                            o projeto não mantinha registro até aqui. Revise antes de apresentar ao cliente.
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($v['resumo'])): ?>
                        <p class="ver-resumo"><?= nl2br(Controller::e($v['resumo'])) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($v['itens'])): ?>
                        <ul class="ver-itens">
                        <?php foreach ($v['itens'] as $it): ?>
                            <li>
                                <span class="ver-tipo ver-tipo-<?= Controller::e($it['tipo']) ?>">
                                    <?= $rotulosTipo[$it['tipo']] ?? $it['tipo'] ?>
                                </span>
                                <?= Controller::e($it['descricao']) ?>
                            </li>
                        <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <form method="post" action="<?= BASE_URL ?>/versoes/remover" class="ver-remover"
                          onsubmit="return confirm('Remover a versão <?= Controller::e($v['versao']) ?> do histórico?');">
                        <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
                        <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                        <button type="submit" class="ver-btn-remover">remover</button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</div>

<!-- ============ Formulario ============ -->
<div class="al-card" id="form-versao" style="display:none;">
    <div class="al-card-header">
        <h2 class="al-card-title">Registrar versão</h2>
    </div>
    <p style="margin-top:0;color:#5F6773;font-size:.88rem;">
        Se a versão já existir, o registro é atualizado (os itens são substituídos).
    </p>

    <form method="post" action="<?= BASE_URL ?>/versoes/salvar">
        <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">

        <div class="al-form-row">
            <div class="al-form-group">
                <label>Versão</label>
                <input type="text" name="versao" class="al-input" required placeholder="2.4">
            </div>
            <div class="al-form-group">
                <label>Data</label>
                <input type="date" name="lancada_em" class="al-input" required
                       value="<?= date('Y-m-d') ?>">
            </div>
        </div>

        <div class="al-form-group">
            <label>Título</label>
            <input type="text" name="titulo" class="al-input" required
                   placeholder="Ex.: Folha de pesquisa no celular">
        </div>

        <div class="al-form-group">
            <label>Resumo (opcional)</label>
            <textarea name="resumo" class="al-textarea" rows="3"
                      placeholder="Explicação em linguagem de cliente."></textarea>
        </div>

        <label style="font-weight:600;display:block;margin:.8rem 0 .4rem;">O que foi entregue</label>
        <div id="itens-lista">
            <?php for ($i = 0; $i < 3; $i++): ?>
                <div class="ver-item-form">
                    <select name="itens_tipo[]" class="al-select">
                        <option value="novo">Novo</option>
                        <option value="melhoria">Melhoria</option>
                        <option value="correcao">Correção</option>
                    </select>
                    <input type="text" name="itens[]" class="al-input"
                           placeholder="Descreva a entrega...">
                </div>
            <?php endfor; ?>
        </div>
        <button type="button" class="btn-al btn-al-outline" onclick="maisItem()">+ item</button>

        <div class="flex gap-1" style="margin-top:1rem;">
            <button type="submit" class="btn-al btn-al-primary">Salvar versão</button>
            <button type="button" class="btn-al btn-al-outline" onclick="fecharForm()">Cancelar</button>
        </div>
    </form>
</div>

<style>
/* Estilos locais da area master - nao mexem no CSS global do sistema. */
.ver-linha { list-style: none; margin: 0; padding: 0; }
.ver-item {
    display: flex; gap: 1rem;
    padding: 0 0 1.4rem 0;
    position: relative;
}
.ver-item:not(:last-child)::before {
    content: ''; position: absolute;
    left: 34px; top: 34px; bottom: 0;
    width: 2px; background: #E1E5EA;
}
.ver-marca {
    flex: 0 0 68px; height: 34px;
    display: inline-flex; align-items: center; justify-content: center;
    background: var(--cor-primaria-d, #1d4ed8); color: #fff;
    border-radius: 99px; font-weight: 700; font-size: .82rem;
    position: relative; z-index: 1;
}
.ver-corpo { flex: 1; min-width: 0; }
.ver-cab {
    display: flex; align-items: baseline; gap: .6rem; flex-wrap: wrap;
}
.ver-cab h3 { margin: 0; font-size: 1.02rem; }
.ver-data { color: #5F6773; font-size: .82rem; }
.ver-aviso {
    background: #FFF8E1; border: 1px solid #F0D48A; border-left: 3px solid #E0A800;
    color: #5C4400; font-size: .8rem; line-height: 1.4;
    padding: .45rem .65rem; border-radius: 6px; margin: .5rem 0;
}
.ver-resumo { margin: .45rem 0; color: #47566B; font-size: .9rem; }
.ver-itens { margin: .5rem 0 0; padding-left: 0; list-style: none; }
.ver-itens li {
    font-size: .89rem; color: #16202E;
    padding: .28rem 0; display: flex; gap: .5rem; align-items: flex-start;
}
.ver-tipo {
    flex: 0 0 auto;
    display: inline-block; padding: .1rem .5rem; border-radius: 99px;
    font-size: .68rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: .04em;
}
.ver-tipo-novo     { background: #EEF3FD; color: #1B4FC4; }
.ver-tipo-melhoria { background: #EAF6EE; color: #157347; }
.ver-tipo-correcao { background: #FDF0E6; color: #B45309; }
.ver-remover { margin-top: .5rem; }
.ver-btn-remover {
    background: none; border: none; color: #B02A37;
    font-size: .76rem; cursor: pointer; padding: 0; text-decoration: underline;
}
.ver-item-form {
    display: flex; gap: .5rem; margin-bottom: .5rem;
}
.ver-item-form .al-select { flex: 0 0 140px; }
.ver-item-form .al-input  { flex: 1; }

@media (max-width: 640px) {
    .ver-item { gap: .6rem; }
    .ver-marca { flex-basis: 58px; font-size: .75rem; }
    .ver-item:not(:last-child)::before { left: 29px; }
    .ver-item-form { flex-direction: column; }
    .ver-item-form .al-select { flex-basis: auto; }
}
</style>

<script>
function abrirForm() {
    var f = document.getElementById('form-versao');
    f.style.display = '';
    f.scrollIntoView({ behavior: 'smooth' });
}
function fecharForm() {
    document.getElementById('form-versao').style.display = 'none';
}
function maisItem() {
    var lista = document.getElementById('itens-lista');
    var novo  = lista.firstElementChild.cloneNode(true);
    novo.querySelector('input').value = '';
    lista.appendChild(novo);
}
</script>
