<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/TseScriptController.php
 * --------------------------------------------------------------
 * Monta as DUAS formas de rodar a conferencia automatica a partir de um
 * nucleo unico (public/assets/js/tse-core.js):
 *
 *   - EXTENSAO (Tampermonkey): cabecalho ==UserScript== + adaptador que
 *     usa GM_xmlhttpRequest e o armazenamento da propria extensao.
 *   - CONSOLE: o mesmo nucleo + adaptador com fetch e localStorage, para
 *     colar direto no console do navegador, sem instalar nada.
 *
 * Por que montar aqui em vez de manter dois arquivos: uma calibragem na
 * leitura da tela do TSE precisa valer para os dois no mesmo instante.
 * Dois arquivos separados divergem no primeiro ajuste.
 * --------------------------------------------------------------
 */

class TseScriptController extends Controller
{
    /** Caminho do nucleo compartilhado. */
    private function nucleo(): string
    {
        $f = dirname(__DIR__, 2) . '/public/assets/js/tse-core.js';
        return is_readable($f) ? (string)file_get_contents($f) : '';
    }

    /** Versao anunciada nas duas variantes - um lugar so para atualizar. */
    public const VERSAO = '1.4.0';

    /** Codigo completo da versao EXTENSAO (Tampermonkey). */
    public function codigoUserscript(): string
    {
        $cabecalho = "// ==UserScript==\n"
            . "// @name         Conferencia TSE - Campanha Maceio\n"
            . "// @namespace    campanhamaceio.com\n"
            . "// @version      " . self::VERSAO . "\n"
            . "// @description  Consulta os titulos da fila no autoatendimento do TSE e devolve o resultado para o sistema.\n"
            . "// @author       alequizao - WhatsApp 5582988717072\n"
            . "// @match        https://www.tse.jus.br/servicos-eleitorais/autoatendimento-eleitoral*\n"
            . "// @connect      " . $this->hostSistema() . "\n"
            . "// @grant        GM_xmlhttpRequest\n"
            . "// @grant        GM_getValue\n"
            . "// @grant        GM_setValue\n"
            . "// @run-at       document-idle\n"
            . "// ==/UserScript==\n\n";

        // Adaptador da extensao: guarda ajustes no cofre do Tampermonkey e
        // usa GM_xmlhttpRequest, que atravessa dominios sem depender de CORS.
        $adaptador = <<<'JS'

(function () {
    'use strict';
    window.TSE_CONFERENCIA({
        get: function (k, padrao) { return GM_getValue(k, padrao); },
        set: function (k, v) { return GM_setValue(k, v); },
        api: function (metodo, url, token, corpo) {
            return new Promise(function (ok, erro) {
                GM_xmlhttpRequest({
                    method: metodo,
                    url: url,
                    headers: { 'Authorization': 'Bearer ' + token, 'Content-Type': 'application/json' },
                    data: corpo ? JSON.stringify(corpo) : undefined,
                    timeout: 30000,
                    onload: function (r) {
                        try { ok(JSON.parse(r.responseText)); }
                        catch (e) { erro(new Error('Resposta invalida do sistema (HTTP ' + r.status + ')')); }
                    },
                    onerror:   function () { erro(new Error('Nao consegui falar com o sistema.')); },
                    ontimeout: function () { erro(new Error('O sistema demorou demais para responder.')); }
                });
            });
        }
    });
})();
JS;

        return $cabecalho . $this->nucleo() . $adaptador;
    }

