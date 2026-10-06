<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/ApuracaoController.php
 * --------------------------------------------------------------
 * APURACAO DE VOTOS (so leitura, nao grava no banco) - mostra o
 * resultado oficial do TSE de Samyra do Basto (Dep. Federal 5544) e
 * Andre Silva (Dep. Estadual 15444) em Alagoas, eleicao de 04/10/2026.
 *
 * Fonte: arquivo de totalizacao publico do TSE
 *   resultados.tse.jus.br/oficial/ele2026/<eleicao>/dados/al/al-c<cargo>-e<eleicao>-u.json
 * Cache de 60 s em storage/; se o TSE falhar, usa a ultima copia.
 * ?ajax=1 devolve JSON (a tela se atualiza sozinha a cada 60 s).
 * --------------------------------------------------------------
 */

class ApuracaoController extends Controller
{
    private const ELEICAO = '006259'; // Eleicao Ordinaria Estadual 2026 - 1o turno (cd 6259)
    private const URL     = 'https://resultados.tse.jus.br/oficial/ele2026/6259/dados/al/al-c%04d-e%s-u.json';
    private const TTL     = 60;

    /** cargo_tse: 6 = Deputado Federal, 7 = Deputado Estadual. Ordem da urna. */
    public const CANDIDATOS = [
        ['cargo_tse' => 6, 'cargo' => 'Deputada Federal',  'numero' => '5544',  'nome' => 'SAMYRA DO BASTO', 'foto' => 'samyra.jpg'],
        ['cargo_tse' => 7, 'cargo' => 'Deputado Estadual', 'numero' => '15444', 'nome' => 'ANDRÉ SILVA',     'foto' => 'andre.jpg'],
    ];

    private const BASE_TSE = 'https://resultados.tse.jus.br/oficial/ele2026';
    private const ABAS = ['resumo' => 'Resumo', 'zonas' => 'Por zona', 'secoes' => 'Por seção', 'eleitores' => 'Por eleitor', 'municipios' => 'Por município', 'equipe' => 'Equipe', 'fontes' => 'Fontes'];

    /** Links de origem dos dados (mostrados na tela). */
    public static function urlUf(int $cargo): string { return sprintf('%s/6259/dados/al/al-c%04d-e006259-u.json', self::BASE_TSE, $cargo); }
    public static function urlMun(int $mun, int $cargo): string { return sprintf('%s/6259/dados/al/al%05d-c%04d-e006259-u.json', self::BASE_TSE, $mun, $cargo); }
    public static function urlBu(int $mun, int $zona, int $secao, string $hash): string
    {
        return sprintf('%s/arquivo-urna/3220/dados/al/%05d/%04d/%04d/%s/o03220al%05d%04d%04d-bu.dat', self::BASE_TSE, $mun, $zona, $secao, $hash, $mun, $zona, $secao);
    }
    public static function urlAux(int $mun, int $zona, int $secao): string
    {
        return sprintf('%s/arquivo-urna/3220/dados/al/%05d/%04d/%04d/p003220-al-m%05d-z%04d-s%04d-aux.json', self::BASE_TSE, $mun, $zona, $secao, $mun, $zona, $secao);
    }

    /**
     * BALANCO de uma secao (ou soma de secoes) para um candidato.
     * $cad = eleitores ativos cadastrados (todos foram cadastrados para votar nos DOIS candidatos,
     *        entao n_fed = n_est = total; as marcacoes federal/estadual NAO entram na conta);
     * $v = votos do candidato nessas secoes; $taxa = comparecimento da secao (0..1).
     * - cob   : parte dos cadastrados "coberta" pelos votos = min(v, cad) / cad  (null se cad = 0)
     * - min   : minimo que NAO votou nele = max(cad - v, 0)
     * - falta : desses, quantos provavelmente faltaram = cad x (1 - taxa), limitado ao minimo
     * - outro : o resto, que compareceu mas (provavelmente) votou em outro / branco / nulo
     * E estimativa por secao: nunca diz o voto de uma pessoa.
     */
    public static function balanco(float $cad, float $v, float $taxa): array
    {
        $min = max($cad - $v, 0.0);
        $falta = min($min, $cad * (1 - $taxa));
        return ['cad' => $cad, 'cob' => $cad > 0 ? min($v, $cad) / $cad : null, 'min' => $min, 'falta' => $falta, 'outro' => $min - $falta];
    }

    /** Verde >= 80 %, amarelo >= 50 %, vermelho abaixo. Devolve [classe, rotulo]. */
    public static function semaforo(?float $cob): array
    {
        if ($cob === null) return ['', 'sem cadastrados'];
        if ($cob >= 0.8) return ['verde', 'bom'];
        if ($cob >= 0.5) return ['amarelo', 'atenção'];
        return ['vermelho', 'baixo'];
    }

