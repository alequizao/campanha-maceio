<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/models/Eleitor.php
 * --------------------------------------------------------------
 * Gerencia eleitores e aplica as regras de negocio:
 *  - Maximo de LIMITE_ELEITORES_LIDERANCA eleitores ATIVOS por fiscal
 *  - Titulo de eleitor unico
 *  - Hierarquia de visualizacao por tipo de usuario
 *
 * EXCLUSAO (desde a v2.5) - LEIA ANTES DE MEXER
 * Eleitor NUNCA e apagado. Excluir significa ativo = 0 e, a partir dai:
 *   - some de todas as listas de trabalho, relatorios e contagens;
 *   - NAO ocupa vaga no limite do fiscal;
 *   - continua no sistema, visivel na tela de Excluidos, com motivo, autor,
 *     data e a rodada de pesquisa em que saiu - e a prova do trabalho feito;
 *   - pode ser EDITADO e REMANEJADO de um fiscal para outro;
 *   - NAO pode ser recadastrado (o titulo continua ocupado e, se o motivo
 *     foi definitivo, a pessoa entra na lista de bloqueio);
 *   - so a supervisao / master pode REATIVAR.
 * O metodo remover() foi mantido apenas por compatibilidade e nao deve ser
 * usado pelas telas: quem exclui e o excluir().
 * --------------------------------------------------------------
 */

