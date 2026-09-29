/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * NUCLEO da conferencia automatica no TSE.
 *
 * Uma logica so, dois jeitos de rodar: pela extensao (Tampermonkey) ou
 * colada no console do navegador. O que muda entre os dois e apenas COMO se
 * guarda os ajustes e COMO se fala com o nosso sistema - isso chega aqui de
 * fora, no objeto "io". Assim uma calibragem na leitura da tela do TSE vale
 * para os dois na mesma hora, em vez de virar duas copias que divergem.
 *
 * io.get(chave, padrao) / io.set(chave, valor) / io.api(metodo, url, token, corpo)
 */
window.TSE_CONFERENCIA = function (io) {
    'use strict';


    // ---- Ajustes que a pessoa pode mudar no painel ------------------------
    var CFG = {
        sistema:  io.get('sistema', 'https://campanhamaceio.com'),
        token:    io.get('token', ''),
        lote:     io.get('lote', 25),
        // Intervalo entre uma consulta e outra, em segundos. Sorteado dentro
        // da faixa para nao virar um metronomo. Sem pressa: numeros altos
        // aqui sao BONS - o trabalho roda de fundo o dia inteiro.
        esperaMin: io.get('esperaMin', 8),
        esperaMax: io.get('esperaMax', 15)
    };

    /* O campo onde se digita. O id conhecido vem primeiro; os demais sao
       rede de seguranca caso a tela de "Situacao do titulo" use outro nome.
       Nunca pega um campo qualquer: exige que ele fale de titulo/CPF. */
    var CAMPOS_TITULO = [
        '#titulo-cpf-nome',
        'input[id*="titulo" i]',
        'input[name*="titulo" i]',
        'input[formcontrolname*="titulo" i]',
        'input[placeholder*="tulo" i]',
        'input[placeholder*="CPF" i]'
    ];

    function campoTitulo() {
        for (var i = 0; i < CAMPOS_TITULO.length; i++) {
            var el = document.querySelector(CAMPOS_TITULO[i]);
            if (el && el.offsetParent !== null && !el.disabled) return el;
        }
        return null;
    }

    var estado = { rodando: false, fila: [], feitos: 0, erros: 0, atual: null, ultimoTexto: '' };

    /* =====================================================================
       Conversa com o nosso sistema. Quem sabe COMO falar e o adaptador
       (io.api): na extensao e GM_xmlhttpRequest, no console e fetch com
       CORS liberado para a origem do TSE.
       ===================================================================== */
    function api(metodo, caminho, corpo) {
        return io.api(metodo, CFG.sistema + '/api/v1' + caminho, CFG.token, corpo);
    }

    /* =====================================================================
       Leitura da tela do TSE.
       Trabalhamos com o TEXTO da pagina, nao com a posicao dos elementos:
       o TSE reorganiza o layout de tempos em tempos, mas as palavras que
       importam ("REGULAR", "CANCELADO", "biometria") sobrevivem.
       ===================================================================== */
    function textoDaTela() {
        var alvo = document.querySelector('app-root') || document.body;
        return (alvo.innerText || '')
            .replace(/\s+/g, ' ')
            .toUpperCase();
    }

    function temCaptcha() {
        return !!document.querySelector(
            'iframe[src*="recaptcha"], iframe[src*="hcaptcha"], .g-recaptcha, [class*="captcha"]'
        );
    }

    /**
     * Traduz o que a tela do TSE mostrou para o vocabulario do sistema.
     * Devolve null quando nao reconheceu nada - e nesse caso o script PARA
     * em vez de chutar. Chute vira dado errado na base, que e pior do que
     * nao ter dado nenhum.
     */
    function interpretar(txt, cadastro) {
        if (/N[AÃ]O (FOI )?(ENCONTRAD|LOCALIZAD)|INEXISTENTE|NENHUM (REGISTRO|RESULTADO)/.test(txt)) {
            return { situacao: 'nao_encontrado', observacao: 'TSE nao localizou o titulo.' };
        }
        if (/CANCELAD|SUSPENS|N[AÃ]O REGULAR/.test(txt)) {
            return { situacao: 'irregular', observacao: 'TSE informou titulo cancelado/suspenso.' };
        }
        if (!/REGULAR|LOCAL DE VOTA[CÇ][AÃ]O|ZONA ELEITORAL/.test(txt)) {
            return null; // a tela ainda nao mostrou resultado nenhum
        }

        var res = { situacao: 'ok', observacao: '' };

        // Municipio: se a pessoa vota fora de Maceio, isso vale mais do que
        // o "regular" - ela nao vota na eleicao municipal.
        var mun = txt.match(/MUNIC[IÍ]PIO[:\s]+([A-ZÀ-Ú\s]{3,40})/);
        if (mun && mun[1].indexOf('MACEI') === -1) {
            res.situacao = 'outro_municipio';
            res.observacao = 'TSE informou municipio: ' + mun[1].trim() + '.';
        }

        // Zona/secao diferentes do que temos cadastrado = dados divergentes.
        var zona  = txt.match(/ZONA[:\s]+0*(\d{1,4})/);
        var secao = txt.match(/SE[CÇ][AÃ]O[:\s]+0*(\d{1,4})/);
        if (res.situacao === 'ok' && zona && secao) {
            var difZona  = parseInt(zona[1], 10)  !== parseInt(cadastro.zona, 10);
            var difSecao = parseInt(secao[1], 10) !== parseInt(cadastro.secao, 10);
            if (difZona || difSecao) {
                res.situacao = 'divergente';
                res.observacao = 'TSE: zona ' + zona[1] + ' secao ' + secao[1] +
                                 ' (cadastro: zona ' + cadastro.zona + ' secao ' + cadastro.secao + ').';
            }
        }

        res.biometria = lerBiometria(txt);
        if (!res.biometria) delete res.biometria;
        return res;
    }

    /**
     * BIOMETRIA na tela de "Situacao do titulo".
     * Devolve 'falta', 'ok' ou vazio. Vazio quando a tela nao falou do
     * assunto - silencio NUNCA vira "esta tudo certo": ficar sem informacao
     * e melhor do que registrar uma informacao inventada.
     */
    function lerBiometria(txt) {
        if (!/BIOMETRIA|BIOM[EÉ]TRIC/.test(txt)) return '';

        // Negativas primeiro: "nao consta", "nao identificada", "pendente",
        // "nao compareceu", "sem biometria".
        if (/(BIOMETRIA|BIOM[EÉ]TRIC[AO]?)[^.!?]{0,60}(N[AÃ]O|PENDENTE|AUSENTE|SEM |FALTA)/.test(txt) ||
            /(N[AÃ]O|SEM|PENDENTE|FALTA)[^.!?]{0,40}(BIOMETRIA|BIOM[EÉ]TRIC)/.test(txt)) {
            return 'falta';
        }
        if (/(BIOMETRIA|BIOM[EÉ]TRIC[AO]?)[^.!?]{0,60}(COLETAD|CADASTRAD|IDENTIFICAD|REGULAR|CONSTA|SIM)/.test(txt)) {
            return 'ok';
        }
        return '';
    }

    /* =====================================================================
       Preenchimento do campo. O Angular do TSE ignora quando se escreve
       direto em .value - so reconhece pelo setter nativo do input + evento.
       ===================================================================== */
    /* O TSE volta para o menu depois de cada consulta, entao o script abre o
       servico sozinho a cada volta.

       O SERVICO CERTO E "SITUACAO DO TITULO" - e a tela que diz se o titulo
       esta regular, suspenso ou cancelado e se falta biometria. O cartao
       vizinho, "Consultar por titulo", faz outra coisa (descobre o numero do
       titulo a partir do nome) e nao serve para conferir nada. Clicar no
       vizinho por engano seria pior do que nao clicar: a conferencia rodaria
       inteira lendo a tela errada.

       Por isso a busca e pelo NOME do servico, nao pela posicao: nome nao
       muda quando o TSE reorganiza os cartoes. A posicao (div[3]) fica so
       como reforco - e mesmo assim so vale se o texto casar. */
    var SERVICO_ALVO = /SITUA[CÇ][AÃ]O\s*(DO)?\s*T[ÍI]TULO/i;

    var XPATHS_SERVICO = [
        '//*[@id="content"]/app-root/div[1]/app-home-nova/div/div[4]/div[3]/div[2]/div[3]/div/span',
        '//app-home-nova//div[4]/div[3]/div[2]/div[3]//span',
        '//app-home-nova//div[3]/div[2]/div[3]//span'
    ];

    function porXPath(x) {
        try { return document.evaluate(x, document, null, 9, null).singleNodeValue; }
        catch (e) { return null; }
    }

    function clicar(el) {
        (el.closest('a,button,[role=button],[class*=card],[class*=servico],[class*=item]') || el).click();
        return true;
    }

    function abrirServico() {
        // 1) Pelo nome do servico - o criterio que expressa a intencao.
        var n = document.querySelectorAll('span,a,button,h3,h4,p');
        for (var i = 0; i < n.length; i++) {
            var t = (n[i].textContent || '').trim();
            if (t.length < 60 && SERVICO_ALVO.test(t) && n[i].children.length < 3) {
                io.set('rotuloServico', t);
                return clicar(n[i]);
            }
        }

        // 2) Pela posicao, SO se o texto do cartao confirmar que e ele.
        for (var j = 0; j < XPATHS_SERVICO.length; j++) {
            var el = porXPath(XPATHS_SERVICO[j]);
            if (el && SERVICO_ALVO.test((el.textContent || '').trim())) {
                io.set('rotuloServico', (el.textContent || '').trim());
                return clicar(el);
            }
        }

        // 3) Pelo texto exato aprendido numa vez em que deu certo.
        var alvo = io.get('rotuloServico', '');
        if (alvo) {
            for (var k = 0; k < n.length; k++) {
                if ((n[k].textContent || '').trim() === alvo) return clicar(n[k]);
            }
        }
        return false;
    }

    /** Garante a tela de consulta aberta antes de digitar (ate 8s). */
    function garantirTelaDeConsulta() {
        return new Promise(function (ok) {
            if (campoTitulo()) return ok(true);
            abrirServico();
            var ate = Date.now() + 8000;
            (function espera() {
                if (campoTitulo()) return ok(true);
                if (Date.now() > ate) return ok(false);
                setTimeout(espera, 300);
            })();
        });
    }

    function digitarTitulo(numero) {
        var i = campoTitulo();
        if (!i) return false;
        var setter = Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, 'value').set;
        setter.call(i, numero);
        i.dispatchEvent(new Event('input',  { bubbles: true }));
        i.dispatchEvent(new Event('change', { bubbles: true }));
        i.focus();
        ['keydown', 'keypress', 'keyup'].forEach(function (t) {
            i.dispatchEvent(new KeyboardEvent(t, {
                key: 'Enter', code: 'Enter', keyCode: 13, which: 13, bubbles: true
            }));
        });
        var f = i.closest('form');
        if (f) { try { f.requestSubmit ? f.requestSubmit() : f.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true })); } catch (e) {} }
        return true;
    }

    function esperar(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

    /** Espera a tela mudar para algo que de para interpretar (ate 25s). */
    function esperarResultado(cadastro) {
        var limite = Date.now() + 25000;
        return new Promise(function (ok) {
            (function tenta() {
                if (temCaptcha()) return ok({ captcha: true });
                var txt = textoDaTela();
                var r = interpretar(txt, cadastro);
                if (r) { estado.ultimoTexto = txt.slice(0, 3000); return ok(r); }
                if (Date.now() > limite) {
                    estado.ultimoTexto = txt.slice(0, 3000);
                    return ok(null);
                }
                setTimeout(tenta, 700);
            })();
        });
    }

    /* =====================================================================
       MODO AVULSO - conferir so uma pessoa.

       Quando alguem clica em "Consultar no TSE" na linha de um cadastro, o
       endereco chega com camp_id e camp_titulo. Entao nao ha fila nenhuma:
       e aquela pessoa, uma consulta so, e o resultado (situacao + biometria)
       volta para o sistema na hora.
       ===================================================================== */
    function daUrl() {
        var id  = location.href.match(/camp_id=(\d+)/);
        var tit = location.href.match(/camp_titulo=(\d+)/);
        if (!id || !tit) return null;
        var z = location.href.match(/camp_zona=(\d+)/);
        var s = location.href.match(/camp_secao=(\d+)/);
        var n = location.href.match(/camp_nome=([^&]*)/);
        return {
            id: parseInt(id[1], 10),
            titulo: tit[1],
            zona:  z ? z[1] : '',
            secao: s ? s[1] : '',
            nome:  n ? decodeURIComponent(n[1]) : 'este cadastro'
        };
    }

    async function conferirUm(c) {
        log('Consultando ' + c.nome + '...');
        var pronto = await garantirTelaDeConsulta();
        if (!pronto || !digitarTitulo(c.titulo)) {
            return parar('Não achei a tela de "Situação do título". Abra o serviço e clique de novo.');
        }

        var res = await esperarResultado(c);
        if (res && res.captcha) return parar('O TSE pediu verificação. Resolva e clique de novo.');
        if (!res) return parar('Não entendi a tela de resultado. Use "Ver último texto lido".');

        try {
            var envio = { id: c.id, situacao: res.situacao };
            if (res.observacao) envio.observacao = res.observacao;
            if (res.biometria)  envio.biometria  = res.biometria;
            await api('POST', '/tse/resultado', { resultados: [envio] });
            estado.feitos++;
            log('✔ Marcado no sistema: ' + res.situacao +
                (res.biometria ? ' · biometria ' + (res.biometria === 'falta' ? 'PENDENTE' : 'ok') : ''));
            pintar();
        } catch (e) {
            log('✖ Li o resultado, mas não consegui salvar: ' + e.message);
        }
    }

    /* =====================================================================
       O ciclo de trabalho
       ===================================================================== */
    async function rodar() {
        while (estado.rodando) {
            if (!estado.fila.length) {
                log('Pedindo a próxima leva ao sistema...');
                try {
                    var r = await api('GET', '/tse/fila?limite=' + CFG.lote);
                    estado.fila = (r && r.dados) || [];
                } catch (e) { return parar('Erro: ' + e.message); }

                if (!estado.fila.length) return parar('Acabou: não há mais ninguém pendente. 🎉');
                log('Recebi ' + estado.fila.length + ' cadastros para conferir.');
            }

            var c = estado.fila.shift();
            estado.atual = c;
            log('Consultando ' + c.nome + ' (título ' + c.titulo + ')...');

            var pronto = await garantirTelaDeConsulta();
            if (!pronto || !digitarTitulo(c.titulo)) {
                estado.fila.unshift(c);
                return parar('Não achei o serviço \\"Situação do título\\". Abra-o você mesmo no TSE e aperte Iniciar de novo — a partir daí eu aprendo o caminho.');
            }

            var res = await esperarResultado(c);

            if (res && res.captcha) {
                estado.fila.unshift(c);
                return parar('O TSE pediu verificação (captcha). Resolva na tela e clique em continuar — eu sigo daqui.');
            }
            if (!res) {
                estado.erros++;
                estado.fila.unshift(c);
                return parar('Não entendi a tela de resultado. Use "Ver último texto lido" e mande para o desenvolvedor.');
            }

            try {
                var envio = { id: c.id, situacao: res.situacao };
                if (res.observacao) envio.observacao = res.observacao;
                if (res.biometria)  envio.biometria  = res.biometria;
                await api('POST', '/tse/resultado', { resultados: [envio] });
                estado.feitos++;
                log('✔ ' + c.nome + ': ' + res.situacao + (res.biometria === 'falta' ? ' + falta biometria' : ''));
            } catch (e) {
                estado.erros++;
                log('✖ Não consegui salvar ' + c.nome + ': ' + e.message);
            }

            pintar();
            if (!estado.rodando) break;

            var seg = CFG.esperaMin + Math.random() * (CFG.esperaMax - CFG.esperaMin);
            log('Aguardando ' + seg.toFixed(0) + 's...');
            await esperar(seg * 1000);
        }
    }

    function parar(motivo) {
        estado.rodando = false;
        pintar();
        log('⏸ ' + motivo);
    }

    /* =====================================================================
       Painel na tela
       ===================================================================== */
    var painel, area, btn;

    function log(msg) {
        if (!area) return;
        var hora = new Date().toLocaleTimeString('pt-BR');
        area.innerHTML = '<div>' + hora + ' — ' + msg + '</div>' + area.innerHTML;
    }

    function pintar() {
        if (!btn) return;
        btn.textContent = estado.rodando ? '⏸ Pausar' : '▶ Iniciar';
        painel.querySelector('#tse-placar').textContent =
            estado.feitos + ' conferidos · ' + estado.erros + ' com problema · ' +
            estado.fila.length + ' na fila';
    }

    function montarPainel() {
        painel = document.createElement('div');
        painel.id = 'tse-auto';
        painel.innerHTML =
            '<div style="font-weight:700;margin-bottom:6px">Conferência TSE · Campanha</div>' +
            '<div id="tse-placar" style="font-size:12px;color:#555;margin-bottom:8px">parado</div>' +
            '<button id="tse-btn" style="width:100%;padding:8px;border:0;border-radius:6px;background:#0033A0;color:#fff;font-weight:700;cursor:pointer">▶ Iniciar</button>' +
            '<div style="display:flex;gap:6px;margin-top:6px">' +
              '<button id="tse-cfg"  style="flex:1;padding:6px;font-size:11px;border:1px solid #ccc;border-radius:6px;background:#fff;cursor:pointer">Ajustes</button>' +
              '<button id="tse-txt"  style="flex:1;padding:6px;font-size:11px;border:1px solid #ccc;border-radius:6px;background:#fff;cursor:pointer">Ver último texto lido</button>' +
            '</div>' +
            '<div id="tse-log" style="margin-top:8px;max-height:160px;overflow:auto;font-size:11px;line-height:1.5;color:#333"></div>';
        painel.style.cssText =
            'position:fixed;right:16px;bottom:16px;z-index:999999;width:290px;background:#fff;' +
            'border:1px solid #ddd;border-radius:10px;box-shadow:0 6px 24px rgba(0,0,0,.18);' +
            'padding:12px;font-family:system-ui,Arial,sans-serif;font-size:13px;color:#222';
        document.body.appendChild(painel);

        area = painel.querySelector('#tse-log');
        btn  = painel.querySelector('#tse-btn');

        /* Veio de "Consultar no TSE" numa linha? Entao o trabalho e um so:
           aquela pessoa. O botao dela aparece em destaque, antes do resto. */
        var avulso = daUrl();
        if (avulso) {
            var b1 = document.createElement('button');
            b1.id = 'tse-um';
            b1.style.cssText = 'width:100%;padding:9px;margin-bottom:6px;border:0;border-radius:6px;' +
                'background:#157347;color:#fff;font-weight:700;cursor:pointer';
            b1.textContent = '✔ Conferir ' + avulso.nome.split(' ')[0] + ' e marcar no sistema';
            btn.parentNode.insertBefore(b1, btn);
            b1.addEventListener('click', function () {
                if (!CFG.token) return ajustes();
                b1.disabled = true;
                conferirUm(avulso).then(function () { b1.disabled = false; });
            });
            log('Pronto para conferir: ' + avulso.nome + ' (título ' + avulso.titulo + ').');
        }

        btn.addEventListener('click', function () {
            if (estado.rodando) return parar('Pausado por você.');
            if (!CFG.token) return ajustes();
            estado.rodando = true;
            pintar();
            rodar();
        });
        painel.querySelector('#tse-cfg').addEventListener('click', ajustes);
        painel.querySelector('#tse-txt').addEventListener('click', function () {
            if (!estado.ultimoTexto) return alert('Ainda não li nenhuma tela de resultado.');
            prompt('Copie este texto e mande para o desenvolvedor:', estado.ultimoTexto);
        });
        pintar();
        log('Pronto. Abra a tela de consulta por título e clique em Iniciar.');
    }

    function ajustes() {
        var t = prompt('Cole o token da API do sistema (perfil master → /api → gerar token de ESCRITA):', CFG.token);
        if (t !== null) { CFG.token = t.trim(); io.set('token', CFG.token); }

        var s = prompt('Endereço do sistema:', CFG.sistema);
        if (s !== null) { CFG.sistema = s.trim().replace(/\/$/, ''); io.set('sistema', CFG.sistema); }

        var e = prompt('Segundos de espera entre uma consulta e outra (mín,máx):',
                       CFG.esperaMin + ',' + CFG.esperaMax);
        if (e !== null) {
            var p = e.split(',');
            CFG.esperaMin = Math.max(3, parseInt(p[0], 10) || 8);
            CFG.esperaMax = Math.max(CFG.esperaMin, parseInt(p[1], 10) || 15);
            io.set('esperaMin', CFG.esperaMin);
            io.set('esperaMax', CFG.esperaMax);
        }
        log('Ajustes salvos. Espera: ' + CFG.esperaMin + '–' + CFG.esperaMax + 's.');
    }

    // A pagina do TSE monta sozinha depois do carregamento; espera ela existir.
    var t = setInterval(function () {
        if (document.body) { clearInterval(t); montarPainel(); }
    }, 500);

};
