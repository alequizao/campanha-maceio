<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/ApiController.php
 * --------------------------------------------------------------
 * Duas responsabilidades:
 *
 *  1) PAINEL (/api) - tela do perfil master: gerar e revogar tokens,
 *     ver o movimento da API e a documentacao dos endpoints.
 *
 *  2) ENDPOINTS REST (/api/v1/...) - autenticados por token Bearer,
 *     independentes da sessao web. Nao usam layout nem CSRF; toda
 *     resposta e JSON.
 *
 * Observacao sobre rotas: o roteador do sistema casa a URL exata, sem
 * parametros de caminho. Por isso os endpoints usam query string
 * (?id=10&pagina=2) em vez de /api/v1/eleitores/10 - assim a API
 * funciona sem precisar mexer no roteador existente.
 * --------------------------------------------------------------
 */

class ApiController extends Controller
{
    /** Token autenticado na requisicao atual (endpoints REST). */
    private ?array $token = null;
    private float $inicio = 0;

    /* =============================================================
       1) PAINEL (sessao web, perfil master)
       ============================================================= */

    public function index(): void
    {
        $user = $this->requerMaster();

        $model = new ApiToken();

        // Token recem-gerado: mostrado uma unica vez, vindo da sessao.
        $novoToken = $_SESSION['_api_token_novo'] ?? null;
        unset($_SESSION['_api_token_novo']);

        $this->view('api/index', [
            'user'      => $user,
            'tokens'    => $model->listar(),
            'resumo'    => $model->resumo(),
            'chamadas'  => $model->ultimasChamadas(15),
            'novoToken' => $novoToken,
            'baseApi'   => $this->baseApi(),
        ]);
    }

    public function gerarToken(): void
    {
        $user = $this->requerMaster();
        $this->verificarCsrf();

        $puro = (new ApiToken())->gerar(
            $_POST['nome']   ?? '',
            $_POST['escopo'] ?? 'leitura',
            (int)$user['id']
        );

        // Guardado na sessao para aparecer UMA vez apos o redirect.
        $_SESSION['_api_token_novo'] = $puro;
        $this->flash('sucesso', 'Token gerado. Copie agora - ele nao sera exibido de novo.');
        $this->redirect('/api');
    }

    public function revogarToken(): void
    {
        $this->requerMaster();
        $this->verificarCsrf();

        (new ApiToken())->revogar((int)($_POST['id'] ?? 0));
        $this->flash('sucesso', 'Token revogado.');
        $this->redirect('/api');
    }

    /* =============================================================
       2) ENDPOINTS REST (token Bearer)
       ============================================================= */

    /** GET /api/v1/ping - teste de conectividade e validade do token. */
    public function v1Ping(): void
    {
        $this->autenticarApi('leitura');
        $this->responder([
            'ok'      => true,
            'sistema' => APP_NAME,
            'versao'  => APP_VERSION,
            'token'   => $this->token['nome'],
            'escopo'  => $this->token['escopo'],
            'agora'   => date('c'),
        ]);
    }

    /** GET /api/v1/eleitores?pagina=1&por_pagina=50&lideranca_id=&zona=&secao= */
    public function v1Eleitores(): void
    {
        $this->autenticarApi('leitura');

        $pagina    = max(1, (int)($_GET['pagina'] ?? 1));
        $porPagina = (int)($_GET['por_pagina'] ?? 50);
        $porPagina = max(1, min(200, $porPagina));

        $filtros = [
            'busca'        => trim((string)($_GET['busca'] ?? '')),
            'lideranca_id' => $_GET['lideranca_id'] ?? '',
            'zona'         => trim((string)($_GET['zona'] ?? '')),
            'secao'        => trim((string)($_GET['secao'] ?? '')),
        ];

        // A API enxerga como supervisao: token e credencial de sistema,
        // nao de pessoa, e o escopo ja limita leitura x escrita.
        $comoSupervisao = ['id' => 0, 'tipo' => 'supervisao'];

        $model = new Eleitor();
        $dados = $model->listarPaginado($comoSupervisao, $filtros, $pagina, $porPagina);

        $this->responder([
            'ok'    => true,
            'dados' => array_map([$this, 'formatarEleitor'], $dados['itens'] ?? $dados['eleitores'] ?? []),
            'paginacao' => [
                'pagina'     => $dados['pagina']     ?? $pagina,
                'por_pagina' => $dados['por_pagina'] ?? $porPagina,
                'total'      => $dados['total']      ?? null,
                'paginas'    => $dados['total_paginas'] ?? null,
            ],
        ]);
    }

