<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/EleitorController.php
 * --------------------------------------------------------------
 * CRUD de eleitores + filtros + edicao inline (API JSON).
 * --------------------------------------------------------------
 */

class EleitorController extends Controller
{
    private Eleitor $model;
    private Usuario $usuarioModel;

    public function __construct()
    {
        $this->model        = new Eleitor();
        $this->usuarioModel = new Usuario();
    }

    /** Listagem com filtros (paginada) */
    public function index(): void
    {
        $user = $this->requerAutenticacao();

        $filtros = [
            'nome'         => $_GET['nome']         ?? '',
            'bairro'       => $_GET['bairro']       ?? '',
            'cidade'       => $_GET['cidade']       ?? '',
            'zona'         => $_GET['zona']         ?? '',
            'secao'        => $_GET['secao']        ?? '',
            'lideranca_id' => $_GET['lideranca_id'] ?? '',
            'delegado_id'  => $_GET['delegado_id']  ?? '',
            'status'       => $_GET['status']       ?? '',
            'regiao_id'    => $_GET['regiao_id']    ?? '',
            'estadual'     => $_GET['estadual']     ?? '',
            'federal'      => $_GET['federal']      ?? '',
            'apur'         => $_GET['apur']         ?? '',
        ];

        // CAIXA "MOSTRAR EXCLUIDOS"
        // Por padrao o excluido fica OCULTO em toda a lista. Quem administra
        // (supervisao, master, coordenador e admin de eleitores) pode marcar a
        // caixa para ver tambem os excluidos - combinada com o filtro de Fiscal,
        // e assim que se ve o que cada fiscal perdeu. Fiscal comum nao tem a
        // caixa, e a checagem e feita AQUI no servidor, nao so escondendo na tela.
        $podeVerExcluidos = in_array($user['tipo'],
            ['supervisao', 'master', 'coordenador', 'admin_eleitores'], true);
        $verExcluidos = $podeVerExcluidos && (($_GET['ver_excluidos'] ?? '') === '1');
        $filtros['ativo'] = $verExcluidos ? 'todos' : 1;

        // Motivo so faz sentido junto com os excluidos a mostra.
        $filtros['motivo_saida'] = $verExcluidos ? ($_GET['motivo_saida'] ?? '') : '';

        $pagina    = max(1, (int)($_GET['page'] ?? 1));
        $porPagina = (int)($_GET['per_page'] ?? 50);
        if (!in_array($porPagina, [25, 50, 100, 200], true)) $porPagina = 50;

        $paginacao  = $this->model->listarPaginado($user, $filtros, $pagina, $porPagina);
        $eleitores  = $paginacao['itens'];
        // Selo da apuracao: balanco da SECAO de cada eleitor da pagina (nao do eleitor).
        $balancoSecao = $this->model->balancoDasSecoes(array_column($eleitores, 'id'));
        $liderancas = $this->usuarioModel->listarLiderancas($user);
        $delegados  = $this->usuarioModel->listarDelegados();
        $bairros    = (new Bairro())->listar();
        $cidades    = (new Bairro())->listarCidades();
        $zonas      = $this->model->listarZonasUsadas($user);
        $regioes    = (new Regiao())->listar();
        $secoes     = $this->model->listarSecoes($user);

        // AJAX: devolve so o bloco de resultados (tabela + paginacao).
        // Sem AJAX, a mesma rota devolve a pagina inteira, como sempre.
        $dadosView = [
            'usuario'    => $user,
            'eleitores'  => $eleitores,
            'paginacao'  => $paginacao,
            'liderancas' => $liderancas,
            'delegados'  => $delegados,
            'bairros'    => $bairros,
            'cidades'    => $cidades,
            'zonas'      => $zonas,
            'secoes'     => $secoes,
            'regioes'    => $regioes,
            'filtros'    => $filtros,
            'balanco_secao' => $balancoSecao,
            'pesquisas'         => (new Pesquisa())->listar(),
            'pode_ver_excluidos'=> $podeVerExcluidos,
            'ver_excluidos'     => $verExcluidos,
            'pode_reativar'     => pode_reativar($user),
        ];

        if ($this->ehAjax()) {
            $this->view('eleitores/index', $dadosView + ['ajax_parcial' => true], true);
            return;
        }
        $this->view('eleitores/index', $dadosView);
    }