    /** Codigo completo da versao CONSOLE (colar e rodar, sem instalar nada). */
    public function codigoConsole(): string
    {
        $aviso = "/* Conferencia TSE - Campanha Maceio - v" . self::VERSAO . "\n"
               . "   Desenvolvido por @alequizao - WhatsApp 5582988717072\n\n"
               . "   COLE ISTO NO CONSOLE, com a pagina do TSE aberta.\n"
               . "   O painel aparece no canto da tela. Ele para sozinho se o TSE\n"
               . "   pedir verificacao ou se nao entender o resultado.\n\n"
               . "   ATENCAO: so cole aqui codigo que voce recebeu do sistema da\n"
               . "   campanha. Codigo colado no console tem o mesmo poder que voce\n"
               . "   tem na pagina - nunca cole nada vindo de estranho. */\n\n";

        // Adaptador do console: localStorage + fetch. O fetch atravessa
        // dominios porque a API libera EXPRESSAMENTE a origem do TSE
        // (ver ApiController::corsTse) - e a autorizacao continua sendo o
        // token, nao a origem.
        $adaptador = <<<'JS'

(function () {
    'use strict';
    window.TSE_CONFERENCIA({
        get: function (k, padrao) {
            var v = localStorage.getItem('tse_' + k);
            if (v === null) return padrao;
            return (typeof padrao === 'number') ? (parseFloat(v) || padrao) : v;
        },
        set: function (k, v) { localStorage.setItem('tse_' + k, v); },
        api: function (metodo, url, token, corpo) {
            return fetch(url, {
                method: metodo,
                headers: { 'Authorization': 'Bearer ' + token, 'Content-Type': 'application/json' },
                body: corpo ? JSON.stringify(corpo) : undefined,
                mode: 'cors'
            }).then(function (r) {
                return r.json().catch(function () {
                    throw new Error('Resposta invalida do sistema (HTTP ' + r.status + ')');
                });
            });
        }
    });
})();
JS;

        return $aviso . $this->nucleo() . $adaptador;
    }

    /** Host do sistema, para o @connect do userscript. */
    private function hostSistema(): string
    {
        return $_SERVER['HTTP_HOST'] ?? 'campanhamaceio.com';
    }

    /**
     * GET /relatorios/tse-script - tela de instalacao (extensao ou console).
     */
    public function tela(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador','admin_eleitores']);

        $this->view('relatorios/tse-script', [
            'usuario'    => $user,
            'codigo'     => $this->codigoUserscript(),
            'console'    => $this->codigoConsole(),
            'versao'     => self::VERSAO,
        ]);
    }

    /** Perfis que conferem titulo - os mesmos que marcam na ficha completa. */
    private const PERFIS_CONFERENCIA = ['supervisao','admin_eleitores','coordenador','fiscal'];

    /**
     * GET /relatorios/tse-retorno - a leitura da tela do TSE volta para ca.
     *
     * Por que pelo ENDERECO e nao por um POST direto do atalho: o atalho roda
     * dentro de tse.jus.br, e o cookie de sessao e SameSite=Strict - um envio
     * de la chegaria sem sessao. Abrindo esta pagina o navegador trata como
     * navegacao de primeira parte, a sessao vale, e nao precisa de token de
     * escrita espalhado pela equipe.
     *
     * Esta pagina NAO grava nada: ela mostra o que foi lido, formatado, e
     * espera a confirmacao. Leitura de tela erra; conferencia e prestacao de
     * contas, entao quem assina e a pessoa.
     */
    public function retorno(): void
    {
        $user = $this->requerTipo(self::PERFIS_CONFERENCIA);

        $id       = (int)($_GET['id'] ?? 0);
        $situacao = trim((string)($_GET['situacao'] ?? ''));
        $bio      = trim((string)($_GET['bio'] ?? ''));
        $obs      = trim((string)($_GET['obs'] ?? ''));

        $modelo  = new Eleitor();
        $eleitor = $id > 0 ? $modelo->buscarPorId($id, $user) : null;

        // O aplicativo do TSE reescreve o endereco durante a navegacao e pode
        // levar o contexto embora. Por isso o atalho manda tambem o numero do
        // titulo que estava NA TELA do TSE: e por ele que achamos a pessoa
        // quando o id nao veio - e e ele que manda quando os dois divergem,
        // porque a tela lida vale mais do que a lembranca da aba.
        $titulo = preg_replace('/\D+/', '', (string)($_GET['titulo'] ?? ''));
        if ($titulo !== '') {
            $porTitulo = $this->acharPorTitulo($titulo, $user);
            if ($porTitulo && (!$eleitor || (int)$porTitulo['id'] !== (int)$eleitor['id'])) {
                $eleitor = $porTitulo;
            }
        }

        // Nada de confiar no que veio pelo endereco: valor fora da lista
        // vira vazio e a tela pede marcacao manual.
        if ($situacao !== '' && !isset(situacoes_tse()[$situacao]))       $situacao = '';
        if ($bio      !== '' && !isset(situacoes_biometria()[$bio]))      $bio      = '';

        $this->view('relatorios/tse-retorno', [
            'usuario'  => $user,
            'eleitor'  => $eleitor,
            'situacao' => $situacao,
            'bio'      => $bio,
            'obs'      => mb_substr($obs, 0, 255),
            // Pedaco do texto que o atalho leu quando NAO entendeu a tela.
            // Serve para calibrar a leitura: sem isso a pessoa so sabe que
            // "nao deu certo", e ninguem consegue consertar no escuro.
            'lido'     => mb_substr(trim((string)($_GET['lido'] ?? '')), 0, 300),
        ]);
    }

