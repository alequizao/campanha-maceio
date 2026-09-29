<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * public/index.php
 * --------------------------------------------------------------
 * Ponto unico de entrada do sistema. Faz autoload, inicia
 * sessao e despacha a requisicao para o controller correto.
 * --------------------------------------------------------------
 */

// 1) Configuracoes
require __DIR__ . '/../config/config.php';

// 2) Autoload simples (sem composer)
spl_autoload_register(function ($class) {
    $paths = [
        APP_PATH . '/controllers/' . $class . '.php',
        APP_PATH . '/models/'      . $class . '.php',
    ];
    foreach ($paths as $p) {
        if (file_exists($p)) { require $p; return; }
    }
});

// Carrega o arquivo Geografia (define varias classes)
require_once MODEL_PATH . '/Geografia.php';

// 3) Sessao
session_start();

/* A sessao anda junto com a pessoa: a cada pagina aberta o cookie ganha
   mais 30 dias de validade. Sem isto o prazo contaria do login, e quem usa
   o sistema todo dia seria deslogado no 31o dia sem motivo nenhum. */
if (!empty($_COOKIE[session_name()])) {
    $p = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        'expires'  => time() + SESSAO_DURACAO,
        'path'     => $p['path'] ?: '/',
        'domain'   => $p['domain'],
        'secure'   => $p['secure'],
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}

// 4) Token CSRF inicial
if (empty($_SESSION['_csrf'])) {
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
}

// 5) Roteamento
$method = $_SERVER['REQUEST_METHOD'];

// Extrai o caminho relativo a BASE_URL
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Remove a base url do caminho (se existir)
if (BASE_URL !== '' && strpos($uri, BASE_URL) === 0) {
    $uri = substr($uri, strlen(BASE_URL));
}
// Se o usuario acessou via /public/ explicito, removemos esse sufixo tambem
if (strpos($uri, '/public') === 0) {
    $uri = substr($uri, 7);
}
$uri = '/' . trim($uri, '/');
if ($uri === '/index.php') $uri = '/';

/**
 * PREFLIGHT (OPTIONS) da API de conferencia no TSE.
 *
 * O script que roda colado no console vive dentro da pagina do TSE, entao,
 * para o navegador, ele e "outro site" falando com a nossa API. Antes do
 * POST o navegador manda um OPTIONS perguntando se pode - e essa pergunta
 * precisa ser respondida aqui, porque o roteador so conhece GET e POST.
 *
 * Vale SO para /api/v1/tse/*: nenhuma outra rota fica exposta a outra
 * origem. E quem autoriza continua sendo o token, nao a origem.
 */
if ($method === 'OPTIONS' && strpos($uri, '/api/v1/tse/') === 0) {
    ApiController::cabecalhosCorsTse();
    http_response_code(204);
    exit;
}

$rotas = require ROUTES_PATH . '/web.php';
$chave = $method . ' ' . $uri;

if (!isset($rotas[$chave])) {
    http_response_code(404);
    require VIEW_PATH . '/errors/404.php';
    exit;
}

[$controllerNome, $acao] = explode('@', $rotas[$chave]);

if (!class_exists($controllerNome)) {
    http_response_code(500);
    die('Controller nao encontrado: ' . $controllerNome);
}

$controller = new $controllerNome();
if (!method_exists($controller, $acao)) {
    http_response_code(500);
    die('Acao nao encontrada: ' . $acao);
}

/**
 * MARCA DE ALTERACAO -> espelho na VPS
 * ---------------------------------------------------------------------------
 * Toda vez que alguem GRAVA alguma coisa (todo POST do sistema), deixamos um
 * arquivo-marca. O cron `sync-vps.sh` roda de minuto em minuto, ve a marca e
 * manda o banco para a VPS de seguranca.
 *
 * Por que uma marca em vez de sincronizar aqui mesmo: gerar o dump dentro da
 * requisicao faria o fiscal esperar alguns segundos a cada cadastro, na rua,
 * com internet ruim. A marca custa menos de um milissegundo e o resultado
 * pratico e o mesmo - a copia da VPS fica no maximo um minuto atras.
 *
 * register_shutdown_function porque as acoes terminam em exit() (JSON e
 * redirect), entao codigo colocado depois da chamada nunca rodaria.
 */
if ($method === 'POST') {
    register_shutdown_function(function () {
        $marca = BASE_PATH . '/database/.sync-pendente';
        @touch($marca);
    });
}

$controller->$acao();