    /** Formulario de cadastro / edicao */
    public function form(): void
    {
        $user = $this->requerAutenticacao();
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        $registro = null;
        if ($id > 0) {
            $registro = $this->model->buscarPorId($id, $user);
            if (!$registro) {
                $this->flash('error', 'Eleitor nao encontrado ou sem permissao.');
                $this->redirect('/eleitores');
            }
        }

        $liderancas = $this->usuarioModel->listarLiderancas($user);
        $bairros    = (new Bairro())->listar();
        $zonas      = (new Zona())->listar();

        $this->view('eleitores/form', [
            'usuario'    => $user,
            'registro'   => $registro,
            'liderancas' => $liderancas,
            'bairros'    => $bairros,
            'zonas'      => $zonas,
        ]);
    }

    /** Salvar (criar ou editar) */
    public function salvar(): void
    {
        $user = $this->requerAutenticacao();
        $this->verificarCsrf();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

        // Se for fiscal, forca o vinculo a si mesmo
        $liderancaId = ($user['tipo'] === 'fiscal')
            ? $user['id']
            : (int)($_POST['lideranca_id'] ?? 0);

        // Delegado so pode atribuir eleitor a um fiscal seu
        if ($user['tipo'] === 'coordenador' && $liderancaId > 0) {
            $stmt = Database::getInstance()->prepare(
                "SELECT 1 FROM usuarios
                 WHERE id = :id AND tipo = 'fiscal' AND delegado_id = :did AND ativo = 1"
            );
            $stmt->execute([':id' => $liderancaId, ':did' => $user['id']]);
            if (!$stmt->fetch()) {
                $this->flash('error', 'Voce so pode atribuir eleitores aos seus proprios fiscais.');
                $this->redirect('/eleitores');
            }
        }

        $dados = [
            'nome'          => $_POST['nome']          ?? '',
            'telefone'      => $_POST['telefone']      ?? '',
            'telefone2'     => $_POST['telefone2']     ?? '',
            'cpf'           => $_POST['cpf']           ?? '',
            'numero_titulo' => $_POST['numero_titulo'] ?? '',
            'endereco'      => $_POST['endereco']      ?? '',
            'bairro'        => $_POST['bairro']        ?? '',
            'cidade'        => $_POST['cidade']        ?? 'Maceio',
            'zona_eleitoral'=> $_POST['zona_eleitoral']?? '',
            'secao'         => $_POST['secao']         ?? '',
            'lideranca_id'  => $liderancaId,
            'status'        => $_POST['status']        ?? 'indeciso',
            'estadual'      => isset($_POST['estadual']) ? 1 : 0,
            'federal'       => isset($_POST['federal'])  ? 1 : 0,
            'observacoes'   => $_POST['observacoes']   ?? '',
        ];

        try {
            if ($id > 0) {
                // Apenas o dono ou superior pode editar
                $atual = $this->model->buscarPorId($id, $user);
                if (!$atual) {
                    throw new Exception('Sem permissao para editar este eleitor.');
                }
                $this->model->atualizar($id, $dados, $user);
                $msgOk = 'Eleitor atualizado com sucesso.';
                $this->flash('success', $msgOk);
            } else {
                $this->model->criar($dados);
                $msgOk = 'Eleitor cadastrado com sucesso.';
                $this->flash('success', $msgOk);
            }
            // AJAX: toast na hora e o JS leva de volta para a lista.
            if ($this->ehAjax()) {
                $this->jsonOk($msgOk, ['redirect' => BASE_URL . '/eleitores']);
            }
            $this->redirect('/eleitores');
        } catch (Exception $e) {
            if ($this->ehAjax()) $this->jsonErro($e->getMessage());
            $this->flash('error', $e->getMessage());
            $this->redirect($id > 0 ? "/eleitores/form?id=$id" : '/eleitores/form');
        }
    }

    /** API JSON: edicao inline de status */
    public function atualizarStatus(): void
    {
        $user = $this->requerAutenticacao();
        $this->verificarCsrf();

        $id     = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';

        try {
            $eleitor = $this->model->buscarPorId($id, $user);
            if (!$eleitor) {
                $this->json(['ok' => false, 'msg' => 'Sem permissao.'], 403);
            }
            $this->model->atualizarStatus($id, $status);
            // O banco pode ter promovido indeciso -> confirmado (regra estadual/federal)
            $atual = $this->model->buscarPorId($id, $user);
            $this->json(['ok' => true, 'status' => $atual['status'] ?? $status]);
        } catch (Exception $e) {
            $this->json(['ok' => false, 'msg' => $e->getMessage()], 400);
        }
    }