    /**
     * Acha o eleitor pelo numero do titulo (so digitos - no banco ele pode
     * estar com espacos ou pontos). A hierarquia continua valendo: a busca
     * so devolve quem a pessoa logada ja poderia enxergar.
     */
    private function acharPorTitulo(string $digitos, array $user)
    {
        $st = Database::getInstance()->prepare(
            "SELECT id FROM eleitores
              WHERE REPLACE(REPLACE(REPLACE(numero_titulo,' ',''),'.',''),'-','') = :t
              ORDER BY ativo DESC, id
              LIMIT 1"
        );
        $st->execute([':t' => $digitos]);
        $id = (int)($st->fetchColumn() ?: 0);

        return $id > 0 ? (new Eleitor())->buscarPorId($id, $user) : null;
    }

    /**
     * POST /relatorios/tse-retorno - grava a conferencia confirmada.
     *
     * Situacao do titulo e biometria sao gravadas separadamente (uma nunca
     * apaga a outra), mas chegam juntas porque a tela do TSE mostra as duas
     * de uma vez.
     */
    public function aplicarRetorno(): void
    {
        $user = $this->requerTipo(self::PERFIS_CONFERENCIA);
        $this->verificarCsrf();

        $id       = (int)($_POST['id'] ?? 0);
        $situacao = trim((string)($_POST['tse_situacao'] ?? ''));
        $bio      = trim((string)($_POST['bio'] ?? ''));
        $obs      = trim((string)($_POST['tse_observacao'] ?? ''));

        $modelo = new Eleitor();
        try {
            if ($situacao === '') {
                throw new Exception('Escolha o resultado da conferencia.');
            }
            $modelo->marcarConferenciaTse($id, $user, $situacao, $obs !== '' ? $obs : null);

            $msg = 'Conferencia no TSE registrada: ' . rotulo_tse($situacao) . '.';
            if ($bio !== '') {
                $modelo->marcarBiometria($id, $user, $bio);
                $msg .= ' Biometria: ' . rotulo_biometria($bio) . '.';
            }

            if ($this->ehAjax()) $this->jsonOk($msg, ['id' => $id]);
            $this->flash('success', $msg);
        } catch (Throwable $e) {
            if ($this->ehAjax()) $this->jsonErro($e->getMessage());
            $this->flash('error', $e->getMessage());
            $this->redirect('/relatorios/tse-retorno?id=' . $id);
        }

        $this->redirect('/relatorios/ficha-completa');
    }

    /**
     * GET /relatorios/tse-script/arquivo - o .user.js montado, para quem
     * consegue instalar pelo link (o caminho curto, quando funciona).
     */
    public function arquivo(): void
    {
        $this->requerTipo(['supervisao','coordenador','admin_eleitores']);

        header('Content-Type: application/javascript; charset=utf-8');
        header('Content-Disposition: inline; filename="tse-conferencia.user.js"');
        echo $this->codigoUserscript();
        exit;
    }
}
