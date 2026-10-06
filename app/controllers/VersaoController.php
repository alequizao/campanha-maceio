<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/VersaoController.php
 * --------------------------------------------------------------
 * Aba "Versoes" - prestacao de contas com o cliente: o historico de
 * entregas do sistema, versao por versao. Exclusiva do perfil master.
 * --------------------------------------------------------------
 */

class VersaoController extends Controller
{
    public function index(): void
    {
        $user = $this->requerMaster();
        $model = new Versao();
        try { $model->sincronizar(); } catch (Throwable $e) { error_log('versoes sync: ' . $e->getMessage()); }

        $this->view('versoes/index', [
            'user'    => $user,
            'versoes' => $model->listar(),
            'resumo'  => $model->resumo(),
        ]);
    }

    public function salvar(): void
    {
        $this->requerMaster();
        $this->verificarCsrf();

        try {
            (new Versao())->salvar($_POST);
            $this->flash('sucesso', 'Versao registrada.');
        } catch (Throwable $e) {
            $this->flash('erro', $e->getMessage());
        }
        $this->redirect('/versoes');
    }

    public function remover(): void
    {
        $this->requerMaster();
        $this->verificarCsrf();

        (new Versao())->remover((int)($_POST['id'] ?? 0));
        $this->flash('sucesso', 'Versao removida.');
        $this->redirect('/versoes');
    }

    private function requerMaster(): array
    {
        $user = $this->requerAutenticacao();
        if (($user['tipo'] ?? '') !== 'master' || !ehDev($user)) {
            http_response_code(403);
            $this->view('errors/403', [], false);
            exit;
        }
        return $user;
    }
}