    public function index(): void
    {
        $user = $this->requerAutenticacao();
        $aba = $_GET['aba'] ?? 'resumo';
        if (!isset(self::ABAS[$aba])) $aba = 'resumo';
        $pdo = Database::getInstance();
        $dados = ['aba' => $aba, 'abas' => self::ABAS, 'usuario' => $user, 'gerado_em' => date('d/m/Y H:i:s'),
                  'carga' => $this->carga($pdo)];

        if ($aba === 'resumo') {
            $res = [];
            foreach (self::CANDIDATOS as $c) $res[] = $this->resumo($c);
            if ($this->ehAjax()) $this->json(['ok' => true, 'resultados' => $res, 'gerado_em' => $dados['gerado_em']]);
            $dados['resultados'] = $res;
            $dados += $this->nasSecoesDosEleitores($pdo, $user);
        } elseif ($aba === 'zonas') {
            $dados['linhas'] = $this->porZona($pdo, $user);
        } elseif ($aba === 'secoes') {
            $dados += $this->porSecao($pdo, $user);
        } elseif ($aba === 'eleitores') {
            $dados += $this->porEleitor($pdo, $user);
        } elseif ($aba === 'municipios') {
            $dados['linhas'] = $this->porMunicipio($pdo, $user);
        } elseif ($aba === 'equipe') {
            $dados['coords'] = $this->porEquipe($pdo, $user);
        }
        $this->view('apuracao/index', $dados);
    }