    /** GET /api/v1/usuarios?tipo=fiscal */
    public function v1Usuarios(): void
    {
        $this->autenticarApi('leitura');

        $comoSupervisao = ['id' => 0, 'tipo' => 'supervisao'];
        $tipo = trim((string)($_GET['tipo'] ?? ''));

        $lista = (new Usuario())->listar($comoSupervisao, $tipo !== '' ? $tipo : null);

        $saida = array_map(function ($u) {
            return [
                'id'          => (int)$u['id'],
                'nome'        => $u['nome'],
                'email'       => $u['email'],
                'tipo'        => $u['tipo'],
                'telefone'    => $u['telefone'] ?? null,
                'ativo'       => (bool)($u['ativo'] ?? 1),
                'delegado_id' => isset($u['delegado_id']) ? (int)$u['delegado_id'] : null,
            ];
        }, $lista);

        $this->responder(['ok' => true, 'dados' => $saida, 'total' => count($saida)]);
    }

    /** GET /api/v1/estatisticas - numeros gerais da campanha. */
    public function v1Estatisticas(): void
    {
        $this->autenticarApi('leitura');

        $comoSupervisao = ['id' => 0, 'tipo' => 'supervisao'];
        $this->responder([
            'ok'    => true,
            'dados' => (new Eleitor())->estatisticas($comoSupervisao),
        ]);
    }

    /** POST /api/v1/eleitores - cadastra um eleitor (token de escrita). */
    public function v1CriarEleitor(): void
    {
        $this->autenticarApi('escrita');

        $body = $this->corpoJson();

        $obrigatorios = ['nome', 'telefone', 'lideranca_id'];
        $faltando = [];
        foreach ($obrigatorios as $c) {
            if (trim((string)($body[$c] ?? '')) === '') $faltando[] = $c;
        }
        if ($faltando) {
            $this->responder([
                'ok'   => false,
                'erro' => 'Campos obrigatorios ausentes: ' . implode(', ', $faltando),
            ], 422);
        }

        try {
            $id = (new Eleitor())->criar($body);
        } catch (Throwable $e) {
            $this->responder(['ok' => false, 'erro' => $e->getMessage()], 422);
            return;
        }

        $this->responder(['ok' => true, 'id' => $id], 201);
    }

    /* =============================================================
       CONFERENCIA NO TSE - fila de trabalho e entrada de resultados
       -------------------------------------------------------------
       Estes dois endpoints existem para AUTOMATIZAR a conferencia sem
       que o sistema precise saber COMO ela foi feita. Quem consulta e
       um ajudante externo (o script que roda no navegador do operador,
       um estagiario com uma planilha, ou uma via oficial que a campanha
       consiga junto a Justica Eleitoral): ele pede a proxima leva,
       consulta e devolve o resultado.

       Assim a parte que e nossa - fila, gravacao, autoria, placar -
       fica pronta e testada, e a forma de consultar pode mudar sem
       mexer em nada aqui dentro.
       ============================================================= */

