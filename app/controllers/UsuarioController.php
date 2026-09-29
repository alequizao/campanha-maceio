<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/UsuarioController.php
 * --------------------------------------------------------------
 * CRUD de usuarios (apenas supervisao tem acesso completo;
 * delegado tem acesso de leitura sobre seus fiscais).
 * --------------------------------------------------------------
 */

class UsuarioController extends Controller
{
    private Usuario $model;

    public function __construct()
    {
        $this->model = new Usuario();
    }

    /** Lista de usuarios (paginada + busca) */
    public function index(): void
    {
        $user = $this->requerTipo(['supervisao', 'coordenador']);
        $tipoFiltro = $_GET['tipo']  ?? null;
        $busca      = trim((string)($_GET['q'] ?? '')) ?: null;

        $pagina    = max(1, (int)($_GET['page'] ?? 1));
        $porPagina = (int)($_GET['per_page'] ?? 50);
        if (!in_array($porPagina, [25, 50, 100, 200], true)) $porPagina = 50;

        $paginacao = $this->model->listarPaginado($user, $tipoFiltro, $busca, $pagina, $porPagina);
        $usuarios  = $paginacao['itens'];

        // Anexa as RAs vinculadas em cada delegado
        foreach ($usuarios as &$u) {
            if ($u['tipo'] === 'coordenador') {
                $u['regioes'] = $this->model->regioesDetalhadasDoUsuario((int)$u['id']);
            }
        }
        unset($u);

        $dadosView = [
            'usuario'    => $user,
            'usuarios'   => $usuarios,
            'paginacao'  => $paginacao,
            'tipoFiltro' => $tipoFiltro,
            'busca'      => $busca,
        ];

        // AJAX: so o bloco de resultados; sem AJAX, a pagina inteira.
        if ($this->ehAjax()) {
            $this->view('usuarios/index', $dadosView + ['ajax_parcial' => true], true);
            return;
        }
        $this->view('usuarios/index', $dadosView);
    }

    /** Formulario novo / edicao */
    public function form(): void
    {
        $user = $this->requerTipo(['supervisao', 'coordenador']);
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        $registro = null;
        if ($id > 0) {
            $registro = $this->model->buscarPorId($id);
            if (!$registro) {
                $this->flash('error', 'Usuario nao encontrado.');
                $this->redirect('/usuarios');
            }
            // Delegado so edita seus proprios fiscais
            if ($user['tipo'] === 'coordenador') {
                if ($registro['tipo'] !== 'fiscal'
                    || (int)$registro['delegado_id'] !== (int)$user['id']) {
                    $this->flash('error', 'Sem permissao para editar este usuario.');
                    $this->redirect('/usuarios');
                }
            }
            // Conta MASTER (topo da hierarquia) so pode ser mexida por outro master
            if ($registro['tipo'] === 'master' && $user['tipo'] !== 'master') {
                $this->flash('error', 'Apenas o proprio master pode editar a conta master.');
                $this->redirect('/usuarios');
            }
        }

        $delegados = $this->model->listarDelegados();
        $regioes   = (new Regiao())->listar();
        $regioesDoUser = $registro
            ? $this->model->regioesDoUsuario((int)$registro['id'])
            : [];

        $this->view('usuarios/form', [
            'usuario'        => $user,
            'registro'       => $registro,
            'delegados'      => $delegados,
            'regioes'        => $regioes,
            'regioes_do_user'=> $regioesDoUser,
            'zonas'          => (new Zona())->listar(),
        ]);
    }