    /**
     * Dados para o bloco "Apuracao" do Dashboard. Usa a copia salva do TSE (nao espera a rede se ja existe)
     * e o balanco no recorte de hierarquia de $user. Nunca lanca: se algo falhar, devolve ['ok' => false].
     */
    public function dadosPainel(array $user): array
    {
        try {
            $pdo = Database::getInstance();
            $res = [];
            foreach (self::CANDIDATOS as $c) $res[] = $this->resumo($c, true);
            if (empty($res[0]['ok'])) return ['ok' => false];
            // Seccoes onde o usuario tem eleitores; o balanco usa os cadastrados da CAMPANHA INTEIRA em cada secao
            // (os votos da secao incluem eleitores de outros fiscais - comparar com so os do usuario inflaria a cobertura).
            [$ec, $p] = $this->sqlEleitores($user);
            $st = $pdo->prepare("SELECT COUNT(*) secoes, SUM(ec.n) meus, SUM(g.cad) cad6, SUM(g.cad) cad7,
                       SUM(LEAST(a.v6, g.cad)) cob6, SUM(LEAST(a.v7, g.cad)) cob7,
                       SUM(GREATEST(g.cad - a.v6, 0)) min6, SUM(GREATEST(g.cad - a.v7, 0)) min7
                FROM $ec ec
                JOIN (SELECT CAST(e.zona_eleitoral AS UNSIGNED) zona, COALESCE(ag.principal, CAST(e.secao AS UNSIGNED)) secao, COUNT(*) cad
                        FROM eleitores e
                        LEFT JOIN apuracao_agregadas ag ON ag.zona = CAST(e.zona_eleitoral AS UNSIGNED) AND ag.secao = CAST(e.secao AS UNSIGNED)
                       WHERE e.ativo = 1 GROUP BY 1, 2) g ON g.zona = ec.zona AND g.secao = ec.secao
                JOIN (SELECT " . self::COLS_PIVOT . " " . self::SQL_PIVOT . " WHERE f.cargo = 6) a ON a.zona = ec.zona AND a.secao = ec.secao");
            $st->execute($p);
            return ['ok' => true, 'resultados' => $res, 'kpi' => $st->fetch(PDO::FETCH_ASSOC) ?: [], 'carga' => $this->carga($pdo)];
        } catch (Throwable $e) {
            error_log('dashboard apuracao: ' . $e->getMessage());
            return ['ok' => false];
        }
    }

    /** Quando os dados por secao/municipio foram baixados do TSE. */
    private function carga(PDO $pdo): array
    {
        $a = $pdo->query("SELECT COUNT(DISTINCT zona, secao) n, MAX(baixado_em) em, MAX(recebido_em) rec FROM apuracao_secoes")->fetch(PDO::FETCH_ASSOC);
        $m = $pdo->query("SELECT COUNT(DISTINCT cd_municipio) n, MAX(baixado_em) em FROM apuracao_municipios")->fetch(PDO::FETCH_ASSOC);
        $pend = [];
        try {
            $pend = $pdo->query("SELECT p.nm_municipio, p.zona, p.secao, p.verificado_em,
                    (SELECT COUNT(*) FROM eleitores e WHERE e.ativo = 1 AND CAST(e.zona_eleitoral AS UNSIGNED) = p.zona AND CAST(e.secao AS UNSIGNED) = p.secao) eleitores
                FROM apuracao_pendentes p ORDER BY p.zona, p.secao")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) { /* tabela criada pelo sync */ }
        return ['secoes' => (int)$a['n'], 'secoes_em' => $a['em'], 'municipios' => (int)$m['n'], 'mun_em' => $m['em'], 'pendentes' => $pend];
    }

    /** Subconsulta "eleitores cadastrados ativos por zona/secao", respeitando a hierarquia. */
    private function sqlEleitores(array $user, ?int $fiscal = null): array
    {
        $w = ['e.ativo = 1']; $p = [];
        if ($user['tipo'] === 'coordenador') { $w[] = 'e.lideranca_id IN (SELECT id FROM usuarios WHERE delegado_id = :uid)'; $p[':uid'] = (int)$user['id']; }
        elseif ($user['tipo'] === 'fiscal')  { $w[] = 'e.lideranca_id = :uid'; $p[':uid'] = (int)$user['id']; }
        if ($fiscal) { $w[] = 'e.lideranca_id = :fisc'; $p[':fisc'] = $fiscal; }
        // Secao agregada: o eleitor vota na urna da secao principal (apuracao_agregadas), que e quem tem boletim.
        $sql = "(SELECT CAST(e.zona_eleitoral AS UNSIGNED) zona, COALESCE(ag.principal, CAST(e.secao AS UNSIGNED)) secao,
                        COUNT(*) n, SUM(ag.principal IS NOT NULL) n_agr, COUNT(*) n_fed, COUNT(*) n_est, 0 n_sem
                   FROM eleitores e
                   LEFT JOIN apuracao_agregadas ag ON ag.zona = CAST(e.zona_eleitoral AS UNSIGNED) AND ag.secao = CAST(e.secao AS UNSIGNED)
                  WHERE " . implode(' AND ', $w) . " GROUP BY 1, 2)";
        return [$sql, $p];
    }

    /** Pivot federal + estadual por secao (uma linha por secao). */
    private const SQL_PIVOT = "FROM apuracao_secoes f
        JOIN apuracao_secoes s ON s.cargo = 7 AND s.zona = f.zona AND s.secao = f.secao";
    private const COLS_PIVOT = "f.cd_municipio, f.nm_municipio, f.zona, f.secao, f.aptos, f.comparecimento, f.hash_bu,
        f.votos_cand v6, (f.votos_nominais + f.votos_legenda) val6, f.votos_partido p6,
        s.votos_cand v7, (s.votos_nominais + s.votos_legenda) val7, s.votos_partido p7";

    private function nasSecoesDosEleitores(PDO $pdo, array $user): array
    {
        [$ec, $p] = $this->sqlEleitores($user);
        $st = $pdo->prepare("SELECT COUNT(*) secoes, SUM(ec.n) eleitores, SUM(a.v6) v6, SUM(a.val6) val6, SUM(a.v7) v7, SUM(a.val7) val7,
                   SUM(a.v6 = 0) zero6, SUM(a.v7 = 0) zero7,
                   SUM(ec.n_fed) cad6, SUM(ec.n_est) cad7, SUM(ec.n_sem) sem_marca,
                   SUM(LEAST(a.v6, ec.n_fed)) cob6, SUM(LEAST(a.v7, ec.n_est)) cob7,
                   SUM(GREATEST(ec.n_fed - a.v6, 0)) min6, SUM(GREATEST(ec.n_est - a.v7, 0)) min7,
                   SUM(LEAST(GREATEST(ec.n_fed - a.v6, 0), ec.n_fed * (1 - a.comparecimento / NULLIF(a.aptos, 0)))) falta6,
                   SUM(LEAST(GREATEST(ec.n_est - a.v7, 0), ec.n_est * (1 - a.comparecimento / NULLIF(a.aptos, 0)))) falta7
            FROM $ec ec JOIN (SELECT " . self::COLS_PIVOT . " " . self::SQL_PIVOT . " WHERE f.cargo = 6) a ON a.zona = ec.zona AND a.secao = ec.secao");
        $st->execute($p);
        $k = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $sem = $pdo->prepare("SELECT COUNT(*) FROM $ec ec WHERE NOT EXISTS (SELECT 1 FROM apuracao_secoes x WHERE x.cargo = 6 AND x.zona = ec.zona AND x.secao = ec.secao)
              AND NOT EXISTS (SELECT 1 FROM apuracao_pendentes pp WHERE pp.zona = ec.zona AND pp.secao = ec.secao)");
        $sem->execute($p);
        $zeros = $pdo->prepare("SELECT a.nm_municipio, a.zona, a.secao, ec.n, a.v6, a.v7
            FROM $ec ec JOIN (SELECT " . self::COLS_PIVOT . " " . self::SQL_PIVOT . " WHERE f.cargo = 6) a ON a.zona = ec.zona AND a.secao = ec.secao
            WHERE a.v6 = 0 OR a.v7 = 0 ORDER BY ec.n DESC LIMIT 15");
        $zeros->execute($p);
        $top = $pdo->prepare("SELECT a.nm_municipio, a.zona, a.secao, ec.n, a.v6, a.v7
            FROM $ec ec JOIN (SELECT " . self::COLS_PIVOT . " " . self::SQL_PIVOT . " WHERE f.cargo = 6) a ON a.zona = ec.zona AND a.secao = ec.secao
            ORDER BY (a.v6 + a.v7) DESC LIMIT 10");
        $top->execute($p);
        return ['kpi' => $k, 'sem_dado' => (int)$sem->fetchColumn(), 'zeros' => $zeros->fetchAll(PDO::FETCH_ASSOC), 'top' => $top->fetchAll(PDO::FETCH_ASSOC)];
    }

    private function porZona(PDO $pdo, array $user): array
    {
        [$ec, $p] = $this->sqlEleitores($user);
        $st = $pdo->prepare("SELECT a.zona, GROUP_CONCAT(DISTINCT a.nm_municipio ORDER BY a.nm_municipio SEPARATOR ', ') municipios,
                COUNT(*) secoes, SUM(a.aptos) aptos, SUM(a.comparecimento) comp,
                SUM(a.v6) v6, SUM(a.val6) val6, SUM(a.v7) v7, SUM(a.val7) val7,
                COALESCE(SUM(ec.n), 0) eleitores, SUM(ec.n IS NOT NULL) secoes_com
            FROM (SELECT " . self::COLS_PIVOT . " " . self::SQL_PIVOT . " WHERE f.cargo = 6) a
            LEFT JOIN $ec ec ON ec.zona = a.zona AND ec.secao = a.secao
            GROUP BY a.zona ORDER BY eleitores DESC, a.zona");
        $st->execute($p);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    private function porSecao(PDO $pdo, array $user): array
    {
        $fiscal = (int)($_GET['fiscal'] ?? 0) ?: null;
        $fiscalNome = null;
        if ($fiscal) {
            $f = $pdo->prepare("SELECT id, nome, delegado_id FROM usuarios WHERE id = ? AND tipo = 'fiscal'");
            $f->execute([$fiscal]); $f = $f->fetch(PDO::FETCH_ASSOC);
            $ok = $f && (in_array($user['tipo'], ['supervisao', 'master'], true)
                || ($user['tipo'] === 'coordenador' && (int)$f['delegado_id'] === (int)$user['id'])
                || ($user['tipo'] === 'fiscal' && (int)$f['id'] === (int)$user['id']));
            if (!$ok) { $fiscal = null; } else { $fiscalNome = $f['nome']; }
        }
        [$ec, $p] = $this->sqlEleitores($user, $fiscal);

        $mun   = (int)($_GET['mun'] ?? 0);
        $zona  = (int)($_GET['zona'] ?? 0);
        $busca = trim((string)($_GET['q'] ?? ''));
        $todas = ($_GET['todas'] ?? '') === '1' && !$fiscal;
        $ord   = $_GET['ord'] ?? 'eleitores';
        $ordens = ['eleitores' => 'eleitores DESC, a.zona, a.secao', 'fed' => 'a.v6 DESC', 'est' => 'a.v7 DESC',
                   'pctfed' => '(a.v6 / NULLIF(a.val6,0)) DESC', 'pctest' => '(a.v7 / NULLIF(a.val7,0)) DESC', 'secao' => 'a.zona, a.secao'];
        if (!isset($ordens[$ord])) $ord = 'eleitores';

        $w = []; $pw = [];
        if (!$todas) $w[] = 'ec.n IS NOT NULL';
        if ($mun)  { $w[] = 'a.cd_municipio = :mun';  $pw[':mun'] = $mun; }
        if ($zona) { $w[] = 'a.zona = :zona';         $pw[':zona'] = $zona; }
        if ($busca !== '') { $w[] = '(t.nm_local_votacao LIKE :q1 OR a.nm_municipio LIKE :q2 OR CAST(a.secao AS CHAR) = :qn)'; $pw[':q1'] = "%$busca%"; $pw[':q2'] = "%$busca%"; $pw[':qn'] = $busca; }
        $where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
        $from = "FROM (SELECT " . self::COLS_PIVOT . " " . self::SQL_PIVOT . " WHERE f.cargo = 6) a
                 LEFT JOIN $ec ec ON ec.zona = a.zona AND ec.secao = a.secao
                 LEFT JOIN (SELECT nr_zona, nr_secao, MAX(nm_local_votacao) nm_local_votacao FROM tse_secoes GROUP BY 1, 2) t ON t.nr_zona = a.zona AND t.nr_secao = a.secao
                 $where";
        $params = $p + $pw;

        $tot = $pdo->prepare("SELECT COUNT(*) secoes, COALESCE(SUM(ec.n),0) eleitores, COALESCE(SUM(a.v6),0) v6, COALESCE(SUM(a.v7),0) v7, COALESCE(SUM(a.val6),0) val6, COALESCE(SUM(a.val7),0) val7,
            COALESCE(SUM(ec.n_fed),0) cad6, COALESCE(SUM(ec.n_est),0) cad7,
            COALESCE(SUM(LEAST(a.v6, COALESCE(ec.n_fed,0))),0) cob6, COALESCE(SUM(LEAST(a.v7, COALESCE(ec.n_est,0))),0) cob7,
            COALESCE(SUM(GREATEST(COALESCE(ec.n_fed,0) - a.v6, 0)),0) min6, COALESCE(SUM(GREATEST(COALESCE(ec.n_est,0) - a.v7, 0)),0) min7 $from");
        $tot->execute($params); $tot = $tot->fetch(PDO::FETCH_ASSOC);

        $csv = ($_GET['formato'] ?? '') === 'csv';
        $porPag = 50; $pag = max(1, (int)($_GET['pag'] ?? 1));
        $lim = $csv ? '' : ' LIMIT ' . $porPag . ' OFFSET ' . (($pag - 1) * $porPag);
        $st = $pdo->prepare("SELECT a.*, COALESCE(ec.n, 0) eleitores, COALESCE(ec.n_agr, 0) n_agr, COALESCE(ec.n_fed, 0) cad6, COALESCE(ec.n_est, 0) cad7,
            a.comparecimento / NULLIF(a.aptos, 0) taxa, t.nm_local_votacao $from ORDER BY {$ordens[$ord]}$lim");
        $st->execute($params);
        $linhas = $st->fetchAll(PDO::FETCH_ASSOC);

        if ($csv) { $this->csvSecoes($linhas); }

        $muns = $pdo->query("SELECT DISTINCT cd_municipio, nm_municipio FROM apuracao_secoes ORDER BY nm_municipio")->fetchAll(PDO::FETCH_ASSOC);
        $zonas = $pdo->query("SELECT DISTINCT zona FROM apuracao_secoes ORDER BY zona")->fetchAll(PDO::FETCH_COLUMN);
        return ['linhas' => $linhas, 'tot' => $tot, 'pag' => $pag, 'por_pag' => $porPag, 'muns' => $muns, 'zonas' => $zonas,
                'f' => ['mun' => $mun, 'zona' => $zona, 'q' => $busca, 'todas' => $todas, 'ord' => $ord, 'fiscal' => $fiscal], 'fiscal_nome' => $fiscalNome];
    }

    /**
     * Aba "Por eleitor": a lista de eleitores ativos (hierarquia respeitada) com o balanco da SECAO de cada um.
     * O numero e da secao - igual para todos que votam nela - e NUNCA diz como a pessoa votou.
     */
    private function porEleitor(PDO $pdo, array $user): array
    {
        $model = new Eleitor();
        $f = [
            'nome'         => trim((string)($_GET['nome'] ?? '')),
            'lideranca_id' => (int)($_GET['fiscal'] ?? 0) ?: '',
            'zona'         => (int)($_GET['zona'] ?? 0) ?: '',
            'secao'        => (int)($_GET['secao'] ?? 0) ?: '',
            'apur'         => (string)($_GET['apur'] ?? ''),
            'ativo'        => 1,
        ];
        if (!in_array($f['apur'], ['baixa6', 'baixa7', 'excesso6', 'excesso7', 'pendente'], true)) $f['apur'] = '';
        $csv = ($_GET['formato'] ?? '') === 'csv';
        $pag = max(1, (int)($_GET['pag'] ?? 1)); $porPag = 50;

        if ($csv) {
            $itens = $model->listar($user, $f); $total = count($itens);
        } else {
            $pg = $model->listarPaginado($user, $f, $pag, $porPag);
            $itens = $pg['itens']; $total = (int)$pg['total']; $pag = (int)$pg['pagina'];
        }
        $bal = [];
        foreach (array_chunk(array_column($itens, 'id'), 500) as $ch) $bal += $model->balancoDasSecoes($ch);
        $loc = [];
        if ($itens) {
            $in = implode(',', array_map('intval', array_column($itens, 'id')));
            foreach ($pdo->query("SELECT e.id, l.nm_local FROM eleitores e JOIN apuracao_locais l
                    ON l.zona = CAST(e.zona_eleitoral AS UNSIGNED) AND l.secao = CAST(e.secao AS UNSIGNED) WHERE e.id IN ($in)")->fetchAll(PDO::FETCH_KEY_PAIR) as $id => $n) $loc[(int)$id] = $n;
        }
        if ($csv) $this->csvEleitores($itens, $bal, $loc);

        $fiscais = (new Usuario())->listarLiderancas($user);
        $zonas = $pdo->query("SELECT DISTINCT zona FROM apuracao_secoes ORDER BY zona")->fetchAll(PDO::FETCH_COLUMN);
        return ['itens' => $itens, 'bal' => $bal, 'loc' => $loc, 'fe' => $f, 'fiscais' => $fiscais, 'zonas' => $zonas,
                'total_el' => $total, 'pag' => $pag, 'por_pag' => $porPag];
    }

    private function csvEleitores(array $itens, array $bal, array $loc): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="apuracao-por-eleitor-' . date('Ymd-His') . '.csv"');
        echo "\xEF\xBB\xBF";
        $o = fopen('php://output', 'w');
        fputcsv($o, ['Eleitor', 'Fiscal', 'Zona', 'Seção', 'Local de votação', 'Cadastrados da campanha na seção',
            'Samyra votos na seção', 'Samyra cobertura da seção %', 'André votos na seção', 'André cobertura da seção %',
            'Observação'], ';');
        $f1 = fn($x) => str_replace('.', ',', (string)round($x, 1));
        foreach ($itens as $e) {
            $b = $bal[(int)$e['id']] ?? null; $obs = 'Balanço da SEÇÃO — não indica como este eleitor votou.';
            if ($b && $b['pendente']) { $v = ['', '', '', '']; $obs = 'Seção sem boletim de urna no TSE ainda.'; }
            elseif ($b && $b['tem']) {
                $b6 = self::balanco((float)$b['cad'], (float)$b['v6'], $b['taxa']); $b7 = self::balanco((float)$b['cad'], (float)$b['v7'], $b['taxa']);
                $v = [$b['v6'], $b6['cob'] === null ? '' : $f1($b6['cob'] * 100), $b['v7'], $b7['cob'] === null ? '' : $f1($b7['cob'] * 100)];
            } else { $v = ['', '', '', '']; $obs = 'Seção não encontrada na apuração (zona/seção possivelmente errada).'; }
            fputcsv($o, array_merge([$e['nome'], $e['lideranca_nome'], $e['zona_eleitoral'], $e['secao'], $loc[(int)$e['id']] ?? '', $b['cad'] ?? ''], $v, [$obs]), ';');
        }
        fclose($o); exit;
    }

    private function csvSecoes(array $linhas): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="apuracao-por-secao-' . date('Ymd-His') . '.csv"');
        echo "\xEF\xBB\xBF";
        $o = fopen('php://output', 'w');
        fputcsv($o, ['Município', 'Zona', 'Seção', 'Local de votação', 'Aptos', 'Compareceram', 'Eleitores cadastrados',
            'Samyra (Dep. Federal) votos', 'Samyra % da seção', 'André (Dep. Estadual) votos', 'André % da seção',
            'Aptos federal cadastrados', 'Samyra cobertura %', 'Samyra mín. sem voto', 'Samyra faltas estimadas', 'Samyra voto em outro (estim.)',
            'Aptos estadual cadastrados', 'André cobertura %', 'André mín. sem voto', 'André faltas estimadas', 'André voto em outro (estim.)',
            'Boletim de urna (fonte TSE)'], ';');
        foreach ($linhas as $l) {
            $pf = $l['val6'] ? round($l['v6'] * 100 / $l['val6'], 2) : 0; $pe = $l['val7'] ? round($l['v7'] * 100 / $l['val7'], 2) : 0;
            $b6 = self::balanco((float)$l['cad6'], (float)$l['v6'], (float)$l['taxa']); $b7 = self::balanco((float)$l['cad7'], (float)$l['v7'], (float)$l['taxa']);
            $f1 = fn($x) => str_replace('.', ',', (string)round($x, 1));
            fputcsv($o, [$l['nm_municipio'], $l['zona'], $l['secao'], $l['nm_local_votacao'], $l['aptos'], $l['comparecimento'], $l['eleitores'],
                $l['v6'], str_replace('.', ',', (string)$pf), $l['v7'], str_replace('.', ',', (string)$pe),
                $l['cad6'], $b6['cob'] === null ? '' : $f1($b6['cob'] * 100), $f1($b6['min']), $f1($b6['falta']), $f1($b6['outro']),
                $l['cad7'], $b7['cob'] === null ? '' : $f1($b7['cob'] * 100), $f1($b7['min']), $f1($b7['falta']), $f1($b7['outro']),
                self::urlBu((int)$l['cd_municipio'], (int)$l['zona'], (int)$l['secao'], $l['hash_bu'])], ';');
        }
        fclose($o); exit;
    }

    private function porMunicipio(PDO $pdo, array $user): array
    {
        [$ec, $p] = $this->sqlEleitores($user);
        $st = $pdo->prepare("SELECT m6.cd_municipio, m6.nm_municipio, m6.eleitores aptos, m6.comparecimento comp, m6.secoes_total, m6.secoes_apur,
                m6.votos_cand v6, m6.pct_validos p6, m6.votos_validos val6, m6.situacao s6,
                m7.votos_cand v7, m7.pct_validos p7, m7.votos_validos val7, m7.situacao s7, m6.atualizado_tse,
                COALESCE(x.n, 0) eleitores
            FROM apuracao_municipios m6
            JOIN apuracao_municipios m7 ON m7.cargo = 7 AND m7.cd_municipio = m6.cd_municipio
            LEFT JOIN (SELECT s.cd_municipio, SUM(ec.n) n FROM $ec ec
                       JOIN (SELECT DISTINCT cd_municipio, zona, secao FROM apuracao_secoes) s ON s.zona = ec.zona AND s.secao = ec.secao
                       GROUP BY s.cd_municipio) x ON x.cd_municipio = m6.cd_municipio
            WHERE m6.cargo = 6 ORDER BY eleitores DESC, v6 DESC");
        $st->execute($p);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Por coordenador > fiscal: eleitores e votos nas secoes onde eles votam. */
    private function porEquipe(PDO $pdo, array $user): array
    {
        $w = ["e.ativo = 1"]; $p = [];
        if ($user['tipo'] === 'coordenador') { $w[] = 'f.delegado_id = :uid'; $p[':uid'] = (int)$user['id']; }
        elseif ($user['tipo'] === 'fiscal')  { $w[] = 'f.id = :uid'; $p[':uid'] = (int)$user['id']; }
        $st = $pdo->prepare("SELECT c.id coord_id, COALESCE(c.nome, '(sem coordenador)') coord, f.id fiscal_id, f.nome fiscal,
                COUNT(DISTINCT x.zona, x.secao) secoes, SUM(x.n) eleitores,
                SUM(a.v6) v6, SUM(a.val6) val6, SUM(a.v7) v7, SUM(a.val7) val7, SUM(a.zona IS NULL) sem_dado,
                SUM(x.n_fed) cad6, SUM(x.n_est) cad7, SUM(x.n_sem) sem_marca,
                SUM(LEAST(COALESCE(a.v6,0), x.n_fed)) cob6, SUM(LEAST(COALESCE(a.v7,0), x.n_est)) cob7,
                SUM(GREATEST(x.n_fed - COALESCE(a.v6,0), 0)) min6, SUM(GREATEST(x.n_est - COALESCE(a.v7,0), 0)) min7,
                SUM(LEAST(GREATEST(x.n_fed - COALESCE(a.v6,0), 0), x.n_fed * (1 - a.comparecimento / NULLIF(a.aptos, 0)))) falta6,
                SUM(LEAST(GREATEST(x.n_est - COALESCE(a.v7,0), 0), x.n_est * (1 - a.comparecimento / NULLIF(a.aptos, 0)))) falta7
            FROM (SELECT e.lideranca_id, CAST(e.zona_eleitoral AS UNSIGNED) zona, COALESCE(ag.principal, CAST(e.secao AS UNSIGNED)) secao, COUNT(*) n, COUNT(*) n_fed, COUNT(*) n_est, 0 n_sem
                  FROM eleitores e JOIN usuarios f ON f.id = e.lideranca_id
                  LEFT JOIN apuracao_agregadas ag ON ag.zona = CAST(e.zona_eleitoral AS UNSIGNED) AND ag.secao = CAST(e.secao AS UNSIGNED)
                  WHERE " . implode(' AND ', $w) . " GROUP BY 1, 2, 3) x
            JOIN usuarios f ON f.id = x.lideranca_id
            LEFT JOIN usuarios c ON c.id = f.delegado_id
            LEFT JOIN (SELECT " . self::COLS_PIVOT . " " . self::SQL_PIVOT . " WHERE f.cargo = 6) a ON a.zona = x.zona AND a.secao = x.secao
            GROUP BY c.id, c.nome, f.id, f.nome ORDER BY coord, eleitores DESC");
        $st->execute($p);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $k = (int)$r['coord_id'];
            $out[$k] ??= ['id' => $k, 'nome' => $r['coord'], 'fiscais' => [], 'eleitores' => 0, 'secoes' => 0, 'v6' => 0, 'v7' => 0, 'val6' => 0, 'val7' => 0,
                          'sem_marca' => 0, 'cad6' => 0, 'cad7' => 0, 'cob6' => 0, 'cob7' => 0, 'min6' => 0, 'min7' => 0, 'falta6' => 0, 'falta7' => 0];
            $out[$k]['fiscais'][] = $r;
            $out[$k]['eleitores'] += (int)$r['eleitores']; $out[$k]['secoes'] += (int)$r['secoes'];
            $out[$k]['v6'] += (int)$r['v6']; $out[$k]['v7'] += (int)$r['v7'];
            $out[$k]['val6'] += (int)$r['val6']; $out[$k]['val7'] += (int)$r['val7'];
            foreach (['sem_marca', 'cad6', 'cad7', 'cob6', 'cob7', 'min6', 'min7', 'falta6', 'falta7'] as $c) $out[$k][$c] += (float)$r[$c];
        }
        usort($out, fn($a, $b) => $b['eleitores'] <=> $a['eleitores']);
        $cid = $this->porEquipeCidade($pdo, $user);
        foreach ($out as &$o) $o['cidades'] = $cid[$o['id']] ?? [];
        unset($o);
        return $out;
    }

    /** Por coordenador > cidade: eleitores e votos nas secoes (do municipio) onde eles votam. */
    private function porEquipeCidade(PDO $pdo, array $user): array
    {
        $w = ["e.ativo = 1"]; $p = [];
        if ($user['tipo'] === 'coordenador') { $w[] = 'f.delegado_id = :uid'; $p[':uid'] = (int)$user['id']; }
        elseif ($user['tipo'] === 'fiscal')  { $w[] = 'f.id = :uid'; $p[':uid'] = (int)$user['id']; }
        $st = $pdo->prepare("SELECT f.delegado_id coord_id, COALESCE(a.nm_municipio, '(sem apuração)') cidade,
                COUNT(DISTINCT x.zona, x.secao) secoes, SUM(x.n) eleitores,
                SUM(a.v6) v6, SUM(a.val6) val6, SUM(a.v7) v7, SUM(a.val7) val7,
                SUM(LEAST(COALESCE(a.v6,0), x.n)) cob6, SUM(LEAST(COALESCE(a.v7,0), x.n)) cob7
            FROM (SELECT e.lideranca_id, CAST(e.zona_eleitoral AS UNSIGNED) zona, COALESCE(ag.principal, CAST(e.secao AS UNSIGNED)) secao, COUNT(*) n
                  FROM eleitores e JOIN usuarios f ON f.id = e.lideranca_id
                  LEFT JOIN apuracao_agregadas ag ON ag.zona = CAST(e.zona_eleitoral AS UNSIGNED) AND ag.secao = CAST(e.secao AS UNSIGNED)
                  WHERE " . implode(' AND ', $w) . " GROUP BY 1, 2, 3) x
            JOIN usuarios f ON f.id = x.lideranca_id
            LEFT JOIN (SELECT " . self::COLS_PIVOT . " " . self::SQL_PIVOT . " WHERE f.cargo = 6) a ON a.zona = x.zona AND a.secao = x.secao
            GROUP BY f.delegado_id, a.nm_municipio ORDER BY f.delegado_id, eleitores DESC");
        $st->execute($p);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $out[(int)$r['coord_id']][] = $r;
        return $out;
    }

    /** Baixa (ou le do cache) o arquivo do cargo. Devolve [dados|null, copia_antiga(bool)]. */
    private function arquivo(int $cargo, bool $soCache = false): array
    {
        $arq = BASE_PATH . '/storage/apuracao-c' . $cargo . '.json';
        $velho = is_file($arq) ? json_decode((string)file_get_contents($arq), true) : null;
        if (is_array($velho) && ($soCache || filemtime($arq) > time() - self::TTL)) return [$velho, false];

        $ctx = stream_context_create(['http' => ['timeout' => 8, 'header' => "User-Agent: campanhamaceio/3.0\r\n"]]);
        $txt = @file_get_contents(sprintf(self::URL, $cargo, self::ELEICAO), false, $ctx);
        $d = $txt ? json_decode($txt, true) : null;
        if (is_array($d) && !empty($d['carg'][0]['agr'])) {
            @file_put_contents($arq, json_encode($d, JSON_UNESCAPED_UNICODE));
            return [$d, false];
        }
        error_log('apuracao: falha ao ler TSE (cargo ' . $cargo . ')');
        return [is_array($velho) ? $velho : null, true];
    }

    private function resumo(array $c, bool $soCache = false): array
    {
        [$d, $antigo] = $this->arquivo($c['cargo_tse'], $soCache);
        $base = $c + ['ok' => false];
        if (!$d) return $base;

        $car = $d['carg'][0];
        $todos = [];
        $meu = null; $meuPar = null; $meuAgr = null;
        foreach ($car['agr'] as $agr) {
            foreach ($agr['par'] as $par) {
                foreach ($par['cand'] as $x) {
                    $x['_sg'] = $par['sg'];
                    $todos[] = $x;
                    if ($x['n'] === $c['numero']) { $meu = $x; $meuPar = $par; $meuAgr = $agr; }
                }
            }
        }
        if (!$meu) return $base;

        usort($todos, fn($a, $b) => (int)$b['vap'] <=> (int)$a['vap']);
        $pos = 0; $eleitos = []; $posPartido = 1;
        foreach ($todos as $i => $x) {
            if ($x['n'] === $c['numero']) $pos = $i + 1;
            if (strpos($x['st'], 'Eleito') === 0) $eleitos[] = $x;
        }
        foreach ($meuPar['cand'] as $x) {
            if ((int)$x['vap'] > (int)$meu['vap']) $posPartido++;
        }
        // Suplencia: dentro da agremiacao (partido ou federacao), os nao eleitos em ordem de votos.
        $eleitosAgr = 0; $naoEleitos = [];
        foreach ($meuAgr['par'] as $pp) foreach ($pp['cand'] as $x) {
            if (strpos($x['st'], 'Eleito') === 0) $eleitosAgr++; else $naoEleitos[] = (int)$x['vap'];
        }
        rsort($naoEleitos);
        $suplencia = 0;
        if (strpos($meu['st'], 'Eleito') !== 0) {
            $suplencia = 1; foreach ($naoEleitos as $vv) { if ($vv > (int)$meu['vap']) $suplencia++; }
        }
        $ultimo = $eleitos ? end($eleitos) : null;
        $s = $d['s']; $v = $d['v'];

        return array_merge($base, [
            'ok'          => true,
            'antigo'      => $antigo,
            'votos'       => (int)$meu['vap'],
            'pct'         => $meu['pvap'],
            'situacao'    => $meu['st'],
            'eleito'      => strpos($meu['st'], 'Eleito') === 0,
            'posicao'     => $pos,
            'total_cand'  => count($todos),
            'vagas'       => (int)$car['nv'],
            'pos_partido' => $posPartido,
            'eleitos_agr' => $eleitosAgr,
            'suplencia'   => $suplencia,
            'cand_partido'=> count($meuPar['cand']),
            'partido'     => $meuPar['sg'],
            'partido_nome'=> $meuPar['nm'],
            'partido_votos'=> (int)$meuPar['tvtn'],
            'votos_validos'=> (int)$v['vv'],
            'quociente'   => (int)$car['qe'],
            'ultimo_eleito'=> $ultimo ? ['nome' => $ultimo['nmu'], 'votos' => (int)$ultimo['vap'], 'sigla' => $ultimo['_sg']] : null,
            'lider'       => ['nome' => $todos[0]['nmu'], 'votos' => (int)$todos[0]['vap'], 'sigla' => $todos[0]['_sg']],
            'secoes_total'=> (int)$s['ts'],
            'secoes_apur' => (int)$s['st'],
            'secoes_pct'  => $s['pst'],
            'eleitores'   => (int)$d['e']['te'],
            'comparecimento' => $d['e']['pc'],
            'abstencao'   => $d['e']['pa'],
            'atualizado'  => $d['dt'] . ' ' . $d['ht'],
        ]);
    }
}