    /**
     * EXCLUIR eleitor (exclusao logica, com motivo obrigatorio).
     *
     * Nada e apagado: o eleitor sai das listas, libera a vaga no limite do
     * fiscal e continua no sistema, na tela de Excluidos, com motivo, autor,
     * data e rodada. Motivo definitivo joga a pessoa na lista de bloqueio.
     */
    public function excluir(): void
    {
        $user = $this->requerTipo(['supervisao','admin_eleitores','coordenador','fiscal']);
        $this->verificarCsrf();

        $id      = (int)($_POST['id'] ?? 0);
        $motivo  = trim((string)($_POST['motivo'] ?? ''));
        $detalhe = trim((string)($_POST['detalhe'] ?? ''));

        $eleitor = $this->model->buscarPorId($id, $user);
        if (!$eleitor) {
            if ($this->ehAjax()) $this->jsonErro('Eleitor nao encontrado ou sem permissao.', 403);
            $this->flash('error', 'Eleitor nao encontrado ou sem permissao.');
            $this->redirect('/eleitores');
        }

        try {
            $this->model->excluir($id, $user, $motivo, $detalhe !== '' ? $detalhe : null);
            $msg = 'Eleitor excluido da lista. Continua no historico, em Excluidos.';
            if (motivo_e_definitivo($motivo)) {
                $msg .= ' A pessoa entrou na lista de bloqueio e nao pode ser recadastrada.';
            }
            if ($this->ehAjax()) $this->jsonOk($msg);
            $this->flash('success', $msg);
        } catch (Exception $e) {
            if ($this->ehAjax()) $this->jsonErro($e->getMessage());
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/eleitores');
    }

    /**
     * Compatibilidade: a rota antiga /eleitores/remover apagava o registro.
     * Agora ela cai na exclusao com motivo - nunca mais um DELETE silencioso.
     */
    public function remover(): void
    {
        $this->excluir();
    }

    /**
     * CONFERENCIA DO TITULO NO SITE DO TSE.
     *
     * Fluxo real da equipe: abre a ficha completa, copia o numero do titulo,
     * consulta no autoatendimento do TSE e volta para dizer o que encontrou.
     * Um clique = um cadastro marcado, com data e autor. Situacao vazia
     * desfaz a marcacao (volta para "pendente").
     *
     * PADRAO AJAX PROGRESSIVO: com JS o botao marca sem recarregar a tela;
     * sem JS o mesmo formulario posta e volta para a pagina de origem.
     */
    public function conferenciaTse(): void
    {
        $user = $this->requerTipo(['supervisao','admin_eleitores','coordenador','fiscal']);
        $this->verificarCsrf();

        $id  = (int)($_POST['id'] ?? 0);
        $obs = trim((string)($_POST['tse_observacao'] ?? ''));

        // O botao "Confere" (caminho de um clique, 90% dos casos) manda
        // tse_confere=ok; a lista de resultados manda tse_situacao. O botao
        // tem prioridade porque foi ele que a pessoa clicou.
        $situacao = trim((string)($_POST['tse_confere'] ?? ''));
        if ($situacao === '') $situacao = trim((string)($_POST['tse_situacao'] ?? ''));
        if ($situacao === '__limpar') $situacao = ''; // desfaz a marcacao

        // Sem JS voltamos exatamente para o ponto em que a pessoa estava
        // (filtros da ficha completa preservados).
        $voltar = (string)($_POST['voltar'] ?? '/relatorios/ficha-completa');
        if ($voltar === '' || $voltar[0] !== '/') $voltar = '/relatorios/ficha-completa';

        try {
            $dados = $this->model->marcarConferenciaTse($id, $user, $situacao !== '' ? $situacao : null, $obs);
            $msg = $situacao === ''
                ? 'Conferencia desfeita: o cadastro voltou para pendente.'
                : 'Conferencia no TSE registrada: ' . rotulo_tse($situacao) . '.';

            if ($this->ehAjax()) {
                $this->jsonOk($msg, [
                    'id'            => $id,
                    'tse_situacao'  => $dados['tse_situacao'] ?? null,
                    'rotulo'        => rotulo_tse($dados['tse_situacao'] ?? null),
                    'conferido_em'  => !empty($dados['tse_conferido_em'])
                                       ? date('d/m/Y H:i', strtotime($dados['tse_conferido_em'])) : '',
                    'conferido_por' => $dados['tse_conferido_por_nome'] ?? '',
                    'observacao'    => $dados['tse_observacao'] ?? '',
                ]);
            }
            $this->flash('success', $msg);
        } catch (Exception $e) {
            if ($this->ehAjax()) $this->jsonErro($e->getMessage());
            $this->flash('error', $e->getMessage());
        }
        $this->redirect($voltar);
    }

    /**
     * BIOMETRIA PENDENTE.
     *
     * Anotacao separada da conferencia do titulo: a consulta no TSE mostra as
     * duas coisas, mas elas nao andam juntas (titulo regular + biometria
     * pendente e o caso mais comum). Fica em rota propria justamente para uma
     * marcacao nunca apagar a outra.
     */
    public function biometria(): void
    {
        $user = $this->requerTipo(['supervisao','admin_eleitores','coordenador','fiscal']);
        $this->verificarCsrf();

        $id    = (int)($_POST['id'] ?? 0);
        $valor = trim((string)($_POST['bio'] ?? ''));
        if ($valor === '__limpar') $valor = '';

        $voltar = (string)($_POST['voltar'] ?? '/relatorios/ficha-completa');
        if ($voltar === '' || $voltar[0] !== '/') $voltar = '/relatorios/ficha-completa';

        try {
            $d   = $this->model->marcarBiometria($id, $user, $valor !== '' ? $valor : null);
            $msg = $valor === ''
                ? 'Anotacao de biometria removida.'
                : 'Biometria anotada: ' . rotulo_biometria($valor) . '.';

            if ($this->ehAjax()) {
                $this->jsonOk($msg, ['id' => $id, 'bio' => $d['tse_biometria'], 'bio_rotulo' => $d['rotulo']]);
            }
            $this->flash('success', $msg);
        } catch (Exception $e) {
            if ($this->ehAjax()) $this->jsonErro($e->getMessage());
            $this->flash('error', $e->getMessage());
        }
        $this->redirect($voltar);
    }

    /** REATIVAR eleitor excluido - somente supervisao / master. */
    public function reativar(): void
    {
        $user = $this->requerTipo(['supervisao']);
        $this->verificarCsrf();

        $id            = (int)($_POST['id'] ?? 0);
        $justificativa = trim((string)($_POST['justificativa'] ?? ''));

        try {
            $eleitor = $this->model->buscarPorId($id, $user);
            if (!$eleitor) {
                throw new Exception('Eleitor nao encontrado ou sem permissao.');
            }
            $this->model->reativar($id, $user, $justificativa !== '' ? $justificativa : null);
            $msg = 'Eleitor reativado e de volta a lista do fiscal.';
            if ($this->ehAjax()) $this->jsonOk($msg);
            $this->flash('success', $msg);
        } catch (Exception $e) {
            if ($this->ehAjax()) $this->jsonErro($e->getMessage());
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/excluidos');
    }

    /** REMANEJAR: passa o eleitor (ativo ou excluido) para outro fiscal. */
    public function remanejar(): void
    {
        $user = $this->requerTipo(['supervisao','admin_eleitores','coordenador']);
        $this->verificarCsrf();

        $id      = (int)($_POST['id'] ?? 0);
        $destino = (int)($_POST['lideranca_id'] ?? 0);
        $voltar  = ($_POST['voltar'] ?? '') === 'excluidos' ? '/excluidos' : '/eleitores';

        try {
            $eleitor = $this->model->buscarPorId($id, $user);
            if (!$eleitor) {
                throw new Exception('Eleitor nao encontrado ou sem permissao.');
            }
            // Coordenador so remaneja para um fiscal da propria equipe.
            if ($user['tipo'] === 'coordenador') {
                $st = Database::getInstance()->prepare(
                    "SELECT 1 FROM usuarios
                      WHERE id = :id AND tipo = 'fiscal' AND delegado_id = :did AND ativo = 1"
                );
                $st->execute([':id' => $destino, ':did' => $user['id']]);
                if (!$st->fetch()) {
                    throw new Exception('Voce so pode remanejar para fiscais da sua equipe.');
                }
            }
            $this->model->remanejar($id, $destino, $user);
            $msg = 'Eleitor remanejado para o novo fiscal.';
            if ($this->ehAjax()) $this->jsonOk($msg);
            $this->flash('success', $msg);
        } catch (Exception $e) {
            if ($this->ehAjax()) $this->jsonErro($e->getMessage());
            $this->flash('error', $e->getMessage());
        }
        $this->redirect($voltar);
    }

    /**
     * Registra uma tentativa de contato (ligacao / WhatsApp / visita) e
     * devolve a sugestao do sistema quando as ligacoes ja indicam que o
     * eleitor deveria sair da lista.
     */
    public function registrarContato(): void
    {
        $user = $this->requerAutenticacao();
        $this->verificarCsrf();

        $id = (int)($_POST['eleitor_id'] ?? 0);
        try {
            $eleitor = $this->model->buscarPorId($id, $user);
            if (!$eleitor) {
                throw new Exception('Eleitor nao encontrado ou sem permissao.');
            }
            $contato = new Contato();
            $contato->registrar(
                $id, $user,
                (string)($_POST['resultado'] ?? ''),
                (string)($_POST['canal'] ?? 'ligacao'),
                trim((string)($_POST['observacao'] ?? '')) ?: null
            );
            $sugestao = $contato->sugestao($id);
            $msg = 'Contato registrado.';
            if ($sugestao) {
                $msg .= ' Sugestao: ' . $sugestao['texto'];
            }
            if ($this->ehAjax()) {
                $this->jsonOk($msg, [
                    'sugestao' => $sugestao,
                    'resumo'   => $contato->resumoEleitor($id),
                ]);
            }
            $this->flash('success', $msg);
        } catch (Exception $e) {
            if ($this->ehAjax()) $this->jsonErro($e->getMessage());
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/eleitores');
    }

    /**
     * Marca Estadual / Federal direto do painel de pesquisa.
     * POST /eleitores/aptidao { id, estadual?, federal? }  -> JSON
     */
    public function aptidao(): void
    {
        $user = $this->requerAutenticacao();
        $this->verificarCsrf();

        $id = (int)($_POST['id'] ?? 0);
        try {
            if (!$this->model->buscarPorId($id, $user)) {
                throw new Exception('Eleitor nao encontrado ou sem permissao.');
            }
            $this->model->atualizarAptidao(
                $id,
                array_key_exists('estadual', $_POST) ? (bool)(int)$_POST['estadual'] : null,
                array_key_exists('federal',  $_POST) ? (bool)(int)$_POST['federal']  : null
            );
            // REGRA: estadual/federal marcado => indeciso vira confirmado (trigger/model).
            // Devolve o status real para a tela atualizar sem recarregar.
            $atual = $this->model->buscarPorId($id, $user);
            $this->jsonOk('Aptidao salva.', [
                'status'   => $atual['status'] ?? null,
                'estadual' => (int)($atual['estadual'] ?? 0),
                'federal'  => (int)($atual['federal'] ?? 0),
            ]);
        } catch (Exception $e) {
            $this->jsonErro($e->getMessage());
        }
    }

    /**
     * Ficha do eleitor: livro de registro (exclusoes, reativacoes,
     * remanejamentos) + todas as ligacoes. Usada no painel lateral da lista.
     */
    public function ficha(): void
    {
        $user = $this->requerAutenticacao();
        $id   = (int)($_GET['id'] ?? 0);

        $eleitor = $this->model->buscarPorId($id, $user);
        if (!$eleitor) {
            $this->jsonErro('Eleitor nao encontrado ou sem permissao.', 403);
        }

        $contato = new Contato();
        $this->json([
            'ok'        => true,
            'eleitor'   => [
                'id'             => (int)$eleitor['id'],
                'nome'           => $eleitor['nome'],
                'telefone'       => $eleitor['telefone'],
                'ativo'          => (int)$eleitor['ativo'],
                'motivo_saida'   => $eleitor['motivo_saida'],
                'motivo_rotulo'  => rotulo_motivo($eleitor['motivo_saida']),
                'motivo_detalhe' => $eleitor['motivo_detalhe'],
                'excluido_em'    => $eleitor['excluido_em'],
                'bloqueado'      => (int)$eleitor['bloqueado'],
            ],
            'historico' => $this->model->historico($id),
            'contatos'  => $contato->doEleitor($id),
            'resumo'    => $contato->resumoEleitor($id),
            'sugestao'  => $contato->sugestao($id),
        ]);
    }

    /**
     * API JSON: dados da secao a partir da base do TSE.
     * GET /eleitores/info-secao?zona=X&secao=Y
     * Retorna { ok, encontrado, municipio, local, total, msg }
     */
    public function infoSecao(): void
    {
        $this->requerAutenticacao();
        $zona  = (int)($_GET['zona']  ?? 0);
        $secao = (int)($_GET['secao'] ?? 0);
        if ($zona <= 0 || $secao <= 0) {
            $this->json(['ok' => false, 'msg' => 'Informe zona e secao.'], 400);
        }
        $tse = new Tse();
        if (!$tse->disponivel()) {
            $this->json(['ok' => true, 'encontrado' => false, 'tse_indisponivel' => true]);
        }
        $r = $tse->buscarSecao($zona, $secao);
        if (!$r) {
            $this->json([
                'ok'         => true,
                'encontrado' => false,
                'msg'        => "Zona $zona / Secao $secao nao encontrada em AL.",
            ]);
        }
        $this->json([
            'ok'         => true,
            'encontrado' => true,
            'municipio'  => $r['nm_municipio'],
            'local'      => $r['nm_local_votacao'],
            'total'      => (int)$r['total_eleitores'],
        ]);
    }

    /**
     * API JSON: lista as secoes existentes em uma zona (Maceio por padrao).
     * GET /eleitores/secoes-por-zona?zona=X
     * Retorna { ok, secoes: [int,...] }
     */
    public function secoesPorZona(): void
    {
        $this->requerAutenticacao();
        $zona = (int)($_GET['zona'] ?? 0);
        if ($zona <= 0) {
            $this->json(['ok' => false, 'msg' => 'Informe zona.'], 400);
        }
        $secoes = (new Tse())->secoesPorZona($zona, 'MACEIÓ');
        $this->json(['ok' => true, 'secoes' => $secoes]);
    }

    /**
     * API JSON: verifica se um telefone ja existe em outro eleitor.
     * GET /eleitores/checar-telefone?telefone=X&id=Y
     * Retorna { ok, existe, bloqueia, nome, fiscal, msg }
     * bloqueia = false quando PERMITIR_TELEFONE_DUPLICADO esta ligado: o
     * front mostra um aviso amarelo mas deixa salvar (familias que dividem
     * o mesmo numero).
     */
    public function checarTelefone(): void
    {
        $this->requerAutenticacao();
        $tel = preg_replace('/\D/', '', $_GET['telefone'] ?? '');
        $id  = (int)($_GET['id'] ?? 0);

        if (strlen($tel) < 10) {
            $this->json(['ok' => true, 'existe' => false]);
        }

        $sql = "SELECT e.id, e.nome, e.telefone, l.nome AS lideranca_nome
                FROM eleitores e
                LEFT JOIN usuarios l ON l.id = e.lideranca_id
                WHERE (e.telefone = :tel OR e.telefone2 = :tel2)";
        $params = [':tel' => $tel, ':tel2' => $tel];
        if ($id > 0) {
            $sql .= ' AND e.id <> :id';
            $params[':id'] = $id;
        }
        $sql .= ' LIMIT 1';
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);
        $r = $stmt->fetch();

        if (!$r) {
            $this->json(['ok' => true, 'existe' => false]);
        }

        $fiscal = !empty($r['lideranca_nome']) ? " (fiscal: {$r['lideranca_nome']})" : '';
        $this->json([
            'ok'       => true,
            'existe'   => true,
            'bloqueia' => !PERMITIR_TELEFONE_DUPLICADO,
            'nome'     => $r['nome'],
            'fiscal'   => $r['lideranca_nome'] ?? null,
            'msg'      => "Telefone ja cadastrado para \"{$r['nome']}\"{$fiscal}.",
        ]);
    }

}
