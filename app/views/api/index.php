<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/views/api/index.php
 * --------------------------------------------------------------
 * Painel da API - exclusivo do perfil master.
 * Gera/revoga tokens, mostra o movimento e documenta os endpoints.
 * --------------------------------------------------------------
 */
?>
<h1 class="al-page-title">API</h1>

<?php if (!empty($novoToken)): ?>
    <div class="al-card" style="border-left:4px solid #157347;">
        <div class="al-card-header">
            <h2 class="al-card-title">Token gerado</h2>
        </div>
        <p style="margin:0 0 .6rem;color:#B02A37;font-weight:600;">
            Copie agora. Por seguranca o sistema guarda apenas o resumo criptografico
            do token &mdash; ele nunca mais sera exibido.
        </p>
        <div class="api-token-novo">
            <code id="tok-novo"><?= Controller::e($novoToken) ?></code>
            <button type="button" class="btn-al btn-al-primary" onclick="copiarToken()">Copiar</button>
        </div>
    </div>
<?php endif; ?>

<div class="al-stats-grid">
    <div class="al-stat">
        <span class="value"><?= (int)$resumo['tokens_ativos'] ?></span>
        <span class="label">Tokens ativos</span>
    </div>
    <div class="al-stat">
        <span class="value"><?= number_format((int)$resumo['chamadas'], 0, ',', '.') ?></span>
        <span class="label">Chamadas totais</span>
    </div>
    <div class="al-stat">
        <span class="value"><?= number_format((int)$resumo['chamadas_hoje'], 0, ',', '.') ?></span>
        <span class="label">Chamadas hoje</span>
    </div>
    <div class="al-stat">
        <span class="value"><?= number_format((int)$resumo['erros'], 0, ',', '.') ?></span>
        <span class="label">Respostas com erro</span>
    </div>
</div>

<!-- ============ Gerar token ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">Gerar novo token</h2>
    </div>
    <form method="post" action="<?= BASE_URL ?>/api/token/gerar">
        <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
        <div class="al-form-row">
            <div class="al-form-group">
                <label>Para que serve</label>
                <input type="text" name="nome" class="al-input" required
                       placeholder="Ex.: Integracao com o site da campanha">
            </div>
            <div class="al-form-group">
                <label>Permissão</label>
                <select name="escopo" class="al-select">
                    <option value="leitura">Somente leitura (consultar dados)</option>
                    <option value="escrita">Leitura e escrita (consultar e cadastrar)</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn-al btn-al-primary" style="margin-top:.5rem;">
            Gerar token
        </button>
    </form>
</div>

<!-- ============ Tokens ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title"><?= count($tokens) ?> token(s)</h2>
    </div>

    <?php if (empty($tokens)): ?>
        <p style="color:#5F6773;margin:0;">Nenhum token criado ainda.</p>
    <?php else: ?>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Token</th>
                    <th>Permissão</th>
                    <th>Usos</th>
                    <th>Ultimo uso</th>
                    <th>Situação</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($tokens as $t): ?>
                <?php $revogado = !empty($t['revogado_em']); ?>
                <tr<?= $revogado ? ' style="opacity:.55;"' : '' ?>>
                    <td>
                        <strong><?= Controller::e($t['nome']) ?></strong><br>
                        <small style="color:#5F6773;">
                            criado em <?= date('d/m/Y', strtotime($t['criado_em'])) ?>
                            <?= !empty($t['criado_por_nome']) ? ' por ' . Controller::e($t['criado_por_nome']) : '' ?>
                        </small>
                    </td>
                    <td><code><?= Controller::e($t['prefixo']) ?>&hellip;</code></td>
                    <td>
                        <span class="api-badge <?= $t['escopo'] === 'escrita' ? 'api-badge-esc' : '' ?>">
                            <?= $t['escopo'] === 'escrita' ? 'Leitura e escrita' : 'Somente leitura' ?>
                        </span>
                    </td>
                    <td><?= number_format((int)$t['total_usos'], 0, ',', '.') ?></td>
                    <td>
                        <?= $t['ultimo_uso_em']
                            ? date('d/m/Y H:i', strtotime($t['ultimo_uso_em']))
                            : '<span style="color:#5F6773;">nunca</span>' ?>
                    </td>
                    <td>
                        <?php if ($revogado): ?>
                            <span class="api-badge api-badge-off">Revogado</span>
                        <?php else: ?>
                            <span class="api-badge api-badge-on">Ativo</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$revogado): ?>
                        <form method="post" action="<?= BASE_URL ?>/api/token/revogar"
                              onsubmit="return confirm('Revogar este token? Quem estiver usando perde o acesso na hora.');">
                            <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                            <button type="submit" class="btn-al btn-al-outline">Revogar</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- ============ Documentacao ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">Como usar</h2>
    </div>

    <p style="margin-top:0;color:#47566B;">
        Toda chamada precisa do token no cabecalho
        <code>Authorization: Bearer SEU_TOKEN</code>.
        Endereco base: <code><?= Controller::e($baseApi) ?></code>
    </p>

    <div class="api-exemplo">
        <div class="api-exemplo-tit">Exemplo com curl</div>
