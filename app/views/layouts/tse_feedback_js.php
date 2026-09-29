<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/views/layouts/tse_feedback_js.php
 * --------------------------------------------------------------
 * Script compartilhado do feedback TSE (confirma zona/secao).
 * Espera na pagina:
 *   - inputs  #zona_eleitoral e #secao
 *   - div     #tse-feedback (class al-tse-box, display:none)
 * Opcionais (preenchidos quando existirem):
 *   - #cidade, #local_votacao, #qtd_secao, datalist #lst-secoes
 * Configuracao (definir antes do include):
 *   $tseInfoUrl   endpoint de consulta   (default: /eleitores/info-secao)
 *   $tseSecoesUrl endpoint das secoes    (default: /eleitores/secoes-por-zona)
 * --------------------------------------------------------------
 */
$tseInfoUrl   = $tseInfoUrl   ?? BASE_URL . '/eleitores/info-secao';
$tseSecoesUrl = $tseSecoesUrl ?? BASE_URL . '/eleitores/secoes-por-zona';
?>
<script>
(function () {
    var INFO_URL   = <?= json_encode($tseInfoUrl) ?>;
    var SECOES_URL = <?= json_encode($tseSecoesUrl) ?>;
    function comParams(url, params) {
        return url + (url.indexOf('?') >= 0 ? '&' : '?') + params;
    }

    var zonaEl    = document.getElementById('zona_eleitoral');
    var secaoEl   = document.getElementById('secao');
    var box       = document.getElementById('tse-feedback');
    var cidadeEl  = document.getElementById('cidade');
    var localEl   = document.getElementById('local_votacao');
    var qtdEl     = document.getElementById('qtd_secao');
    if (!zonaEl || !secaoEl || !box) return;

    var ultima = '';

    function render(estado) {
        if (estado.tipo === 'limpo') {
            box.style.display = 'none';
            box.className = 'al-tse-box';
            box.innerHTML = '';
            return;
        }
        box.style.display = 'block';
        box.className = 'al-tse-box ' + estado.tipo;
        box.innerHTML = estado.html;
    }

    /**
     * Capitaliza nome proprio vindo em CAIXA ALTA (o TSE devolve assim).
     * NAO usar \w/\b: em JS eles ignoram letras acentuadas, e "MACEIO" com
     * acento virava "MaceiO" / "TEOTONIO" virava "TeotONio".
     * Preposicoes ficam em minusculo ("Sao Miguel dos Campos").
     */
    function capitalizar(texto) {
        var MINUSCULAS = ['de', 'da', 'do', 'das', 'dos', 'e', 'a', 'o'];
        return String(texto).toLowerCase().split(/(\s+|-)/).map(function (p, i) {
            if (!p.trim()) return p;
            if (i > 0 && MINUSCULAS.indexOf(p) !== -1) return p;
            return p.charAt(0).toUpperCase() + p.slice(1);
        }).join('');
    }

    function preencher(d) {
        if (cidadeEl && d.municipio) {
            cidadeEl.value = capitalizar(d.municipio);
        }
        if (localEl) localEl.value = d.local || '';
        if (qtdEl)   qtdEl.value   = (d.total || 0).toLocaleString('pt-BR');
    }
    function limpar() {
        if (localEl) localEl.value = '';
        if (qtdEl)   qtdEl.value   = '';
    }

    function consultar() {
        var z = parseInt(zonaEl.value, 10);
        var s = parseInt(secaoEl.value, 10);
        if (!z || !s) { render({ tipo: 'limpo' }); limpar(); return; }
        var chave = z + '/' + s;
        if (chave === ultima) return;
        ultima = chave;

        render({ tipo: 'loading', html: 'Consultando base do TSE...' });

        fetch(comParams(INFO_URL, 'zona=' + z + '&secao=' + s), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (!d || !d.ok) {
                render({ tipo: 'erro', html: 'Falha ao consultar a base do TSE.' });
                limpar(); return;
            }
            if (d.tse_indisponivel) { render({ tipo: 'limpo' }); return; }
            if (!d.encontrado) {
                render({
                    tipo: 'erro',
                    html: '<strong>Zona ' + z + ' / Secao ' + s + ' nao existe em AL.</strong>'
                        + ' Confira os numeros antes de salvar.'
                });
                limpar(); return;
            }
            render({
                tipo: 'ok',
                html:
                    '<div class="lbl">TSE-AL confirmado</div>' +
                    '<div class="info"><strong>' + d.municipio + '</strong>'
                    + ' &middot; Zona ' + z + ' Secao ' + s + '</div>' +
                    '<div class="local">' + d.local + '</div>' +
                    '<div class="meta">' + d.total.toLocaleString('pt-BR')
                    + ' eleitor(es) nesta secao</div>'
            });
            preencher(d);
        })
        .catch(function () {
            render({ tipo: 'erro', html: 'Erro de rede ao consultar TSE.' });
            limpar();
        });
    }

    // ----- Carrega secoes da zona escolhida no datalist -----
    var dlSecoes = document.getElementById('lst-secoes');
    var zonaCacheada = '';
    function carregarSecoes() {
        if (!dlSecoes) return;
        var z = parseInt(zonaEl.value, 10);
        if (!z) { dlSecoes.innerHTML = ''; zonaCacheada = ''; return; }
        if (String(z) === zonaCacheada) return;
        zonaCacheada = String(z);
        fetch(comParams(SECOES_URL, 'zona=' + z), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (!d || !d.ok || !d.secoes) return;
            dlSecoes.innerHTML = d.secoes
                .map(function (s) { return '<option value="' + s + '">'; })
                .join('');
        })
        .catch(function () {});
    }

    var t;
    function debounced() {
        clearTimeout(t);
        t = setTimeout(consultar, 350);
    }
    zonaEl.addEventListener('input', function () {
        debounced();
        carregarSecoes();
    });
    secaoEl.addEventListener('input', debounced);
    // Consulta imediatamente se ja tem valor (modo edicao / repost)
    if (zonaEl.value) carregarSecoes();
    if (zonaEl.value && secaoEl.value) consultar();
})();
</script>
