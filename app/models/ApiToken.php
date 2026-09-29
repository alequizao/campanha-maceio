<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/models/ApiToken.php
 * --------------------------------------------------------------
 * Tokens de acesso a API REST.
 *
 * O token puro (o que o cliente usa no header Authorization) NUNCA e
 * guardado: o banco tem apenas o sha256 dele. Por isso o valor completo
 * so aparece uma unica vez, na tela, no momento em que e gerado.
 * --------------------------------------------------------------
 */

class ApiToken
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Lista todos os tokens (sem nunca expor o valor real). */
    public function listar(): array
    {
        $sql = "SELECT t.*, u.nome AS criado_por_nome
                FROM api_tokens t
                LEFT JOIN usuarios u ON u.id = t.criado_por
                ORDER BY t.revogado_em IS NOT NULL, t.criado_em DESC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Gera um token novo. Retorna o valor PURO - unica vez que ele existe
     * em texto; o chamador deve mostrar e esquecer.
     */
    public function gerar(string $nome, string $escopo, int $criadoPor): string
    {
        if (!in_array($escopo, ['leitura', 'escrita'], true)) {
            $escopo = 'leitura';
        }
        $nome = trim($nome) !== '' ? trim($nome) : 'Token sem nome';

        $puro    = 'cmz_' . bin2hex(random_bytes(24));
        $prefixo = substr($puro, 0, 12);

        $st = $this->db->prepare(
            'INSERT INTO api_tokens (nome, token_hash, prefixo, escopo, criado_por)
             VALUES (:nome, :hash, :prefixo, :escopo, :por)'
        );
        $st->execute([
            ':nome'    => mb_substr($nome, 0, 120),
            ':hash'    => hash('sha256', $puro),
            ':prefixo' => $prefixo,
            ':escopo'  => $escopo,
            ':por'     => $criadoPor,
        ]);

        return $puro;
    }

    /** Revoga (desativa) um token. Nao apaga: preserva o historico de uso. */
    public function revogar(int $id): void
    {
        $this->db->prepare(
            'UPDATE api_tokens SET revogado_em = NOW() WHERE id = :id AND revogado_em IS NULL'
        )->execute([':id' => $id]);
    }

    /**
     * Valida o token recebido na requisicao.
     * Retorna o registro do token, ou null se invalido/revogado.
     */
    public function validar(string $puro): ?array
    {
        $puro = trim($puro);
        if ($puro === '') return null;

        $st = $this->db->prepare(
            'SELECT * FROM api_tokens
             WHERE token_hash = :h AND revogado_em IS NULL LIMIT 1'
        );
        $st->execute([':h' => hash('sha256', $puro)]);
        $tok = $st->fetch();

        return $tok ?: null;
    }

    /** Marca uso do token (contador + ultimo acesso). */
    public function registrarUso(int $id): void
    {
        $this->db->prepare(
            'UPDATE api_tokens SET total_usos = total_usos + 1, ultimo_uso_em = NOW()
             WHERE id = :id'
        )->execute([':id' => $id]);
    }

    /** Grava a chamada no log, para a aba API mostrar o movimento. */
    public function log(?int $tokenId, string $metodo, string $rota, int $status, ?int $ms): void
    {
        try {
            $this->db->prepare(
                'INSERT INTO api_log (token_id, metodo, rota, status, ip, ms)
                 VALUES (:t, :m, :r, :s, :ip, :ms)'
            )->execute([
                ':t'  => $tokenId,
                ':m'  => mb_substr($metodo, 0, 8),
                ':r'  => mb_substr($rota, 0, 120),
                ':s'  => $status,
                ':ip' => mb_substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45),
                ':ms' => $ms,
            ]);
        } catch (Throwable $e) {
            // O log e acessorio: falha nele nunca pode derrubar a resposta da API.
        }
    }

    /** Ultimas chamadas, para o painel. */
    public function ultimasChamadas(int $limite = 20): array
    {
        $limite = max(1, min(100, $limite));
        $sql = "SELECT l.*, t.nome AS token_nome
                FROM api_log l
                LEFT JOIN api_tokens t ON t.id = l.token_id
                ORDER BY l.id DESC
                LIMIT $limite";
        return $this->db->query($sql)->fetchAll();
    }

    /** Numeros do topo do painel. */
    public function resumo(): array
    {
        $ativos = (int)$this->db->query(
            'SELECT COUNT(*) FROM api_tokens WHERE revogado_em IS NULL'
        )->fetchColumn();
        $chamadas = (int)$this->db->query('SELECT COUNT(*) FROM api_log')->fetchColumn();
        $hoje = (int)$this->db->query(
            'SELECT COUNT(*) FROM api_log WHERE DATE(criado_em) = CURDATE()'
        )->fetchColumn();
        $erros = (int)$this->db->query(
            'SELECT COUNT(*) FROM api_log WHERE status >= 400'
        )->fetchColumn();

        return [
            'tokens_ativos' => $ativos,
            'chamadas'      => $chamadas,
            'chamadas_hoje' => $hoje,
            'erros'         => $erros,
        ];
    }
}