<pre><code>curl -H "Authorization: Bearer SEU_TOKEN" \
     "<?= Controller::e($baseApi) ?>/ping"</code></pre>
    </div>

    <?php
    $endpoints = [
        [
            'metodo' => 'GET', 'rota' => '/ping', 'escopo' => 'leitura',
            'desc'   => 'Testa o token e devolve a versao do sistema.',
            'params' => '-',
        ],
        [
            'metodo' => 'GET', 'rota' => '/eleitores', 'escopo' => 'leitura',
            'desc'   => 'Lista os eleitores, paginado.',
            'params' => 'pagina, por_pagina (max 200), busca, lideranca_id, zona, secao',
        ],
        [
            'metodo' => 'POST', 'rota' => '/eleitores', 'escopo' => 'escrita',
            'desc'   => 'Cadastra um eleitor. Corpo em JSON.',
            'params' => 'nome*, telefone*, lideranca_id*, bairro, cidade, zona_eleitoral, secao',
        ],
        [
            'metodo' => 'GET', 'rota' => '/usuarios', 'escopo' => 'leitura',
            'desc'   => 'Lista coordenadores e fiscais.',
            'params' => 'tipo (supervisao, coordenador, fiscal)',
        ],
        [
            'metodo' => 'GET', 'rota' => '/estatisticas', 'escopo' => 'leitura',
            'desc'   => 'Numeros gerais da campanha.',
            'params' => '-',
        ],
        [
            'metodo' => 'GET', 'rota' => '/tse/fila', 'escopo' => 'leitura',
            'desc'   => 'Proximos cadastros a conferir no TSE (id, nome, titulo, zona, secao). '
                      . 'Quem tem numero de titulo impossivel fica fora: esse vai para correcao.',
            'params' => 'limite (1..200, padrao 25)',
        ],
        [
            'metodo' => 'POST', 'rota' => '/tse/resultado', 'escopo' => 'escrita',
            'desc'   => 'Grava o resultado da conferencia em lote (ate 200). Usado pelo script '
                      . 'de conferencia automatica que roda no navegador do operador.',
            'params' => '{"resultados":[{"id":1,"situacao":"ok|divergente|nao_encontrado|irregular|'
                      . 'outro_municipio","biometria":"ok|falta","observacao":"..."}]}',
        ],
    ];
    ?>

    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Metodo</th>
                    <th>Endpoint</th>
                    <th>O que faz</th>
                    <th>Parametros</th>
                    <th>Exige</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($endpoints as $ep): ?>
                <tr>
                    <td><span class="api-metodo api-metodo-<?= strtolower($ep['metodo']) ?>"><?= $ep['metodo'] ?></span></td>
                    <td><code>/api/v1<?= Controller::e($ep['rota']) ?></code></td>
                    <td><?= Controller::e($ep['desc']) ?></td>
                    <td><small style="color:#5F6773;"><?= Controller::e($ep['params']) ?></small></td>
                    <td>
                        <span class="api-badge <?= $ep['escopo'] === 'escrita' ? 'api-badge-esc' : '' ?>">
                            <?= $ep['escopo'] === 'escrita' ? 'escrita' : 'leitura' ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p style="color:#5F6773;font-size:.85rem;margin-bottom:0;">
        Os parametros vao por query string (<code>?pagina=2</code>). Campos marcados
        com <strong>*</strong> sao obrigatorios.
    </p>
