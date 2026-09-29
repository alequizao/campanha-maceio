<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/Controller.php
 * --------------------------------------------------------------
 * Classe base com helpers de view, autenticacao e respostas.
 * --------------------------------------------------------------
 */

class Controller
{
    /**
     * Renderiza uma view com layout (header/footer).
     * @param string $view  ex: 'eleitores/index'
     * @param array  $dados Variaveis disponibilizadas para a view
     */
    protected function view(string $view, array $dados = [], bool $semLayout = false): void
    {
        extract($dados, EXTR_SKIP);
        $viewFile = VIEW_PATH . '/' . $view . '.php';

        if (!file_exists($viewFile)) {
            http_response_code(500);
            echo "View nao encontrada: $view";
            return;
        }

        if (!$semLayout) {
            require VIEW_PATH . '/layouts/header.php';
        }
        require $viewFile;
        if (!$semLayout) {
            require VIEW_PATH . '/layouts/footer.php';
        }
    }

    /**
     * Retorna dados em JSON (API interna).
     */
    protected function json($data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * A requisicao veio do JS (fetch) e espera JSON / pedaco de HTML?
     * PADRAO AJAX PROGRESSIVO: a MESMA rota atende os dois mundos - com o
     * sinal abaixo devolve JSON, sem ele devolve a pagina inteira (o form
     * HTML continua funcionando com o JS desligado).
     */
    protected function ehAjax(): bool
    {
        return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || (($_GET['ajax'] ?? '') === '1');
    }

    /**
     * Renderiza um pedaco de view (sem layout) e devolve como string.
     * Usado para trocar so a tabela + paginacao numa listagem AJAX.
     */
    protected function viewParcial(string $view, array $dados = []): string
    {
        ob_start();
        $this->view($view, $dados + ['ajax_parcial' => true], true);
        return (string)ob_get_clean();
    }

    /**
     * Resposta padrao das acoes AJAX: {ok, msg, ...extras}.
     */
    protected function jsonOk(string $msg, array $extras = []): void
    {
        $this->json(['ok' => true, 'msg' => $msg] + $extras);
    }

    protected function jsonErro(string $msg, int $code = 400, array $extras = []): void
    {
        $this->json(['ok' => false, 'msg' => $msg] + $extras, $code);
    }

    /**
     * Redireciona para uma URL relativa do BASE_URL.
     */
    protected function redirect(string $path): void
    {
        header('Location: ' . BASE_URL . $path);
        exit;
    }

    /**
     * Garante que o usuario esta autenticado.
     */
    protected function requerAutenticacao(): array
    {
        if (empty($_SESSION['usuario'])) {
            $this->redirect('/login');
        }
        return $_SESSION['usuario'];
    }

    /**
     * Garante que o usuario logado tem um dos tipos permitidos.
     */
    protected function requerTipo(array $tiposPermitidos): array
    {
        $user = $this->requerAutenticacao();
        // 'master' e o perfil tecnico: passa em qualquer exigencia de tipo.
        if ($user['tipo'] === 'master') {
            return $user;
        }
        if (!in_array($user['tipo'], $tiposPermitidos, true)) {
            http_response_code(403);
            $this->view('errors/403', [], false);
            exit;
        }
        return $user;
    }

    /**
     * Mensagem flash (sessao) para feedback ao usuario.
     */
    protected function flash(string $tipo, string $msg): void
    {
        $_SESSION['flash'][] = ['tipo' => $tipo, 'msg' => $msg];
    }

    /**
     * Sanitiza saida para evitar XSS.
     */
    public static function e(?string $str): string
    {
        return htmlspecialchars($str ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Verifica token CSRF em requests POST.
     */
    protected function verificarCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['_csrf'] ?? '';
            if (empty($token) || !hash_equals($_SESSION['_csrf'] ?? '', $token)) {
                http_response_code(403);
                die('Token CSRF invalido. Recarregue a pagina e tente novamente.');
            }
        }
    }
}
