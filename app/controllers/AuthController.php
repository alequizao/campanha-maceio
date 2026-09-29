<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/AuthController.php
 * --------------------------------------------------------------
 * Login / logout. Usa password_verify() e sessao PHP.
 * --------------------------------------------------------------
 */

class AuthController extends Controller
{
    public function login(): void
    {
        if (!empty($_SESSION['usuario'])) {
            $destino = ($_SESSION['usuario']['tipo'] === 'admin_eleitores')
                ? '/eleitores' : '/dashboard';
            $this->redirect($destino);
        }
        $this->view('auth/login', ['erro' => null], true);
    }

    public function autenticar(): void
    {
        $this->verificarCsrf();

        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if (empty($email) || empty($senha)) {
            $this->view('auth/login',
                ['erro' => 'Informe email e senha.'], true);
            return;
        }

        $usuario = (new Usuario())->autenticar($email, $senha);

        if (!$usuario) {
            $this->view('auth/login',
                ['erro' => 'Credenciais invalidas.'], true);
            return;
        }

        // Regenera o ID de sessao para evitar fixation attack
        session_regenerate_id(true);

        // Salva apenas dados nao-sensiveis na sessao
        $_SESSION['usuario'] = [
            'id'             => (int)$usuario['id'],
            'nome'           => $usuario['nome'],
            'email'          => $usuario['email'],
            'tipo'           => $usuario['tipo'],
            'delegado_id' => $usuario['delegado_id'],
        ];
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));

        $this->flash('success', 'Bem-vindo, ' . $usuario['nome'] . '!');
        $destino = ($usuario['tipo'] === 'admin_eleitores') ? '/eleitores' : '/dashboard';
        $this->redirect($destino);
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        $this->redirect('/login');
    }
}