class Eleitor
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Grava uma linha no livro de registro do eleitor.
     * Guarda os nomes por extenso (snapshot) de proposito: a linha precisa
     * continuar legivel mesmo que o eleitor, o fiscal ou a rodada mudem.
     */
    private function registrarHistorico(array $dados): void
    {
        $st = $this->db->prepare(
            'INSERT INTO eleitores_historico
               (eleitor_id, eleitor_nome, eleitor_telefone, eleitor_titulo, evento,
                motivo, detalhe, fiscal_origem_id, fiscal_origem_nome,
                fiscal_destino_id, fiscal_destino_nome, pesquisa_id, pesquisa_numero,
                usuario_id, usuario_nome)
             VALUES (:eid, :enome, :etel, :etit, :ev, :mot, :det, :foid, :fonome,
                     :fdid, :fdnome, :pid, :pnum, :uid, :unome)'
        );
        $st->execute([
            ':eid'    => $dados['eleitor_id']          ?? null,
            ':enome'  => mb_substr((string)($dados['eleitor_nome'] ?? ''), 0, 150),
            ':etel'   => $dados['eleitor_telefone']    ?? null,
            ':etit'   => $dados['eleitor_titulo']      ?? null,
            ':ev'     => $dados['evento'],
            ':mot'    => $dados['motivo']              ?? null,
            ':det'    => isset($dados['detalhe']) ? mb_substr((string)$dados['detalhe'], 0, 255) : null,
            ':foid'   => $dados['fiscal_origem_id']    ?? null,
            ':fonome' => $dados['fiscal_origem_nome']  ?? null,
            ':fdid'   => $dados['fiscal_destino_id']   ?? null,
            ':fdnome' => $dados['fiscal_destino_nome'] ?? null,
            ':pid'    => $dados['pesquisa_id']         ?? null,
            ':pnum'   => $dados['pesquisa_numero']     ?? null,
            ':uid'    => $dados['usuario_id']          ?? null,
            ':unome'  => $dados['usuario_nome']        ?? null,
        ]);
    }

    /** Nome de um usuario pelo id (para o snapshot do historico). */
    private function nomeUsuario(?int $id): ?string
    {
        if (!$id) return null;
        $st = $this->db->prepare('SELECT nome FROM usuarios WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->fetchColumn() ?: null;
    }

    /**
     * Quantos eleitores ATIVOS o fiscal tem hoje.
     * Excluido nao entra na conta - essa e a regra do limite de 25.
     */
    public function contarAtivosDoFiscal(int $fiscalId): int
    {
        $st = $this->db->prepare(
            'SELECT COUNT(*) FROM eleitores WHERE lideranca_id = :id AND ativo = 1'
        );
        $st->execute([':id' => $fiscalId]);
        return (int)$st->fetchColumn();
    }

    /**
     * Constroi clausulas WHERE + parametros + flags de JOIN necessario.
     * Retorna [where, params, ['l'=>bool, 'b'=>bool]].
     *  l = JOIN usuarios l (necessario para filtro delegado_id / hierarquia delegado)
     *  b = LEFT JOIN bairros b (necessario para filtro regiao_id)
     */
    /** "zona-secao" efetiva do eleitor (secao agregada vota na urna da principal). */
    private const SQL_CHAVE_SECAO = "CONCAT(CAST(e.zona_eleitoral AS UNSIGNED), '-', COALESCE(
        (SELECT ag.principal FROM apuracao_agregadas ag
          WHERE ag.zona = CAST(e.zona_eleitoral AS UNSIGNED) AND ag.secao = CAST(e.secao AS UNSIGNED)),
        CAST(e.secao AS UNSIGNED)))";

    /** Cadastrados ativos da CAMPANHA por secao efetiva + votos da apuracao (balanco da secao). */
    private const SQL_BALANCO_SECOES = "(SELECT g.zona, g.secao, g.cad, a.v6, a.v7, a.taxa
        FROM (SELECT CAST(e.zona_eleitoral AS UNSIGNED) zona, COALESCE(ag.principal, CAST(e.secao AS UNSIGNED)) secao, COUNT(*) cad
                FROM eleitores e
                LEFT JOIN apuracao_agregadas ag ON ag.zona = CAST(e.zona_eleitoral AS UNSIGNED) AND ag.secao = CAST(e.secao AS UNSIGNED)
               WHERE e.ativo = 1 GROUP BY 1, 2) g
        LEFT JOIN (SELECT f.zona, f.secao, f.votos_cand v6, s.votos_cand v7, f.comparecimento / NULLIF(f.aptos, 0) taxa
                     FROM apuracao_secoes f JOIN apuracao_secoes s ON s.cargo = 7 AND s.zona = f.zona AND s.secao = f.secao
                    WHERE f.cargo = 6) a ON a.zona = g.zona AND a.secao = g.secao)";

    private ?array $cacheChavesApur = [];

    /**
     * Chaves "zona-secao" das secoes que casam com a opcao do filtro "Apuracao da secao":
     *   baixa6 / baixa7   : cobertura (min(votos,cad)/cad) abaixo de 50 % - Samyra / Andre
     *   excesso6 / excesso7: votos acima dos cadastrados da campanha na secao
     *   pendente          : secao ainda sem boletim de urna no TSE
     * Devolve null se a opcao for desconhecida.
     */
    private function chavesSecoesApuracao(string $op): ?array
    {
        if (isset($this->cacheChavesApur[$op])) return $this->cacheChavesApur[$op];
        $cond = [
            'baixa6'   => 'b.v6 IS NOT NULL AND LEAST(b.v6, b.cad) / b.cad < 0.5',
            'baixa7'   => 'b.v7 IS NOT NULL AND LEAST(b.v7, b.cad) / b.cad < 0.5',
            'excesso6' => 'b.v6 > b.cad',
            'excesso7' => 'b.v7 > b.cad',
        ];
        try {
            if ($op === 'pendente') {
                $rows = $this->db->query("SELECT CONCAT(zona, '-', secao) FROM apuracao_pendentes")->fetchAll(PDO::FETCH_COLUMN);
            } elseif (isset($cond[$op])) {
                $rows = $this->db->query("SELECT CONCAT(b.zona, '-', b.secao) FROM " . self::SQL_BALANCO_SECOES . " b WHERE " . $cond[$op])->fetchAll(PDO::FETCH_COLUMN);
            } else {
                return null;
            }
        } catch (Throwable $e) {
            error_log('apuracao filtro: ' . $e->getMessage());
            return [];
        }
        return $this->cacheChavesApur[$op] = array_map('strval', $rows);
    }

    /**
     * Balanco da APURACAO da secao de cada eleitor da pagina (para o selo).
     * Devolve [eleitor_id => ['cad','v6','v7','taxa','pendente','tem']]. E da SECAO: todos da mesma secao
     * recebem o mesmo numero; nao diz nada sobre o voto da pessoa.
     */
    public function balancoDasSecoes(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) return [];
        try {
            $sql = "SELECT e.id, b.cad, b.v6, b.v7, b.taxa, (pp.zona IS NOT NULL) pendente
                    FROM eleitores e
                    LEFT JOIN apuracao_agregadas ag ON ag.zona = CAST(e.zona_eleitoral AS UNSIGNED) AND ag.secao = CAST(e.secao AS UNSIGNED)
                    LEFT JOIN " . self::SQL_BALANCO_SECOES . " b
                           ON b.zona = CAST(e.zona_eleitoral AS UNSIGNED) AND b.secao = COALESCE(ag.principal, CAST(e.secao AS UNSIGNED))
                    LEFT JOIN apuracao_pendentes pp ON pp.zona = CAST(e.zona_eleitoral AS UNSIGNED) AND pp.secao = COALESCE(ag.principal, CAST(e.secao AS UNSIGNED))
                    WHERE e.id IN (" . implode(',', $ids) . ")";
            $out = [];
            foreach ($this->db->query($sql)->fetchAll() as $r) {
                $out[(int)$r['id']] = ['cad' => (int)$r['cad'], 'v6' => $r['v6'] === null ? null : (int)$r['v6'], 'v7' => $r['v7'] === null ? null : (int)$r['v7'],
                    'taxa' => (float)$r['taxa'], 'pendente' => (bool)$r['pendente'], 'tem' => $r['v6'] !== null];
            }
            return $out;
        } catch (Throwable $e) {
            error_log('apuracao selo: ' . $e->getMessage());
            return [];
        }
    }

    private function montarFiltros(array $usuarioLogado, array $filtros): array
    {
        $params = [];
        $where  = ['1=1'];
        $needL  = false;
        $needB  = false;

        // REGRA GERAL: excluido nao aparece em lugar nenhum, a menos que a tela
        // peca explicitamente. 'ativo' aceita 1 (padrao), 0 (so excluidos) ou
        // 'todos'. Como as telas de Excluidos e os relatorios de exclusao usam
        // este mesmo montarFiltros, a regra fica em um lugar so.
        $ativo = $filtros['ativo'] ?? 1;
        if ($ativo !== 'todos') {
            $where[] = 'e.ativo = :fativo';
            $params[':fativo'] = (int)$ativo;
        }
        if (!empty($filtros['motivo_saida'])) {
            $where[] = 'e.motivo_saida = :fmotivo';
            $params[':fmotivo'] = $filtros['motivo_saida'];
        }
        if (!empty($filtros['pesquisa_id'])) {
            $where[] = 'e.pesquisa_id = :fpesq';
            $params[':fpesq'] = (int)$filtros['pesquisa_id'];
        }
        if (!empty($filtros['excluido_pesquisa_id'])) {
            $where[] = 'e.excluido_pesquisa_id = :fpesqx';
            $params[':fpesqx'] = (int)$filtros['excluido_pesquisa_id'];
        }
        if (isset($filtros['bloqueado']) && $filtros['bloqueado'] !== '') {
            $where[] = 'e.bloqueado = :fbloq';
            $params[':fbloq'] = (int)$filtros['bloqueado'];
        }

        if ($usuarioLogado['tipo'] === 'coordenador') {
            $where[] = 'l.delegado_id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
            $needL = true;
        } elseif ($usuarioLogado['tipo'] === 'fiscal') {
            $where[] = 'e.lideranca_id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        }

        if (!empty($filtros['nome'])) {
            $where[] = 'e.nome LIKE :nome';
            $params[':nome'] = '%' . $filtros['nome'] . '%';
        }
        if (!empty($filtros['bairro'])) {
            $where[] = 'e.bairro = :bairro';
            $params[':bairro'] = $filtros['bairro'];
        }
        if (!empty($filtros['cidade'])) {
            $where[] = 'e.cidade = :cidade';
            $params[':cidade'] = $filtros['cidade'];
        }
        if (!empty($filtros['zona'])) {
            $where[] = 'CAST(e.zona_eleitoral AS UNSIGNED) = :zona';
            $params[':zona'] = (int)$filtros['zona'];
        }
        if (!empty($filtros['secao'])) {
            $where[] = 'CAST(e.secao AS UNSIGNED) = :sec';
            $params[':sec'] = (int)$filtros['secao'];
        }
        if (!empty($filtros['lideranca_id'])) {
            $where[] = 'e.lideranca_id = :lid';
            $params[':lid'] = (int)$filtros['lideranca_id'];
        }
        if (!empty($filtros['delegado_id'])) {
            $where[] = 'l.delegado_id = :did';
            $params[':did'] = (int)$filtros['delegado_id'];
            $needL = true;
        }
        if (!empty($filtros['status'])) {
            $where[] = 'e.status = :status';
            $params[':status'] = $filtros['status'];
        }
        if (!empty($filtros['regiao_id'])) {
            $where[] = 'b.regiao_id = :reg';
            $params[':reg'] = (int)$filtros['regiao_id'];
            $needB = true;
        }
        /* ALERTAS DA PRE-CONFERENCIA (sem consultar o site do TSE).
           Tudo aqui sai da base oficial de secoes ja importada (tse_secoes):
             'secao'       -> a zona/secao do cadastro NAO existe no TSE;
             'fora_maceio' -> a zona/secao existe, mas e de outro municipio;
             'titulo'      -> numero do titulo matematicamente impossivel.
           O 'titulo' nao da para calcular em SQL (o digito verificador e
           calculado em PHP), entao ele chega aqui como lista de ids. */
        if (!empty($filtros['alerta'])) {
            $a = (string)$filtros['alerta'];
            $existe = 'SELECT 1 FROM tse_secoes ts
                        WHERE ts.nr_zona  = CAST(e.zona_eleitoral AS UNSIGNED)
                          AND ts.nr_secao = CAST(e.secao AS UNSIGNED)';
            if ($a === 'secao') {
                $where[] = "NOT EXISTS ($existe)";
            } elseif ($a === 'fora_maceio') {
                $where[] = "EXISTS ($existe AND ts.nm_municipio <> :fmun)";
                $params[':fmun'] = 'MACEIÓ';
            }
        }
        if (isset($filtros['ids'])) {
            $ids = array_map('intval', (array)$filtros['ids']);
            $where[] = $ids ? ('e.id IN (' . implode(',', $ids) . ')') : '1=0';
        }

        // Biometria: 'falta' (pendente), 'ok' (feita) ou 'nao_informado'.
        if (!empty($filtros['bio'])) {
            $b = (string)$filtros['bio'];
            if ($b === 'nao_informado') {
                $where[] = 'e.tse_biometria IS NULL';
            } elseif (isset(situacoes_biometria()[$b])) {
                $where[] = 'e.tse_biometria = :fbio';
                $params[':fbio'] = $b;
            }
        }

        // Conferencia no TSE: 'pendente' (nunca consultado), 'conferidos'
        // (qualquer resultado), 'problemas' (so o que precisa de acao) ou o
        // codigo de um resultado especifico.
        if (!empty($filtros['tse'])) {
            $t = (string)$filtros['tse'];
            if ($t === 'pendente') {
                $where[] = 'e.tse_situacao IS NULL';
            } elseif ($t === 'conferidos') {
                $where[] = 'e.tse_situacao IS NOT NULL';
            } elseif ($t === 'problemas') {
                $ruins = array_keys(array_filter(situacoes_tse(), fn($s) => !empty($s['problema'])));
                $in    = [];
                foreach (array_values($ruins) as $i => $cod) {
                    $in[] = ":tsep$i";
                    $params[":tsep$i"] = $cod;
                }
                $where[] = 'e.tse_situacao IN (' . implode(',', $in) . ')';
            } elseif (isset(situacoes_tse()[$t])) {
                $where[] = 'e.tse_situacao = :ftse';
                $params[':ftse'] = $t;
            }
        }

        // Balanco da APURACAO da secao do eleitor (selo + filtro). E da SECAO, nunca do eleitor.
        if (!empty($filtros['apur'])) {
            $chaves = $this->chavesSecoesApuracao((string)$filtros['apur']);
            if ($chaves === null) {
                // opcao desconhecida: ignora
            } elseif (!$chaves) {
                $where[] = '1=0';
            } else {
                $in = [];
                foreach ($chaves as $i => $k) { $in[] = ":apk$i"; $params[":apk$i"] = $k; }
                $where[] = self::SQL_CHAVE_SECAO . ' IN (' . implode(',', $in) . ')';
            }
        }

        if (isset($filtros['estadual']) && $filtros['estadual'] !== '') {
            $where[] = 'e.estadual = :est';
            $params[':est'] = (int)$filtros['estadual'];
        }
        if (isset($filtros['federal']) && $filtros['federal'] !== '') {
            $where[] = 'e.federal = :fed';
            $params[':fed'] = (int)$filtros['federal'];
        }

        return [implode(' AND ', $where), $params, ['l' => $needL, 'b' => $needB]];
    }

    /**
     * Lista eleitores SEM paginacao (mantido para relatorios/CSV).
     * Para a tela de listagem, prefira listarPaginado().
     */
    public function listar(array $usuarioLogado, array $filtros = []): array
    {
        [$where, $params] = $this->montarFiltros($usuarioLogado, $filtros);

        // Para relatorios/CSV mantemos os JOINs por completude (nome do fiscal/delegado/regiao)
        $sql = "SELECT e.*,
                       l.nome AS lideranca_nome,
                       c.nome AS delegado_nome,
                       l.delegado_id,
                       p.numero  AS pesquisa_numero,
                       px.numero AS excluido_pesquisa_numero,
                       ex.nome   AS excluido_por_nome
                FROM eleitores e
                INNER JOIN usuarios l ON l.id = e.lideranca_id
                LEFT JOIN usuarios c  ON c.id = l.delegado_id
                LEFT JOIN usuarios ex ON ex.id = e.excluido_por
                LEFT JOIN pesquisas p  ON p.id  = e.pesquisa_id
                LEFT JOIN pesquisas px ON px.id = e.excluido_pesquisa_id
                LEFT JOIN bairros  b  ON b.nome = e.bairro AND b.cidade = e.cidade
                WHERE $where
                ORDER BY e.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * LOTE (bloco) de eleitores para a ficha completa.
     *
     * Por que existe: a base tem milhares de cadastros e a ficha completa
     * mostra TODAS as colunas. Carregar tudo de uma vez estoura a memoria do
     * PHP e trava o navegador de quem abre a tela. Aqui a leitura e sempre em
     * blocos pequenos, usando "keyset" (id menor que o ultimo lido) em vez de
     * OFFSET - o banco nao precisa pular linha por linha, entao o milesimo
     * bloco custa o mesmo que o primeiro.
     *
     * @param int $antesDoId 0 = comeco da lista; senao continua abaixo desse id.
     */
    public function listarLote(array $usuarioLogado, array $filtros, int $antesDoId = 0, int $limite = 200): array
    {
        [$where, $params] = $this->montarFiltros($usuarioLogado, $filtros);
        $limite = max(1, min(1000, $limite));

        if ($antesDoId > 0) {
            $where .= ' AND e.id < :antes';
            $params[':antes'] = $antesDoId;
        }

        $sql = "SELECT e.*,
                       l.nome AS lideranca_nome,
                       c.nome AS delegado_nome,
                       p.numero  AS pesquisa_numero,
                       px.numero AS excluido_pesquisa_numero,
                       ex.nome   AS excluido_por_nome,
                       tc.nome   AS tse_conferido_por_nome,
                       ts.nm_municipio    AS tse_municipio,
                       ts.nm_local_votacao AS tse_local_oficial
                FROM eleitores e
                LEFT JOIN tse_secoes ts ON ts.nr_zona  = CAST(e.zona_eleitoral AS UNSIGNED)
                                       AND ts.nr_secao = CAST(e.secao AS UNSIGNED)
                INNER JOIN usuarios l ON l.id = e.lideranca_id
                LEFT JOIN usuarios c  ON c.id = l.delegado_id
                LEFT JOIN usuarios ex ON ex.id = e.excluido_por
                LEFT JOIN usuarios tc ON tc.id = e.tse_conferido_por
                LEFT JOIN pesquisas p  ON p.id  = e.pesquisa_id
                LEFT JOIN pesquisas px ON px.id = e.excluido_pesquisa_id
                LEFT JOIN bairros  b  ON b.nome = e.bairro AND b.cidade = e.cidade
                WHERE $where
                ORDER BY e.id DESC
                LIMIT $limite";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * PRE-CONFERENCIA: ids dos cadastros cujo NUMERO DO TITULO e impossivel.
     *
     * O digito verificador do titulo e calculado em PHP (o MySQL nao faz),
     * entao a varredura le so id + numero - duas colunas, sem JOIN - e
     * devolve a lista de ids para o filtro. Em ~5 mil cadastros isso custa
     * centesimos de segundo e evita a equipe consultar no TSE um numero que
     * ja se sabe estar errado.
     */
    public function idsComTituloInvalido(array $usuarioLogado, array $filtros): array
    {
        $base = $filtros;
        unset($base['alerta'], $base['ids']);
        [$where, $params, $need] = $this->montarFiltros($usuarioLogado, $base);
        $joinL = $need['l'] ? 'INNER JOIN usuarios l ON l.id = e.lideranca_id' : '';
        $joinB = $need['b'] ? 'LEFT JOIN bairros b ON b.nome = e.bairro AND b.cidade = e.cidade' : '';

        $stmt = $this->db->prepare("SELECT e.id, e.numero_titulo FROM eleitores e $joinL $joinB WHERE $where");
        $stmt->execute($params);

        $ids = [];
        while ($r = $stmt->fetch()) {
            if (!checar_titulo_eleitoral($r['numero_titulo'])['valido']) {
                $ids[] = (int)$r['id'];
            }
        }
        return $ids;
    }

    /**
     * Percorre TODOS os eleitores do filtro sem nunca segurar a base inteira
     * na memoria: le de bloco em bloco e devolve linha a linha (generator).
     * E o que permite exportar milhares de cadastros em CSV/Excel num
     * servidor pequeno - o pico de memoria e o de UM bloco.
     */
    public function percorrer(array $usuarioLogado, array $filtros, int $tamanhoBloco = 500): Generator
    {
        $ultimoId = 0;
        do {
            $bloco = $this->listarLote($usuarioLogado, $filtros, $ultimoId, $tamanhoBloco);
            foreach ($bloco as $e) {
                $ultimoId = (int)$e['id'];
                yield $e;
            }
        } while (count($bloco) === $tamanhoBloco);
    }

    /**
     * CONFERENCIA NO TSE: grava o que a equipe encontrou ao consultar o
     * numero do titulo no site do TSE. Situacao vazia volta o cadastro para
     * "pendente" (desfaz a marcacao, quando alguem clicou errado).
     */
    public function marcarConferenciaTse(int $id, array $usuarioLogado, ?string $situacao, ?string $observacao = null): array
    {
        $situacao = $situacao !== null && $situacao !== '' ? $situacao : null;
        if ($situacao !== null && !isset(situacoes_tse()[$situacao])) {
            throw new Exception('Resultado de conferencia invalido.');
        }

        // Respeita a hierarquia: ninguem marca eleitor que nao pode enxergar.
        if (!$this->buscarPorId($id, $usuarioLogado)) {
            throw new Exception('Eleitor nao encontrado ou sem permissao.');
        }

        if ($situacao === null) {
            // Desfazer: volta para "pendente" e limpa o rastro da marcacao.
            $this->db->prepare(
                'UPDATE eleitores
                    SET tse_situacao = NULL, tse_observacao = NULL,
                        tse_conferido_em = NULL, tse_conferido_por = NULL
                  WHERE id = :id'
            )->execute([':id' => $id]);
        } else {
            $this->db->prepare(
                'UPDATE eleitores
                    SET tse_situacao = :sit, tse_observacao = :obs,
                        tse_conferido_em = NOW(), tse_conferido_por = :uid
                  WHERE id = :id'
            )->execute([
                ':sit' => $situacao,
                ':obs' => ($observacao !== null && $observacao !== '') ? mb_substr($observacao, 0, 255) : null,
                ':uid' => (int)($usuarioLogado['id'] ?? 0) ?: null,
                ':id'  => $id,
            ]);
        }

        $st = $this->db->prepare(
            'SELECT e.tse_situacao, e.tse_conferido_em, e.tse_observacao, u.nome AS tse_conferido_por_nome
               FROM eleitores e
               LEFT JOIN usuarios u ON u.id = e.tse_conferido_por
              WHERE e.id = :id LIMIT 1'
        );
        $st->execute([':id' => $id]);
        return $st->fetch() ?: [];
    }

    /**
     * FILA DE CONFERENCIA NO TSE (usada pela API de automacao).
     *
     * Devolve os proximos cadastros que ainda ninguem conferiu, com o
     * minimo necessario para a consulta - id, nome, titulo, zona, secao.
     * Sem telefone, sem endereco: quem consulta um titulo nao precisa
     * disso, e dado que nao sai do sistema nao vaza.
     *
     * Cadastro com numero de titulo impossivel fica FORA da fila: nao
     * adianta consultar o que ja se sabe estar errado - esse vai para a
     * lista de correcao, nao para a de consulta.
     */
    public function filaConferenciaTse(array $usuarioLogado, int $limite = 25): array
    {
        $limite = max(1, min(200, $limite));

        [$where, $params] = $this->montarFiltros($usuarioLogado, ['ativo' => 1, 'tse' => 'pendente']);

        // Pede com folga porque parte do lote cai fora na checagem do
        // digito verificador, que so o PHP sabe fazer.
        $sql = "SELECT e.id, e.nome, e.numero_titulo, e.zona_eleitoral, e.secao
                FROM eleitores e
                INNER JOIN usuarios l ON l.id = e.lideranca_id
                WHERE $where AND e.numero_titulo IS NOT NULL AND e.numero_titulo <> ''
                ORDER BY e.id
                LIMIT " . ($limite * 3);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $out = [];
        foreach ($stmt->fetchAll() as $r) {
            if (!checar_titulo_eleitoral($r['numero_titulo'])['valido']) continue;
            $out[] = [
                'id'      => (int)$r['id'],
                'nome'    => $r['nome'],
                'titulo'  => preg_replace('/\D+/', '', (string)$r['numero_titulo']),
                'zona'    => $r['zona_eleitoral'],
                'secao'   => $r['secao'],
            ];
            if (count($out) >= $limite) break;
        }
        return $out;
    }

    /**
     * BIOMETRIA: anota se a pessoa ainda precisa fazer a coleta biometrica.
     * Independente da situacao do titulo - marcar aqui nunca mexe no
     * resultado da conferencia, e vice-versa. Valor vazio limpa a marcacao.
     */
    public function marcarBiometria(int $id, array $usuarioLogado, ?string $valor): array
    {
        $valor = ($valor !== null && $valor !== '') ? $valor : null;
        if ($valor !== null && !isset(situacoes_biometria()[$valor])) {
            throw new Exception('Situacao de biometria invalida.');
        }
        if (!$this->buscarPorId($id, $usuarioLogado)) {
            throw new Exception('Eleitor nao encontrado ou sem permissao.');
        }

        $this->db->prepare(
            'UPDATE eleitores
                SET tse_biometria = :b,
                    tse_biometria_em = ' . ($valor === null ? 'NULL' : 'NOW()') . '
              WHERE id = :id'
        )->execute([':b' => $valor, ':id' => $id]);

        return ['tse_biometria' => $valor, 'rotulo' => rotulo_biometria($valor)];
    }

    /** Quantos cadastros estao com biometria pendente dentro do filtro. */
    public function contarBiometriaPendente(array $usuarioLogado, array $filtros): int
    {
        $f = $filtros;
        unset($f['tse'], $f['alerta'], $f['ids'], $f['bio']);
        return $this->contar($usuarioLogado, $f + ['bio' => 'falta']);
    }

    /**
     * Estado da conferencia de um punhado de cadastros (os que estao na tela
     * de alguem). Consulta magra de proposito - roda de tempos em tempos, em
     * varias maquinas ao mesmo tempo, entao le so as colunas da conferencia.
     * A hierarquia continua valendo: o WHERE do perfil e aplicado junto.
     */
    public function estadoConferenciaTse(array $ids, array $usuarioLogado): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) return [];

        [$where, $params, $need] = $this->montarFiltros($usuarioLogado, ['ativo' => 'todos']);
        $joinL = $need['l'] ? 'INNER JOIN usuarios l ON l.id = e.lideranca_id' : '';
        $in    = implode(',', $ids);

        $sql = "SELECT e.id, e.tse_situacao, e.tse_conferido_em, e.tse_observacao,
                       e.tse_biometria,
                       u.nome AS tse_conferido_por_nome
                FROM eleitores e
                $joinL
                LEFT JOIN usuarios u ON u.id = e.tse_conferido_por
                WHERE $where AND e.id IN ($in)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $out = [];
        foreach ($stmt->fetchAll() as $r) {
            $out[(int)$r['id']] = [
                's'      => $r['tse_situacao'],
                'rotulo' => rotulo_tse($r['tse_situacao']),
                'em'     => $r['tse_conferido_em'] ? date('d/m/Y H:i', strtotime($r['tse_conferido_em'])) : '',
                'por'    => $r['tse_conferido_por_nome'] ?? '',
                'obs'    => $r['tse_observacao'] ?? '',
                'bio'    => $r['tse_biometria'],
                'bio_rotulo' => rotulo_biometria($r['tse_biometria']),
            ];
        }
        return $out;
    }

    /**
     * Placar da conferencia no TSE dentro do filtro atual: quantos ja foram
     * consultados, quantos faltam e quantos vieram com problema. Uma consulta
     * agregada, sem trazer linha nenhuma para o PHP.
     */
    public function resumoConferenciaTse(array $usuarioLogado, array $filtros): array
    {
        /* O placar mede JUSTAMENTE a conferencia, entao ele nao pode ser
           calculado dentro do proprio filtro de conferencia: com o atalho
           "Falta conferir" ligado, "ja conferidos" daria zero para sempre e
           marcar um cadastro nao mudaria nada na tela. Os demais filtros
           (fiscal, regiao, bairro...) continuam valendo - a pessoa quer o
           andamento DA equipe dela. */
        unset($filtros['tse'], $filtros['alerta'], $filtros['ids']);

        [$where, $params, $need] = $this->montarFiltros($usuarioLogado, $filtros);
        $joinL = $need['l'] ? 'INNER JOIN usuarios l ON l.id = e.lideranca_id' : '';
        $joinB = $need['b'] ? 'LEFT JOIN bairros b ON b.nome = e.bairro AND b.cidade = e.cidade' : '';

        $sql = "SELECT e.tse_situacao AS sit, COUNT(*) AS qtd
                FROM eleitores e $joinL $joinB
                WHERE $where
                GROUP BY e.tse_situacao";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $out = ['total' => 0, 'pendente' => 0, 'conferidos' => 0, 'problemas' => 0, 'por_situacao' => []];
        foreach ($stmt->fetchAll() as $r) {
            $qtd = (int)$r['qtd'];
            $out['total'] += $qtd;
            if ($r['sit'] === null || $r['sit'] === '') {
                $out['pendente'] += $qtd;
                continue;
            }
            $out['conferidos'] += $qtd;
            $out['por_situacao'][$r['sit']] = $qtd;
            if (tse_e_problema($r['sit'])) $out['problemas'] += $qtd;
        }
        return $out;
    }

    /** Conta eleitores aplicando os mesmos filtros, com JOINs minimos. */
    public function contar(array $usuarioLogado, array $filtros = []): int
    {
        [$where, $params, $need] = $this->montarFiltros($usuarioLogado, $filtros);
        $joinL = $need['l'] ? 'INNER JOIN usuarios l ON l.id = e.lideranca_id' : '';
        $joinB = $need['b'] ? 'LEFT JOIN bairros b ON b.nome = e.bairro AND b.cidade = e.cidade' : '';

        $sql = "SELECT COUNT(*) AS total
                FROM eleitores e
                $joinL
                $joinB
                WHERE $where";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetch()['total'];
    }

    /**
     * Versao paginada de listar().
     * Retorna ['itens','total','pagina','por_pagina','total_paginas'].
     */
    public function listarPaginado(array $usuarioLogado, array $filtros, int $pagina, int $porPagina): array
    {
        $pagina    = max(1, $pagina);
        $porPagina = max(1, min(500, $porPagina));
        $total     = $this->contar($usuarioLogado, $filtros);
        $totPag    = (int)max(1, ceil($total / $porPagina));
        if ($pagina > $totPag) $pagina = $totPag;
        $offset    = ($pagina - 1) * $porPagina;

        [$where, $params, $need] = $this->montarFiltros($usuarioLogado, $filtros);

        // Estrategia: 1) buscar APENAS os IDs da pagina via subquery enxuta
        //             (sem JOINs caros, usa idx_created), 2) hidratar com JOINs.
        $joinL = $need['l'] ? 'INNER JOIN usuarios l ON l.id = e.lideranca_id' : '';
        $joinB = $need['b'] ? 'LEFT JOIN bairros b ON b.nome = e.bairro AND b.cidade = e.cidade' : '';

        $sqlIds = "SELECT e.id
                   FROM eleitores e
                   $joinL
                   $joinB
                   WHERE $where
                   ORDER BY e.created_at DESC
                   LIMIT $porPagina OFFSET $offset";
        $stmt = $this->db->prepare($sqlIds);
        $stmt->execute($params);
        $ids = array_column($stmt->fetchAll(), 'id');

        if (empty($ids)) {
            return [
                'itens'         => [],
                'total'         => $total,
                'pagina'        => $pagina,
                'por_pagina'    => $porPagina,
                'total_paginas' => $totPag,
            ];
        }

        $in = implode(',', array_map('intval', $ids));
        $sql = "SELECT e.*,
                       l.nome AS lideranca_nome,
                       c.nome AS delegado_nome,
                       l.delegado_id,
                       p.numero  AS pesquisa_numero,
                       px.numero AS excluido_pesquisa_numero,
                       ex.nome   AS excluido_por_nome
                FROM eleitores e
                INNER JOIN usuarios l ON l.id = e.lideranca_id
                LEFT JOIN usuarios c  ON c.id = l.delegado_id
                LEFT JOIN usuarios ex ON ex.id = e.excluido_por
                LEFT JOIN pesquisas p  ON p.id  = e.pesquisa_id
                LEFT JOIN pesquisas px ON px.id = e.excluido_pesquisa_id
                WHERE e.id IN ($in)
                ORDER BY e.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return [
            'itens'         => $stmt->fetchAll(),
            'total'         => $total,
            'pagina'        => $pagina,
            'por_pagina'    => $porPagina,
            'total_paginas' => $totPag,
        ];
    }

    /** Busca eleitor por ID respeitando hierarquia */
    public function buscarPorId(int $id, array $usuarioLogado)
    {
        $sql = "SELECT e.*, l.nome AS lideranca_nome, l.delegado_id
                FROM eleitores e
                INNER JOIN usuarios l ON l.id = e.lideranca_id
                WHERE e.id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $eleitor = $stmt->fetch();
        if (!$eleitor) return false;

        // Aplicar hierarquia
        if ($usuarioLogado['tipo'] === 'fiscal' && (int)$eleitor['lideranca_id'] !== (int)$usuarioLogado['id']) {
            return false;
        }
        if ($usuarioLogado['tipo'] === 'coordenador' && (int)$eleitor['delegado_id'] !== (int)$usuarioLogado['id']) {
            return false;
        }
        return $eleitor;
    }

    /**
     * Cria novo eleitor com validacao das regras de negocio.
     * @throws Exception
     */
    public function criar(array $dados): int
    {
        // Campos obrigatorios
        if (empty($dados['nome']) || empty($dados['telefone']) || empty($dados['lideranca_id'])) {
            throw new Exception('Nome, telefone e fiscal sao obrigatorios.');
        }
        if (empty(trim((string)($dados['zona_eleitoral'] ?? '')))) {
            throw new Exception('Zona eleitoral e obrigatoria.');
        }
        if (empty(trim((string)($dados['secao'] ?? '')))) {
            throw new Exception('Secao e obrigatoria.');
        }
        if (empty(trim((string)($dados['numero_titulo'] ?? '')))) {
            throw new Exception('Numero do titulo de eleitor e obrigatorio.');
        }
        // Normaliza para inteiro (remove zeros a esquerda)
        $dados['zona_eleitoral'] = $this->normalizarNumero((string)$dados['zona_eleitoral']);
        $dados['secao']          = $this->normalizarNumero((string)$dados['secao']);
        $this->validarSecaoTse($dados['zona_eleitoral'], $dados['secao']);

        $telefone  = $this->normalizarTelefone($dados['telefone']);
        $telefone2 = !empty($dados['telefone2']) ? $this->normalizarTelefone($dados['telefone2']) : null;
        $numeroTitulo = $this->normalizarTitulo($dados['numero_titulo']);
        $this->validarFormatoTitulo($numeroTitulo);
        $liderancaId = (int)$dados['lideranca_id'];

        // Regra: telefone unico (informa nome do eleitor existente)
        if (!PERMITIR_TELEFONE_DUPLICADO) {
            $this->garantirTelefoneUnico($telefone);
        }

        // Regra: LISTA DE BLOQUEIO. Quem saiu por motivo definitivo (vota em
        // outro candidato, pediu para sair, faleceu) nao volta para a base,
        // nem por outro fiscal, nem em outra rodada.
        $this->garantirNaoBloqueado($numeroTitulo, $dados['cpf'] ?? null);

        // Regra: numero do titulo unico - vale tambem contra os EXCLUIDOS,
        // e o que impede o recadastro de quem ja saiu.
        $this->garantirTituloUnico($numeroTitulo);

        // Regra: fiscal tem que existir e estar ativo
        $stmt = $this->db->prepare(
            "SELECT id FROM usuarios
             WHERE id = :id AND tipo = 'fiscal' AND ativo = 1"
        );
        $stmt->execute([':id' => $liderancaId]);
        if (!$stmt->fetch()) {
            throw new Exception('Fiscal invalido ou inativo.');
        }

        // Regra: limite por fiscal. Conta SO os ativos - eleitor excluido
        // liberou a vaga e nao pode travar o trabalho do fiscal.
        if ($this->contarAtivosDoFiscal($liderancaId) >= LIMITE_ELEITORES_LIDERANCA) {
            throw new Exception(
                'Este fiscal ja atingiu o limite de '
                . LIMITE_ELEITORES_LIDERANCA . ' eleitores ativos.'
            );
        }

        // Local de votacao a partir da base TSE (se disponivel)
        $localVotacao = $this->resolverLocalVotacao(
            (int)$dados['zona_eleitoral'], (int)$dados['secao']
        );
        // Cidade tambem vem do TSE quando disponivel
        $cidade = $this->resolverMunicipio(
            (int)$dados['zona_eleitoral'], (int)$dados['secao']
        ) ?? ($dados['cidade'] ?? 'Maceio');

        // Carimbo da rodada: o cadastro nasce sabendo se e da 1a, 2a, 3a pesquisa.
        $pesquisaId = (new Pesquisa())->idAtiva();

        $sql = 'INSERT INTO eleitores
                (nome, telefone, telefone2, cpf, numero_titulo, endereco, bairro, cidade, zona_eleitoral,
                 secao, local_votacao, lideranca_id, pesquisa_id, status, estadual, federal,
                 observacoes, origem_registro)
                VALUES (:nome, :tel, :tel2, :cpf, :titulo, :end, :bairro, :cidade, :zona,
                        :secao, :local, :lid, :pesq, :status, :est, :fed, :obs, :origem)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':pesq'   => $pesquisaId,
            ':origem' => in_array($dados['origem_registro'] ?? '', ['api','cadastro_publico'], true)
                            ? $dados['origem_registro'] : 'sistema',
            ':nome'   => trim($dados['nome']),
            ':tel'    => $telefone,
            ':tel2'   => $telefone2,
            ':cpf'    => !empty($dados['cpf']) ? $dados['cpf'] : null,
            ':titulo' => $numeroTitulo,
            ':end'    => $dados['endereco'] ?? null,
            ':bairro' => $dados['bairro']   ?? null,
            ':cidade' => $cidade,
            ':zona'   => trim($dados['zona_eleitoral']),
            ':secao'  => trim($dados['secao']),
            ':local'  => $localVotacao,
            ':lid'    => $liderancaId,
            ':status' => $this->statusComAptidao($dados),
            ':est'    => !empty($dados['estadual']) ? 1 : 0,
            ':fed'    => !empty($dados['federal'])  ? 1 : 0,
            ':obs'    => $dados['observacoes'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Atualiza eleitor. Funciona igual para ativo e para excluido - o excluido
     * PODE ser editado e remanejado, so nao volta para a lista sozinho.
     * $usuarioLogado e usado para assinar o remanejamento no historico.
     */
    public function atualizar(int $id, array $dados, array $usuarioLogado = []): bool
    {
        if (empty(trim((string)($dados['zona_eleitoral'] ?? '')))) {
            throw new Exception('Zona eleitoral e obrigatoria.');
        }
        if (empty(trim((string)($dados['secao'] ?? '')))) {
            throw new Exception('Secao e obrigatoria.');
        }
        if (empty(trim((string)($dados['numero_titulo'] ?? '')))) {
            throw new Exception('Numero do titulo de eleitor e obrigatorio.');
        }
        $dados['zona_eleitoral'] = $this->normalizarNumero((string)$dados['zona_eleitoral']);
        $dados['secao']          = $this->normalizarNumero((string)$dados['secao']);
        $this->validarSecaoTse($dados['zona_eleitoral'], $dados['secao']);

        $telefone  = $this->normalizarTelefone($dados['telefone']);
        $telefone2 = !empty($dados['telefone2']) ? $this->normalizarTelefone($dados['telefone2']) : null;
        $numeroTitulo = $this->normalizarTitulo($dados['numero_titulo']);
        $this->validarFormatoTitulo($numeroTitulo);

        // Verifica se telefone ja existe em outro registro (com nome)
        if (!PERMITIR_TELEFONE_DUPLICADO) {
            $this->garantirTelefoneUnico($telefone, $id);
        }

        // Verifica numero do titulo em outro registro
        $this->garantirTituloUnico($numeroTitulo, $id);

        // Estado atual, para saber se houve troca de fiscal e se o eleitor
        // esta excluido (o excluido tem regra propria de limite).
        $atualSt = $this->db->prepare(
            'SELECT lideranca_id, ativo, nome, telefone, numero_titulo, pesquisa_id
               FROM eleitores WHERE id = :id'
        );
        $atualSt->execute([':id' => $id]);
        $antes = $atualSt->fetch();
        if (!$antes) {
            throw new Exception('Eleitor nao encontrado.');
        }
        $eraAtivo  = (int)$antes['ativo'] === 1;
        $atualLid  = (int)$antes['lideranca_id'];
        $novoLid   = !empty($dados['lideranca_id']) ? (int)$dados['lideranca_id'] : $atualLid;
        $trocouFiscal = $novoLid !== $atualLid;

        // REMANEJAMENTO: trocar o eleitor de fiscal.
        // Se ele esta EXCLUIDO, o limite nao se aplica - ele nao ocupa vaga na
        // lista do destino, entao remanejar excluido nunca fica travado.
        if ($trocouFiscal && $eraAtivo
            && $this->contarAtivosDoFiscal($novoLid) >= LIMITE_ELEITORES_LIDERANCA) {
            throw new Exception(
                'Fiscal de destino ja possui '
                . LIMITE_ELEITORES_LIDERANCA . ' eleitores ativos.'
            );
        }

        // Editar um excluido nao pode esbarrar no bloqueio dele mesmo.
        $this->garantirNaoBloqueado($numeroTitulo, $dados['cpf'] ?? null, $id);

        $localVotacao = $this->resolverLocalVotacao(
            (int)$dados['zona_eleitoral'], (int)$dados['secao']
        );
        $cidade = $this->resolverMunicipio(
            (int)$dados['zona_eleitoral'], (int)$dados['secao']
        ) ?? ($dados['cidade'] ?? 'Maceio');

        $sql = 'UPDATE eleitores SET
                  nome = :nome, telefone = :tel, telefone2 = :tel2, cpf = :cpf,
                  numero_titulo = :titulo, endereco = :end,
                  bairro = :bairro, cidade = :cidade, zona_eleitoral = :zona,
                  secao = :secao, local_votacao = :local, lideranca_id = :lid, status = :status,
                  estadual = :est, federal = :fed,
                  observacoes = :obs
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            ':nome'   => trim($dados['nome']),
            ':tel'    => $telefone,
            ':tel2'   => $telefone2,
            ':cpf'    => !empty($dados['cpf']) ? $dados['cpf'] : null,
            ':titulo' => $numeroTitulo,
            ':end'    => $dados['endereco'] ?? null,
            ':bairro' => $dados['bairro']   ?? null,
            ':cidade' => $cidade,
            ':zona'   => trim($dados['zona_eleitoral']),
            ':secao'  => trim($dados['secao']),
            ':local'  => $localVotacao,
            ':lid'    => $novoLid,
            ':status' => $this->statusComAptidao($dados),
            ':est'    => !empty($dados['estadual']) ? 1 : 0,
            ':fed'    => !empty($dados['federal'])  ? 1 : 0,
            ':obs'    => $dados['observacoes'] ?? null,
            ':id'     => $id,
        ]);

        // Troca de fiscal e um evento de prestacao de contas: fica registrado
        // quem saiu, quem recebeu, quem mandou e em que rodada.
        if ($ok && $trocouFiscal) {
            $this->registrarHistorico([
                'eleitor_id'          => $id,
                'eleitor_nome'        => trim($dados['nome']),
                'eleitor_telefone'    => $telefone,
                'eleitor_titulo'      => $numeroTitulo,
                'evento'              => 'remanejado',
                'detalhe'             => $eraAtivo ? null : 'Remanejamento de eleitor excluido.',
                'fiscal_origem_id'    => $atualLid,
                'fiscal_origem_nome'  => $this->nomeUsuario($atualLid),
                'fiscal_destino_id'   => $novoLid,
                'fiscal_destino_nome' => $this->nomeUsuario($novoLid),
                'pesquisa_id'         => (new Pesquisa())->idAtiva(),
                'usuario_id'          => $usuarioLogado['id']   ?? null,
                'usuario_nome'        => $usuarioLogado['nome'] ?? null,
            ]);
        }

        return $ok;
    }

    /**
     * EXCLUIR - a operacao central desta versao.
     *
     * Nao apaga nada: tira o eleitor da lista de trabalho, guarda o motivo,
     * o autor, a data e a rodada, escreve no livro de registro e, quando o
     * motivo e definitivo, joga a pessoa na lista de bloqueio para que nenhum
     * fiscal consiga recadastra-la.
     */
    public function excluir(int $id, array $usuarioLogado, string $motivo, ?string $detalhe = null): void
    {
        $motivos = motivos_saida();
        if (!isset($motivos[$motivo])) {
            throw new Exception('Selecione um motivo valido para a exclusao.');
        }
        if ($motivo === 'outro' && trim((string)$detalhe) === '') {
            throw new Exception('Para "Outro motivo", escreva o que aconteceu.');
        }

        $st = $this->db->prepare('SELECT * FROM eleitores WHERE id = :id LIMIT 1');
        $st->execute([':id' => $id]);
        $eleitor = $st->fetch();
        if (!$eleitor) {
            throw new Exception('Eleitor nao encontrado.');
        }
        if ((int)$eleitor['ativo'] === 0) {
            throw new Exception('Este eleitor ja esta excluido.');
        }

        $pesquisa   = new Pesquisa();
        $pesquisaId = $pesquisa->idAtiva();
        $definitivo = motivo_e_definitivo($motivo);

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'UPDATE eleitores
                    SET ativo = 0, motivo_saida = :mot, motivo_detalhe = :det,
                        excluido_em = NOW(), excluido_por = :uid,
                        excluido_pesquisa_id = :pid, bloqueado = :bloq,
                        reativado_em = NULL, reativado_por = NULL
                  WHERE id = :id'
            )->execute([
                ':mot'  => $motivo,
                ':det'  => $detalhe !== null && $detalhe !== '' ? mb_substr($detalhe, 0, 255) : null,
                ':uid'  => (int)($usuarioLogado['id'] ?? 0) ?: null,
                ':pid'  => $pesquisaId,
                ':bloq' => $definitivo ? 1 : 0,
                ':id'   => $id,
            ]);

            if ($definitivo) {
                (new Bloqueio())->registrar($eleitor, $motivo, $detalhe, $usuarioLogado, $pesquisaId);
            }

            $p = $pesquisaId ? $pesquisa->buscarPorId($pesquisaId) : null;
            $this->registrarHistorico([
                'eleitor_id'         => $id,
                'eleitor_nome'       => $eleitor['nome'],
                'eleitor_telefone'   => $eleitor['telefone'],
                'eleitor_titulo'     => $eleitor['numero_titulo'],
                'evento'             => 'excluido',
                'motivo'             => $motivo,
                'detalhe'            => $detalhe,
                'fiscal_origem_id'   => (int)$eleitor['lideranca_id'],
                'fiscal_origem_nome' => $this->nomeUsuario((int)$eleitor['lideranca_id']),
                'pesquisa_id'        => $pesquisaId,
                'pesquisa_numero'    => $p ? (int)$p['numero'] : null,
                'usuario_id'         => $usuarioLogado['id']   ?? null,
                'usuario_nome'       => $usuarioLogado['nome'] ?? null,
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * REATIVAR - devolve o eleitor para a lista de trabalho.
     * So supervisao / master. O limite do fiscal volta a valer: se a lista
     * dele ja esta cheia, e preciso remanejar o eleitor antes de reativar.
     */
    public function reativar(int $id, array $usuarioLogado, ?string $justificativa = null): void
    {
        if (!pode_reativar($usuarioLogado)) {
            throw new Exception('Apenas a supervisao pode reativar um eleitor excluido.');
        }

        $st = $this->db->prepare('SELECT * FROM eleitores WHERE id = :id LIMIT 1');
        $st->execute([':id' => $id]);
        $eleitor = $st->fetch();
        if (!$eleitor) {
            throw new Exception('Eleitor nao encontrado.');
        }
        if ((int)$eleitor['ativo'] === 1) {
            throw new Exception('Este eleitor ja esta ativo.');
        }

        $fiscalId = (int)$eleitor['lideranca_id'];
        if ($this->contarAtivosDoFiscal($fiscalId) >= LIMITE_ELEITORES_LIDERANCA) {
            throw new Exception(
                'O fiscal deste eleitor ja tem ' . LIMITE_ELEITORES_LIDERANCA
                . ' eleitores ativos. Remaneje o eleitor para outro fiscal antes de reativar.'
            );
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'UPDATE eleitores
                    SET ativo = 1, bloqueado = 0, reativado_em = NOW(), reativado_por = :uid
                  WHERE id = :id'
            )->execute([
                ':uid' => (int)($usuarioLogado['id'] ?? 0) ?: null,
                ':id'  => $id,
            ]);

            // O bloqueio da pessoa e suspenso junto - senao ela voltaria para a
            // lista mas continuaria barrada no cadastro, o que confunde todo mundo.
            (new Bloqueio())->suspenderPorEleitor($id);

            $this->registrarHistorico([
                'eleitor_id'         => $id,
                'eleitor_nome'       => $eleitor['nome'],
                'eleitor_telefone'   => $eleitor['telefone'],
                'eleitor_titulo'     => $eleitor['numero_titulo'],
                'evento'             => 'reativado',
                'motivo'             => $eleitor['motivo_saida'],
                'detalhe'            => $justificativa,
                'fiscal_origem_id'   => $fiscalId,
                'fiscal_origem_nome' => $this->nomeUsuario($fiscalId),
                'pesquisa_id'        => (new Pesquisa())->idAtiva(),
                'usuario_id'         => $usuarioLogado['id']   ?? null,
                'usuario_nome'       => $usuarioLogado['nome'] ?? null,
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * REMANEJAR - passa o eleitor de um fiscal para outro sem abrir o
     * formulario inteiro. Funciona com eleitor ativo e com excluido.
     */
    public function remanejar(int $id, int $novoFiscalId, array $usuarioLogado): void
    {
        $st = $this->db->prepare('SELECT * FROM eleitores WHERE id = :id LIMIT 1');
        $st->execute([':id' => $id]);
        $eleitor = $st->fetch();
        if (!$eleitor) {
            throw new Exception('Eleitor nao encontrado.');
        }

        $destino = $this->db->prepare(
            "SELECT id, nome FROM usuarios WHERE id = :id AND tipo = 'fiscal' AND ativo = 1"
        );
        $destino->execute([':id' => $novoFiscalId]);
        $fiscal = $destino->fetch();
        if (!$fiscal) {
            throw new Exception('Fiscal de destino invalido ou inativo.');
        }

        $origemId = (int)$eleitor['lideranca_id'];
        if ($origemId === $novoFiscalId) {
            throw new Exception('O eleitor ja pertence a este fiscal.');
        }

        // Excluido nao ocupa vaga, entao so o ativo checa o limite do destino.
        if ((int)$eleitor['ativo'] === 1
            && $this->contarAtivosDoFiscal($novoFiscalId) >= LIMITE_ELEITORES_LIDERANCA) {
            throw new Exception(
                'O fiscal de destino ja tem ' . LIMITE_ELEITORES_LIDERANCA . ' eleitores ativos.'
            );
        }

        $this->db->prepare('UPDATE eleitores SET lideranca_id = :lid WHERE id = :id')
                 ->execute([':lid' => $novoFiscalId, ':id' => $id]);

        $this->registrarHistorico([
            'eleitor_id'          => $id,
            'eleitor_nome'        => $eleitor['nome'],
            'eleitor_telefone'    => $eleitor['telefone'],
            'eleitor_titulo'      => $eleitor['numero_titulo'],
            'evento'              => 'remanejado',
            'detalhe'             => (int)$eleitor['ativo'] === 0
                                        ? 'Remanejamento de eleitor excluido.' : null,
            'fiscal_origem_id'    => $origemId,
            'fiscal_origem_nome'  => $this->nomeUsuario($origemId),
            'fiscal_destino_id'   => $novoFiscalId,
            'fiscal_destino_nome' => $fiscal['nome'],
            'pesquisa_id'         => (new Pesquisa())->idAtiva(),
            'usuario_id'          => $usuarioLogado['id']   ?? null,
            'usuario_nome'        => $usuarioLogado['nome'] ?? null,
        ]);
    }

    /**
     * NUMEROS DO RELATORIO DE EXCLUSOES.
     * Respeita a hierarquia: o coordenador so ve as perdas dos fiscais dele.
     * $filtros aceita 'pesquisa_id' (rodada em que a saida aconteceu) e
     * 'motivo_saida'.
     */
    public function resumoExclusoes(array $usuarioLogado, array $filtros = []): array
    {
        $where  = ['e.ativo = 0'];
        $params = [];

        if ($usuarioLogado['tipo'] === 'coordenador') {
            $where[] = 'l.delegado_id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        } elseif ($usuarioLogado['tipo'] === 'fiscal') {
            $where[] = 'e.lideranca_id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        }
        if (!empty($filtros['pesquisa_id'])) {
            $where[] = 'e.excluido_pesquisa_id = :pid';
            $params[':pid'] = (int)$filtros['pesquisa_id'];
        }
        if (!empty($filtros['motivo_saida'])) {
            $where[] = 'e.motivo_saida = :mot';
            $params[':mot'] = $filtros['motivo_saida'];
        }
        $w = implode(' AND ', $where);

        $consulta = function (string $sql) use ($params) {
            $st = $this->db->prepare($sql);
            $st->execute($params);
            return $st->fetchAll();
        };

        $porMotivo = $consulta(
            "SELECT e.motivo_saida AS motivo, COUNT(*) AS qtd
               FROM eleitores e INNER JOIN usuarios l ON l.id = e.lideranca_id
              WHERE $w GROUP BY e.motivo_saida ORDER BY qtd DESC"
        );

        // Perdas de cada fiscal + quantos ele ainda tem ativos, para dar a
        // proporcao (um fiscal com 3 perdas em 5 e muito pior que 3 em 25).
        $porFiscal = $consulta(
            "SELECT l.id, l.nome, c.nome AS coordenador_nome,
                    COUNT(*) AS excluidos,
                    SUM(e.bloqueado = 1) AS bloqueados,
                    (SELECT COUNT(*) FROM eleitores a
                      WHERE a.lideranca_id = l.id AND a.ativo = 1) AS ativos
               FROM eleitores e
               INNER JOIN usuarios l ON l.id = e.lideranca_id
               LEFT JOIN usuarios c  ON c.id = l.delegado_id
              WHERE $w GROUP BY l.id, l.nome, c.nome ORDER BY excluidos DESC"
        );

        $porCoordenador = $consulta(
            "SELECT c.id, c.nome, COUNT(*) AS excluidos
               FROM eleitores e
               INNER JOIN usuarios l ON l.id = e.lideranca_id
               LEFT JOIN usuarios c  ON c.id = l.delegado_id
              WHERE $w GROUP BY c.id, c.nome ORDER BY excluidos DESC"
        );

        $porPesquisa = $consulta(
            "SELECT p.numero, p.nome, COUNT(*) AS excluidos
               FROM eleitores e
               INNER JOIN usuarios l ON l.id = e.lideranca_id
               LEFT JOIN pesquisas p ON p.id = e.excluido_pesquisa_id
              WHERE $w GROUP BY p.numero, p.nome ORDER BY p.numero"
        );

        $totais = $consulta(
            "SELECT COUNT(*) AS total,
                    SUM(e.bloqueado = 1) AS bloqueados,
                    SUM(e.origem_registro = 'recuperado_backup') AS recuperados
               FROM eleitores e INNER JOIN usuarios l ON l.id = e.lideranca_id
              WHERE $w"
        )[0] ?? ['total' => 0, 'bloqueados' => 0, 'recuperados' => 0];

        return [
            'totais'          => $totais,
            'por_motivo'      => $porMotivo,
            'por_fiscal'      => $porFiscal,
            'por_coordenador' => $porCoordenador,
            'por_pesquisa'    => $porPesquisa,
        ];
    }

    /**
     * Quantos eleitores cada fiscal tem por rodada de pesquisa.
     * Responde "esse fiscal entrou na 1a ou na 2a, e o que produziu em cada uma".
     */
    public function porFiscalPorPesquisa(array $usuarioLogado): array
    {
        $where  = ['1=1'];
        $params = [];
        if ($usuarioLogado['tipo'] === 'coordenador') {
            $where[] = 'f.delegado_id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        } elseif ($usuarioLogado['tipo'] === 'fiscal') {
            $where[] = 'f.id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        }
        $w = implode(' AND ', $where);

        $st = $this->db->prepare("
            SELECT f.id, f.nome, f.ativo AS fiscal_ativo,
                   pf.numero AS fiscal_pesquisa_numero,
                   c.nome AS coordenador_nome,
                   p.numero AS pesquisa_numero,
                   SUM(e.ativo = 1) AS ativos,
                   SUM(e.ativo = 0) AS excluidos,
                   COUNT(e.id)      AS total
              FROM usuarios f
              LEFT JOIN usuarios  c  ON c.id  = f.delegado_id
              LEFT JOIN pesquisas pf ON pf.id = f.pesquisa_id
              LEFT JOIN eleitores e  ON e.lideranca_id = f.id
              LEFT JOIN pesquisas p  ON p.id  = e.pesquisa_id
             WHERE f.tipo = 'fiscal' AND $w
             GROUP BY f.id, f.nome, f.ativo, pf.numero, c.nome, p.numero
             ORDER BY f.nome, p.numero
        ");
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Livro de registro de um eleitor (exclusoes, reativacoes, remanejamentos). */
    public function historico(int $id): array
    {
        $st = $this->db->prepare(
            'SELECT * FROM eleitores_historico WHERE eleitor_id = :id
              ORDER BY criado_em DESC, id DESC'
        );
        $st->execute([':id' => $id]);
        return $st->fetchAll();
    }

    /**
     * REGRA (2026-09-03): quem tem estadual ou federal marcado nao pode ser
     * indeciso - vira confirmado. So fica indeciso quem nao tem marcacao alguma.
     */
    private function statusComAptidao(array $dados): string
    {
        $status = $dados['status'] ?? 'indeciso';
        if ($status === 'indeciso' && (!empty($dados['estadual']) || !empty($dados['federal']))) {
            return 'confirmado';
        }
        return $status;
    }

    /**
     * Atualiza apenas as marcacoes de aptidao Estadual / Federal.
     * Usado pelo painel de pesquisa, onde o fiscal marca isso com um toque
     * durante a ligacao - sem precisar abrir o formulario inteiro.
     */
    public function atualizarAptidao(int $id, ?bool $estadual, ?bool $federal): void
    {
        $sets   = [];
        $params = [':id' => $id];
        if ($estadual !== null) { $sets[] = 'estadual = :e'; $params[':e'] = $estadual ? 1 : 0; }
        if ($federal  !== null) { $sets[] = 'federal = :f';  $params[':f'] = $federal  ? 1 : 0; }
        if (empty($sets)) {
            return;
        }
        // REGRA: marcou estadual ou federal -> indeciso vira confirmado
        $sets[] = "status = IF(status = 'indeciso' AND (estadual = 1 OR federal = 1), 'confirmado', status)";
        $this->db->prepare('UPDATE eleitores SET ' . implode(', ', $sets) . ' WHERE id = :id')
                 ->execute($params);
    }

    /** Atualiza apenas o status (edicao inline) */
    public function atualizarStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['confirmado','indeciso','nao_apto'], true)) {
            throw new Exception('Status invalido.');
        }
        $stmt = $this->db->prepare('UPDATE eleitores SET status = :s WHERE id = :id');
        return $stmt->execute([':s' => $status, ':id' => $id]);
    }

    /**
     * DESATIVADO na v2.5.
     *
     * Este metodo apagava o registro do banco (DELETE) e foi assim que se
     * perderam os eleitores que tivemos de reconstruir a partir dos backups
     * (ver database/upgrade_v17b_recuperar_excluidos.sql). Ele continua aqui
     * apenas para que qualquer chamada antiga esbarre num erro claro em vez
     * de destruir dado em silencio. Use excluir().
     */
    public function remover(int $id): bool
    {
        throw new Exception(
            'Exclusao definitiva desativada. Use a exclusao com motivo, que '
            . 'mantem o eleitor no historico.'
        );
    }

    /**
     * Estatisticas usadas no dashboard.
     */
    public function estatisticas(array $usuarioLogado): array
    {
        // Todo numero do dashboard e da BASE VIVA: excluido nao entra em
        // total, status, ranking de fiscal, regiao nem zona. O total de
        // excluidos vai separado, na chave 'total_excluidos'.
        $where  = 'e.ativo = 1';
        $params = [];

        if ($usuarioLogado['tipo'] === 'coordenador') {
            $where .= ' AND l.delegado_id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        } elseif ($usuarioLogado['tipo'] === 'fiscal') {
            $where .= ' AND e.lideranca_id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        }

        // Quantos sairam da base (mesmo recorte de hierarquia)
        $sqlEx = "SELECT COUNT(*) FROM eleitores e
                  INNER JOIN usuarios l ON l.id = e.lideranca_id
                  WHERE " . str_replace('e.ativo = 1', 'e.ativo = 0', $where);
        $stmt = $this->db->prepare($sqlEx);
        $stmt->execute($params);
        $totalExcluidos = (int)$stmt->fetchColumn();

        // Total geral
        $sqlTotal = "SELECT COUNT(*) AS total FROM eleitores e
                     INNER JOIN usuarios l ON l.id = e.lideranca_id
                     WHERE $where";
        $stmt = $this->db->prepare($sqlTotal);
        $stmt->execute($params);
        $total = (int)$stmt->fetch()['total'];

        // Por status
        $sqlStatus = "SELECT e.status, COUNT(*) AS qtd FROM eleitores e
                      INNER JOIN usuarios l ON l.id = e.lideranca_id
                      WHERE $where GROUP BY e.status";
        $stmt = $this->db->prepare($sqlStatus);
        $stmt->execute($params);
        $porStatus = ['confirmado' => 0, 'indeciso' => 0, 'nao_apto' => 0];
        foreach ($stmt->fetchAll() as $r) {
            $porStatus[$r['status']] = (int)$r['qtd'];
        }

        // Por fiscal - inclui qtd_confirmados para indicador de meta 70%
        $sqlLid = "SELECT l.id, l.nome, l.tipo,
                          COUNT(e.id) AS qtd,
                          SUM(CASE WHEN e.status = 'confirmado' THEN 1 ELSE 0 END) AS qtd_confirmados
                   FROM usuarios l
                   LEFT JOIN eleitores e ON e.lideranca_id = l.id AND e.ativo = 1
                   WHERE l.tipo = 'fiscal'
                   " . ($usuarioLogado['tipo'] === 'coordenador' ? 'AND l.delegado_id = :uid' : '') . "
                   " . ($usuarioLogado['tipo'] === 'fiscal' ? 'AND l.id = :uid' : '') . "
                   GROUP BY l.id, l.nome, l.tipo
                   ORDER BY qtd DESC LIMIT 10";
        $stmt = $this->db->prepare($sqlLid);
        $stmt->execute($params);
        $porLideranca = $stmt->fetchAll();

        // Por delegado (apenas para supervisao)
        $porDelegado = [];
        if (eh_supervisao($usuarioLogado)) {
            $stmt = $this->db->query(
                "SELECT c.id, c.nome, COUNT(e.id) AS qtd
                 FROM usuarios c
                 LEFT JOIN usuarios l ON l.delegado_id = c.id
                 LEFT JOIN eleitores e ON e.lideranca_id = l.id AND e.ativo = 1
                 WHERE c.tipo = 'coordenador'
                 GROUP BY c.id, c.nome
                 ORDER BY qtd DESC"
            );
            $porDelegado = $stmt->fetchAll();
        }

        // Por regiao
        $sqlReg = "SELECT r.id, r.nome, r.cor, COUNT(e.id) AS qtd
                   FROM regioes r
                   LEFT JOIN bairros  b ON b.regiao_id = r.id
                   LEFT JOIN eleitores e ON e.bairro = b.nome AND e.cidade = b.cidade AND e.ativo = 1
                   LEFT JOIN usuarios l ON l.id = e.lideranca_id
                   WHERE (e.id IS NULL OR ($where))
                   GROUP BY r.id, r.nome, r.cor
                   ORDER BY qtd DESC";
        $stmt = $this->db->prepare($sqlReg);
        $stmt->execute($params);
        $porRegiao = $stmt->fetchAll();

        // Por zona / secao
        $sqlZona = "SELECT e.zona_eleitoral AS zona, e.secao AS secao, e.cidade, COUNT(*) AS qtd
                    FROM eleitores e
                    INNER JOIN usuarios l ON l.id = e.lideranca_id
                    WHERE $where AND e.zona_eleitoral IS NOT NULL AND e.zona_eleitoral <> ''
                    GROUP BY e.zona_eleitoral, e.secao, e.cidade
                    ORDER BY qtd DESC LIMIT 10";
        $stmt = $this->db->prepare($sqlZona);
        $stmt->execute($params);
        $porZona = $stmt->fetchAll();

        return [
            'total'           => $total,
            'total_excluidos' => $totalExcluidos,
            'por_status'      => $porStatus,
            'por_lideranca'   => $porLideranca,
            'por_delegado' => $porDelegado,
            'por_regiao'      => $porRegiao,
            'por_zona'        => $porZona,
        ];
    }

    /**
     * Remove tudo que nao seja digito do telefone.
     */
    private function normalizarTelefone(string $tel): string
    {
        return preg_replace('/\D/', '', $tel);
    }

    /** Remove tudo que nao seja digito do titulo de eleitor. */
    private function normalizarTitulo(string $titulo): string
    {
        return preg_replace('/\D/', '', $titulo);
    }

    /** Valida formato do titulo de eleitor (12 digitos). */
    private function validarFormatoTitulo(string $titulo): void
    {
        if (!preg_match('/^\d{10,13}$/', $titulo)) {
            throw new Exception('Numero do titulo de eleitor invalido (informe 12 digitos).');
        }
    }

    /**
     * Garante que o telefone informado nao pertence a outro eleitor.
     * Quando duplicado, lanca excecao com o nome do eleitor existente.
     */
    private function garantirTelefoneUnico(string $telefone, ?int $excluirId = null): void
    {
        $sql = 'SELECT e.id, e.nome, e.telefone, l.nome AS lideranca_nome
                FROM eleitores e
                LEFT JOIN usuarios l ON l.id = e.lideranca_id
                WHERE (e.telefone = :tel OR e.telefone2 = :tel2)';
        $params = [':tel' => $telefone, ':tel2' => $telefone];
        if ($excluirId) {
            $sql .= ' AND e.id <> :id';
            $params[':id'] = $excluirId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $existente = $stmt->fetch();
        if ($existente) {
            $fiscal = !empty($existente['lideranca_nome']) ? " (fiscal: {$existente['lideranca_nome']})" : '';
            throw new Exception(
                "Telefone ja cadastrado para o eleitor \"{$existente['nome']}\"{$fiscal}. Duplicidade nao permitida."
            );
        }
    }

    /**
     * Garante que o numero do titulo nao pertence a outro eleitor.
     *
     * A busca inclui os EXCLUIDOS de proposito: e assim que o sistema impede
     * o recadastro de quem ja saiu. Quando o titulo bate com um excluido, a
     * mensagem explica o motivo e quem excluiu, para o fiscal entender que
     * nao e erro de digitacao - a pessoa foi tirada da base a proposito.
     */
    private function garantirTituloUnico(string $titulo, ?int $excluirId = null): void
    {
        $sql = 'SELECT e.id, e.nome, e.ativo, e.motivo_saida, e.excluido_em,
                       l.nome AS fiscal_nome, p.numero AS pesquisa_numero
                  FROM eleitores e
                  LEFT JOIN usuarios  l ON l.id = e.lideranca_id
                  LEFT JOIN pesquisas p ON p.id = e.excluido_pesquisa_id
                 WHERE e.numero_titulo = :t';
        $params = [':t' => $titulo];
        if ($excluirId) {
            $sql .= ' AND e.id <> :id';
            $params[':id'] = $excluirId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $existente = $stmt->fetch();
        if (!$existente) {
            return;
        }

        if ((int)$existente['ativo'] === 0) {
            $quando  = !empty($existente['excluido_em'])
                        ? date('d/m/Y', strtotime($existente['excluido_em'])) : null;
            $rodada  = $existente['pesquisa_numero']
                        ? " na {$existente['pesquisa_numero']}a pesquisa" : '';
            throw new Exception(
                "\"{$existente['nome']}\" foi EXCLUIDO da base"
                . $rodada . ($quando ? " em $quando" : '')
                . ' - motivo: ' . rotulo_motivo($existente['motivo_saida'])
                . '. Nao pode ser cadastrado de novo. Se foi engano, peca a supervisao'
                . ' para reativar pela tela de Excluidos.'
            );
        }

        $fiscal = !empty($existente['fiscal_nome']) ? " (fiscal: {$existente['fiscal_nome']})" : '';
        throw new Exception(
            "Numero de titulo ja cadastrado para o eleitor \"{$existente['nome']}\"{$fiscal}. Duplicidade nao permitida."
        );
    }

    /**
     * Barra quem esta na LISTA DE BLOQUEIO.
     * Diferente do titulo duplicado, o bloqueio vale mesmo que o registro
     * antigo tenha sumido do banco: e a identidade da pessoa que esta barrada.
     */
    private function garantirNaoBloqueado(?string $titulo, ?string $cpf, ?int $ignorarId = null): void
    {
        $b = (new Bloqueio())->verificar($titulo, $cpf, $ignorarId);
        if (!$b) {
            return;
        }
        $quando = !empty($b['criado_em']) ? date('d/m/Y', strtotime($b['criado_em'])) : null;
        throw new Exception(
            'CADASTRO BLOQUEADO: "' . $b['nome'] . '" saiu da base'
            . ($quando ? " em $quando" : '')
            . ' - motivo: ' . rotulo_motivo($b['motivo'])
            . '. Reconhecido pelo ' . $b['origem'] . '.'
            . ' Esta pessoa nao pode ser cadastrada por nenhum fiscal.'
        );
    }

    /**
     * Valida zona/secao contra a base do TSE (se importada).
     * Se a base nao existe, nao bloqueia.
     */
    private function validarSecaoTse(string $zona, string $secao): void
    {
        $tse = new Tse();
        if (!$tse->disponivel()) return;
        if (!$tse->secaoExiste((int)$zona, (int)$secao)) {
            throw new Exception(
                "Zona $zona / Secao $secao nao foi encontrada na base do TSE-AL. "
                . 'Verifique os numeros informados.'
            );
        }
    }

    /** Retorna nome do local de votacao (TSE) ou null */
    private function resolverLocalVotacao(int $zona, int $secao): ?string
    {
        $r = (new Tse())->buscarSecao($zona, $secao);
        return $r['nm_local_votacao'] ?? null;
    }

    /**
     * Normaliza zona/secao removendo zeros a esquerda
     * (ex.: "033" -> "33") para consistencia com o formato do TSE.
     */
    private function normalizarNumero(string $v): string
    {
        $v = trim($v);
        if ($v === '') return $v;
        $n = (int)$v;
        return $n > 0 ? (string)$n : $v;
    }

    /** Retorna municipio (TSE) ou null */
    private function resolverMunicipio(int $zona, int $secao): ?string
    {
        $r = (new Tse())->buscarSecao($zona, $secao);
        return $r['nm_municipio'] ?? null;
    }

    /**
     * Lista zonas distintas presentes em eleitores, respeitando hierarquia.
     * Usado nos filtros para nao mostrar zonas sem eleitores visiveis.
     */
    public function listarZonasUsadas(array $usuarioLogado): array
    {
        $sql = "SELECT DISTINCT e.zona_eleitoral AS zona, e.cidade
                FROM eleitores e
                INNER JOIN usuarios l ON l.id = e.lideranca_id
                WHERE e.ativo = 1 AND e.zona_eleitoral IS NOT NULL AND e.zona_eleitoral <> ''";
        $params = [];
        if ($usuarioLogado['tipo'] === 'coordenador') {
            $sql .= ' AND l.delegado_id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        } elseif ($usuarioLogado['tipo'] === 'fiscal') {
            $sql .= ' AND e.lideranca_id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        }
        $sql .= ' ORDER BY CAST(zona AS UNSIGNED)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Lista as secoes distintas presentes em eleitores, respeitando hierarquia.
     */
    public function listarSecoes(array $usuarioLogado): array
    {
        $sql = "SELECT DISTINCT e.zona_eleitoral AS zona, e.secao AS secao
                FROM eleitores e
                INNER JOIN usuarios l ON l.id = e.lideranca_id
                WHERE e.ativo = 1 AND e.secao IS NOT NULL AND e.secao <> ''";
        $params = [];
        if ($usuarioLogado['tipo'] === 'coordenador') {
            $sql .= ' AND l.delegado_id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        } elseif ($usuarioLogado['tipo'] === 'fiscal') {
            $sql .= ' AND e.lideranca_id = :uid';
            $params[':uid'] = $usuarioLogado['id'];
        }
        $sql .= ' ORDER BY zona, secao';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Eleitores que NAO votam em Maceio, segundo a ZONA/SECAO do titulo.
     *
     * A checagem e feita contra a base do TSE (tse_secoes): a combinacao
     * zona+secao do eleitor e procurada la e comparada com o municipio.
     * Sao devolvidos dois grupos:
     *   - 'fora'      : a secao existe no TSE e o municipio NAO e Maceio.
     *                   Esses nao contam para a eleicao MUNICIPAL de Maceio.
     *   - 'sem_base'  : a combinacao zona+secao NAO existe na base do TSE.
     *                   Normalmente erro de digitacao/leitura do titulo -
     *                   precisa conferir no e-Titulo.
     * O eleitor tambem traz o fiscal e o COORDENADOR a quem esse fiscal
     * esta vinculado.
     *
     * Respeita a hierarquia do usuario logado e aceita os mesmos filtros
     * de montarFiltros() (lideranca_id, delegado_id, status, ...).
     */
    public function foraDeMaceio(array $usuarioLogado, array $filtros = []): array
    {
        [$where, $params] = $this->montarFiltros($usuarioLogado, $filtros);

        // Compara sempre em maiusculo e sem acento para nao depender da
        // grafia gravada na base do TSE ("MACEIÓ").
        $sql = "SELECT e.id, e.nome, e.telefone, e.numero_titulo,
                       e.endereco, e.bairro, e.cidade,
                       e.zona_eleitoral, e.secao, e.local_votacao, e.status,
                       e.estadual, e.federal, e.created_at,
                       l.id   AS fiscal_id,
                       l.nome AS fiscal_nome,
                       l.telefone AS fiscal_telefone,
                       c.id   AS coordenador_id,
                       c.nome AS coordenador_nome,
                       t.nm_municipio     AS tse_municipio,
                       t.nm_local_votacao AS tse_local
                FROM eleitores e
                INNER JOIN usuarios l ON l.id = e.lideranca_id
                LEFT JOIN usuarios c  ON c.id = l.delegado_id
                LEFT JOIN bairros  b  ON b.nome = e.bairro AND b.cidade = e.cidade
                LEFT JOIN tse_secoes t
                       ON t.nr_zona  = CAST(e.zona_eleitoral AS UNSIGNED)
                      AND t.nr_secao = CAST(e.secao AS UNSIGNED)
                WHERE $where
                  AND (t.id IS NULL OR UPPER(t.nm_municipio) NOT LIKE 'MACEI%')
                ORDER BY l.nome, e.nome";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $linhas = $stmt->fetchAll();

        $fora = [];
        $semBase = [];
        foreach ($linhas as $r) {
            if ($r['tse_municipio'] === null) {
                $semBase[] = $r;
            } else {
                $fora[] = $r;
            }
        }

        return ['fora' => $fora, 'sem_base' => $semBase];
    }

    /**
     * Total de eleitores por fiscal, respeitando a hierarquia.
     * Usado pelo relatorio "Fora de Maceio" para calcular o percentual
     * de perda de cada fiscal (quantos dos dele nao votam em Maceio).
     * @return array<int,int> [lideranca_id => total]
     */
    public function totaisPorFiscal(array $usuarioLogado, array $filtros = []): array
    {
        [$where, $params] = $this->montarFiltros($usuarioLogado, $filtros);

        $sql = "SELECT e.lideranca_id, COUNT(*) AS total
                FROM eleitores e
                INNER JOIN usuarios l ON l.id = e.lideranca_id
                LEFT JOIN bairros  b  ON b.nome = e.bairro AND b.cidade = e.cidade
                WHERE $where
                GROUP BY e.lideranca_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $out = [];
        foreach ($stmt->fetchAll() as $r) {
            $out[(int)$r['lideranca_id']] = (int)$r['total'];
        }
        return $out;
    }
}