    /**
     * GET /api/v1/tse/fila - proximos cadastros a conferir.
     *
     * Parametros: limite (1..200, padrao 25).
     * Devolve o minimo necessario para a consulta: id, nome, titulo,
     * zona, secao. Nao devolve telefone nem endereco - o ajudante nao
     * precisa disso para consultar um titulo.
     */
    /**
     * Libera a origem do site do TSE para chamar SO estes dois endpoints.
     *
     * Necessario porque o script colado no console do navegador roda dentro
     * da pagina do TSE - para o navegador, ele e outro site falando com a
     * nossa API. A liberacao e nominal (so tse.jus.br) e nao usa cookies:
     * quem autoriza continua sendo o token Bearer, entao a origem por si so
     * nao da acesso a nada. Nenhuma outra rota do sistema fica exposta.
     */
    public static function cabecalhosCorsTse(): void
    {
        $origem   = $_SERVER['HTTP_ORIGIN'] ?? '';
        $liberadas = ['https://www.tse.jus.br', 'https://tse.jus.br'];

        if (in_array($origem, $liberadas, true)) {
            header('Access-Control-Allow-Origin: ' . $origem);
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Authorization, Content-Type');
            header('Access-Control-Max-Age: 86400');
        }
        // Sem cookies de proposito: a API nao aceita sessao, so token.
        header('Vary: Origin');
    }

    public function v1TseFila(): void
    {
        self::cabecalhosCorsTse();
        $this->autenticarApi('leitura');

        $limite = (int)($_GET['limite'] ?? 25);
        $limite = max(1, min(200, $limite));

        $comoSupervisao = ['id' => 0, 'tipo' => 'supervisao'];
        $itens = (new Eleitor())->filaConferenciaTse($comoSupervisao, $limite);

        $this->responder(['ok' => true, 'total' => count($itens), 'dados' => $itens]);
    }

    /**
     * POST /api/v1/tse/resultado - grava o que a consulta encontrou.
     *
     * Corpo: {"resultados":[{"id":123,"situacao":"ok","biometria":"falta",
     *                        "observacao":"..."}]}
     * Aceita uma leva de cada vez. Cada item e independente: um erro num
     * registro nao derruba os outros, e a resposta diz exatamente o que
     * entrou e o que falhou.
     */
    public function v1TseResultado(): void
    {
        self::cabecalhosCorsTse();
        $this->autenticarApi('escrita');

        $body = $this->corpoJson();
        $lista = $body['resultados'] ?? null;
        if (!is_array($lista) || !$lista) {
            $this->responder([
                'ok'   => false,
                'erro' => 'Envie {"resultados":[{"id":1,"situacao":"ok"}]}.',
            ], 422);
        }
        if (count($lista) > 200) {
            $this->responder(['ok' => false, 'erro' => 'Maximo de 200 resultados por chamada.'], 422);
        }

        // A gravacao fica registrada em nome de quem automatizou, para o
        // relatorio nunca dizer que "o sistema" conferiu sozinho.
        $autor = ['id' => (int)($this->token['criado_por'] ?? 0) ?: null, 'tipo' => 'supervisao'];

        $modelo = new Eleitor();
        $ok = 0; $falhas = [];

        foreach ($lista as $r) {
            $id = (int)($r['id'] ?? 0);
            try {
                if ($id <= 0) throw new Exception('id ausente.');

                if (array_key_exists('situacao', $r)) {
                    $modelo->marcarConferenciaTse(
                        $id, $autor,
                        ($r['situacao'] ?? '') !== '' ? (string)$r['situacao'] : null,
                        isset($r['observacao']) ? (string)$r['observacao'] : null
                    );
                }
                if (array_key_exists('biometria', $r)) {
                    $modelo->marcarBiometria(
                        $id, $autor,
                        ($r['biometria'] ?? '') !== '' ? (string)$r['biometria'] : null
                    );
                }
                $ok++;
            } catch (Throwable $e) {
                $falhas[] = ['id' => $id, 'erro' => $e->getMessage()];
            }
        }

        $this->responder([
            'ok'       => true,
            'gravados' => $ok,
            'falhas'   => $falhas,
        ], $falhas ? 207 : 200);
    }

    /* =============================================================
       Apoio
       ============================================================= */

