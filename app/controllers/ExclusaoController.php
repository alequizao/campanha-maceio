<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/ExclusaoController.php
 * --------------------------------------------------------------
 * TELA DE EXCLUIDOS e LISTA DE BLOQUEIO.
 *
 * O eleitor excluido nao some do sistema: ele sai das listas de trabalho e
 * vem parar aqui, com motivo, autor, data e a rodada de pesquisa em que
 * saiu. E o que permite comprovar o trabalho e as correcoes de cada rodada.
 *
 * Quem enxerga: supervisao, master, coordenador (so a equipe dele) e o
 * admin de eleitores. O fiscal comum nao tem esta tela.
 * --------------------------------------------------------------
 */

class ExclusaoController extends Controller
{
    private Eleitor $model;
    private Usuario $usuarioModel;

    public function __construct()
    {
        $this->model        = new Eleitor();
        $this->usuarioModel = new Usuario();
    }

    /** Lista dos eleitores excluidos, com filtros. */
    public function index(): void
    {
        $user = $this->requerTipo(['supervisao', 'coordenador', 'admin_eleitores']);

        $filtros = [
            'ativo'                => 0, // so os excluidos
            'nome'                 => $_GET['nome']                 ?? '',
            'lideranca_id'         => $_GET['lideranca_id']         ?? '',
            'delegado_id'          => $_GET['delegado_id']          ?? '',
            'motivo_saida'         => $_GET['motivo_saida']         ?? '',
            'excluido_pesquisa_id' => $_GET['excluido_pesquisa_id'] ?? '',
            'bloqueado'            => $_GET['bloqueado']            ?? '',
        ];

        $pagina    = max(1, (int)($_GET['page'] ?? 1));
        $porPagina = (int)($_GET['per_page'] ?? 50);
        if (!in_array($porPagina, [25, 50, 100, 200], true)) $porPagina = 50;

        $paginacao = $this->model->listarPaginado($user, $filtros, $pagina, $porPagina);

        $dados = [
            'usuario'       => $user,
            'eleitores'     => $paginacao['itens'],
            'paginacao'     => $paginacao,
            'filtros'       => $filtros,
            'liderancas'    => $this->usuarioModel->listarLiderancas($user),
            'delegados'     => $this->usuarioModel->listarDelegados(),
            'pesquisas'     => (new Pesquisa())->listar(),
            'motivos'       => motivos_saida(),
            'resumo'        => $this->model->resumoExclusoes($user, [
                                    'pesquisa_id'  => $filtros['excluido_pesquisa_id'],
                                    'motivo_saida' => $filtros['motivo_saida'],
                               ]),
            'pode_reativar' => pode_reativar($user),
        ];

        if ($this->ehAjax()) {
            $this->view('excluidos/index', $dados + ['ajax_parcial' => true], true);
            return;
        }
        $this->view('excluidos/index', $dados);
    }

    /**
     * LISTA DE BLOQUEIO: as pessoas que nao podem voltar para a base.
     * Diferente da tela de Excluidos, aqui a chave e a IDENTIDADE (titulo,
     * CPF), e nao o registro - por isso o bloqueio sobrevive a qualquer
     * mexida no cadastro.
     */
    public function bloqueios(): void
    {
        $user = $this->requerTipo(['supervisao']);

        $filtros = [
            'busca'  => $_GET['busca']  ?? '',
            'motivo' => $_GET['motivo'] ?? '',
            'ativo'  => $_GET['ativo']  ?? '1',
        ];

        $model = new Bloqueio();
        $dados = [
            'usuario'   => $user,
            'bloqueios' => $model->listar($filtros),
            'por_motivo'=> $model->porMotivo(),
            'total'     => $model->total(),
            'motivos'   => motivos_saida(),
            'filtros'   => $filtros,
        ];

        if ($this->ehAjax()) {
            $this->view('excluidos/bloqueios', $dados + ['ajax_parcial' => true], true);
            return;
        }
        $this->view('excluidos/bloqueios', $dados);
    }

    /**
     * Suspende um bloqueio (libera a pessoa para ser cadastrada de novo).
     * So supervisao / master, e fica registrado quem liberou.
     */
    public function suspenderBloqueio(): void
    {
        $user = $this->requerTipo(['supervisao']);
        $this->verificarCsrf();

        $id = (int)($_POST['id'] ?? 0);
        try {
            $model = new Bloqueio();
            $lista = $model->listar(['ativo' => 'todos']);
            $alvo  = null;
            foreach ($lista as $b) {
                if ((int)$b['id'] === $id) { $alvo = $b; break; }
            }
            if (!$alvo) {
                throw new Exception('Bloqueio nao encontrado.');
            }
            $model->suspender($id);

            // Deixa rastro no livro de registro: liberar alguem da lista de
            // bloqueio e uma decisao que precisa ter dono.
            Database::getInstance()->prepare(
                'INSERT INTO eleitores_historico
                   (eleitor_id, eleitor_nome, eleitor_telefone, eleitor_titulo, evento,
                    motivo, detalhe, usuario_id, usuario_nome)
                 VALUES (:eid, :nome, :tel, :tit, :ev, :mot, :det, :uid, :unome)'
            )->execute([
                ':eid'   => $alvo['eleitor_id'],
                ':nome'  => $alvo['nome'],
                ':tel'   => $alvo['telefone'],
                ':tit'   => $alvo['numero_titulo'],
                ':ev'    => 'bloqueio_suspenso',
                ':mot'   => $alvo['motivo'],
                ':det'   => trim((string)($_POST['justificativa'] ?? '')) ?: null,
                ':uid'   => $user['id'],
                ':unome' => $user['nome'],
            ]);

            $msg = 'Bloqueio suspenso. A pessoa pode ser cadastrada novamente.';
            if ($this->ehAjax()) $this->jsonOk($msg);
            $this->flash('success', $msg);
        } catch (Exception $e) {
            if ($this->ehAjax()) $this->jsonErro($e->getMessage());
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/bloqueios');
    }
}