    /** Salvar (criar ou editar) */
    public function salvar(): void
    {
        // Supervisao e delegado podem chegar aqui (delegado restrito a liderancas)
        $user = $this->requerTipo(['supervisao', 'coordenador']);
        $this->verificarCsrf();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $dados = [
            'nome'         => $_POST['nome']         ?? '',
            'email'        => $_POST['email']        ?? '',
            'senha'        => $_POST['senha']        ?? '',
            'tipo'         => $_POST['tipo']         ?? '',
            'delegado_id'  => $_POST['delegado_id']  ?? null,
            'telefone'     => $_POST['telefone']     ?? null,
            // Dados eleitorais (titulo/zona/secao obrigatorios, exceto supervisao)
            'cpf'           => $_POST['cpf']            ?? null,
            'numero_titulo' => $_POST['numero_titulo']  ?? null,
            'zona_eleitoral'=> $_POST['zona_eleitoral'] ?? null,
            'secao'         => $_POST['secao']          ?? null,
            // Endereco completo (fiscal)
            'cep'          => $_POST['cep']          ?? null,
            'logradouro'   => $_POST['logradouro']   ?? null,
            'numero'       => $_POST['numero']       ?? null,
            'complemento'  => $_POST['complemento']  ?? null,
            'bairro'       => $_POST['bairro']       ?? null,
            'cidade'       => $_POST['cidade']       ?? 'Maceio',
            'estado'       => $_POST['estado']       ?? 'AL',
            'latitude'     => $_POST['latitude']     ?? null,
            'longitude'    => $_POST['longitude']    ?? null,
            'ativo'        => isset($_POST['ativo']) ? 1 : 0,
        ];

        try {
            if ($id > 0) {
                // Conta MASTER e o topo da hierarquia: so o proprio master mexe nela
                $alvo = $this->model->buscarPorId($id);
                if ($alvo && $alvo['tipo'] === 'master' && $user['tipo'] !== 'master') {
                    throw new Exception('Apenas o proprio master pode editar a conta master.');
                }
                // ...e ninguem abaixo do master pode promover alguem a master
                if (($dados['tipo'] ?? '') === 'master' && $user['tipo'] !== 'master') {
                    throw new Exception('Apenas o master pode definir o tipo master.');
                }
                // Delegado nao pode editar outro delegado nem supervisao
                if ($user['tipo'] === 'coordenador') {
                    $atual = $this->model->buscarPorId($id);
                    if (!$atual || $atual['tipo'] !== 'fiscal'
                        || (int)$atual['delegado_id'] !== (int)$user['id']) {
                        throw new Exception('Sem permissao para editar este usuario.');
                    }
                    if ($dados['tipo'] !== 'fiscal') {
                        throw new Exception('Delegado nao pode alterar o tipo para algo diferente de fiscal.');
                    }
                    $dados['delegado_id'] = $user['id'];
                }
                $this->model->atualizar($id, $dados);
                $usuarioId = $id;
                $msgOk = 'Usuario atualizado com sucesso.';
                $this->flash('success', $msgOk);
            } else {
                // Passa $user para aplicar regra delegado-cria-apenas-lideranca
                $usuarioId = $this->model->criar($dados, $user);
                $msgOk = 'Usuario cadastrado com sucesso.';
                $this->flash('success', $msgOk);
            }

            // Vinculo de RAs - apenas para delegados, e apenas supervisao pode editar
            if (eh_supervisao($user) && $dados['tipo'] === 'coordenador') {
                $regioes = $_POST['regioes'] ?? [];
                $this->model->setRegioes($usuarioId, is_array($regioes) ? $regioes : []);
            }

            // AJAX: toast na tela e o JS leva de volta para a lista.
            if ($this->ehAjax()) {
                $this->jsonOk($msgOk, ['redirect' => BASE_URL . '/usuarios']);
            }
            $this->redirect('/usuarios');
        } catch (Exception $e) {
            if ($this->ehAjax()) $this->jsonErro($e->getMessage());
            $this->flash('error', $e->getMessage());
            $this->redirect($id > 0 ? "/usuarios/form?id=$id" : '/usuarios/form');
        }
    }

    /** Inativar */
    /**
     * REATIVAR usuario.
     *
     * Faltava o caminho de volta: existia "Inativar" mas nao existia como
     * desfazer, entao um fiscal desligado por engano ficava sem acesso e sem
     * ninguem conseguir devolve-lo pela tela.
     */
    public function reativar(): void
    {
        $user = $this->requerTipo(['supervisao']);
        $this->verificarCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $alvo = $this->model->buscarPorId($id);
            if (!$alvo) {
                if ($this->ehAjax()) $this->jsonErro('Usuario nao encontrado.', 404);
                $this->flash('error', 'Usuario nao encontrado.');
                $this->redirect('/usuarios');
            }
            // Mesma protecao da inativacao: so um master mexe na conta master.
            if ($alvo['tipo'] === 'master' && $user['tipo'] !== 'master') {
                if ($this->ehAjax()) $this->jsonErro('A conta master so pode ser alterada por outro master.', 403);
                $this->flash('error', 'A conta master so pode ser alterada por outro master.');
                $this->redirect('/usuarios');
            }
            $this->model->reativar($id);
            $msg = 'Usuario reativado. O acesso ao sistema foi devolvido.';
            if ($this->ehAjax()) $this->jsonOk($msg);
            $this->flash('success', $msg);
        }
        $this->redirect('/usuarios');
    }

    public function inativar(): void
    {
        $this->requerTipo(['supervisao']);
        $this->verificarCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            // A conta master nao pode ser inativada por ninguem abaixo dela
            $alvo = $this->model->buscarPorId($id);
            if ($alvo && $alvo['tipo'] === 'master'
                && ($_SESSION['usuario']['tipo'] ?? '') !== 'master') {
                if ($this->ehAjax()) $this->jsonErro('A conta master nao pode ser inativada.', 403);
                $this->flash('error', 'A conta master nao pode ser inativada.');
                $this->redirect('/usuarios');
            }
            $this->model->inativar($id);
            if ($this->ehAjax()) $this->jsonOk('Usuario inativado.');
            $this->flash('success', 'Usuario inativado.');
        }
        $this->redirect('/usuarios');
    }
}
