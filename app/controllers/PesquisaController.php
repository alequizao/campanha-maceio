<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/PesquisaController.php
 * --------------------------------------------------------------
 * GESTAO DAS RODADAS DE PESQUISA (1a, 2a, 3a...).
 *
 * Aqui a supervisao diz em que etapa a campanha esta. A rodada marcada como
 * ATIVA e a que carimba todo cadastro novo - de eleitor e de fiscal - sem
 * ninguem precisar escolher nada na hora de cadastrar. Quando a rodada vira,
 * basta ativar a proxima: a anterior e encerrada automaticamente e o que
 * vier depois ja nasce classificado na nova.
 * --------------------------------------------------------------
 */

class PesquisaController extends Controller
{
    private Pesquisa $model;

    public function __construct()
    {
        $this->model = new Pesquisa();
    }

    public function index(): void
    {
        $user = $this->requerTipo(['supervisao']);

        $dados = [
            'usuario'     => $user,
            'pesquisas'   => $this->model->listar(),
            'ativa'       => $this->model->ativa(),
            'comparativo' => $this->model->comparativo(),
        ];

        if ($this->ehAjax()) {
            $this->view('pesquisas/index', $dados + ['ajax_parcial' => true], true);
            return;
        }
        $this->view('pesquisas/index', $dados);
    }

    /** Cria ou edita uma rodada. */
    public function salvar(): void
    {
        $this->requerTipo(['supervisao']);
        $this->verificarCsrf();

        try {
            $this->model->salvar([
                'numero'      => $_POST['numero']      ?? 0,
                'nome'        => $_POST['nome']        ?? '',
                'descricao'   => $_POST['descricao']   ?? '',
                'data_inicio' => $_POST['data_inicio'] ?? '',
                'data_fim'    => $_POST['data_fim']    ?? '',
            ]);
            $msg = 'Pesquisa salva.';
            if ($this->ehAjax()) $this->jsonOk($msg, ['redirect' => BASE_URL . '/pesquisas']);
            $this->flash('success', $msg);
        } catch (Exception $e) {
            if ($this->ehAjax()) $this->jsonErro($e->getMessage());
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/pesquisas');
    }

    /**
     * Coloca a rodada em andamento.
     * A partir daqui todo cadastro novo entra nela; a anterior e encerrada
     * com data de ontem, para o historico nao ficar com dois periodos abertos.
     */
    public function ativar(): void
    {
        $this->requerTipo(['supervisao']);
        $this->verificarCsrf();

        try {
            $id = (int)($_POST['id'] ?? 0);
            $this->model->ativar($id);
            $p   = $this->model->buscarPorId($id);
            $msg = 'A campanha esta agora na ' . Pesquisa::rotulo((int)$p['numero'])
                 . ' pesquisa. Todo cadastro novo entra nesta rodada.';
            if ($this->ehAjax()) $this->jsonOk($msg, ['redirect' => BASE_URL . '/pesquisas']);
            $this->flash('success', $msg);
        } catch (Exception $e) {
            if ($this->ehAjax()) $this->jsonErro($e->getMessage());
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/pesquisas');
    }
}
