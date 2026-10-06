/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/* =====================================================================
   Pesquisa | app.js
   ===================================================================== */

(function () {
    'use strict';

    // --------- Helper: pega o token CSRF de uma meta tag --------
    function getCsrf() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.content : '';
    }

    // --------- Confirmacao em botoes/forms ------------
    document.addEventListener('submit', function (e) {
        var msg = e.target.getAttribute('data-confirm');
        if (msg && !confirm(msg)) e.preventDefault();
    });

    // --------- Edicao inline de status do eleitor ---------
    document.addEventListener('click', function (e) {
        var el = e.target.closest('.al-status[data-eleitor-id]');
        if (!el) return;

        var id     = el.getAttribute('data-eleitor-id');
        var atual  = el.getAttribute('data-status');
        var ordem  = ['confirmado', 'indeciso', 'nao_apto'];
        var idx    = ordem.indexOf(atual);
        var prox   = ordem[(idx + 1) % ordem.length];

        var fd = new FormData();
        fd.append('id', id);
        fd.append('status', prox);
        fd.append('_csrf', getCsrf());

        fetch(BASE_URL + '/eleitores/status', {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.ok) {
                el.classList.remove(atual);
                el.classList.add(data.status);
                el.setAttribute('data-status', data.status);
                el.textContent = formatStatus(data.status);
            } else {
                alert(data.msg || 'Erro ao atualizar.');
            }
        })
        .catch(function () {
            alert('Falha de comunicacao.');
        });
    });

    // --------- Estadual / Federal direto na lista (AJAX) ---------
    // REGRA: marcar estadual ou federal promove indeciso -> confirmado;
    // o servidor devolve o status real e a etiqueta da linha muda na hora.
    document.addEventListener('click', function (e) {
        var el = e.target.closest('.apt-toggle[data-eleitor-id]');
        if (!el || el.classList.contains('busy')) return;

        var id     = el.getAttribute('data-eleitor-id');
        var campo  = el.getAttribute('data-apt');
        var ligado = el.classList.contains('on');

        var fd = new FormData();
        fd.append('id', id);
        fd.append(campo, ligado ? 0 : 1);
        fd.append('_csrf', getCsrf());

        el.classList.add('busy');
        fetch(BASE_URL + '/eleitores/aptidao', {
            method: 'POST', body: fd, credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data.ok) { alert(data.msg || 'Erro ao atualizar.'); return; }
            el.classList.toggle('on', !ligado);
            el.classList.toggle('off', ligado);
            atualizarStatusLinha(id, data.status);
        })
        .catch(function () { alert('Falha de comunicacao.'); })
        .then(function () { el.classList.remove('busy'); });
    });

    function atualizarStatusLinha(id, status) {
        if (!status) return;
        document.querySelectorAll('.al-status[data-eleitor-id="' + id + '"]').forEach(function (b) {
            var atual = b.getAttribute('data-status');
            if (atual === status) return;
            b.classList.remove(atual);
            b.classList.add(status);
            b.setAttribute('data-status', status);
            b.textContent = formatStatus(status);
            b.classList.add('al-status-flash');
            setTimeout(function () { b.classList.remove('al-status-flash'); }, 1200);
        });
    }

    function formatStatus(s) {
        return ({
            confirmado: 'Confirmado',
            indeciso:   'Indeciso',
            nao_apto:  'Nao apto'
        })[s] || s;
    }

    // --------- Mascara simples para telefone ---------
    function mascaraTelefone(v) {
        v = v.replace(/\D/g, '').slice(0, 11);
        if (v.length > 10) {
            return v.replace(/^(\d{2})(\d{5})(\d{0,4}).*/, '($1) $2-$3');
        } else if (v.length > 6) {
            return v.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
        } else if (v.length > 2) {
            return v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
        }
        return v;
    }
    document.querySelectorAll('input[data-mask="telefone"]').forEach(function (i) {
        i.addEventListener('input', function () {
            this.value = mascaraTelefone(this.value);
        });
        // Aplica na carga
        if (i.value) i.value = mascaraTelefone(i.value);
    });

    // --------- Mascara CPF ---------
    document.querySelectorAll('input[data-mask="cpf"]').forEach(function (i) {
        i.addEventListener('input', function () {
            var v = this.value.replace(/\D/g, '').slice(0, 11);
            this.value = v
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d)/, '$1-$2');
        });
    });

    // --------- Mascara Titulo de Eleitor (12 digitos: 0000 0000 0000) ---------
    function mascaraTitulo(v) {
        v = v.replace(/\D/g, '').slice(0, 12);
        return v.replace(/(\d{4})(?=\d)/g, '$1 ');
    }
    document.querySelectorAll('input[data-mask="titulo"]').forEach(function (i) {
        i.addEventListener('input', function () {
            this.value = mascaraTitulo(this.value);
        });
        if (i.value) i.value = mascaraTitulo(i.value);
    });

    // --------- Checagem inline: telefone ja cadastrado ---------
    // Dispara ao sair do campo (blur). Mostra aviso logo abaixo do input
    // e desabilita o botao "Cadastrar/Atualizar" enquanto houver duplicidade.
    (function () {
        var inputs = document.querySelectorAll(
            'input[name="telefone"][data-mask="telefone"], input[name="telefone2"][data-mask="telefone"]'
        );
        if (!inputs.length || typeof BASE_URL === 'undefined') return;

        function getEditandoId(input) {
            var form = input.closest('form');
            if (!form) return 0;
            var hid = form.querySelector('input[name="id"]');
            return hid ? parseInt(hid.value || '0', 10) : 0;
        }

        function getAvisoEl(input) {
            var id = input.name + '-aviso';
            var el = document.getElementById(id);
            if (!el) {
                el = document.createElement('small');
                el.id = id;
                el.style.display = 'block';
                el.style.marginTop = '.25rem';
                el.style.fontWeight = '600';
                input.parentNode.appendChild(el);
            }
            return el;
        }

        function setSubmitBloqueado(input, bloqueado) {
            var form = input.closest('form');
            if (!form) return;
            var btn = form.querySelector('button[type="submit"]');
            if (!btn) return;
            // chave: marca qual campo bloqueou
            btn.dataset['bloqueio_' + input.name] = bloqueado ? '1' : '';
            // se qualquer campo bloqueou, desabilita
            var algumBloqueio = Object.keys(btn.dataset)
                .some(function (k) { return k.indexOf('bloqueio_') === 0 && btn.dataset[k] === '1'; });
            btn.disabled = algumBloqueio;
            btn.style.opacity = algumBloqueio ? '.55' : '';
            btn.style.cursor  = algumBloqueio ? 'not-allowed' : '';
        }

        function checar(input) {
            var raw = (input.value || '').replace(/\D/g, '');
            var aviso = getAvisoEl(input);

            // limpa quando vazio ou incompleto
            if (raw.length < 10) {
                aviso.textContent = '';
                aviso.style.color = '';
                input.style.borderColor = '';
                setSubmitBloqueado(input, false);
                return;
            }

            var id = getEditandoId(input);
            var url = BASE_URL + '/eleitores/checar-telefone?telefone='
                    + encodeURIComponent(raw)
                    + (id ? '&id=' + id : '');

            aviso.style.color = 'var(--cor-texto-sec, #5B5B5B)';
            aviso.textContent = 'Verificando...';

            fetch(url, { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d && d.existe && d.bloqueia) {
                        aviso.style.color = 'var(--al-erro, #C0392B)';
                        aviso.textContent = '⚠ ' + d.msg + ' Duplicidade nao permitida.';
                        input.style.borderColor = 'var(--al-erro, #C0392B)';
                        setSubmitBloqueado(input, true);
                    } else if (d && d.existe) {
                        // duplicidade permitida: so avisa (ex: familia que
                        // mora na mesma casa e divide o mesmo telefone)
                        aviso.style.color = '#8A5200';
                        aviso.textContent = '⚠ ' + d.msg + ' Pode salvar mesmo assim.';
                        input.style.borderColor = '#e0a800';
                        setSubmitBloqueado(input, false);
                    } else {
                        aviso.textContent = '';
                        input.style.borderColor = '';
                        setSubmitBloqueado(input, false);
                    }
                })
                .catch(function () {
                    aviso.textContent = '';
                    setSubmitBloqueado(input, false);
                });
        }

        inputs.forEach(function (i) {
            i.addEventListener('blur', function () { checar(i); });
            // tambem revalida ao apagar o conteudo
            i.addEventListener('input', function () {
                if (i.value.replace(/\D/g, '').length < 10) {
                    var aviso = document.getElementById(i.name + '-aviso');
                    if (aviso) aviso.textContent = '';
                    i.style.borderColor = '';
                    setSubmitBloqueado(i, false);
                }
            });
        });
    })();

    // --------- Confirmacao de exclusao do eleitor ---------
    window.confirmarExclusao = function (formId, nome) {
        if (!confirm('Tem certeza que deseja remover o eleitor "' + nome + '"?')) return;
        var f = document.getElementById(formId);
        // requestSubmit dispara o evento 'submit' - e por ele que o
        // ajax.js intercepta e remove a linha sem recarregar a pagina.
        // submit() puro NAO dispara o evento (fallback para navegador antigo).
        if (f.requestSubmit) f.requestSubmit(); else f.submit();
    };

    // --------- Auto-fechamento de flashes ---------
    setTimeout(function () {
        document.querySelectorAll('.al-flash').forEach(function (f) {
            f.style.transition = 'opacity .5s';
            f.style.opacity = '0';
            setTimeout(function () { f.remove(); }, 500);
        });
    }, 5000);

    // --------- Menu sanduiche (mobile) ---------
    (function () {
        var toggle   = document.querySelector('.al-nav-toggle');
        var nav      = document.getElementById('al-nav-mobile');
        var backdrop = document.querySelector('.al-nav-backdrop');
        if (!toggle || !nav) return;

        function setOpen(open) {
            toggle.classList.toggle('is-open', open);
            nav.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            document.body.classList.toggle('al-nav-locked', open);
            if (backdrop) {
                backdrop.classList.toggle('is-open', open);
                if (open) backdrop.removeAttribute('hidden');
                else      backdrop.setAttribute('hidden', '');
            }
        }

        toggle.addEventListener('click', function () {
            setOpen(!nav.classList.contains('is-open'));
        });

        if (backdrop) {
            backdrop.addEventListener('click', function () { setOpen(false); });
        }

        // Fecha ao clicar em um link do menu
        nav.addEventListener('click', function (e) {
            if (e.target.tagName === 'A') setOpen(false);
        });

        // Fecha com tecla ESC
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && nav.classList.contains('is-open')) {
                setOpen(false);
            }
        });

        // Se voltar ao desktop com o menu aberto, restaura o estado
        window.addEventListener('resize', function () {
            if (window.innerWidth > 768 && nav.classList.contains('is-open')) {
                setOpen(false);
            }
        });
    })();

})();
