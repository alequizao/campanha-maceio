<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/models/Contato.php
 * --------------------------------------------------------------
 * HISTORICO DE CONTATO com o eleitor (ligacao, WhatsApp, visita).
 *
 * E daqui que nasce a exclusao: em vez de o fiscal decidir sozinho apagar
 * alguem, ele registra o que aconteceu na ligacao. O sistema junta as
 * tentativas e mostra quem ja pode sair da lista:
 *   - 1 "numero inexistente"  -> ja justifica a saida;
 *   - 3 "nao atendeu"         -> vira sugestao de inativar;
 *   - "recusou"               -> a supervisao decide se bloqueia.
 * O historico tambem prova o trabalho de cada fiscal em cada rodada.
 * --------------------------------------------------------------
 */

class Contato
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Registra uma tentativa de contato. */
    public function registrar(int $eleitorId, array $usuario, string $resultado,
                              string $canal = 'ligacao', ?string $observacao = null): int
    {
        if (!array_key_exists($resultado, resultados_contato())) {
            throw new Exception('Resultado de contato invalido.');
        }
        if (!in_array($canal, ['ligacao', 'whatsapp', 'presencial'], true)) {
            $canal = 'ligacao';
        }

        $st = $this->db->prepare(
            'INSERT INTO contatos
               (eleitor_id, pesquisa_id, usuario_id, usuario_nome, canal, resultado, observacao)
             VALUES (:e, :p, :u, :un, :c, :r, :o)'
        );
        $st->execute([
            ':e'  => $eleitorId,
            ':p'  => (new Pesquisa())->idAtiva(),
            ':u'  => (int)($usuario['id'] ?? 0) ?: null,
            ':un' => mb_substr((string)($usuario['nome'] ?? ''), 0, 150),
            ':c'  => $canal,
            ':r'  => $resultado,
            ':o'  => $observacao !== null && $observacao !== ''
                        ? mb_substr($observacao, 0, 255) : null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /** Linha do tempo de um eleitor. */
    public function doEleitor(int $eleitorId): array
    {
        $st = $this->db->prepare(
            'SELECT c.*, p.numero AS pesquisa_numero
               FROM contatos c
               LEFT JOIN pesquisas p ON p.id = c.pesquisa_id
              WHERE c.eleitor_id = :e
              ORDER BY c.criado_em DESC'
        );
        $st->execute([':e' => $eleitorId]);
        return $st->fetchAll();
    }

    /**
     * Resumo por eleitor: total de tentativas, quantas sem resposta e a data
     * da ultima. Alimenta a sugestao automatica de exclusao.
     */
    public function resumoEleitor(int $eleitorId): array
    {
        $st = $this->db->prepare("
            SELECT COUNT(*)                                          AS tentativas,
                   SUM(resultado = 'atendeu')                        AS atendeu,
                   SUM(resultado IN ('nao_atendeu','caixa_postal'))  AS sem_resposta,
                   SUM(resultado = 'numero_inexistente')             AS inexistente,
                   SUM(resultado = 'recusou')                        AS recusou,
                   MAX(criado_em)                                    AS ultimo
              FROM contatos WHERE eleitor_id = :e
        ");
        $st->execute([':e' => $eleitorId]);
        $r = $st->fetch() ?: [];
        return [
            'tentativas'   => (int)($r['tentativas']   ?? 0),
            'atendeu'      => (int)($r['atendeu']      ?? 0),
            'sem_resposta' => (int)($r['sem_resposta'] ?? 0),
            'inexistente'  => (int)($r['inexistente']  ?? 0),
            'recusou'      => (int)($r['recusou']      ?? 0),
            'ultimo'       => $r['ultimo'] ?? null,
        ];
    }

    /**
     * O que o sistema sugere fazer com este eleitor, com base nas ligacoes.
     * Devolve ['motivo' => ..., 'texto' => ...] ou null quando nao ha sugestao.
     * E APENAS UMA SUGESTAO: quem decide continua sendo a pessoa.
     */
    public function sugestao(int $eleitorId): ?array
    {
        $r = $this->resumoEleitor($eleitorId);
        if ($r['atendeu'] > 0) return null;

        if ($r['inexistente'] > 0) {
            return ['motivo' => 'numero_nao_existe',
                    'texto'  => 'A operadora informou que o numero nao existe.'];
        }
        if ($r['recusou'] > 0) {
            return ['motivo' => 'pediu_para_sair',
                    'texto'  => 'A pessoa recusou falar. Confirme se ela pediu para sair da lista.'];
        }
        if ($r['sem_resposta'] >= 3) {
            return ['motivo' => 'nao_atende',
                    'texto'  => $r['sem_resposta'] . ' tentativas sem resposta.'];
        }
        return null;
    }

    /** Contatos de varios eleitores de uma vez (para nao consultar em loop). */
    public function resumoDeVarios(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (empty($ids)) return [];
        $in = implode(',', $ids);

        $linhas = $this->db->query("
            SELECT eleitor_id,
                   COUNT(*)                                         AS tentativas,
                   SUM(resultado = 'atendeu')                       AS atendeu,
                   SUM(resultado IN ('nao_atendeu','caixa_postal')) AS sem_resposta,
                   MAX(criado_em)                                   AS ultimo
              FROM contatos WHERE eleitor_id IN ($in)
             GROUP BY eleitor_id
        ")->fetchAll();

        $out = [];
        foreach ($linhas as $l) {
            $out[(int)$l['eleitor_id']] = $l;
        }
        return $out;
    }

    /**
     * Ultimo contato de cada eleitor da lista, em uma consulta so.
     * Usado pelo painel de pesquisa para ja abrir os cartoes marcados com o
     * que aconteceu na ultima ligacao - sem isso o fiscal ligaria de novo
     * para quem ja foi atendido.
     * @return array<int,array> [eleitor_id => ['resultado','observacao','criado_em']]
     */
    public function ultimoDeVarios(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (empty($ids)) return [];
        $in = implode(',', $ids);

        // O id maior de cada eleitor e sempre o contato mais recente
        // (auto_increment), o que evita depender do relogio.
        $linhas = $this->db->query("
            SELECT c.eleitor_id, c.resultado, c.observacao, c.criado_em, c.usuario_nome
              FROM contatos c
              INNER JOIN (SELECT eleitor_id, MAX(id) AS ult
                            FROM contatos WHERE eleitor_id IN ($in)
                           GROUP BY eleitor_id) u
                      ON u.ult = c.id
        ")->fetchAll();

        $out = [];
        foreach ($linhas as $l) {
            $out[(int)$l['eleitor_id']] = $l;
        }
        return $out;
    }

    /**
     * Quantos eleitores de cada fiscal ja foram contatados na rodada.
     * Alimenta a barra de progresso do painel de pesquisa.
     * @return array<int,array{contatados:int}>
     */
    public function contatadosPorFiscal(?int $pesquisaId = null): array
    {
        $where  = '';
        $params = [];
        if ($pesquisaId) {
            $where = 'AND c.pesquisa_id = :p';
            $params[':p'] = $pesquisaId;
        }

        $st = $this->db->prepare("
            SELECT e.lideranca_id, COUNT(DISTINCT c.eleitor_id) AS contatados
              FROM contatos c
              INNER JOIN eleitores e ON e.id = c.eleitor_id AND e.ativo = 1
             WHERE 1=1 $where
             GROUP BY e.lideranca_id
        ");
        $st->execute($params);

        $out = [];
        foreach ($st->fetchAll() as $l) {
            $out[(int)$l['lideranca_id']] = (int)$l['contatados'];
        }
        return $out;
    }

    /**
     * Produtividade de contato por fiscal na rodada informada
     * (ou em todas, se $pesquisaId for null).
     */
    public function porFiscal(?int $pesquisaId = null): array
    {
        $where  = '';
        $params = [];
        if ($pesquisaId) {
            $where = 'WHERE c.pesquisa_id = :p';
            $params[':p'] = $pesquisaId;
        }

        $st = $this->db->prepare("
            SELECT u.id, u.nome,
                   COUNT(*)                                         AS tentativas,
                   SUM(c.resultado = 'atendeu')                     AS atendeu,
                   SUM(c.resultado IN ('nao_atendeu','caixa_postal')) AS sem_resposta,
                   SUM(c.resultado = 'numero_inexistente')          AS inexistente,
                   COUNT(DISTINCT c.eleitor_id)                     AS eleitores_tocados,
                   MAX(c.criado_em)                                 AS ultimo
              FROM contatos c
              LEFT JOIN usuarios u ON u.id = c.usuario_id
              $where
             GROUP BY u.id, u.nome
             ORDER BY tentativas DESC
        ");
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Totais por resultado, para os cartoes do relatorio. */
    public function totaisPorResultado(?int $pesquisaId = null): array
    {
        $where  = '';
        $params = [];
        if ($pesquisaId) {
            $where = 'WHERE pesquisa_id = :p';
            $params[':p'] = $pesquisaId;
        }
        $st = $this->db->prepare(
            "SELECT resultado, COUNT(*) AS qtd FROM contatos $where GROUP BY resultado"
        );
        $st->execute($params);

        $out = array_fill_keys(array_keys(resultados_contato()), 0);
        foreach ($st->fetchAll() as $r) {
            $out[$r['resultado']] = (int)$r['qtd'];
        }
        return $out;
    }
}
