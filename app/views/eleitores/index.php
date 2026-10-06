<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/* PADRAO AJAX PROGRESSIVO: quando a requisicao vem do fetch ($ajax_parcial),
   esta view renderiza SOMENTE o bloco de resultados (contador + tabela +
   paginacao) - o JS troca so esse pedaco. Sem AJAX, sai a pagina inteira. */
$parcial = !empty($ajax_parcial);
if (!$parcial):
?>
<h1 class="al-page-title">Eleitores</h1>

<!-- Filtros -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">Filtros</h2>
        <a href="<?= BASE_URL ?>/eleitores/form" class="btn-al btn-al-primary">+ Novo Eleitor</a>
    </div>

    <form method="get" action="<?= BASE_URL ?>/eleitores"
          data-ajax data-ajax-lista="#lista-eleitores">
        <div class="al-form-row">
            <div class="al-form-group">
                <label>Nome</label>
                <?php /* data-ajax-busca: filtra enquanto digita (debounce no ajax.js) */ ?>
                <input type="text" name="nome" class="al-input" data-ajax-busca
                       value="<?= Controller::e($filtros['nome']) ?>"
                       placeholder="Buscar por nome">
            </div>
            <div class="al-form-group">
                <label>Cidade</label>
                <select name="cidade" class="al-select" data-ajax-auto>
                    <option value="">Todas</option>
                    <?php foreach ($cidades as $c): ?>
                        <option value="<?= Controller::e($c) ?>" <?= ($filtros['cidade'] === $c ? 'selected' : '') ?>>
                            <?= Controller::e($c) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="al-form-group">
                <label>Bairro</label>
                <select name="bairro" class="al-select" data-ajax-auto>
                    <option value="">Todos</option>
                    <?php foreach ($bairros as $b): ?>
                        <option value="<?= Controller::e($b['nome']) ?>" <?= ($filtros['bairro'] === $b['nome'] ? 'selected' : '') ?>>
                            <?= Controller::e($b['nome']) ?> (<?= Controller::e($b['cidade']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="al-form-group">
                <label>Zona Eleitoral</label>
                <select name="zona" id="flt-zona" class="al-select" data-ajax-auto>
                    <option value="">Todas</option>
                    <?php foreach ($zonas as $z):
                        $zNum = (string)$z['zona'];
                        $zCid = $z['cidade'] ?? 'Maceio'; ?>
                        <option value="<?= Controller::e($zNum) ?>"
                            <?= ((string)$filtros['zona'] === $zNum ? 'selected' : '') ?>>
                            <?= Controller::e($zNum) ?> - <?= Controller::e($zCid) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="al-form-group">
                <label>Seção</label>
                <select name="secao" id="flt-secao" class="al-select" data-ajax-auto>
                    <option value="">Todas</option>
                    <?php foreach ($secoes as $s):
                        $zonaDoSec = (string)$s['zona'];
                        $secNum    = (string)$s['secao']; ?>
                        <option value="<?= Controller::e($secNum) ?>"
                                data-zona="<?= Controller::e($zonaDoSec) ?>"
                            <?= ((string)($filtros['secao'] ?? '') === $secNum ? 'selected' : '') ?>>
                            <?= Controller::e($secNum) ?>
                            <span class="al-secao-zona-hint">(Z<?= Controller::e($zonaDoSec) ?>)</span>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="al-form-group">
                <label>Região</label>
                <select name="regiao_id" class="al-select" data-ajax-auto>
                    <option value="">Todas</option>
                    <?php foreach ($regioes as $r): ?>
                        <option value="<?= (int)$r['id'] ?>" <?= ((int)$filtros['regiao_id'] === (int)$r['id'] ? 'selected' : '') ?>>
                            <?= Controller::e($r['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (eh_supervisao($usuario)): ?>
            <div class="al-form-group">
                <label>Coordenador</label>
                <select name="delegado_id" class="al-select" data-ajax-auto>
                    <option value="">Todos</option>
                    <?php foreach ($delegados as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= ((int)($filtros['delegado_id'] ?? 0) === (int)$d['id'] ? 'selected' : '') ?>>
                            <?= Controller::e($d['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="al-form-group">
                <label>Fiscal</label>
                <select name="lideranca_id" class="al-select" data-ajax-auto>
                    <option value="">Todos</option>
                    <?php foreach ($liderancas as $l): ?>
                        <option value="<?= (int)$l['id'] ?>" <?= ((int)$filtros['lideranca_id'] === (int)$l['id'] ? 'selected' : '') ?>>
                            <?= Controller::e($l['nome']) ?> (<?= (int)$l['qtd_eleitores'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="al-form-group">
                <label>Status</label>
                <select name="status" class="al-select" data-ajax-auto>
                    <option value="">Todos</option>
                    <option value="confirmado" <?= ($filtros['status']==='confirmado'?'selected':'') ?>>Confirmado</option>
                    <option value="indeciso"   <?= ($filtros['status']==='indeciso'?'selected':'') ?>>Indeciso</option>
                    <option value="nao_apto"  <?= ($filtros['status']==='nao_apto'?'selected':'') ?>>Nao apto</option>
                </select>
            </div>
            <div class="al-form-group">
                <label>Estadual</label>
                <select name="estadual" class="al-select" data-ajax-auto>
                    <option value="">Todos</option>
                    <option value="1" <?= (($filtros['estadual'] ?? '')==='1'?'selected':'') ?>>Sim</option>
                    <option value="0" <?= (($filtros['estadual'] ?? '')==='0'?'selected':'') ?>>Nao</option>
                </select>
            </div>
            <div class="al-form-group">
                <label>Federal</label>
                <select name="federal" class="al-select" data-ajax-auto>
                    <option value="">Todos</option>
                    <option value="1" <?= (($filtros['federal'] ?? '')==='1'?'selected':'') ?>>Sim</option>
                    <option value="0" <?= (($filtros['federal'] ?? '')==='0'?'selected':'') ?>>Nao</option>
                </select>
            </div>
            <div class="al-form-group">
                <label title="Balanço da apuração do TSE na SEÇÃO do eleitor (não é o voto da pessoa)">Apuração da seção</label>
                <select name="apur" class="al-select" data-ajax-auto>
                    <option value="">Todas</option>
                    <?php foreach (['baixa6' => 'Baixa cobertura — Samyra (< 50%)', 'baixa7' => 'Baixa cobertura — André (< 50%)',
                                    'excesso6' => 'Mais votos que cadastrados — Samyra', 'excesso7' => 'Mais votos que cadastrados — André',
                                    'pendente' => 'Seção sem boletim no TSE'] as $k => $rot): ?>
                        <option value="<?= $k ?>" <?= (($filtros['apur'] ?? '') === $k ? 'selected' : '') ?>><?= $rot ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <?php if (!empty($pode_ver_excluidos)): ?>
        <?php /* CAIXA "MOSTRAR EXCLUIDOS"
                Por padrao o excluido fica oculto. Marcando aqui, ele aparece na
                lista junto com os ativos, em vermelho e com o motivo da saida.
                Combine com o filtro "Fiscal" ao lado para ver o que cada fiscal
                perdeu. Quem nao administra nao recebe esta caixa - e o servidor
                tambem ignora o parametro, nao adianta forcar pela URL. */ ?>
        <div class="al-form-row" style="margin-top:.25rem; align-items:flex-end;">
            <div class="al-form-group" style="flex:0 0 auto;">
                <label class="al-check-inline" title="Mostra tambem quem foi excluido da base">
                    <input type="checkbox" name="ver_excluidos" value="1"
                           data-ajax-auto <?= !empty($ver_excluidos) ? 'checked' : '' ?>>
                    <span><i class="fa-solid fa-user-slash"></i> Mostrar excluídos</span>
                </label>
            </div>
            <?php if (!empty($ver_excluidos)): ?>
            <div class="al-form-group">
                <label>Motivo da saída</label>
                <select name="motivo_saida" class="al-select" data-ajax-auto>
                    <option value="">Todos os motivos</option>
                    <?php foreach (motivos_saida() as $chave => $m): ?>
                        <option value="<?= Controller::e($chave) ?>"
                            <?= (($filtros['motivo_saida'] ?? '') === $chave ? 'selected' : '') ?>>
                            <?= Controller::e($m['rotulo']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="al-form-group" style="flex:1 1 260px;">
                <p class="small text-mute" style="margin:0;">
                    Os excluídos aparecem em vermelho. Eles não contam no limite de
                    <?= LIMITE_ELEITORES_LIDERANCA ?> do fiscal e não entram em
                    relatórios nem no dashboard.
                </p>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="flex gap-1" style="margin-top:.5rem;">
            <button type="submit" class="btn-al btn-al-primary">Filtrar</button>
            <a href="<?= BASE_URL ?>/eleitores" class="btn-al btn-al-outline">Limpar</a>
            <a href="<?= BASE_URL ?>/relatorios/csv?<?= http_build_query($filtros) ?>"
               class="btn-al btn-al-secondary">Exportar CSV</a>
        </div>
    </form>
</div>

<script>
/* Encadeia o filtro de Secao a Zona: ao escolher uma zona, restringe
   as opcoes do select de Secao apenas as que pertencem aquela zona. */
(function () {
    var zEl = document.getElementById('flt-zona');
    var sEl = document.getElementById('flt-secao');
    if (!zEl || !sEl) return;

    function aplicar() {
        var z = zEl.value;
        var atualSel = sEl.value;
        var continuaValido = false;
        var visiveis = 0;
        Array.prototype.forEach.call(sEl.options, function (op) {
            if (op.value === '') { op.hidden = false; return; }
            var zonaDaOpc = op.getAttribute('data-zona') || '';
            var mostra = !z || zonaDaOpc === z;
            op.hidden = !mostra;
            if (mostra) visiveis++;
            if (mostra && op.value === atualSel) continuaValido = true;
        });
        if (!continuaValido) sEl.value = '';
        // dica visual quando a zona limita as opcoes
        sEl.title = z ? (visiveis + ' secao(oes) na zona ' + z) : '';
    }

    zEl.addEventListener('change', aplicar);
    aplicar();
})();
</script>
<style>
.al-secao-zona-hint { color:#64748b; font-size:.78em; }
.apt.on{color:#15803d;}.apt.off{color:#6b7280;}.al-pag-elip{color:#6b7280;}
.sel-apur{display:flex;flex-wrap:wrap;gap:.2rem .3rem;margin-top:.25rem;}
.sel-apur .ch{font-size:.68rem;font-weight:700;padding:.08rem .45rem;border-radius:999px;white-space:nowrap;background:#e5e7eb;color:#374151;cursor:help;}
.sel-apur .ch.verde{background:#dcfce7;color:#166534;}.sel-apur .ch.amarelo{background:#fef3c7;color:#92400e;}.sel-apur .ch.vermelho{background:#fee2e2;color:#991b1b;}
</style>

<?php endif; /* fim do cabecalho + filtros (so no modo pagina inteira) */ ?>

<?php if (!$parcial): ?><div id="lista-eleitores" data-lista-alvo><?php endif; ?>
<!-- Tabela -->
<div class="al-card">
    <div class="al-card-header">
        <h2 class="al-card-title">
            <?= number_format((int)($paginacao['total'] ?? count($eleitores)), 0, ',', '.') ?> eleitor(es) encontrado(s)
        </h2>
    </div>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Telefones</th>
                    <th>Bairro / Cidade</th>
                    <th style="white-space:nowrap;">Zona / Seção</th>
                    <th style="white-space:nowrap;">Aptidão</th>
                    <th>Fiscal</th>
                    <th style="white-space:nowrap;" title="Em qual rodada de pesquisa o eleitor foi cadastrado">Pesquisa</th>
                    <th>Status</th>
                    <th style="width:230px;">Ações</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($eleitores)): ?>
                <tr><td colspan="9" class="text-center text-mute" style="padding:1.5rem;">
                    Nenhum eleitor encontrado.
                </td></tr>
            <?php else: foreach ($eleitores as $e):
                $tel = preg_replace('/\D/','', $e['telefone'] ?? '');
                $waLink = $tel ? 'https://wa.me/55' . $tel : '#';
                $excluido = (int)($e['ativo'] ?? 1) === 0;
            ?>
                <tr class="<?= $excluido ? 'al-linha-excluida' : '' ?>">
                    <td class="fw-bold">
                        <?= Controller::e($e['nome']) ?>
                        <?php if ($excluido): ?>
                            <div class="al-tag-excluido" title="<?= Controller::e($e['motivo_detalhe'] ?? '') ?>">
                                <i class="fa-solid fa-user-slash"></i>
                                Excluído: <?= Controller::e(rotulo_motivo($e['motivo_saida'])) ?>
                                <?php if (!empty($e['excluido_em'])): ?>
                                    · <?= date('d/m/Y', strtotime($e['excluido_em'])) ?>
                                <?php endif; ?>
                                <?php if (!empty($e['bloqueado'])): ?>
                                    <span class="al-tag-bloqueado" title="Nao pode ser recadastrado">BLOQUEADO</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <?= Controller::e($e['telefone']) ?>
                        <?php if (!empty($e['telefone2'])): ?>
                            <div class="small text-mute"><?= Controller::e($e['telefone2']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= Controller::e($e['bairro']) ?>
                        <div class="small text-mute"><?= Controller::e($e['cidade']) ?></div>
                    </td>
                    <td style="white-space:nowrap;">
                        <strong><?= Controller::e($e['zona_eleitoral']) ?></strong>
                        <span class="text-mute"> / </span>
                        <strong><?= Controller::e($e['secao']) ?></strong>
                        <?php if (!empty($e['local_votacao'])): ?>
                            <div class="small text-mute" style="white-space:normal; max-width:240px;">
                                <?= Controller::e($e['local_votacao']) ?>
                            </div>
                        <?php endif; ?>
                        <?php /* SELO DA APURACAO: balanco da SECAO (igual para todos da secao), nunca o voto do eleitor. */
                        $bs = $balanco_secao[(int)$e['id']] ?? null;
                        if ($bs && $bs['pendente']): ?>
                            <div class="sel-apur"><span class="ch" title="O TSE ainda não publicou o boletim de urna desta seção.">Seção sem boletim</span></div>
                        <?php elseif ($bs && $bs['tem'] && $bs['cad'] > 0):
                            $nomes = [6 => 'Samyra', 7 => 'André']; $chips = [];
                            foreach ([6 => $bs['v6'], 7 => $bs['v7']] as $cg => $vt) {
                                $b = ApuracaoController::balanco((float)$bs['cad'], (float)$vt, $bs['taxa']);
                                [$cl] = ApuracaoController::semaforo($b['cob']);
                                $tip = $nomes[$cg] . ': ' . $vt . ' voto(s) na seção; ' . $bs['cad'] . ' cadastrado(s) da campanha nela'
                                     . ($vt > $bs['cad'] ? ' (votos acima dos cadastrados)' : ' (pelo menos ' . (int)round($b['min']) . ' sem voto nele)')
                                     . '. Balanço da SEÇÃO — não diz como este eleitor votou.';
                                $chips[] = '<span class="ch ' . $cl . '" title="' . Controller::e($tip) . '">' . $nomes[$cg] . ' ' . ($b['cob'] === null ? '—' : round($b['cob'] * 100) . '%') . ($vt > $bs['cad'] ? ' ↑' : '') . '</span>';
                            }
                            echo '<div class="sel-apur">' . implode('', $chips) . '</div>';
                        endif; ?>
                    </td>
                    <td>
                        <div class="apt-list">
                            <span class="apt apt-toggle <?= !empty($e['estadual']) ? 'on' : 'off' ?>"
                                  data-eleitor-id="<?= (int)$e['id'] ?>" data-apt="estadual"
                                  role="button" tabindex="0" title="Clique para marcar/desmarcar">
                                <span class="apt-box"></span>Estadual
                            </span>
                            <span class="apt apt-toggle <?= !empty($e['federal']) ? 'on' : 'off' ?>"
                                  data-eleitor-id="<?= (int)$e['id'] ?>" data-apt="federal"
                                  role="button" tabindex="0" title="Clique para marcar/desmarcar">
                                <span class="apt-box"></span>Federal
                            </span>
                        </div>
                    </td>
                    <td><?= Controller::e($e['lideranca_nome']) ?></td>
                    <td style="white-space:nowrap;">
                        <?php if (!empty($e['pesquisa_numero'])): ?>
                            <span class="al-tag-pesquisa"
                                  title="Cadastrado na <?= (int)$e['pesquisa_numero'] ?>a pesquisa">
                                <?= (int)$e['pesquisa_numero'] ?>ª
                            </span>
                        <?php else: ?>
                            <span class="text-mute">-</span>
                        <?php endif; ?>
                        <?php if ($excluido && !empty($e['excluido_pesquisa_numero'])): ?>
                            <div class="small text-mute"
                                 title="Rodada em que o eleitor saiu da base">
                                saiu na <?= (int)$e['excluido_pesquisa_numero'] ?>ª
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="al-status <?= Controller::e($e['status']) ?>"
                              data-eleitor-id="<?= (int)$e['id'] ?>"
                              data-status="<?= Controller::e($e['status']) ?>"
                              title="Clique para alternar">
                            <?= ucfirst(str_replace('_', ' ', Controller::e($e['status']))) ?>
                        </span>
                    </td>
                    <td class="actions">
                        <a href="<?= BASE_URL ?>/eleitores/form?id=<?= (int)$e['id'] ?>"
                           class="btn-al btn-al-outline btn-sm">Editar</a>
                        <?php if ($tel): ?>
                            <a href="<?= $waLink ?>" target="_blank"
                               class="btn-al btn-whatsapp btn-sm">WhatsApp</a>
                        <?php endif; ?>

                        <?php /* Ficha: historico de exclusao/remanejamento + ligacoes. */ ?>
                        <button type="button" class="btn-al btn-al-outline btn-sm"
                                data-ficha="<?= (int)$e['id'] ?>"
                                title="Ver histórico e ligações">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </button>

                        <?php if (!$excluido): ?>
                            <?php /* Exclusao com MOTIVO: abre o modal em vez de apagar direto.
                                    O registro nao e apagado - sai da lista e vai para Excluidos. */ ?>
                            <button type="button" class="btn-al btn-al-danger btn-sm"
                                    data-excluir="<?= (int)$e['id'] ?>"
                                    data-nome="<?= Controller::e($e['nome']) ?>">
                                Excluir
                            </button>
                        <?php elseif (!empty($pode_reativar)): ?>
                            <form method="post" action="<?= BASE_URL ?>/eleitores/reativar"
                                  id="frm-reat-<?= (int)$e['id'] ?>" style="display:inline;" data-ajax>
                                <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
                                <input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
                                <button type="button" class="btn-al btn-al-secondary btn-sm"
                                    onclick="if(confirm('Reativar <?= addslashes(Controller::e($e['nome'])) ?> e devolver a lista do fiscal?')) this.form.requestSubmit();">
                                    Reativar
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php
        $pg = $paginacao ?? null;
        $pgQuery = $filtros ?? [];
        $pgAjaxAlvo = '#lista-eleitores';
        include VIEW_PATH . '/layouts/_paginacao.php';
    ?>
</div>
<?php if (!$parcial): ?>
</div>
<?php /* Modais de exclusao com motivo, remanejamento e ficha do eleitor.
         Ficam FORA do bloco AJAX para nao serem duplicados a cada filtro. */ ?>
<?php include VIEW_PATH . '/layouts/_modais_eleitor.php'; ?>
<?php endif; ?>
