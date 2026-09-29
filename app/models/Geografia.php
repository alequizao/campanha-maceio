<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/models/Geografia.php
 * --------------------------------------------------------------
 * Models simples (Regiao, Bairro, Zona). Agrupados em um arquivo
 * por compartilharem responsabilidades de leitura geografica.
 * --------------------------------------------------------------
 */

class Regiao
{
    private PDO $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function listar(): array
    {
        return $this->db->query('SELECT * FROM regioes ORDER BY nome')->fetchAll();
    }

    public function buscarPorId(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM regioes WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
}

class Bairro
{
    private PDO $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function listar(?string $cidade = null): array
    {
        if ($cidade) {
            $stmt = $this->db->prepare(
                'SELECT b.*, r.nome AS regiao_nome FROM bairros b
                 LEFT JOIN regioes r ON r.id = b.regiao_id
                 WHERE b.cidade = :c ORDER BY b.nome'
            );
            $stmt->execute([':c' => $cidade]);
            return $stmt->fetchAll();
        }
        return $this->db->query(
            'SELECT b.*, r.nome AS regiao_nome FROM bairros b
             LEFT JOIN regioes r ON r.id = b.regiao_id
             ORDER BY b.cidade, b.nome'
        )->fetchAll();
    }

    public function listarCidades(): array
    {
        return $this->db->query(
            'SELECT DISTINCT cidade FROM bairros ORDER BY cidade'
        )->fetchAll(PDO::FETCH_COLUMN);
    }
}

class Zona
{
    private PDO $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function listar(?string $cidade = null): array
    {
        if ($cidade) {
            $stmt = $this->db->prepare('SELECT * FROM zonas WHERE cidade = :c ORDER BY numero');
            $stmt->execute([':c' => $cidade]);
            return $stmt->fetchAll();
        }
        return $this->db->query('SELECT * FROM zonas ORDER BY cidade, numero')->fetchAll();
    }
}
