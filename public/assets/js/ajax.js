/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/* =====================================================================
   Pesquisa | ajax.js  -  PADRAO AJAX PROGRESSIVO
   ---------------------------------------------------------------------
   Nada aqui e obrigatorio para o sistema funcionar: todo formulario
   continua sendo um <form> normal. Este arquivo apenas INTERCEPTA e faz
   a mesma coisa por fetch, sem recarregar a pagina. Com o JS desligado
   (ou se der erro), o navegador envia o formulario do jeito tradicional.

   Como marcar no HTML:
     <form data-ajax>                      envia por fetch e mostra toast
     <form data-ajax data-ajax-lista="#id"> filtro: troca so o bloco #id
     <a   data-ajax-lista="#id" href=...>   paginacao/ordenacao sem recarregar
     <form data-ajax data-remove-linha>     sucesso = some com a <tr> da acao
   ===================================================================== */

(function () {
    'use strict';

    // ------------------------------------------------------------ toast
    var caixa = null;
    function toast(msg, tipo) {
        if (!caixa) {
            caixa = document.createElement('div');
            caixa.className = 'al-toasts';
            document.body.appendChild(caixa);
        }
        var t = document.createElement('div');
        t.className = 'al-toast ' + (tipo || 'ok');
        t.textContent = msg;
        caixa.appendChild(t);
        setTimeout(function () { t.classList.add('sai'); }, 3600);
        setTimeout(function () { t.remove(); }, 4100);
    }
    window.alToast = toast;

    function csrf() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.content : '';
    }

    // Estado "enviando..." no botao, para nao clicar duas vezes
    function ocupar(form, ocupado) {
        var btn = form.querySelector('[type="submit"]');
        if (!btn) return;
        if (ocupado) {
            btn.dataset.txt = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = 'Aguarde...';
        } else if (btn.dataset.txt) {
            btn.disabled = false;
            btn.innerHTML = btn.dataset.txt;
        }
    }

    // ------------------------------------------------- troca de listagem
    // O backend devolve o MESMO endereco com ?ajax=1 renderizando apenas o
    // bloco de resultados (tabela + paginacao). Aqui so trocamos o HTML.
    var emVoo = null;
    function carregarLista(url, alvoSel) {
        var alvo = document.querySelector(alvoSel);
        if (!alvo) { window.location.href = url; return; }

        if (emVoo) emVoo.abort();                 // cancela a busca anterior
        emVoo = new AbortController();
        alvo.classList.add('al-carregando');

        fetch(url + (url.indexOf('?') >= 0 ? '&' : '?') + 'ajax=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal: emVoo.signal
        })
        .then(function (r) { return r.text(); })
        .then(function (html) {
            alvo.innerHTML = html;
            alvo.classList.remove('al-carregando');
            // a URL acompanha o filtro: da para dar F5 e copiar/colar o link
            history.replaceState(null, '', url);
        })
        .catch(function (e) {
            if (e.name === 'AbortError') return;
            alvo.classList.remove('al-carregando');
            toast('Falha ao carregar a lista.', 'erro');
        });
    }
    window.alCarregarLista = carregarLista;

    function urlDoForm(form) {
        var qs = new URLSearchParams(new FormData(form)).toString();
        var base = form.getAttribute('action') || window.location.pathname;
        return qs ? base + '?' + qs : base;
    }

    // ---------------------------------------------------------- submits
    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (!form.hasAttribute('data-ajax')) return;

        var confirmar = form.getAttribute('data-confirm');
        if (confirmar && !window.confirm(confirmar)) { ev.preventDefault(); return; }

        var alvo = form.getAttribute('data-ajax-lista');

        // Filtro de listagem (GET): so troca o bloco de resultados
        if (alvo && (form.method || 'get').toLowerCase() === 'get') {
            ev.preventDefault();
            carregarLista(urlDoForm(form), alvo);
            return;
        }

        // Acao (POST): salvar, inativar, remover...
        ev.preventDefault();
        var fd = new FormData(form);
        if (!fd.get('_csrf')) fd.append('_csrf', csrf());
        ocupar(form, true);

        fetch(form.getAttribute('action') || window.location.href, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json().catch(function () { return null; }); })
        .then(function (d) {
            ocupar(form, false);
            if (!d) { form.submit(); return; }      // resposta inesperada: modo classico
            if (!d.ok) {
                toast(d.msg || 'Nao foi possivel concluir.', 'erro');
                // Avisa quem estiver ouvindo (ex.: modais) que a acao falhou.
                form.dispatchEvent(new CustomEvent('ajax:erro', { detail: d, bubbles: true }));
                return;
            }

            toast(d.msg || 'Pronto!', 'ok');

            if (form.hasAttribute('data-remove-linha')) {
                var tr = form.closest('tr');
                if (tr) { tr.style.opacity = '.35'; setTimeout(function () { tr.remove(); }, 250); }
            }

            // Form dentro de um modal: fecha a janela sozinho no sucesso,
            // a menos que ele peca para continuar aberto (data-manter-aberto),
            // como o formulario de registrar contato, que recarrega a ficha.
            var modal = form.closest('.al-modal');
            if (modal && !form.hasAttribute('data-manter-aberto')) {
                modal.hidden = true;
            }

            if (alvo) carregarLista(window.location.href.split('#')[0], alvo);

            // Acao que mudou a lista (excluir, reativar, remanejar) pede o
            // recarregamento do bloco de resultados da tela, sem F5.
            if ((d.recarregar_lista || form.hasAttribute('data-ajax-recarrega')) && !alvo) {
                var l = document.querySelector('[data-lista-alvo]');
                if (l) carregarLista(window.location.href.split('#')[0], '#' + l.id);
            }

            // Evento publico: quem quiser reagir ao sucesso (recarregar a ficha,
            // limpar campos) escuta 'ajax:ok' no proprio form.
            form.dispatchEvent(new CustomEvent('ajax:ok', { detail: d, bubbles: true }));
            if (d.redirect) {
                setTimeout(function () { window.location.href = d.redirect; }, 700);
            }
        })
        .catch(function () {
            ocupar(form, false);
            toast('Falha de comunicacao. Tentando do jeito tradicional...', 'erro');
            setTimeout(function () { form.submit(); }, 900);
        });
    });

    // ------------------------------------------- busca com digitacao
    // Debounce de 350ms: nao dispara uma requisicao por tecla.
    var tDigita = null;
    document.addEventListener('input', function (ev) {
        var campo = ev.target;
        var form  = campo.form;
        if (!form || !form.hasAttribute('data-ajax')) return;
        if (!campo.hasAttribute('data-ajax-busca')) return;
        var alvo = form.getAttribute('data-ajax-lista');
        if (!alvo) return;
        clearTimeout(tDigita);
        tDigita = setTimeout(function () { carregarLista(urlDoForm(form), alvo); }, 350);
    });

    // Selects de filtro aplicam na hora
    document.addEventListener('change', function (ev) {
        var campo = ev.target;
        var form  = campo.form;
        if (!form || !form.hasAttribute('data-ajax')) return;
        if (!campo.hasAttribute('data-ajax-auto')) return;
        var alvo = form.getAttribute('data-ajax-lista');
        if (alvo) carregarLista(urlDoForm(form), alvo);
    });

    // ------------------------------------------------- links (paginacao)
    document.addEventListener('click', function (ev) {
        var a = ev.target.closest('a[data-ajax-lista]');
        if (!a) return;
        ev.preventDefault();
        carregarLista(a.getAttribute('href'), a.getAttribute('data-ajax-lista'));
    });
})();