    /** So o perfil master abre o painel da API. */
    private function requerMaster(): array
    {
        $user = $this->requerAutenticacao();
        if (($user['tipo'] ?? '') !== 'master') {
            http_response_code(403);
            $this->view('errors/403', [], false);
            exit;
        }
        return $user;
    }

    /** URL base da API, para a documentacao mostrar o endereco real. */
    private function baseApi(): string
    {
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        return $proto . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL . '/api/v1';
    }

    /**
     * Autentica a requisicao REST pelo token.
     * Encerra com 401/403 em JSON quando invalido.
     */
    private function autenticarApi(string $escopoNecessario): void
    {
        $this->inicio = microtime(true);

        $puro  = $this->tokenDaRequisicao();
        $model = new ApiToken();
        $tok   = $puro !== '' ? $model->validar($puro) : null;

        if (!$tok) {
            $this->responder([
                'ok'   => false,
                'erro' => 'Token ausente ou invalido. Envie o header: Authorization: Bearer SEU_TOKEN',
            ], 401);
        }

        // Token de leitura nao executa escrita; o de escrita faz os dois.
        if ($escopoNecessario === 'escrita' && $tok['escopo'] !== 'escrita') {
            $this->token = $tok;
            $this->responder([
                'ok'   => false,
                'erro' => 'Este token e somente de leitura.',
            ], 403);
        }

        $this->token = $tok;
        $model->registrarUso((int)$tok['id']);
    }

    /** Le o token do header Authorization, de X-Api-Token ou da query. */
    private function tokenDaRequisicao(): string
    {
        $auth = '';

        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                if (strcasecmp($k, 'Authorization') === 0) { $auth = $v; break; }
                if (strcasecmp($k, 'X-Api-Token') === 0)    { return trim($v); }
            }
        }
        // Alguns Apache nao repassam Authorization ao PHP; estes cobrem o caso.
        if ($auth === '') $auth = $_SERVER['HTTP_AUTHORIZATION']          ?? '';
        if ($auth === '') $auth = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

        if (stripos($auth, 'Bearer ') === 0) {
            return trim(substr($auth, 7));
        }
        if (!empty($_SERVER['HTTP_X_API_TOKEN'])) {
            return trim($_SERVER['HTTP_X_API_TOKEN']);
        }
        // Ultimo recurso, util para testar no navegador.
        return trim((string)($_GET['api_token'] ?? ''));
    }

    /** Corpo JSON (ou form) da requisicao. */
    private function corpoJson(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw !== '' && $raw !== false) {
            $dados = json_decode($raw, true);
            if (is_array($dados)) return $dados;
        }
        return $_POST;
    }

    /** Resposta JSON padrao da API: grava o log e encerra. */
    private function responder(array $dados, int $status = 200): void
    {
        $ms = $this->inicio > 0 ? (int)round((microtime(true) - $this->inicio) * 1000) : null;

        (new ApiToken())->log(
            $this->token['id'] ?? null,
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '',
            $status,
            $ms
        );

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Api-Versao: ' . APP_VERSION);
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** Recorta o eleitor para a API - sem campos internos desnecessarios. */
    private function formatarEleitor(array $e): array
    {
        return [
            'id'             => (int)$e['id'],
            'nome'           => $e['nome'],
            'telefone'       => $e['telefone']  ?? null,
            'telefone2'      => $e['telefone2'] ?? null,
            'bairro'         => $e['bairro']    ?? null,
            'cidade'         => $e['cidade']    ?? null,
            'zona_eleitoral' => $e['zona_eleitoral'] ?? null,
            'secao'          => $e['secao']     ?? null,
            'status'         => $e['status']    ?? null,
            'fiscal'         => [
                'id'   => isset($e['lideranca_id']) ? (int)$e['lideranca_id'] : null,
                'nome' => $e['lideranca_nome'] ?? null,
            ],
            'coordenador'    => $e['delegado_nome'] ?? null,
            'criado_em'      => $e['created_at'] ?? ($e['criado_em'] ?? null),
        ];
    }
}
