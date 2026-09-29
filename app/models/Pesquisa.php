<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/models/Pesquisa.php
 * --------------------------------------------------------------
 * RODADAS DE PESQUISA (1a, 2a, 3a...).
 *
 * A campanha trabalha em etapas: monta a base, liga para todo mundo,
 * corrige, liga de novo. Cada etapa e uma "pesquisa". O sistema guarda em
 * qual rodada cada eleitor e cada fiscal entrou, e em qual rodada cada
 * exclusao aconteceu - e assim da para provar o trabalho feito em cada uma.
 *
 * SO UMA rodada fica ATIVA por vez. Todo cadastro novo (eleitor ou usuario)
 * nasce carimbado com a rodada ativa, sem ninguem precisar escolher nada.
 * Quem controla isso e a tela /pesquisas (supervisao e master).
 * --------------------------------------------------------------
 */

class Pesquisa
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Todas as rodadas, da mais recente para a mais antiga. */
    public function listar(): array
    {
        return $this->db->query(
            'SELECT * FROM pesquisas ORDER BY numero DESC'
        )->fetchAll();
    }

    /** A rodada em andamento. Null se ninguem ativou nenhuma. */
    public function ativa(): ?array
    {
        $r = $this->db->query(
            'SELECT * FROM pesquisas WHERE ativa = 1 ORDER BY numero DESC LIMIT 1'
        )->fetch();
        return $r ?: null;
    }

    /**
     * ID da rodada ativa - e o que vai no carimbo de todo cadastro novo.
     * Se nao houver rodada ativa, devolve null (o cadastro continua
     * funcionando, so fica sem classificacao ate alguem ativar uma).
     */
    public function idAtiva(): ?int
    {
        $a = $this->ativa();
        return $a ? (int)$a['id'] : null;
    }

    public function buscarPorId(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM pesquisas WHERE id = :id LIMIT 1');
        $st->execute([':id' => $id]);
        $r = $st->fetch();
        return $r ?: null;
    }

    /** Mapa [id => numero] para etiquetar listas sem repetir consulta. */
    public function mapaNumeros(): array
    {
        $out = [];
        foreach ($this->db->query('SELECT id, numero FROM pesquisas')->fetchAll() as $p) {
            $out[(int)$p['id']] = (int)$p['numero'];
        }
        return $out;
    }

    /** Rotulo curto: 1 -> "1a", 2 -> "2a". */
    public static function rotulo(?int $numero): string
    {
        return $numero ? $numero . 'a' : '-';
    }

    /**
     * Cria ou atualiza uma rodada.
     * O numero e unico: se ja existir, atualiza aquele registro.
     */
    public function salvar(array $dados): int
    {
        $numero = (int)($dados['numero'] ?? 0);
        $nome   = trim((string)($dados['nome'] ?? ''));
        $inicio = trim((string)($dados['data_inicio'] ?? ''));
        $fim    = trim((string)($dados['data_fim'] ?? ''));

        if ($numero < 1) {
            throw new Exception('Informe o numero da pesquisa (1, 2, 3...).');
        }
        if ($nome === '') {
            $nome = $numero . 'a Pesquisa';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $inicio)) {
            throw new Exception('Informe a data de inicio.');
        }
        if ($fim !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fim)) {
            throw new Exception('Data de encerramento invalida.');
        }
        if ($fim !== '' && $fim < $inicio) {
            throw new Exception('O encerramento nao pode ser antes do inicio.');
        }

        $st = $this->db->prepare('SELECT id FROM pesquisas WHERE numero = :n LIMIT 1');
        $st->execute([':n' => $numero]);
        $id = (int)$st->fetchColumn();

        if ($id) {
            $this->db->prepare(
                'UPDATE pesquisas SET nome = :nome, descricao = :desc,
                        data_inicio = :ini, data_fim = :fim WHERE id = :id'
            )->execute([
                ':nome' => mb_substr($nome, 0, 120),
                ':desc' => mb_substr((string)($dados['descricao'] ?? ''), 0, 255) ?: null,
                ':ini'  => $inicio,
                ':fim'  => $fim !== '' ? $fim : null,
                ':id'   => $id,
            ]);
            return $id;
        }

        $this->db->prepare(
            'INSERT INTO pesquisas (numero, nome, descricao, data_inicio, data_fim, ativa)
             VALUES (:n, :nome, :desc, :ini, :fim, 0)'
        )->execute([
            ':n'    => $numero,
            ':nome' => mb_substr($nome, 0, 120),
            ':desc' => mb_substr((string)($dados['descricao'] ?? ''), 0, 255) ?: null,
            ':ini'  => $inicio,
            ':fim'  => $fim !== '' ? $fim : null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Coloca esta rodada em andamento e encerra as outras.
     * A rodada anterior recebe data_fim = ontem, para o historico ficar
     * com um intervalo continuo e sem sobreposicao.
     */
    public function ativar(int $id): void
    {
        $alvo = $this->buscarPorId($id);
        if (!$alvo) {
            throw new Exception('Pesquisa nao encontrada.');
        }

        $this->db->beginTransaction();
        try {
            $anterior = $this->ativa();
            if ($anterior && (int)$anterior['id'] !== $id && empty($anterior['data_fim'])) {
                $this->db->prepare(
                    'UPDATE pesquisas SET data_fim = :d WHERE id = :id'
                )->execute([
                    ':d'  => date('Y-m-d', strtotime('-1 day')),
                    ':id' => (int)$anterior['id'],
                ]);
            }
            $this->db->exec('UPDATE pesquisas SET ativa = 0');
            $this->db->prepare(
                'UPDATE pesquisas SET ativa = 1, data_fim = NULL WHERE id = :id'
            )->execute([':id' => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Numeros de cada rodada para o comparativo:
     * quantos entraram, quantos continuam ativos, quantos sairam e por que.
     */
    public function comparativo(): array
    {
        return $this->db->query("
            SELECT p.id, p.numero, p.nome, p.data_inicio, p.data_fim, p.ativa,
                   (SELECT COUNT(*) FROM eleitores e WHERE e.pesquisa_id = p.id)                  AS cadastrados,
                   (SELECT COUNT(*) FROM eleitores e WHERE e.pesquisa_id = p.id AND e.ativo = 1)  AS ativos,
                   (SELECT COUNT(*) FROM eleitores e WHERE e.pesquisa_id = p.id AND e.ativo = 0)  AS excluidos,
                   (SELECT COUNT(*) FROM eleitores e WHERE e.excluido_pesquisa_id = p.id)         AS saidas_na_rodada,
                   (SELECT COUNT(*) FROM eleitores e WHERE e.pesquisa_id = p.id
                       AND e.ativo = 1 AND e.status = 'confirmado')                               AS confirmados,
                   (SELECT COUNT(*) FROM usuarios u WHERE u.pesquisa_id = p.id AND u.tipo = 'fiscal')       AS fiscais,
                   (SELECT COUNT(*) FROM usuarios u WHERE u.pesquisa_id = p.id AND u.tipo = 'coordenador')  AS coordenadores,
                   (SELECT COUNT(*) FROM contatos c WHERE c.pesquisa_id = p.id)                   AS contatos
              FROM pesquisas p
             ORDER BY p.numero
        ")->fetchAll();
    }
}
