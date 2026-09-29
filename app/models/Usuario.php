<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/models/Usuario.php
 * --------------------------------------------------------------
 * Gerencia usuarios (supervisao | delegado | fiscal).
 * --------------------------------------------------------------
 */

class Usuario
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Autentica o usuario por email + senha.
     * Retorna o registro completo ou false.
     */
    public function autenticar(string $email, string $senha)
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM usuarios WHERE email = :email AND ativo = 1 LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($senha, $user['senha'])) {
            return $user;
        }
        return false;
    }

    /** Busca usuario por ID */
    public function buscarPorId(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM usuarios WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /** Constroi WHERE/params reutilizaveis para listar/contar. */
    private function montarFiltros(array $usuarioLogado, ?string $tipoFiltro = null, ?string $busca = null): array
    {
        $params = [];
        $where  = ['1=1'];

        if ($usuarioLogado['tipo'] === 'coordenador') {
            $where[] = '(u.id = :uid OR u.delegado_id = :uid2)';
            $params[':uid']  = $usuarioLogado['id'];
            $params[':uid2'] = $usuarioLogado['id'];
        } elseif ($usuarioLogado['tipo'] === 'fiscal') {
            $where[] = 'u.id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        }

        if ($tipoFiltro && in_array($tipoFiltro, ['supervisao','coordenador','fiscal','admin_eleitores'], true)) {
            $where[] = 'u.tipo = :tipo';
            $params[':tipo'] = $tipoFiltro;
        }

        if (!empty($busca)) {
            $where[] = '(u.nome LIKE :q OR u.email LIKE :q2)';
            $params[':q']  = '%' . $busca . '%';
            $params[':q2'] = '%' . $busca . '%';
        }

        return [implode(' AND ', $where), $params];
    }

    /**
     * Lista usuarios respeitando a hierarquia (SEM paginacao).
     * Mantido para chamadas internas que precisem da lista completa.
     */
    public function listar(array $usuarioLogado, ?string $tipoFiltro = null): array
    {
        [$where, $params] = $this->montarFiltros($usuarioLogado, $tipoFiltro);
        $sql = "SELECT u.*, c.nome AS delegado_nome
                FROM usuarios u
                LEFT JOIN usuarios c ON c.id = u.delegado_id
                WHERE $where
                ORDER BY u.tipo, u.nome";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Conta usuarios aplicando os mesmos filtros. */
    public function contar(array $usuarioLogado, ?string $tipoFiltro = null, ?string $busca = null): int
    {
        [$where, $params] = $this->montarFiltros($usuarioLogado, $tipoFiltro, $busca);
        $sql = "SELECT COUNT(*) AS total FROM usuarios u WHERE $where";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetch()['total'];
    }

    /**
     * Versao paginada de listar() com busca por nome/email opcional.
     * Retorna ['itens','total','pagina','por_pagina','total_paginas'].
     */
    public function listarPaginado(
        array $usuarioLogado,
        ?string $tipoFiltro,
        ?string $busca,
        int $pagina,
        int $porPagina
    ): array {
        $pagina    = max(1, $pagina);
        $porPagina = max(1, min(500, $porPagina));
        $total     = $this->contar($usuarioLogado, $tipoFiltro, $busca);
        $totPag    = (int)max(1, ceil($total / $porPagina));
        if ($pagina > $totPag) $pagina = $totPag;
        $offset    = ($pagina - 1) * $porPagina;

        [$where, $params] = $this->montarFiltros($usuarioLogado, $tipoFiltro, $busca);

        // qtd_eleitores_ativos alimenta o aviso de "eleitores ficariam sem fiscal"
        // no botao Inativar da tela de usuarios.
        $sql = "SELECT u.*, c.nome AS delegado_nome,
                       (SELECT COUNT(*) FROM eleitores e
                         WHERE e.lideranca_id = u.id AND e.ativo = 1) AS qtd_eleitores_ativos
                FROM usuarios u
                LEFT JOIN usuarios c ON c.id = u.delegado_id
                WHERE $where
                ORDER BY u.tipo, u.nome
                LIMIT $porPagina OFFSET $offset";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return [
            'itens'         => $stmt->fetchAll(),
            'total'         => $total,
            'pagina'        => $pagina,
            'por_pagina'    => $porPagina,
            'total_paginas' => $totPag,
        ];
    }

    /** Lista delegados (usado no select de cadastro de fiscal) */
    public function listarDelegados(): array
    {
        $stmt = $this->db->query(
            "SELECT id, nome FROM usuarios
             WHERE tipo = 'coordenador' AND ativo = 1
             ORDER BY nome"
        );
        return $stmt->fetchAll();
    }

    /**
     * Agenda de contatos dos FISCAIS (relatorio "Contatos dos Fiscais").
     * Traz telefone, email e endereco de cada fiscal, com o coordenador
     * a que esta vinculado e quantos eleitores ja cadastrou.
     *
     * @param int  $coordenadorId 0 = todos os coordenadores.
     * @param bool $somenteAtivos true = so fiscais ativos.
     */
    public function contatosFiscais(int $coordenadorId = 0, bool $somenteAtivos = true): array
    {
        $params = [];
        $sql = "SELECT f.id, f.nome, f.telefone, f.email, f.ativo,
                       f.bairro, f.cidade, f.zona_eleitoral, f.secao, f.created_at,
                       f.delegado_id,
                       c.nome     AS coordenador_nome,
                       c.telefone AS coordenador_telefone,
                       (SELECT COUNT(*) FROM eleitores e WHERE e.lideranca_id = f.id AND e.ativo = 1) AS qtd_eleitores,
                       (SELECT COUNT(*) FROM eleitores e WHERE e.lideranca_id = f.id AND e.ativo = 0) AS qtd_excluidos
                FROM usuarios f
                LEFT JOIN usuarios c ON c.id = f.delegado_id
                WHERE f.tipo = 'fiscal'";
        if ($somenteAtivos) {
            $sql .= ' AND f.ativo = 1';
        }
        if ($coordenadorId > 0) {
            $sql .= ' AND f.delegado_id = :cid';
            $params[':cid'] = $coordenadorId;
        }
        $sql .= ' ORDER BY c.nome IS NULL, c.nome, f.nome';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Lista fiscais que o usuario logado pode atribuir a um eleitor.
     */
    public function listarLiderancas(array $usuarioLogado): array
    {
        $params = [];
        $sql = "SELECT u.id, u.nome, u.tipo, u.delegado_id, u.telefone,
                       (SELECT COUNT(*) FROM eleitores e WHERE e.lideranca_id = u.id AND e.ativo = 1) AS qtd_eleitores
                FROM usuarios u
                WHERE u.tipo = 'fiscal' AND u.ativo = 1";

        if ($usuarioLogado['tipo'] === 'coordenador') {
            $sql .= ' AND u.delegado_id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        } elseif ($usuarioLogado['tipo'] === 'fiscal') {
            $sql .= ' AND u.id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        }
        $sql .= ' ORDER BY u.nome';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Endereco completo e obrigatorio para coordenador e lideranca (fiscal).
     * @throws Exception
     */
    private function validarEnderecoObrigatorio(array $dados): void
    {
        if (!in_array($dados['tipo'] ?? '', ['coordenador', 'fiscal'], true)) {
            return;
        }
        $obrigatorios = [
            'cep'        => 'CEP',
            'logradouro' => 'Logradouro',
            'numero'     => 'Numero',
            'bairro'     => 'Bairro',
            'cidade'     => 'Cidade',
            'estado'     => 'UF',
        ];
        $faltando = [];
        foreach ($obrigatorios as $campo => $rotulo) {
            if (trim((string)($dados[$campo] ?? '')) === '') {
                $faltando[] = $rotulo;
            }
        }
        if ($faltando) {
            throw new Exception(
                'Endereco completo e obrigatorio para coordenador e lideranca. Preencha: '
                . implode(', ', $faltando) . '.'
            );
        }
    }

    /**
     * Telefone obrigatorio para coordenador e fiscal.
     *
     * Motivo: a campanha precisa CONSEGUIR FALAR com quem esta em campo. Um
     * fiscal sem telefone nao aparece na agenda de contatos e some para a
     * coordenacao (foi o caso do fiscal 24, cadastrado sem numero em 07/2026).
     * Exige DDD + numero (10 ou 11 digitos).
     *
     * @throws Exception
     */
    private function validarTelefoneObrigatorio(array $dados): void
    {
        if (!in_array($dados['tipo'] ?? '', ['coordenador', 'fiscal'], true)) {
            return;
        }
        $digitos = preg_replace('/\D/', '', (string)($dados['telefone'] ?? ''));
        if ($digitos === '') {
            throw new Exception(
                'Telefone e obrigatorio para coordenador e fiscal - a coordenacao '
                . 'precisa conseguir entrar em contato.'
            );
        }
        if (strlen($digitos) < 10 || strlen($digitos) > 11) {
            throw new Exception(
                'Telefone invalido. Informe DDD + numero, por exemplo (82) 98871-7072.'
            );
        }
    }

    /**
     * Dados eleitorais: numero do titulo, zona e secao sao obrigatorios em
     * todas as hierarquias, EXCETO supervisao (admin master).
     * CPF e sempre opcional.
     * Normaliza os valores direto em $dados.
     * @throws Exception
     */
    private function validarDadosEleitorais(array &$dados): void
    {
        $titulo = preg_replace('/\D/', '', (string)($dados['numero_titulo'] ?? ''));
        $zona   = trim((string)($dados['zona_eleitoral'] ?? ''));
        $secao  = trim((string)($dados['secao'] ?? ''));

        if (($dados['tipo'] ?? '') !== 'supervisao') {
            $faltando = [];
            if ($titulo === '') $faltando[] = 'Numero do titulo';
            if ($zona   === '') $faltando[] = 'Zona eleitoral';
            if ($secao  === '') $faltando[] = 'Secao';
            if ($faltando) {
                throw new Exception(
                    'Preencha os dados eleitorais obrigatorios: ' . implode(', ', $faltando) . '.'
                );
            }
        }

        if ($titulo !== '' && !preg_match('/^\d{10,13}$/', $titulo)) {
            throw new Exception('Numero do titulo de eleitor invalido (informe 12 digitos).');
        }

        // Remove zeros a esquerda de zona/secao
        $normNum = function (string $v): ?string {
            if ($v === '') return null;
            $n = (int)$v;
            return $n > 0 ? (string)$n : $v;
        };

        $dados['numero_titulo']  = $titulo !== '' ? $titulo : null;
        $dados['zona_eleitoral'] = $normNum($zona);
        $dados['secao']          = $normNum($secao);
        // CPF sempre opcional, em qualquer cadastro
        $cpf = trim((string)($dados['cpf'] ?? ''));
        $dados['cpf'] = $cpf !== '' ? $cpf : null;
    }

    /**
     * Cria novo usuario.
     * @param array|null $usuarioLogado Quando informado, aplica regras de permissao
     * @return int ID criado
     * @throws Exception
     */
    public function criar(array $dados, ?array $usuarioLogado = null): int
    {
        // Validacoes minimas
        if (empty($dados['nome']) || empty($dados['email']) || empty($dados['senha']) || empty($dados['tipo'])) {
            throw new Exception('Nome, email, senha e tipo sao obrigatorios.');
        }
        if (!in_array($dados['tipo'], ['supervisao','coordenador','fiscal','admin_eleitores','master'], true)) {
            throw new Exception('Tipo de usuario invalido.');
        }
        // 'master' e o topo da hierarquia (suporte/desenvolvedor): so um master
        // cria outro master. Sem isso, uma supervisao poderia se promover.
        if ($dados['tipo'] === 'master'
            && ($usuarioLogado === null || ($usuarioLogado['tipo'] ?? '') !== 'master')) {
            throw new Exception('Apenas o master pode criar outra conta master.');
        }
        // Apenas supervisao pode criar admin_eleitores
        if ($dados['tipo'] === 'admin_eleitores'
            && $usuarioLogado !== null
            && !eh_supervisao($usuarioLogado)) {
            throw new Exception('Apenas supervisao pode criar usuarios administrativos de eleitores.');
        }
        $exigeDelegado = ($dados['tipo'] === 'fiscal');
        if ($exigeDelegado && empty($dados['delegado_id'])) {
            throw new Exception('Fiscal deve estar vinculado a um delegado.');
        }
        $this->validarTelefoneObrigatorio($dados);
        $this->validarEnderecoObrigatorio($dados);
        $this->validarDadosEleitorais($dados);

        // Permissao: delegado pode criar APENAS fiscais,
        // nunca outro delegado nem supervisao.
        if ($usuarioLogado !== null && $usuarioLogado['tipo'] === 'coordenador') {
            if ($dados['tipo'] !== 'fiscal') {
                throw new Exception('Delegado pode cadastrar apenas fiscais.');
            }
            // Forca o delegado_id a apontar pra ele mesmo
            $dados['delegado_id'] = $usuarioLogado['id'];
        }

        // Email unico
        $check = $this->db->prepare('SELECT 1 FROM usuarios WHERE email = :email');
        $check->execute([':email' => $dados['email']]);
        if ($check->fetch()) {
            throw new Exception('Email ja cadastrado.');
        }

        $sql = 'INSERT INTO usuarios
                (nome, email, senha, senha_visivel, tipo, delegado_id, telefone,
                 cpf, numero_titulo, zona_eleitoral, secao,
                 cep, logradouro, numero, complemento, bairro, cidade, estado,
                 latitude, longitude, ativo, pesquisa_id)
                VALUES
                (:nome, :email, :senha, :senhav, :tipo, :coord, :telefone,
                 :cpf, :titulo, :zona, :secao,
                 :cep, :log, :num, :comp, :bairro, :cidade, :estado,
                 :lat, :lng, 1, :pesq)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            // Carimbo da rodada: o usuario nasce sabendo se entrou na 1a, 2a...
            ':pesq'     => (new Pesquisa())->idAtiva(),
            ':nome'     => trim($dados['nome']),
            ':email'    => trim($dados['email']),
            ':senha'    => password_hash($dados['senha'], PASSWORD_BCRYPT),
            ':senhav'   => $dados['senha'],
            ':tipo'     => $dados['tipo'],
            ':coord'    => $exigeDelegado ? (int)$dados['delegado_id'] : null,
            ':telefone' => $dados['telefone'] ?? null,
            ':cpf'      => $dados['cpf']            ?? null,
            ':titulo'   => $dados['numero_titulo']  ?? null,
            ':zona'     => $dados['zona_eleitoral'] ?? null,
            ':secao'    => $dados['secao']          ?? null,
            ':cep'      => $dados['cep']         ?? null,
            ':log'      => $dados['logradouro']  ?? null,
            ':num'      => $dados['numero']      ?? null,
            ':comp'     => $dados['complemento'] ?? null,
            ':bairro'   => $dados['bairro']      ?? null,
            ':cidade'   => $dados['cidade']      ?? 'Maceio',
            ':estado'   => $dados['estado']      ?? 'AL',
            ':lat'      => isset($dados['latitude'])  && $dados['latitude']  !== '' ? (float)$dados['latitude']  : null,
            ':lng'      => isset($dados['longitude']) && $dados['longitude'] !== '' ? (float)$dados['longitude'] : null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Atualiza usuario (senha so se informada).
     */
    public function atualizar(int $id, array $dados): bool
    {
        $this->validarTelefoneObrigatorio($dados);
        $this->validarEnderecoObrigatorio($dados);
        $this->validarDadosEleitorais($dados);

        $exigeDelegado = (($dados['tipo'] ?? '') === 'fiscal');

        $sets   = ['nome = :nome', 'email = :email', 'tipo = :tipo',
                   'delegado_id = :coord', 'telefone = :telefone',
                   'cpf = :cpf', 'numero_titulo = :titulo',
                   'zona_eleitoral = :zona', 'secao = :secao',
                   'cep = :cep', 'logradouro = :log', 'numero = :num',
                   'complemento = :comp', 'bairro = :bairro', 'cidade = :cidade',
                   'estado = :estado', 'latitude = :lat', 'longitude = :lng',
                   'ativo = :ativo'];
        $params = [
            ':nome'     => trim($dados['nome']),
            ':email'    => trim($dados['email']),
            ':tipo'     => $dados['tipo'],
            ':coord'    => $exigeDelegado && !empty($dados['delegado_id'])
                                ? (int)$dados['delegado_id'] : null,
            ':telefone' => $dados['telefone'] ?? null,
            ':cpf'      => $dados['cpf']            ?? null,
            ':titulo'   => $dados['numero_titulo']  ?? null,
            ':zona'     => $dados['zona_eleitoral'] ?? null,
            ':secao'    => $dados['secao']          ?? null,
            ':cep'      => $dados['cep']         ?? null,
            ':log'      => $dados['logradouro']  ?? null,
            ':num'      => $dados['numero']      ?? null,
            ':comp'     => $dados['complemento'] ?? null,
            ':bairro'   => $dados['bairro']      ?? null,
            ':cidade'   => $dados['cidade']      ?? 'Maceio',
            ':estado'   => $dados['estado']      ?? 'AL',
            ':lat'      => isset($dados['latitude'])  && $dados['latitude']  !== '' ? (float)$dados['latitude']  : null,
            ':lng'      => isset($dados['longitude']) && $dados['longitude'] !== '' ? (float)$dados['longitude'] : null,
            ':ativo'    => isset($dados['ativo']) ? (int)$dados['ativo'] : 1,
            ':id'       => $id,
        ];

        if (!empty($dados['senha'])) {
            $sets[] = 'senha = :senha';
            $params[':senha'] = password_hash($dados['senha'], PASSWORD_BCRYPT);
            $sets[] = 'senha_visivel = :senhav';
            $params[':senhav'] = $dados['senha'];
        }

        $sql = 'UPDATE usuarios SET ' . implode(', ', $sets) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /** Inativa usuario (soft delete) */
    public function inativar(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE usuarios SET ativo = 0 WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Devolve o acesso a um usuario inativado.
     * Contraparte de inativar() - sem ela, desligar alguem por engano nao
     * tinha como ser desfeito pela tela.
     */
    public function reativar(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE usuarios SET ativo = 1 WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Retorna lista de regiao_ids vinculados a um usuario (delegado).
     */
    public function regioesDoUsuario(int $usuarioId): array
    {
        $stmt = $this->db->prepare(
            'SELECT regiao_id FROM usuario_regioes WHERE usuario_id = :uid'
        );
        $stmt->execute([':uid' => $usuarioId]);
        return array_map(fn($r) => (int)$r['regiao_id'], $stmt->fetchAll());
    }

    /**
     * Substitui as regioes vinculadas a um usuario.
     */
    public function setRegioes(int $usuarioId, array $regiaoIds): void
    {
        $this->db->prepare('DELETE FROM usuario_regioes WHERE usuario_id = :uid')
                 ->execute([':uid' => $usuarioId]);
        if (empty($regiaoIds)) return;
        $stmt = $this->db->prepare(
            'INSERT INTO usuario_regioes (usuario_id, regiao_id) VALUES (:u, :r)'
        );
        foreach (array_unique(array_map('intval', $regiaoIds)) as $rid) {
            if ($rid <= 0) continue;
            $stmt->execute([':u' => $usuarioId, ':r' => $rid]);
        }
    }

    /**
     * Retorna registros completos das regioes (id, nome, cor) de um usuario.
     */
    public function regioesDetalhadasDoUsuario(int $usuarioId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.nome, r.cor
             FROM usuario_regioes ur
             INNER JOIN regioes r ON r.id = ur.regiao_id
             WHERE ur.usuario_id = :uid
             ORDER BY r.id'
        );
        $stmt->execute([':uid' => $usuarioId]);
        return $stmt->fetchAll();
    }

    /**
     * Conta quantos eleitores estao vinculados a um fiscal.
     * Usado para validar o limite de 30.
     */
    public function contarEleitoresDaLideranca(int $liderancaId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) AS total FROM eleitores WHERE lideranca_id = :id'
        );
        $stmt->execute([':id' => $liderancaId]);
        return (int)$stmt->fetch()['total'];
    }

    // =================================================================
    // SISTEMA DE INDICACOES (links de convite)
    // =================================================================

    /**
     * Garante que o usuario possui um token de indicacao; gera se faltar.
     * Apenas supervisao e coordenador podem ter link de indicacao.
     */
    public function garantirToken(int $usuarioId): ?string
    {
        $u = $this->buscarPorId($usuarioId);
        if (!$u) return null;
        // supervisao -> coordenador/fiscal | coordenador -> fiscal | fiscal -> eleitor
        if (!in_array($u['tipo'], ['supervisao','coordenador','fiscal'], true)) {
            return null; // admin_eleitores nao possui link
        }
        if (!empty($u['indicacao_token'])) {
            return $u['indicacao_token'];
        }
        // Gera token unico
        do {
            $token = bin2hex(random_bytes(16)); // 32 chars
            $chk = $this->db->prepare('SELECT 1 FROM usuarios WHERE indicacao_token = :t');
            $chk->execute([':t' => $token]);
        } while ($chk->fetch());

        $this->db->prepare('UPDATE usuarios SET indicacao_token = :t WHERE id = :id')
                 ->execute([':t' => $token, ':id' => $usuarioId]);
        return $token;
    }

    /** Busca usuario ativo pelo token de indicacao. */
    public function buscarPorToken(string $token)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM usuarios
             WHERE indicacao_token = :t AND ativo = 1
               AND tipo IN ('supervisao','coordenador','fiscal')
             LIMIT 1"
        );
        $stmt->execute([':t' => $token]);
        return $stmt->fetch();
    }

    /**
     * Cria um usuario a partir de um link de indicacao.
     *
     * Regras:
     *  - indicador SUPERVISAO + papel 'coordenador' => cria coordenador (indicado pelo admin)
     *  - indicador SUPERVISAO + papel 'fiscal'      => cria fiscal; exige escolher o
     *      coordenador responsavel ($coordenadorId). O fiscal fica vinculado a ele.
     *  - indicador COORDENADOR                      => cria fiscal vinculado a ele proprio
     *
     * Todo fiscal SEMPRE tem um coordenador (delegado_id) e e atribuido a ele.
     *
     * @return int ID criado
     */
    public function criarIndicado(array $dados, array $indicador, string $papel = '', ?int $coordenadorId = null): int
    {
        if ($indicador['tipo'] === 'coordenador') {
            $tipo        = 'fiscal';
            $coordId     = (int)$indicador['id'];
            $indicadoPor = (int)$indicador['id'];
        } elseif ($indicador['tipo'] === 'supervisao') {
            if ($papel === 'fiscal') {
                $tipo = 'fiscal';
                if (!$coordenadorId) {
                    throw new Exception('Informe quem e o seu coordenador.');
                }
                $chk = $this->db->prepare(
                    "SELECT 1 FROM usuarios WHERE id = :id AND tipo = 'coordenador' AND ativo = 1"
                );
                $chk->execute([':id' => $coordenadorId]);
                if (!$chk->fetch()) {
                    throw new Exception('Coordenador selecionado e invalido.');
                }
                $coordId     = (int)$coordenadorId;
                $indicadoPor = (int)$coordenadorId; // o fiscal pertence ao coordenador informado
            } else {
                $tipo        = 'coordenador';
                $coordId     = null;
                $indicadoPor = (int)$indicador['id']; // admin indicou o coordenador
            }
        } else {
            throw new Exception('Este link de indicacao nao pode cadastrar novos usuarios.');
        }

        $login = trim($dados['login'] ?? '');
        if (empty($dados['nome']) || $login === '' || empty($dados['senha'])) {
            throw new Exception('Nome, usuario/e-mail e senha sao obrigatorios.');
        }
        if (preg_match('/\s/', $login)) {
            throw new Exception('O usuario/e-mail nao pode conter espacos.');
        }
        if (mb_strlen($dados['senha']) < 4) {
            throw new Exception('A senha deve ter ao menos 4 caracteres.');
        }

        // Indicado nunca e supervisao: titulo, zona, secao e endereco obrigatorios
        $dados['tipo'] = $tipo;
        $this->validarTelefoneObrigatorio($dados);
        $this->validarDadosEleitorais($dados);
        $this->validarEnderecoObrigatorio($dados);

        $check = $this->db->prepare('SELECT 1 FROM usuarios WHERE email = :e');
        $check->execute([':e' => $login]);
        if ($check->fetch()) {
            throw new Exception('Este usuario/e-mail ja esta em uso. Escolha outro.');
        }

        $sql = 'INSERT INTO usuarios
                (nome, email, senha, senha_visivel, tipo, delegado_id, telefone,
                 cpf, numero_titulo, zona_eleitoral, secao,
                 cep, logradouro, numero, complemento, bairro, cidade, estado,
                 ativo, indicado_por_id, indicado_em, pesquisa_id)
                VALUES
                (:nome, :email, :senha, :senhav, :tipo, :coord, :tel,
                 :cpf, :titulo, :zona, :secao,
                 :cep, :log, :num, :comp, :bairro, :cidade, :estado,
                 1, :indpor, NOW(), :pesq)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            // Carimbo da rodada, igual ao cadastro pelo painel.
            ':pesq'   => (new Pesquisa())->idAtiva(),
            ':nome'   => trim($dados['nome']),
            ':email'  => $login,
            ':senha'  => password_hash($dados['senha'], PASSWORD_BCRYPT),
            ':senhav' => $dados['senha'],
            ':tipo'   => $tipo,
            ':coord'  => $coordId,
            ':tel'    => $dados['telefone']   ?? null,
            ':cpf'    => $dados['cpf']            ?? null,
            ':titulo' => $dados['numero_titulo']  ?? null,
            ':zona'   => $dados['zona_eleitoral'] ?? null,
            ':secao'  => $dados['secao']          ?? null,
            ':cep'    => $dados['cep']         ?? null,
            ':log'    => $dados['logradouro']  ?? null,
            ':num'    => $dados['numero']      ?? null,
            ':comp'   => $dados['complemento'] ?? null,
            ':bairro' => $dados['bairro']      ?? null,
            ':cidade' => $dados['cidade']      ?? 'Maceio',
            ':estado' => $dados['estado']      ?? 'AL',
            ':indpor' => $indicadoPor,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Lista os usuarios indicados por $indicadorId com indicadores de
     * desempenho (eleitores cadastrados / confirmados / ultima atividade).
     * Conta eleitores do proprio fiscal OU dos fiscais do coordenador.
     */
    public function listarIndicados(int $indicadorId): array
    {
        $sql = "SELECT u.id, u.nome, u.email, u.tipo, u.telefone, u.ativo,
                       u.created_at, u.indicado_em,
                       (SELECT COUNT(*) FROM eleitores e
                          JOIN usuarios f ON f.id = e.lideranca_id
                          WHERE (f.id = u.id OR f.delegado_id = u.id) AND e.ativo = 1) AS qtd_eleitores,
                       (SELECT COUNT(*) FROM eleitores e
                          JOIN usuarios f ON f.id = e.lideranca_id
                          WHERE (f.id = u.id OR f.delegado_id = u.id)
                            AND e.ativo = 1 AND e.status = 'confirmado') AS qtd_confirmados,
                       (SELECT MAX(e.created_at) FROM eleitores e
                          JOIN usuarios f ON f.id = e.lideranca_id
                          WHERE (f.id = u.id OR f.delegado_id = u.id) AND e.ativo = 1) AS ultimo_cadastro
                FROM usuarios u
                WHERE u.indicado_por_id = :id
                ORDER BY qtd_eleitores DESC, u.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $indicadorId]);
        return $stmt->fetchAll();
    }

    /**
     * Ranking de desempenho dos FISCAIS (para relatorio do admin).
     * Opcionalmente restrito a um coordenador.
     */
    public function rankingFiscais(?int $coordenadorId = null): array
    {
        $params = [];
        $sql = "SELECT f.id, f.nome, f.ativo, c.nome AS coordenador_nome,
                       COUNT(e.id) AS qtd,
                       SUM(CASE WHEN e.status='confirmado' THEN 1 ELSE 0 END) AS confirmados,
                       SUM(CASE WHEN e.status='indeciso'   THEN 1 ELSE 0 END) AS indecisos,
                       MAX(e.created_at) AS ultimo_cadastro,
                       (SELECT COUNT(*) FROM eleitores x
                         WHERE x.lideranca_id = f.id AND x.ativo = 0) AS excluidos
                FROM usuarios f
                LEFT JOIN usuarios c ON c.id = f.delegado_id
                LEFT JOIN eleitores e ON e.lideranca_id = f.id AND e.ativo = 1
                WHERE f.tipo = 'fiscal'";
        if ($coordenadorId) {
            $sql .= ' AND f.delegado_id = :cid';
            $params[':cid'] = $coordenadorId;
        }
        $sql .= ' GROUP BY f.id, f.nome, f.ativo, c.nome
                  ORDER BY qtd DESC, confirmados DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Ranking de desempenho dos COORDENADORES (para relatorio do admin).
     * Agrega os eleitores de todos os fiscais de cada coordenador.
     */
    public function rankingCoordenadores(): array
    {
        $sql = "SELECT c.id, c.nome, c.ativo,
                       COUNT(DISTINCT f.id) AS qtd_fiscais,
                       COUNT(e.id) AS qtd,
                       SUM(CASE WHEN e.status='confirmado' THEN 1 ELSE 0 END) AS confirmados
                FROM usuarios c
                LEFT JOIN usuarios f ON f.delegado_id = c.id AND f.tipo = 'fiscal'
                LEFT JOIN eleitores e ON e.lideranca_id = f.id AND e.ativo = 1
                WHERE c.tipo = 'coordenador'
                GROUP BY c.id, c.nome, c.ativo
                ORDER BY qtd DESC, confirmados DESC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Monta a ARVORE de indicacoes (quem indicou quem) a partir de um
     * usuario raiz. Resolve o "pai" de cada no por:
     *   - coordenador: indicado_por_id (supervisao) ou a propria raiz
     *   - fiscal:      indicado_por_id ou delegado_id
     * Cada no traz: id, nome, tipo, email, ativo, indicacao_token,
     * created_at, qtd_eleitores, qtd_confirmados e 'filhos' (recursivo).
     *
     * @param int $raizId  Normalmente o id da supervisao logada.
     */
    public function arvoreIndicacoes(int $raizId): array
    {
        $sql = "SELECT u.id, u.nome, u.tipo, u.email, u.ativo, u.indicado_por_id,
                       u.delegado_id, u.indicacao_token, u.created_at,
                       (SELECT COUNT(*) FROM eleitores e
                          JOIN usuarios f ON f.id = e.lideranca_id
                          WHERE (f.id = u.id OR f.delegado_id = u.id) AND e.ativo = 1) AS qtd_eleitores,
                       (SELECT COUNT(*) FROM eleitores e
                          JOIN usuarios f ON f.id = e.lideranca_id
                          WHERE (f.id = u.id OR f.delegado_id = u.id)
                            AND e.ativo = 1 AND e.status = 'confirmado') AS qtd_confirmados
                FROM usuarios u
                WHERE u.tipo IN ('supervisao','coordenador','fiscal')
                ORDER BY u.tipo, u.nome";
        $rows = $this->db->query($sql)->fetchAll();

        // Indexa por id e prepara estrutura
        $nodes = [];
        foreach ($rows as $r) {
            $r['filhos'] = [];
            $nodes[(int)$r['id']] = $r;
        }

        // Resolve o pai de cada no
        $filhosDe = []; // parentId => [childId,...]
        foreach ($nodes as $id => $n) {
            if ($id === $raizId) continue; // a raiz nao tem pai aqui
            $pai = null;
            if ($n['tipo'] === 'coordenador') {
                $pai = !empty($n['indicado_por_id']) ? (int)$n['indicado_por_id'] : $raizId;
            } elseif ($n['tipo'] === 'fiscal') {
                // Fiscal sempre aninha sob o seu coordenador (delegado_id);
                // se nao houver, usa quem o indicou; por fim, a raiz.
                $pai = !empty($n['delegado_id'])
                    ? (int)$n['delegado_id']
                    : (!empty($n['indicado_por_id']) ? (int)$n['indicado_por_id'] : $raizId);
            } else {
                continue; // outras supervisoes ficam fora da arvore desta raiz
            }
            if (!isset($nodes[$pai])) $pai = $raizId; // pai inexistente -> raiz
            $filhosDe[$pai][] = $id;
        }

        // Constroi recursivamente a partir da raiz
        $construir = function (int $id) use (&$construir, &$nodes, $filhosDe) {
            $node = $nodes[$id];
            foreach ($filhosDe[$id] ?? [] as $cid) {
                $node['filhos'][] = $construir($cid);
            }
            return $node;
        };

        if (!isset($nodes[$raizId])) {
            return [];
        }
        return [$construir($raizId)];
    }

    /**
     * PROGRESSO DOS FISCAIS (relatorio de acompanhamento).
     *
     * Diferente do ranking (que so mostra o total acumulado), aqui o que
     * interessa e o ANDAMENTO dentro de um periodo: quanto cada fiscal
     * cadastrou no periodo, qual a media por dia, ha quantos dias esta
     * parado e quanto falta para a meta.
     *
     * @param int|null $coordenadorId limita a equipe de um coordenador
     * @param string   $ini           data inicial (Y-m-d)
     * @param string   $fim           data final (Y-m-d, inclusiva)
     */
    public function progressoFiscais(?int $coordenadorId, string $ini, string $fim): array
    {
        $ini = $ini . ' 00:00:00'; $fim = $fim . ' 23:59:59';
        $params = [':ini1' => $ini, ':ini2' => $ini, ':ini3' => $ini, ':fim1' => $fim, ':fim2' => $fim, ':fim3' => $fim];
        $sql = "SELECT f.id, f.nome, f.ativo, f.telefone, f.meta,
                       c.nome AS coordenador_nome,
                       COUNT(e.id) AS total,
                       SUM(CASE WHEN e.status='confirmado' THEN 1 ELSE 0 END) AS confirmados,
                       SUM(CASE WHEN e.created_at BETWEEN :ini1 AND :fim1 THEN 1 ELSE 0 END) AS no_periodo,
                       SUM(CASE WHEN e.created_at BETWEEN :ini2 AND :fim2
                                 AND e.status='confirmado' THEN 1 ELSE 0 END) AS conf_periodo,
                       COUNT(DISTINCT CASE WHEN e.created_at BETWEEN :ini3 AND :fim3
                                 THEN DATE(e.created_at) END) AS dias_ativos,
                       MAX(e.created_at) AS ultimo_cadastro,
                       (SELECT COUNT(*) FROM eleitores x
                         WHERE x.lideranca_id = f.id AND x.ativo = 0) AS excluidos
                FROM usuarios f
                LEFT JOIN usuarios c ON c.id = f.delegado_id
                LEFT JOIN eleitores e ON e.lideranca_id = f.id AND e.ativo = 1
                WHERE f.tipo = 'fiscal'";
        if ($coordenadorId) {
            $sql .= ' AND f.delegado_id = :cid';
            $params[':cid'] = $coordenadorId;
        }
        $sql .= ' GROUP BY f.id, f.nome, f.ativo, f.telefone, f.meta, c.nome
                  ORDER BY no_periodo DESC, total DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Cadastros por DIA no periodo (linha do tempo da equipe inteira).
     * Devolve ['2026-09-01' => 37, ...] apenas com os dias que tiveram
     * cadastro; a view completa os buracos com zero.
     */
    public function progressoPorDia(?int $coordenadorId, string $ini, string $fim): array
    {
        $params = [':ini' => $ini . ' 00:00:00', ':fim' => $fim . ' 23:59:59'];
        $sql = "SELECT DATE(e.created_at) AS dia, COUNT(*) AS qtd
                FROM eleitores e
                INNER JOIN usuarios f ON f.id = e.lideranca_id AND f.tipo = 'fiscal'
                WHERE e.ativo = 1 AND e.created_at BETWEEN :ini AND :fim";
        if ($coordenadorId) {
            $sql .= ' AND f.delegado_id = :cid';
            $params[':cid'] = $coordenadorId;
        }
        $sql .= ' GROUP BY DATE(e.created_at) ORDER BY dia';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $out = [];
        foreach ($stmt->fetchAll() as $l) { $out[$l['dia']] = (int)$l['qtd']; }
        return $out;
    }

    /**
     * Cadastros por dia POR FISCAL, para desenhar a mini-barra (sparkline)
     * de cada linha do relatorio. Devolve [fiscal_id => ['dia' => qtd]].
     */
    public function progressoPorDiaFiscal(?int $coordenadorId, string $ini, string $fim): array
    {
        $params = [':ini' => $ini . ' 00:00:00', ':fim' => $fim . ' 23:59:59'];
        $sql = "SELECT e.lideranca_id AS fid, DATE(e.created_at) AS dia, COUNT(*) AS qtd
                FROM eleitores e
                INNER JOIN usuarios f ON f.id = e.lideranca_id AND f.tipo = 'fiscal'
                WHERE e.ativo = 1 AND e.created_at BETWEEN :ini AND :fim";
        if ($coordenadorId) {
            $sql .= ' AND f.delegado_id = :cid';
            $params[':cid'] = $coordenadorId;
        }
        $sql .= ' GROUP BY e.lideranca_id, DATE(e.created_at)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $out = [];
        foreach ($stmt->fetchAll() as $l) { $out[(int)$l['fid']][$l['dia']] = (int)$l['qtd']; }
        return $out;
    }

    /** Grava a meta de cadastros de um fiscal (0 = sem meta). */
    public function definirMeta(int $fiscalId, int $meta): void
    {
        $stmt = $this->db->prepare('UPDATE usuarios SET meta = :m WHERE id = :id AND tipo = "fiscal"');
        $stmt->execute([':m' => max(0, $meta), ':id' => $fiscalId]);
    }

    /** Grava a MESMA meta para todos os fiscais (de um coordenador ou de todos). */
    public function definirMetaGeral(int $meta, ?int $coordenadorId = null): int
    {
        $sql = 'UPDATE usuarios SET meta = :m WHERE tipo = "fiscal"';
        $params = [':m' => max(0, $meta)];
        if ($coordenadorId) { $sql .= ' AND delegado_id = :cid'; $params[':cid'] = $coordenadorId; }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

}
