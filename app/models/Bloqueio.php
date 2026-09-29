<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/models/Bloqueio.php
 * --------------------------------------------------------------
 * LISTA DE BLOQUEIO - quem nao pode voltar para a base.
 *
 * POR QUE ESTA TABELA EXISTE SEPARADA DOS ELEITORES
 * O bloqueio guarda a IDENTIDADE da pessoa, nao o registro. Assim ele
 * continua valendo mesmo que o cadastro seja editado, mude de fiscal ou
 * troque de telefone - e nao depende do eleitor continuar no banco.
 *
 * COMO A PESSOA E RECONHECIDA (nesta ordem)
 *   1. Numero do titulo - chave forte, e o que o TSE usa. BLOQUEIA.
 *   2. CPF                                                 BLOQUEIA.
 *   3. Telefone + nome parecido - so AVISA, nunca bloqueia, porque
 *      familias inteiras dividem o mesmo numero de celular
 *      (constante PERMITIR_TELEFONE_DUPLICADO).
 * --------------------------------------------------------------
 */

class Bloqueio
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Normaliza o nome para comparacao: sem acento, minusculo, sem espaco duplo. */
    public static function chaveNome(string $nome): string
    {
        $n = mb_strtolower(trim($nome), 'UTF-8');
        $de = ['á','à','â','ã','ä','é','ê','ë','í','ï','ó','ô','õ','ö','ú','ü','ç','ñ'];
        $pa = ['a','a','a','a','a','e','e','e','i','i','o','o','o','o','u','u','c','n'];
        $n = str_replace($de, $pa, $n);
        $n = preg_replace('/[^a-z0-9 ]/', '', $n);
        return trim(preg_replace('/\s+/', ' ', $n));
    }

    private static function soDigitos(?string $v): ?string
    {
        if ($v === null) return null;
        $d = preg_replace('/\D/', '', $v);
        return $d === '' ? null : $d;
    }

    /**
     * Registra (ou renova) o bloqueio de uma pessoa.
     * Chamado pelo Eleitor::excluir() quando o motivo e definitivo.
     */
    public function registrar(array $eleitor, string $motivo, ?string $detalhe,
                              array $usuario, ?int $pesquisaId): void
    {
        $titulo = self::soDigitos($eleitor['numero_titulo'] ?? null);
        $cpf    = self::soDigitos($eleitor['cpf'] ?? null);
        $tel    = self::soDigitos($eleitor['telefone'] ?? null);
        $nome   = (string)($eleitor['nome'] ?? '');

        $sql = 'INSERT INTO bloqueios
                  (numero_titulo, cpf, telefone, nome, nome_chave, motivo, detalhe,
                   eleitor_id, pesquisa_id, criado_por, criado_por_nome, ativo)
                VALUES (:t, :cpf, :tel, :nome, :chave, :mot, :det, :eid, :pid, :uid, :unome, 1)';

        // Se a pessoa ja tinha sido bloqueada antes (mesmo titulo), o registro e
        // renovado com o motivo mais recente em vez de duplicar.
        if ($titulo !== null) {
            $sql .= ' ON DUPLICATE KEY UPDATE
                        cpf = VALUES(cpf), telefone = VALUES(telefone),
                        nome = VALUES(nome), nome_chave = VALUES(nome_chave),
                        motivo = VALUES(motivo), detalhe = VALUES(detalhe),
                        eleitor_id = VALUES(eleitor_id), pesquisa_id = VALUES(pesquisa_id),
                        criado_por = VALUES(criado_por), criado_por_nome = VALUES(criado_por_nome),
                        ativo = 1';
        }

        $this->db->prepare($sql)->execute([
            ':t'     => $titulo,
            ':cpf'   => $cpf,
            ':tel'   => $tel,
            ':nome'  => mb_substr($nome, 0, 150),
            ':chave' => mb_substr(self::chaveNome($nome), 0, 150),
            ':mot'   => $motivo,
            ':det'   => $detalhe !== null ? mb_substr($detalhe, 0, 255) : null,
            ':eid'   => isset($eleitor['id']) ? (int)$eleitor['id'] : null,
            ':pid'   => $pesquisaId,
            ':uid'   => (int)($usuario['id'] ?? 0) ?: null,
            ':unome' => mb_substr((string)($usuario['nome'] ?? ''), 0, 150),
        ]);
    }

    /** Suspende o bloqueio (usado quando a supervisao reativa o eleitor). */
    public function suspenderPorEleitor(int $eleitorId): void
    {
        $this->db->prepare('UPDATE bloqueios SET ativo = 0 WHERE eleitor_id = :id')
                 ->execute([':id' => $eleitorId]);
    }

    public function suspender(int $id): void
    {
        $this->db->prepare('UPDATE bloqueios SET ativo = 0 WHERE id = :id')
                 ->execute([':id' => $id]);
    }

    /**
     * A pessoa esta bloqueada?
     * Devolve null quando esta liberada, ou o registro do bloqueio com a
     * chave 'origem' dizendo por que ela foi reconhecida.
     *
     * $ignorarEleitorId: ao EDITAR um eleitor ja excluido, ele nao pode
     * disparar bloqueio contra si mesmo.
     */
    public function verificar(?string $titulo, ?string $cpf, ?int $ignorarEleitorId = null): ?array
    {
        $titulo = self::soDigitos($titulo);
        $cpf    = self::soDigitos($cpf);
        if ($titulo === null && $cpf === null) return null;

        $cond   = [];
        $params = [];
        if ($titulo !== null) { $cond[] = 'numero_titulo = :t'; $params[':t'] = $titulo; }
        if ($cpf !== null)    { $cond[] = 'cpf = :c';           $params[':c'] = $cpf;    }

        $sql = 'SELECT * FROM bloqueios
                 WHERE ativo = 1 AND (' . implode(' OR ', $cond) . ')';
        if ($ignorarEleitorId) {
            $sql .= ' AND (eleitor_id IS NULL OR eleitor_id <> :ig)';
            $params[':ig'] = $ignorarEleitorId;
        }
        $sql .= ' LIMIT 1';

        $st = $this->db->prepare($sql);
        $st->execute($params);
        $r = $st->fetch();
        if (!$r) return null;

        $r['origem'] = ($titulo !== null && $r['numero_titulo'] === $titulo)
            ? 'titulo de eleitor' : 'CPF';
        return $r;
    }

    /**
     * Alerta brando: mesmo telefone E nome parecido. NAO bloqueia - so avisa,
     * porque familia dividindo celular e o caso normal aqui.
     */
    public function alertaPorTelefone(?string $telefone, string $nome): ?array
    {
        $tel = self::soDigitos($telefone);
        if ($tel === null || strlen($tel) < 10) return null;

        $st = $this->db->prepare(
            'SELECT * FROM bloqueios
              WHERE ativo = 1 AND telefone = :tel AND nome_chave = :chave LIMIT 1'
        );
        $st->execute([':tel' => $tel, ':chave' => self::chaveNome($nome)]);
        $r = $st->fetch();
        return $r ?: null;
    }

    /** Lista para a tela de bloqueios, com filtro de busca e de motivo. */
    public function listar(array $filtros = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (($filtros['ativo'] ?? '1') !== 'todos') {
            $where[] = 'b.ativo = :at';
            $params[':at'] = (int)($filtros['ativo'] ?? 1);
        }
        if (!empty($filtros['motivo'])) {
            $where[] = 'b.motivo = :m';
            $params[':m'] = $filtros['motivo'];
        }
        if (!empty($filtros['busca'])) {
            $where[] = '(b.nome LIKE :q OR b.numero_titulo LIKE :q2 OR b.telefone LIKE :q3)';
            $termo = '%' . $filtros['busca'] . '%';
            $params[':q'] = $params[':q2'] = $params[':q3'] = $termo;
        }

        $st = $this->db->prepare(
            'SELECT b.*, p.numero AS pesquisa_numero
               FROM bloqueios b
               LEFT JOIN pesquisas p ON p.id = b.pesquisa_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY b.criado_em DESC'
        );
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Quantos bloqueios ativos existem, por motivo. */
    public function porMotivo(): array
    {
        return $this->db->query(
            'SELECT motivo, COUNT(*) AS qtd FROM bloqueios
              WHERE ativo = 1 GROUP BY motivo ORDER BY qtd DESC'
        )->fetchAll();
    }

    public function total(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM bloqueios WHERE ativo = 1')
                             ->fetchColumn();
    }
}
