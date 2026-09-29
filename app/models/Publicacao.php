<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/models/Publicacao.php
 * --------------------------------------------------------------
 * Mural de campanha: postagens de midias (imagem/video/link)
 * criadas pela supervisao e visiveis por todos os usuarios.
 * --------------------------------------------------------------
 */

class Publicacao
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Lista publicacoes ativas (mais recentes primeiro). */
    public function listar(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        $sql = "SELECT p.*, u.nome AS autor_nome
                FROM publicacoes p
                INNER JOIN usuarios u ON u.id = p.autor_id
                WHERE p.ativo = 1
                ORDER BY p.created_at DESC
                LIMIT $limit";
        return $this->db->query($sql)->fetchAll();
    }

    public function buscarPorId(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM publicacoes WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Cria uma publicacao.
     * @return int ID criado
     */
    public function criar(array $dados): int
    {
        $texto    = trim((string)($dados['texto'] ?? ''));
        $linkUrl  = trim((string)($dados['link_url'] ?? ''));
        $midiaPath= $dados['midia_path'] ?? null;
        $midiaTipo= $dados['midia_tipo'] ?? 'nenhum';

        if ($texto === '' && empty($midiaPath) && $linkUrl === '') {
            throw new Exception('A publicacao precisa de um texto, uma midia ou um link.');
        }
        if ($linkUrl !== '' && !preg_match('~^https?://~i', $linkUrl)) {
            $linkUrl = 'https://' . $linkUrl;
        }

        $sql = 'INSERT INTO publicacoes
                (autor_id, texto, midia_path, midia_tipo, link_url, link_label, ativo)
                VALUES (:autor, :texto, :mpath, :mtipo, :link, :label, 1)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':autor' => (int)$dados['autor_id'],
            ':texto' => $texto !== '' ? $texto : null,
            ':mpath' => $midiaPath ?: null,
            ':mtipo' => in_array($midiaTipo, ['nenhum','imagem','video'], true) ? $midiaTipo : 'nenhum',
            ':link'  => $linkUrl !== '' ? $linkUrl : null,
            ':label' => !empty($dados['link_label']) ? trim($dados['link_label']) : null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /** Remove a publicacao (e o arquivo de midia, se houver). */
    public function remover(int $id): bool
    {
        $pub = $this->buscarPorId($id);
        if (!$pub) return false;
        if (!empty($pub['midia_path'])) {
            $file = BASE_PATH . '/' . ltrim($pub['midia_path'], '/');
            if (is_file($file)) @unlink($file);
        }
        return $this->db->prepare('DELETE FROM publicacoes WHERE id = :id')
                        ->execute([':id' => $id]);
    }
}
