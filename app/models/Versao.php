<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/models/Versao.php
 * --------------------------------------------------------------
 * Historico de versoes do sistema - usado como prestacao de contas
 * com o cliente: o que foi entregue, quando, e de que tipo
 * (novo / melhoria / correcao).
 *
 * Versoes com origem = 'estimada' foram reconstruidas a partir do
 * codigo e das datas dos arquivos, porque o projeto nao mantinha
 * registro. Elas ficam marcadas na tela para nao serem confundidas
 * com historico real.
 * --------------------------------------------------------------
 */

class Versao
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Todas as versoes, da mais recente para a mais antiga, com itens. */
    public function listar(): array
    {
        $versoes = $this->db->query(
            'SELECT * FROM versoes ORDER BY lancada_em DESC, id DESC'
        )->fetchAll();

        if (empty($versoes)) return [];

        $itens = $this->db->query(
            'SELECT * FROM versao_itens ORDER BY versao_id, ordem, id'
        )->fetchAll();

        $porVersao = [];
        foreach ($itens as $i) {
            $porVersao[(int)$i['versao_id']][] = $i;
        }
        foreach ($versoes as &$v) {
            $v['itens'] = $porVersao[(int)$v['id']] ?? [];
        }
        unset($v);

        return $versoes;
    }

    /** Contagem por tipo de entrega, para o resumo da prestacao de contas. */
    public function resumo(): array
    {
        $total = (int)$this->db->query('SELECT COUNT(*) FROM versoes')->fetchColumn();

        $porTipo = ['novo' => 0, 'melhoria' => 0, 'correcao' => 0];
        $linhas = $this->db->query(
            'SELECT tipo, COUNT(*) AS qtd FROM versao_itens GROUP BY tipo'
        )->fetchAll();
        foreach ($linhas as $l) {
            $porTipo[$l['tipo']] = (int)$l['qtd'];
        }

        $primeira = $this->db->query(
            'SELECT MIN(lancada_em) FROM versoes'
        )->fetchColumn();
        $ultima = $this->db->query(
            'SELECT MAX(lancada_em) FROM versoes'
        )->fetchColumn();

        return [
            'total_versoes' => $total,
            'entregas'      => array_sum($porTipo),
            'por_tipo'      => $porTipo,
            'primeira'      => $primeira,
            'ultima'        => $ultima,
        ];
    }

    /**
     * Cadastra sozinho, a partir de config/changelog.php, as versoes que
     * ainda nao existem no banco. Nunca altera versoes ja cadastradas.
     * Retorna quantas foram criadas.
     */
    public function sincronizar(): int
    {
        $arq = dirname(__DIR__, 2) . '/config/changelog.php';
        if (!is_file($arq)) return 0;
        $lista = require $arq;
        $existe = $this->db->prepare('SELECT 1 FROM versoes WHERE versao = :v LIMIT 1');
        $criadas = 0;
        foreach ($lista as [$versao, $titulo, $data, $resumo, $itens]) {
            $existe->execute([':v' => $versao]);
            if ($existe->fetchColumn()) continue;
            $dados = ['versao' => $versao, 'titulo' => $titulo, 'lancada_em' => $data,
                      'resumo' => $resumo, 'itens' => [], 'itens_tipo' => []];
            foreach ($itens as [$tp, $ds]) { $dados['itens'][] = $ds; $dados['itens_tipo'][] = $tp; }
            $this->salvar($dados);
            $criadas++;
        }
        return $criadas;
    }

    /** Cria (ou atualiza, se a versao ja existir) um registro + itens. */
    public function salvar(array $dados): int
    {
        $versao = trim($dados['versao'] ?? '');
        $titulo = trim($dados['titulo'] ?? '');
        if ($versao === '' || $titulo === '') {
            throw new Exception('Informe a versao e o titulo.');
        }

        $data = trim($dados['lancada_em'] ?? '');
        if ($data === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            throw new Exception('Informe a data no formato correto.');
        }

        $st = $this->db->prepare('SELECT id FROM versoes WHERE versao = :v LIMIT 1');
        $st->execute([':v' => $versao]);
        $id = (int)$st->fetchColumn();

        if ($id) {
            $this->db->prepare(
                'UPDATE versoes SET titulo = :t, resumo = :r, lancada_em = :d,
                        origem = :o WHERE id = :id'
            )->execute([
                ':t'  => mb_substr($titulo, 0, 160),
                ':r'  => $dados['resumo'] ?? null,
                ':d'  => $data,
                ':o'  => 'registrada',
                ':id' => $id,
            ]);
            $this->db->prepare('DELETE FROM versao_itens WHERE versao_id = :id')
                     ->execute([':id' => $id]);
        } else {
            $this->db->prepare(
                'INSERT INTO versoes (versao, titulo, resumo, lancada_em, origem)
                 VALUES (:v, :t, :r, :d, :o)'
            )->execute([
                ':v' => mb_substr($versao, 0, 20),
                ':t' => mb_substr($titulo, 0, 160),
                ':r' => $dados['resumo'] ?? null,
                ':d' => $data,
                ':o' => 'registrada',
            ]);
            $id = (int)$this->db->lastInsertId();
        }

        $itens = $dados['itens'] ?? [];
        $tipos = $dados['itens_tipo'] ?? [];
        $ordem = 0;
        $ins = $this->db->prepare(
            'INSERT INTO versao_itens (versao_id, tipo, descricao, ordem)
             VALUES (:v, :t, :d, :o)'
        );
        foreach ($itens as $k => $desc) {
            $desc = trim((string)$desc);
            if ($desc === '') continue;
            $tipo = $tipos[$k] ?? 'novo';
            if (!in_array($tipo, ['novo','melhoria','correcao'], true)) $tipo = 'novo';
            $ins->execute([
                ':v' => $id,
                ':t' => $tipo,
                ':d' => mb_substr($desc, 0, 400),
                ':o' => $ordem++,
            ]);
        }

        return $id;
    }

    public function remover(int $id): void
    {
        // versao_itens sai junto pela FK ON DELETE CASCADE.
        $this->db->prepare('DELETE FROM versoes WHERE id = :id')->execute([':id' => $id]);
    }
}
