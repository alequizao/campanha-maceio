<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/CadastroController.php
 * --------------------------------------------------------------
 * Cadastro PUBLICO via link de indicacao (sem autenticacao).
 *   - link de SUPERVISAO  + papel=coordenador => novo coordenador
 *   - link de SUPERVISAO  + papel=fiscal      => novo fiscal (escolhe coordenador)
 *   - link de COORDENADOR                      => novo fiscal (vinculado a ele)
 *   - link de FISCAL                           => novo ELEITOR (vinculado a ele)
 * --------------------------------------------------------------
 */

class CadastroController extends Controller
{
    /** Exibe o formulario conforme o dono do link. */
    public function form(): void
    {
        $token     = trim($_GET['ref'] ?? '');
        $indicador = $token ? (new Usuario())->buscarPorToken($token) : null;

        // Link de fiscal -> cadastro de ELEITOR
        if ($indicador && $indicador['tipo'] === 'fiscal') {
            $this->formEleitor($token, $indicador);
            return;
        }

        // Link de supervisao/coordenador -> cadastro de USUARIO
        $papel = $this->resolverPapel($indicador, $_GET['papel'] ?? '');
        $precisaCoordenador = ($indicador && $indicador['tipo'] === 'supervisao' && $papel === 'fiscal');

        $this->view('cadastro/index', [
            'token'              => $token,
            'indicador'          => $indicador,
            'papel'              => $papel,
            'precisa_coordenador'=> $precisaCoordenador,
            'coordenadores'      => $precisaCoordenador ? (new Usuario())->listarDelegados() : [],
            'zonas'              => (new Zona())->listar(),
            'erro'               => null,
            'old'                => [],
        ], true);
    }

    /** Processa o cadastro. */
    public function salvar(): void
    {
        $this->verificarCsrf();

        $token     = trim($_POST['ref'] ?? '');
        $indicador = $token ? (new Usuario())->buscarPorToken($token) : null;

        if (!$indicador) {
            $this->view('cadastro/index', [
                'token' => $token, 'indicador' => null, 'papel' => null,
                'precisa_coordenador' => false, 'coordenadores' => [],
                'zonas' => [], 'erro' => null, 'old' => [],
            ], true);
            return;
        }

        // ---- Fluxo ELEITOR (link de fiscal) ----
        if ($indicador['tipo'] === 'fiscal') {
            $this->salvarEleitor($token, $indicador);
            return;
        }

        // ---- Fluxo USUARIO (coordenador/fiscal) ----
        $papel = $this->resolverPapel($indicador, $_POST['papel'] ?? '');
        $precisaCoordenador = ($indicador['tipo'] === 'supervisao' && $papel === 'fiscal');
        $coordenadorId = (int)($_POST['coordenador_id'] ?? 0) ?: null;

        $dados = [
            'nome'        => $_POST['nome']        ?? '',
            'login'       => $_POST['login']       ?? '',
            'senha'       => $_POST['senha']       ?? '',
            'telefone'    => $_POST['telefone']    ?? '',
            // Dados eleitorais (titulo/zona/secao obrigatorios; CPF opcional)
            'cpf'            => $_POST['cpf']            ?? '',
            'numero_titulo'  => $_POST['numero_titulo']  ?? '',
            'zona_eleitoral' => $_POST['zona_eleitoral'] ?? '',
            'secao'          => $_POST['secao']          ?? '',
            'cep'         => $_POST['cep']         ?? '',
            'logradouro'  => $_POST['logradouro']  ?? '',
            'numero'      => $_POST['numero']      ?? '',
            'complemento' => $_POST['complemento'] ?? '',
            'bairro'      => $_POST['bairro']      ?? '',
            'cidade'      => $_POST['cidade']      ?: 'Maceio',
            'estado'      => $_POST['estado']      ?: 'AL',
        ];

        try {
            (new Usuario())->criarIndicado($dados, $indicador, $papel, $coordenadorId);
            $this->view('cadastro/sucesso', [
                'nome'     => trim($dados['nome']),
                'login'    => trim($dados['login']),
                'tipoNovo' => $papel,
            ], true);
        } catch (Exception $e) {
            $dados['coordenador_id'] = $coordenadorId;
            $this->view('cadastro/index', [
                'token'              => $token,
                'indicador'          => $indicador,
                'papel'              => $papel,
                'precisa_coordenador'=> $precisaCoordenador,
                'coordenadores'      => $precisaCoordenador ? (new Usuario())->listarDelegados() : [],
                'zonas'              => (new Zona())->listar(),
                'erro'               => $e->getMessage(),
                'old'                => $dados,
            ], true);
        }
    }

    // -----------------------------------------------------------------
    // Fluxo ELEITOR
    // -----------------------------------------------------------------

    private function formEleitor(string $token, array $fiscal, ?string $erro = null, array $old = []): void
    {
        $this->view('cadastro/eleitor', [
            'token'  => $token,
            'fiscal' => $fiscal,
            'zonas'  => (new Zona())->listar(),
            'erro'   => $erro,
            'old'    => $old,
        ], true);
    }

    private function salvarEleitor(string $token, array $fiscal): void
    {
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
            'lideranca_id'  => (int)$fiscal['id'],
            'status'        => 'indeciso',
            'estadual'      => isset($_POST['estadual']) ? 1 : 0,
            'federal'       => isset($_POST['federal'])  ? 1 : 0,
            'observacoes'   => $_POST['observacoes']   ?? '',
        ];

        try {
            (new Eleitor())->criar($dados);
            $this->view('cadastro/eleitor_sucesso', [
                'nome'   => trim($dados['nome']),
                'fiscal' => $fiscal,
            ], true);
        } catch (Exception $e) {
            $this->formEleitor($token, $fiscal, $e->getMessage(), $dados);
        }
    }

    // -----------------------------------------------------------------
    // APIs JSON publicas (feedback TSE nos formularios via link)
    // Exigem um token de indicacao valido (?ref=) no lugar de login.
    // -----------------------------------------------------------------

    /** GET /cadastro/info-secao?ref=TOKEN&zona=X&secao=Y */
    public function infoSecao(): void
    {
        $this->exigirTokenValido();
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

    /** GET /cadastro/secoes-por-zona?ref=TOKEN&zona=X */
    public function secoesPorZona(): void
    {
        $this->exigirTokenValido();
        $zona = (int)($_GET['zona'] ?? 0);
        if ($zona <= 0) {
            $this->json(['ok' => false, 'msg' => 'Informe zona.'], 400);
        }
        $secoes = (new Tse())->secoesPorZona($zona, 'MACEIÓ');
        $this->json(['ok' => true, 'secoes' => $secoes]);
    }

    /** Bloqueia as APIs publicas sem um token de indicacao valido. */
    private function exigirTokenValido(): void
    {
        $token = trim($_GET['ref'] ?? '');
        if ($token === '' || !(new Usuario())->buscarPorToken($token)) {
            $this->json(['ok' => false, 'msg' => 'Link invalido.'], 403);
        }
    }

    // -----------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------

    /** Papel a ser criado conforme o dono do link (apenas user flow). */
    private function resolverPapel(?array $indicador, string $papelReq): ?string
    {
        if (!$indicador) return null;
        if ($indicador['tipo'] === 'coordenador') return 'fiscal';
        if ($indicador['tipo'] === 'supervisao') {
            return in_array($papelReq, ['coordenador','fiscal'], true) ? $papelReq : 'coordenador';
        }
        return null;
    }
}
