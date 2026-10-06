<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/**
 * app/views/layouts/_modais_eleitor.php
 * ---------------------------------------------------------------------------
 * Janelas compartilhadas pelas telas de Eleitores e de Excluidos:
 *
 *   1. MODAL DE EXCLUSAO - obriga a escolher o motivo. E aqui que o sistema
 *      avisa, em vermelho, quando o motivo e DEFINITIVO (a pessoa entra na
 *      lista de bloqueio e nenhum fiscal consegue recadastra-la).
 *   2. MODAL DE REMANEJAMENTO - passa o eleitor de um fiscal para outro.
 *      Funciona tambem com eleitor ja excluido.
 *   3. FICHA DO ELEITOR - painel lateral com o livro de registro (exclusoes,
 *      reativacoes, remanejamentos) e o historico de ligacoes, mais o
 *      formulario para registrar uma nova ligacao.
 *
 * Incluir SO no modo pagina inteira (fora do bloco AJAX parcial), senao os
 * modais seriam duplicados a cada troca de lista.
 *
 * Variaveis esperadas: $liderancas (para o remanejamento), $usuario.
 */
$motivosLista   = motivos_saida();
$podeRemanejar  = in_array($usuario['tipo'], ['supervisao','master','coordenador','admin_eleitores'], true);
?>

<!-- ====================== 1. EXCLUSAO COM MOTIVO ====================== -->
<div class="al-modal" id="modal-excluir" hidden>
  <div class="al-modal-box" role="dialog" aria-modal="true" aria-labelledby="mex-titulo">
    <div class="al-modal-head">
      <h3 id="mex-titulo"><i class="fa-solid fa-user-slash"></i> Excluir da lista</h3>
      <button type="button" class="al-modal-x" data-fechar-modal aria-label="Fechar">&times;</button>
    </div>

    <form method="post" action="<?= BASE_URL ?>/eleitores/excluir" id="frm-excluir" data-ajax data-ajax-recarrega>
      <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
      <input type="hidden" name="id" id="mex-id" value="">

      <div class="al-modal-body">
        <p class="al-modal-lead">
          Excluindo <strong id="mex-nome"></strong>.
        </p>

        <!-- Explica o que a exclusao faz, para ninguem achar que perdeu o dado -->
        <div class="al-aviso-info">
          <i class="fa-solid fa-circle-info"></i>
          <div>
            <strong>O cadastro não é apagado.</strong>
            Ele sai da lista de trabalho, do dashboard e dos relatórios, libera a vaga
            no limite de <?= LIMITE_ELEITORES_LIDERANCA ?> do fiscal e continua no
            sistema, na tela <em>Excluídos</em>, com motivo, autor, data e a rodada de
            pesquisa. Pode ser editado e remanejado a qualquer momento.
          </div>
        </div>

        <label class="al-label-forte" for="mex-motivo">Por que está saindo? *</label>
        <select name="motivo" id="mex-motivo" class="al-select" required>
          <option value="">Selecione o motivo...</option>
          <?php foreach ($motivosLista as $chave => $m):
                if ($chave === 'removido_antes_do_sistema') continue; /* so a recuperacao usa */ ?>
            <option value="<?= Controller::e($chave) ?>"
                    data-definitivo="<?= $m['definitivo'] ? '1' : '0' ?>"
                    data-ajuda="<?= Controller::e($m['ajuda']) ?>">
              <?= Controller::e($m['rotulo']) ?><?= $m['definitivo'] ? ' (bloqueia)' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
        <p class="small text-mute" id="mex-ajuda" style="margin:.35rem 0 0;"></p>

        <!-- Aviso forte: motivo definitivo tranca a pessoa fora da base -->
        <div class="al-aviso-perigo" id="mex-aviso-bloqueio" hidden>
          <i class="fa-solid fa-ban"></i>
          <div>
            <strong>Este motivo BLOQUEIA a pessoa.</strong>
            Ela entra na lista de bloqueio e <u>nenhum fiscal</u> conseguirá cadastrá-la
            de novo, em nenhuma rodada — o sistema reconhece pelo título de eleitor e
            pelo CPF. Só a supervisão pode liberar depois, na tela <em>Bloqueios</em>.
          </div>
        </div>

        <label class="al-label-forte" for="mex-detalhe" style="margin-top:.75rem;">
          Observação <span id="mex-detalhe-obrig" hidden>*</span>
        </label>
        <textarea name="detalhe" id="mex-detalhe" class="al-input" rows="2"
                  maxlength="255"
                  placeholder="O que aconteceu na ligação? (opcional, mas ajuda a comprovar o trabalho depois)"></textarea>
      </div>

      <div class="al-modal-foot">
        <button type="button" class="btn-al btn-al-outline" data-fechar-modal>Cancelar</button>
        <button type="submit" class="btn-al btn-al-danger">Confirmar exclusão</button>
      </div>
    </form>
  </div>