</div>

<!-- ============ Ultimas chamadas ============ -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">Ultimas chamadas</h2>
    </div>

    <?php if (empty($chamadas)): ?>
        <p style="color:#5F6773;margin:0;">A API ainda nao recebeu nenhuma chamada.</p>
    <?php else: ?>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Quando</th>
                    <th>Token</th>
                    <th>Metodo</th>
                    <th>Rota</th>
                    <th>Status</th>
                    <th>Tempo</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($chamadas as $c): ?>
                <tr>
                    <td><?= date('d/m/Y H:i:s', strtotime($c['criado_em'])) ?></td>
                    <td><?= Controller::e($c['token_nome'] ?? '-') ?></td>
                    <td><span class="api-metodo api-metodo-<?= strtolower($c['metodo']) ?>"><?= Controller::e($c['metodo']) ?></span></td>
                    <td><code><?= Controller::e($c['rota']) ?></code></td>
                    <td>
                        <span class="api-badge <?= (int)$c['status'] >= 400 ? 'api-badge-off' : 'api-badge-on' ?>">
                            <?= (int)$c['status'] ?>
                        </span>
                    </td>
                    <td><?= $c['ms'] !== null ? (int)$c['ms'] . ' ms' : '-' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<style>
/* Estilos locais da area master - nao mexem no CSS global do sistema. */
.api-token-novo {
    display: flex; gap: .6rem; align-items: center; flex-wrap: wrap;
    background: #EEF3FD; color: #1E293B; border: 1px solid #C7D6F5;
    padding: .8rem 1rem; border-radius: 8px;
}
.api-token-novo code {
    flex: 1; min-width: 240px;
    font-size: .9rem; word-break: break-all; color: #1B4FC4;
}
.api-badge {
    display: inline-block; padding: .15rem .55rem; border-radius: 99px;
    font-size: .72rem; font-weight: 700;
    background: #EEF3FD; color: #1B4FC4; white-space: nowrap;
}
.api-badge-esc { background: #FDF0E6; color: #B45309; }
.api-badge-on  { background: #EAF6EE; color: #157347; }
.api-badge-off { background: #FBE9EB; color: #B02A37; }
.api-metodo {
    display: inline-block; padding: .15rem .5rem; border-radius: 5px;
    font-size: .72rem; font-weight: 700; letter-spacing: .04em;
    background: #EEF3FD; color: #1B4FC4;
}
.api-metodo-post { background: #FDF0E6; color: #B45309; }
.api-exemplo {
    background: #F1F5F9; border: 1px solid var(--cor-borda, #ECECEC); border-radius: 8px;
    padding: .85rem 1rem; margin-bottom: 1rem; overflow-x: auto;
}
.api-exemplo-tit {
    color: #475569; font-size: .72rem; text-transform: uppercase;
    letter-spacing: .07em; font-weight: 700; margin-bottom: .4rem;
}
.api-exemplo pre { margin: 0; }
.api-exemplo code { color: #1B4FC4; font-size: .85rem; white-space: pre; }
</style>

<script>
function copiarToken() {
    var el = document.getElementById('tok-novo');
    if (!el) return;
    var txt = el.textContent.trim();
    // navigator.clipboard exige HTTPS; o fallback cobre o resto.
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(txt).then(function () { alert('Token copiado.'); });
        return;
    }
    var ta = document.createElement('textarea');
    ta.value = txt;
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); alert('Token copiado.'); }
    catch (e) { alert('Copie manualmente: ' + txt); }
    document.body.removeChild(ta);
}
</script>
