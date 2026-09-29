<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/models/Tse.php
 * --------------------------------------------------------------
 * Consulta a tabela tse_secoes (base do TSE - perfil eleitor secao)
 * para validacao de zona/secao e auto-preenchimento do cadastro.
 * --------------------------------------------------------------
 */

class Tse
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Indica se a base do TSE foi importada (existe ao menos 1 registro) */
    public function disponivel(): bool
    {
        try {
            $stmt = $this->db->query('SELECT 1 FROM tse_secoes LIMIT 1');
            return (bool)$stmt->fetch();
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Busca dados da secao. Retorna array com municipio/local/total
     * ou null se nao existir.
     */
    public function buscarSecao(int $zona, int $secao): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT nr_zona, nr_secao, nm_municipio, nm_local_votacao, total_eleitores
             FROM tse_secoes
             WHERE nr_zona = :z AND nr_secao = :s
             LIMIT 1'
        );
        $stmt->execute([':z' => $zona, ':s' => $secao]);
        $r = $stmt->fetch();
        return $r ?: null;
    }

    /** True se a combinacao (zona, secao) existe no TSE para AL */
    public function secaoExiste(int $zona, int $secao): bool
    {
        return $this->buscarSecao($zona, $secao) !== null;
    }

    /**
     * Lista os numeros de secao existentes em uma zona (opcionalmente
     * filtrando por municipio).
     */
    public function secoesPorZona(int $zona, ?string $municipio = null): array
    {
        $sql = 'SELECT nr_secao FROM tse_secoes WHERE nr_zona = :z';
        $params = [':z' => $zona];
        if ($municipio !== null && $municipio !== '') {
            $sql .= ' AND nm_municipio = :m';
            $params[':m'] = mb_strtoupper($municipio, 'UTF-8');
        }
        $sql .= ' ORDER BY nr_secao';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(fn($r) => (int)$r['nr_secao'], $stmt->fetchAll());
    }
}