</div>

<!-- ====================== 2. REMANEJAMENTO ====================== -->
<?php if ($podeRemanejar): ?>
<div class="al-modal" id="modal-remanejar" hidden>
  <div class="al-modal-box" role="dialog" aria-modal="true" aria-labelledby="mrm-titulo">
    <div class="al-modal-head">
      <h3 id="mrm-titulo"><i class="fa-solid fa-right-left"></i> Trocar de fiscal</h3>
      <button type="button" class="al-modal-x" data-fechar-modal aria-label="Fechar">&times;</button>
    </div>

    <form method="post" action="<?= BASE_URL ?>/eleitores/remanejar" data-ajax data-ajax-recarrega>
      <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
      <input type="hidden" name="id" id="mrm-id" value="">
      <input type="hidden" name="voltar" value="<?= strpos($_SERVER['REQUEST_URI'] ?? '', '/excluidos') !== false ? 'excluidos' : 'eleitores' ?>">

      <div class="al-modal-body">
        <p class="al-modal-lead">Passando <strong id="mrm-nome"></strong> para outro fiscal.</p>
        <p class="small text-mute">
          O eleitor <strong>excluído</strong> pode ser remanejado normalmente: como ele
          não ocupa vaga, o limite de <?= LIMITE_ELEITORES_LIDERANCA ?> do fiscal de
          destino não trava a operação. A troca fica registrada no histórico, com quem
          fez e quando.
        </p>

        <label class="al-label-forte" for="mrm-fiscal">Novo fiscal *</label>
        <select name="lideranca_id" id="mrm-fiscal" class="al-select" required>
          <option value="">Selecione...</option>
          <?php foreach (($liderancas ?? []) as $l): ?>
            <option value="<?= (int)$l['id'] ?>">
              <?= Controller::e($l['nome']) ?> (<?= (int)$l['qtd_eleitores'] ?>/<?= LIMITE_ELEITORES_LIDERANCA ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="al-modal-foot">
        <button type="button" class="btn-al btn-al-outline" data-fechar-modal>Cancelar</button>
        <button type="submit" class="btn-al btn-al-primary">Remanejar</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- ====================== 3. FICHA / HISTORICO ====================== -->
<div class="al-modal" id="modal-ficha" hidden>
  <div class="al-modal-box al-modal-largo" role="dialog" aria-modal="true" aria-labelledby="mfc-titulo">
    <div class="al-modal-head">
      <h3 id="mfc-titulo"><i class="fa-solid fa-clock-rotate-left"></i> Ficha do eleitor</h3>
      <button type="button" class="al-modal-x" data-fechar-modal aria-label="Fechar">&times;</button>
    </div>

    <div class="al-modal-body" id="mfc-corpo">
      <p class="text-mute">Carregando...</p>
    </div>

    <!-- Registrar ligacao: e daqui que saem os motivos de exclusao -->
    <form method="post" action="<?= BASE_URL ?>/eleitores/contato" id="frm-contato" data-ajax data-manter-aberto>
      <input type="hidden" name="_csrf" value="<?= Controller::e($_SESSION['_csrf']) ?>">
      <input type="hidden" name="eleitor_id" id="mfc-id" value="">
      <div class="al-modal-body" style="border-top:1px solid var(--cor-borda);">
        <label class="al-label-forte">Registrar um contato</label>
        <div class="al-form-row">
          <div class="al-form-group">
            <label>Canal</label>
            <select name="canal" class="al-select">
              <option value="ligacao">Ligação</option>
              <option value="whatsapp">WhatsApp</option>
              <option value="presencial">Presencial</option>
            </select>
          </div>
          <div class="al-form-group">
            <label>O que aconteceu? *</label>
            <select name="resultado" class="al-select" required>
              <?php foreach (resultados_contato() as $chave => $rot): ?>
                <option value="<?= Controller::e($chave) ?>"><?= Controller::e($rot) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="al-form-group" style="flex:2 1 240px;">
            <label>Observação</label>
            <input type="text" name="observacao" class="al-input" maxlength="255"
                   placeholder="opcional">
          </div>
        </div>
      </div>
      <div class="al-modal-foot">
        <button type="button" class="btn-al btn-al-outline" data-fechar-modal>Fechar</button>
        <button type="submit" class="btn-al btn-al-primary">Salvar contato</button>
      </div>
    </form>
  </div>
</div>

<script>
/* ---------------------------------------------------------------------------
   Modais de eleitor. Tudo aqui e PROGRESSIVO: se o JS estiver desligado, os
   formularios continuam sendo <form> normais que fazem POST e recarregam a
   pagina - o modal so deixa a operacao mais confortavel.
   --------------------------------------------------------------------------- */
(function () {
    'use strict';

    function abrir(id)  { var m = document.getElementById(id); if (m) m.hidden = false; }
    function fechar(m)  { if (m) m.hidden = true; }

    // Fechar: botao X, botao Cancelar, clique no fundo escuro e tecla Esc.
    document.addEventListener('click', function (ev) {
        var alvo = ev.target;

        if (alvo.closest('[data-fechar-modal]')) {
            fechar(alvo.closest('.al-modal'));
            return;
        }
        if (alvo.classList && alvo.classList.contains('al-modal')) {
            fechar(alvo);
            return;
        }

        // --- Excluir ---
        var btnEx = alvo.closest('[data-excluir]');
        if (btnEx) {
            document.getElementById('mex-id').value   = btnEx.getAttribute('data-excluir');
            document.getElementById('mex-nome').textContent = btnEx.getAttribute('data-nome') || '';
            var sel = document.getElementById('mex-motivo');
            sel.value = '';
            sel.dispatchEvent(new Event('change'));
            document.getElementById('mex-detalhe').value = '';
            abrir('modal-excluir');
            return;
        }

        // --- Remanejar ---
        var btnRm = alvo.closest('[data-remanejar]');
        if (btnRm) {
            document.getElementById('mrm-id').value = btnRm.getAttribute('data-remanejar');
            document.getElementById('mrm-nome').textContent = btnRm.getAttribute('data-nome') || '';
            abrir('modal-remanejar');
            return;
        }

        // --- Ficha ---
        var btnFc = alvo.closest('[data-ficha]');
        if (btnFc) {
            var id = btnFc.getAttribute('data-ficha');
            document.getElementById('mfc-id').value = id;
            document.getElementById('mfc-corpo').innerHTML = '<p class="text-mute">Carregando...</p>';
            abrir('modal-ficha');
            carregarFicha(id);
            return;
        }
    });

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') {
            Array.prototype.forEach.call(document.querySelectorAll('.al-modal'), fechar);
        }
    });

    /* Motivo definitivo acende o aviso vermelho e, em "Outro motivo",
       a observacao vira obrigatoria. */
    var selMotivo = document.getElementById('mex-motivo');
    if (selMotivo) {
        selMotivo.addEventListener('change', function () {
            var op    = this.options[this.selectedIndex];
            var def   = op && op.getAttribute('data-definitivo') === '1';
            var ajuda = op ? (op.getAttribute('data-ajuda') || '') : '';

            document.getElementById('mex-aviso-bloqueio').hidden = !def;
            document.getElementById('mex-ajuda').textContent = ajuda;

            var ehOutro  = this.value === 'outro';
            var detalhe  = document.getElementById('mex-detalhe');
            detalhe.required = ehOutro;
            document.getElementById('mex-detalhe-obrig').hidden = !ehOutro;
        });
    }

    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }
    function dataBr(iso) {
        if (!iso) return '-';
        var d = new Date(iso.replace(' ', 'T'));
        return isNaN(d) ? iso : d.toLocaleString('pt-BR');
    }

    function carregarFicha(id) {
        fetch(BASE_URL + '/eleitores/ficha?id=' + encodeURIComponent(id), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            var alvo = document.getElementById('mfc-corpo');
            if (!d.ok) {
                alvo.innerHTML = '<p class="al-aviso-perigo">' + esc(d.msg || 'Erro') + '</p>';
                return;
            }

            var h = '<h4 class="al-ficha-nome">' + esc(d.eleitor.nome) + '</h4>';

            if (!d.eleitor.ativo) {
                h += '<div class="al-aviso-perigo"><i class="fa-solid fa-user-slash"></i><div>'
                   + '<strong>Excluído da base</strong> — ' + esc(d.eleitor.motivo_rotulo)
                   + (d.eleitor.excluido_em ? ' em ' + esc(dataBr(d.eleitor.excluido_em)) : '')
                   + (d.eleitor.motivo_detalhe ? '<br><em>' + esc(d.eleitor.motivo_detalhe) + '</em>' : '')
                   + (d.eleitor.bloqueado ? '<br><strong>BLOQUEADO:</strong> não pode ser recadastrado.' : '')
                   + '</div></div>';
            }

            var r = d.resumo || {};
            h += '<div class="al-ficha-resumo">'
               + '<span><strong>' + (r.tentativas || 0) + '</strong> tentativas</span>'
               + '<span><strong>' + (r.atendeu || 0) + '</strong> atenderam</span>'
               + '<span><strong>' + (r.sem_resposta || 0) + '</strong> sem resposta</span>'
               + '<span>último: ' + esc(r.ultimo ? dataBr(r.ultimo) : 'nunca') + '</span>'
               + '</div>';

            if (d.sugestao) {
                h += '<div class="al-aviso-info"><i class="fa-solid fa-lightbulb"></i><div>'
                   + '<strong>Sugestão do sistema:</strong> ' + esc(d.sugestao.texto)
                   + '</div></div>';
            }

            h += '<h5 class="al-ficha-sub">Ligações e contatos</h5>';
            if (!d.contatos.length) {
                h += '<p class="text-mute small">Nenhum contato registrado ainda.</p>';
            } else {
                h += '<ul class="al-timeline">';
                d.contatos.forEach(function (c) {
                    h += '<li><span class="al-tl-data">' + esc(dataBr(c.criado_em)) + '</span>'
                       + '<strong>' + esc(c.resultado.replace(/_/g, ' ')) + '</strong>'
                       + ' <span class="text-mute">(' + esc(c.canal) + ')</span>'
                       + (c.pesquisa_numero ? ' <span class="al-tag-pesquisa">' + esc(c.pesquisa_numero) + 'ª</span>' : '')
                       + (c.usuario_nome ? ' — ' + esc(c.usuario_nome) : '')
                       + (c.observacao ? '<div class="small">' + esc(c.observacao) + '</div>' : '')
                       + '</li>';
                });
                h += '</ul>';
            }

            h += '<h5 class="al-ficha-sub">Histórico do cadastro</h5>';
            if (!d.historico.length) {
                h += '<p class="text-mute small">Sem eventos registrados.</p>';
            } else {
                h += '<ul class="al-timeline">';
                d.historico.forEach(function (ev) {
                    h += '<li><span class="al-tl-data">' + esc(dataBr(ev.criado_em)) + '</span>'
                       + '<strong>' + esc(ev.evento) + '</strong>'
                       + (ev.motivo ? ' — ' + esc(ev.motivo.replace(/_/g, ' ')) : '')
                       + (ev.fiscal_destino_nome
                            ? '<div class="small">de <em>' + esc(ev.fiscal_origem_nome || '?')
                              + '</em> para <em>' + esc(ev.fiscal_destino_nome) + '</em></div>'
                            : '')
                       + (ev.detalhe ? '<div class="small">' + esc(ev.detalhe) + '</div>' : '')
                       + (ev.usuario_nome ? '<div class="small text-mute">por ' + esc(ev.usuario_nome) + '</div>' : '')
                       + '</li>';
                });
                h += '</ul>';
            }

            alvo.innerHTML = h;
        })
        .catch(function () {
            document.getElementById('mfc-corpo').innerHTML =
                '<p class="al-aviso-perigo">Não foi possível carregar a ficha.</p>';
        });
    }

    /* Depois de salvar um contato, recarrega a ficha para o usuario ver o
       registro novo e a sugestao atualizada sem fechar a janela. */
    var frmContato = document.getElementById('frm-contato');
    if (frmContato) {
        frmContato.addEventListener('ajax:ok', function () {
            var id = document.getElementById('mfc-id').value;
            if (id) carregarFicha(id);
            var obs = frmContato.querySelector('[name="observacao"]');
            if (obs) obs.value = '';
        });
    }
})();
</script>
