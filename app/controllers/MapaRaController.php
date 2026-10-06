<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * MapaRaController.php
 * --------------------------------------------------------------
 * Visao estrategica das 6 macrorregioes operacionais de Maceio.
 * Mapa interativo + ficha territorial-eleitoral por regiao.
 * --------------------------------------------------------------
 */

class MapaRaController extends Controller
{
    public function index(): void
    {
        $user = $this->requerTipo(['supervisao']);

        $dados = self::dadosRas();

        $this->view('mapa-ra/index', [
            'usuario'         => $user,
            'ras'             => $dados['ras'],
            'total_tse'       => $dados['total_tse'],
            'total_secoes_tse'=> $dados['total_secoes_tse'],
            'total_cadastros' => $dados['total_cadastros'],
            'apur'            => self::dadosApuracao($dados['ras']),
        ], false);
    }

    /** Minusculo, sem acento, sem sinais e sem o algarismo romano final (Benedito Bentes I/II -> benedito bentes). */
    private static function normBairro(string $n): string
    {
        $n = mb_strtolower(trim($n), 'UTF-8');
        $n = strtr($n, ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','ê'=>'e','è'=>'e','í'=>'i','î'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ú'=>'u','û'=>'u','ü'=>'u','ç'=>'c']);
        $n = preg_replace('/[^a-z0-9 ]+/', ' ', $n);
        $n = preg_replace('/\s+(i{1,3}|iv|v)$/', '', trim($n));
        return trim(preg_replace('/\s+/', ' ', $n));
    }

    private static function distKm(float $la1, float $lo1, float $la2, float $lo2): float
    {
        $r = M_PI / 180; $dla = ($la2 - $la1) * $r; $dlo = ($lo2 - $lo1) * $r;
        $a = sin($dla / 2) ** 2 + cos($la1 * $r) * cos($la2 * $r) * sin($dlo / 2) ** 2;
        return 12742 * asin(min(1, sqrt($a)));
    }

    /**
     * APURACAO NO MAPA: votos de Samyra (federal) e Andre (estadual) por LOCAL DE VOTACAO de Maceio
     * (boletim de urna x coordenadas do TSE), agregados por bairro e por macrorregiao.
     * O bairro do local vem do TSE e e casado com os bairros do mapa pelo nome; se nao casar,
     * vale o bairro mais proximo. E o bairro ONDE SE VOTA, nao onde o eleitor mora.
     * Cobertura = soma por secao de min(votos, cadastrados da campanha) / cadastrados (ver /apuracao).
     */
    public static function dadosApuracao(array $ras): array
    {
        $vazio = ['tem' => false, 'locais' => [], 'ras' => [], 'bairros' => [], 'pendentes' => 0];
        try {
            $pdo = Database::getInstance();
            $sql = "SELECT l.zona, l.nr_local, MAX(l.nm_local) nm_local, MAX(l.endereco) endereco, MAX(l.bairro) bairro,
                           MAX(l.lat) lat, MAX(l.lng) lng, COUNT(*) secoes,
                           SUM(s.v6) v6, SUM(s.v7) v7, SUM(s.val6) val6, SUM(s.val7) val7, SUM(s.comp) comp, SUM(s.aptos) aptos,
                           SUM(COALESCE(g.cad, 0)) cad,
                           SUM(LEAST(s.v6, COALESCE(g.cad, 0))) cob6, SUM(LEAST(s.v7, COALESCE(g.cad, 0))) cob7
                    FROM apuracao_locais l
                    JOIN (SELECT f.zona, f.secao, f.votos_cand v6, f.votos_nominais + f.votos_legenda val6,
                                 s.votos_cand v7, s.votos_nominais + s.votos_legenda val7, f.comparecimento comp, f.aptos
                            FROM apuracao_secoes f JOIN apuracao_secoes s ON s.cargo = 7 AND s.zona = f.zona AND s.secao = f.secao
                           WHERE f.cargo = 6) s ON s.zona = l.zona AND s.secao = l.secao
                    LEFT JOIN (SELECT CAST(e.zona_eleitoral AS UNSIGNED) zona, COALESCE(ag.principal, CAST(e.secao AS UNSIGNED)) secao, COUNT(*) cad
                                 FROM eleitores e
                                 LEFT JOIN apuracao_agregadas ag ON ag.zona = CAST(e.zona_eleitoral AS UNSIGNED) AND ag.secao = CAST(e.secao AS UNSIGNED)
                                WHERE e.ativo = 1 GROUP BY 1, 2) g ON g.zona = l.zona AND g.secao = l.secao
                    WHERE l.cd_municipio = 27855 AND l.lat IS NOT NULL
                    GROUP BY l.zona, l.nr_local";
            $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
            if (!$rows) return $vazio;
            $pend = (int)$pdo->query("SELECT COUNT(*) FROM apuracao_pendentes WHERE cd_municipio = 27855")->fetchColumn();
        } catch (Throwable $e) {
            error_log('mapa apuracao: ' . $e->getMessage());
            return $vazio;
        }

        // bairros do mapa: nome normalizado -> [ra, nome, lat, lng]
        $idx = [];
        foreach ($ras as $ra) foreach ($ra['bairros'] as $b) {
            $idx[self::normBairro($b['nome'])] = ['ra' => (int)$ra['id'], 'nome' => $b['nome'], 'lat' => (float)$b['lat'], 'lng' => (float)$b['lng']];
        }
        $soma = fn() => ['v6' => 0, 'v7' => 0, 'val6' => 0, 'val7' => 0, 'cad' => 0, 'cob6' => 0, 'cob7' => 0, 'locais' => 0, 'secoes' => 0, 'comp' => 0, 'aptos' => 0];
        $acum = function (array &$a, array $l) {
            foreach (['v6', 'v7', 'val6', 'val7', 'cad', 'cob6', 'cob7', 'secoes', 'comp', 'aptos'] as $k) $a[$k] += (int)$l[$k];
            $a['locais']++;
        };
        $locais = []; $porRa = []; $porBairro = []; $aprox = 0;
        foreach ($rows as $r) {
            $nb = self::normBairro((string)$r['bairro']);
            $alvo = $idx[$nb] ?? null; $exato = $alvo !== null;
            if (!$alvo) {  // bairro do TSE que nao existe no mapa: usa o mais proximo
                $melhor = 1e9;
                foreach ($idx as $c) { $d = self::distKm((float)$r['lat'], (float)$r['lng'], $c['lat'], $c['lng']); if ($d < $melhor) { $melhor = $d; $alvo = $c; } }
                $aprox++;
            }
            $rid = $alvo['ra'];
            $porRa[$rid] ??= $soma() + ['top' => []];
            $acum($porRa[$rid], $r);
            $kb = $rid . '|' . $alvo['nome'];
            $porBairro[$kb] ??= $soma() + ['ra' => $rid, 'nome' => $alvo['nome']];
            $acum($porBairro[$kb], $r);
            $porRa[$rid]['top'][] = ['nome' => $r['nm_local'], 'bairro' => $r['bairro'], 'v6' => (int)$r['v6'], 'v7' => (int)$r['v7'], 'cad' => (int)$r['cad']];
            $locais[] = ['lat' => (float)$r['lat'], 'lng' => (float)$r['lng'], 'nome' => $r['nm_local'], 'end' => $r['endereco'], 'bairro' => $r['bairro'],
                'ra' => $rid, 'secoes' => (int)$r['secoes'], 'v6' => (int)$r['v6'], 'v7' => (int)$r['v7'], 'val6' => (int)$r['val6'], 'val7' => (int)$r['val7'],
                'cad' => (int)$r['cad'], 'cob6' => (int)$r['cob6'], 'cob7' => (int)$r['cob7'], 'comp' => (int)$r['comp'], 'aptos' => (int)$r['aptos']];
        }
        foreach ($porRa as $rid => &$a) {
            usort($a['top'], fn($x, $y) => ($y['v6'] + $y['v7']) <=> ($x['v6'] + $x['v7']));
            $a['top'] = array_slice($a['top'], 0, 5);
        }
        unset($a);
        $tot = $soma(); foreach ($porRa as $a) foreach (['v6', 'v7', 'val6', 'val7', 'cad', 'cob6', 'cob7', 'secoes', 'comp', 'aptos'] as $k) $tot[$k] += $a[$k];
        $tot['locais'] = count($locais);
        return ['tem' => true, 'locais' => $locais, 'ras' => $porRa, 'bairros' => array_values($porBairro), 'total' => $tot, 'pendentes' => $pend, 'locais_aproximados' => $aprox];
    }

    /**
     * Retorna as 6 macrorregioes ja enriquecidas com totais de cadastro
     * (geral e por bairro, com breakdown de status). Reutilizada pelo
     * relatorio por mapa em RelatorioController.
     *
     * @return array{
     *   ras: array,
     *   total_tse: int,
     *   total_secoes_tse: int,
     *   total_cadastros: int,
     * }
     */
    public static function dadosRas(): array
    {
        $ras = self::ras();

        // Cadastros por BAIRRO (de Maceio). Casa pelo NOME do bairro e usa a lista de bairros de cada
        // macrorregiao deste mapa (ras()), nao o regiao_id do banco: as duas listas divergiam
        // (ex.: o banco poe Prado/Vergel do Lago/Ponta Grossa na regiao 2 e o mapa na R-3), o que
        // deixava o Centro-Lagunar com 0 cadastrados. Corrigido na v3.3.0.
        $sql = "SELECT b.nome      AS bairro,
                       COUNT(e.id) AS total,
                       SUM(CASE WHEN e.status='confirmado' THEN 1 ELSE 0 END) AS confirmado,
                       SUM(CASE WHEN e.status='indeciso'   THEN 1 ELSE 0 END) AS indeciso,
                       SUM(CASE WHEN e.status='nao_apto'   THEN 1 ELSE 0 END) AS nao_apto
                FROM bairros b
                LEFT JOIN eleitores e ON e.bairro = b.nome AND e.cidade = b.cidade AND e.ativo = 1
                WHERE b.cidade LIKE 'Macei%'
                GROUP BY b.nome";
        $stmt = Database::getInstance()->query($sql);
        $porBairro = [];
        foreach ($stmt->fetchAll() as $r) {
            $porBairro[self::normBairro((string)$r['bairro'])] = [
                'total'      => (int)$r['total'],
                'confirmado' => (int)$r['confirmado'],
                'indeciso'   => (int)$r['indeciso'],
                'nao_apto'   => (int)$r['nao_apto'],
            ];
        }
        $porRa = [];
        foreach ($ras as $ra) {
            $t = 0;
            foreach ($ra['bairros'] as $b) { $t += $porBairro[self::normBairro($b['nome'])]['total'] ?? 0; }
            $porRa[$ra['id']] = $t;
        }
        $totalCadastros = array_sum($porRa);

        $stmt = Database::getInstance()->query(
            "SELECT COALESCE(SUM(total_eleitores),0) FROM tse_secoes WHERE nm_municipio='MACEIÓ'"
        );
        $totalTseMaceio = (int)$stmt->fetchColumn();

        foreach ($ras as $i => $ra) {
            $ras[$i]['cadastros']    = $porRa[$ra['id']] ?? 0;
            $ras[$i]['cobertura_pct']= $totalCadastros > 0
                ? round(($ras[$i]['cadastros'] / $totalCadastros) * 100, 1)
                : 0.0;

            $confTotal = 0; $indTotal = 0; $naoTotal = 0;
            foreach ($ra['bairros'] as $j => $b) {
                $c = $porBairro[self::normBairro($b['nome'])] ?? [
                    'total' => 0, 'confirmado' => 0, 'indeciso' => 0, 'nao_apto' => 0
                ];
                $ras[$i]['bairros'][$j]['total']      = $c['total'];
                $ras[$i]['bairros'][$j]['confirmado'] = $c['confirmado'];
                $ras[$i]['bairros'][$j]['indeciso']   = $c['indeciso'];
                $ras[$i]['bairros'][$j]['nao_apto']   = $c['nao_apto'];
                $confTotal += $c['confirmado'];
                $indTotal  += $c['indeciso'];
                $naoTotal  += $c['nao_apto'];
            }
            $ras[$i]['confirmado'] = $confTotal;
            $ras[$i]['indeciso']   = $indTotal;
            $ras[$i]['nao_apto']   = $naoTotal;
        }

        return [
            'ras'              => $ras,
            'total_tse'        => $totalTseMaceio,
            'total_secoes_tse' => self::totalSecoesMaceio(),
            'total_cadastros'  => $totalCadastros,
        ];
    }

    private static function totalSecoesMaceio(): int
    {
        $stmt = Database::getInstance()->query(
            "SELECT COUNT(*) FROM tse_secoes WHERE nm_municipio='MACEIÓ'"
        );
        return (int)$stmt->fetchColumn();
    }

    /**
     * Dados das 6 macrorregioes operacionais - perfil estrategico
     * (descricoes qualitativas baseadas no perfil socioeconomico
     * publicamente conhecido dos bairros).
     */
    private static function ras(): array
    {
        return [
            [
                'id'   => 1,
                'cod'  => 'R-1',
                'nome' => 'Litoral Norte',
                'cor'  => '#14B8A6',
                'eixo' => 'Paripueira ate Jacarecica',
                'centroide' => [-9.5450, -35.6300],
                'bairros' => [
                    ['nome' => 'Ipioca',      'lat' => -9.5037, 'lng' => -35.6055],
                    ['nome' => 'Pescaria',    'lat' => -9.5277, 'lng' => -35.6232],
                    ['nome' => 'Riacho Doce', 'lat' => -9.5436, 'lng' => -35.6320],
                    ['nome' => 'Garca Torta', 'lat' => -9.5610, 'lng' => -35.6440],
                    ['nome' => 'Guaxuma',     'lat' => -9.5826, 'lng' => -35.6580],
                    ['nome' => 'Jacarecica',  'lat' => -9.5879, 'lng' => -35.6649],
                ],
                'perfil_eleitoral' => 'Eixo de expansao imobiliaria de alto padrao + comunidades pesqueiras tradicionais. Eleitorado dual: condominios fechados (classe alta) e nucleos pesqueiros litoraneos (popular).',
                'densidade'        => 'Baixa, mas em crescimento acelerado pela especulacao imobiliaria. Comunidades historicas pequenas mas mobilizadas.',
                'importancia'      => 'Estrategica para discurso ambiental, turismo sustentavel e regulacao imobiliaria. Bairros como Ipioca/Pescaria conservam identidade pesqueira ameacada.',
                'liderancas'       => 'Associacoes de pescadores (Z-25), ONGs ambientais, sindicatos do turismo, associacoes de moradores dos condominios fechados (perfil organizado).',
                'comportamento'    => 'Voto fragmentado: condominios votam em quem garante seguranca patrimonial; pescadores votam em quem defende sua atividade tradicional. Conflito potencial.',
                'observacoes'      => 'Tema-chave: ZEIPP (Zona Especial de Interesse Pesqueiro), licenciamento ambiental, transito da AL-101. Sensibilidade a turismo predatorio. Fronteira com Paripueira (municipio vizinho).',
                'tag_classe'       => 'mista',
                'prioridade'       => 'Conflito territorial litoraneo',
            ],
            [
                'id'   => 2,
                'cod'  => 'R-2',
                'nome' => 'Orla-Centro',
                'cor'  => '#0EA5E9',
                'eixo' => 'Cruz das Almas ate Centro',
                'centroide' => [-9.6550, -35.7150],
                'bairros' => [
                    ['nome' => 'Cruz das Almas', 'lat' => -9.6300, 'lng' => -35.6970],
                    ['nome' => 'Jatiuca',        'lat' => -9.6471, 'lng' => -35.6939],
                    ['nome' => 'Mangabeiras',    'lat' => -9.6429, 'lng' => -35.6921],
                    ['nome' => 'Ponta Verde',    'lat' => -9.6535, 'lng' => -35.7000],
                    ['nome' => 'Pajucara',       'lat' => -9.6649, 'lng' => -35.7058],
                    ['nome' => 'Ponta da Terra', 'lat' => -9.6748, 'lng' => -35.7102],
                    ['nome' => 'Poco',           'lat' => -9.6722, 'lng' => -35.7170],
                    ['nome' => 'Jaragua',        'lat' => -9.6680, 'lng' => -35.7237],
                    ['nome' => 'Centro',         'lat' => -9.6700, 'lng' => -35.7350],
                ],
                'perfil_eleitoral' => 'Predominantemente classe media-alta e alta na orla, com comerciantes do Centro/Jaragua. Eleitorado economicamente ativo: empresarios, profissionais liberais, servidores qualificados, hospedagem e comercio.',
                'densidade'        => 'Alta. Verticalizacao intensa ao longo da orla; Centro com fluxo diario massivo de trabalhadores.',
                'importancia'      => 'Alta visibilidade simbolica - eventos politicos publicos, agendas com setor produtivo (CDL, hoteis), palanques na orla. Voto pulverizado, mas formador de opiniao.',
                'liderancas'       => 'Associacoes de moradores fortes, sindicatos do setor hoteleiro, associacao de hoteis e restaurantes, empresariado organizado (CDL), Sindicato dos Lojistas.',
                'comportamento'    => 'Eleitorado mais informado e exposto a midia. Tendencia a votar em candidatos com discurso de gestao, seguranca, turismo e revitalizacao do Centro.',
                'observacoes'      => 'Eixo concentra alta exposicao midiatica. Acoes de campanha geram repercussao organica. Temas: mobilidade, seguranca, drenagem da orla, revitalizacao do Centro Historico, Jaragua cultural.',
                'tag_classe'       => 'classe-alta',
                'prioridade'       => 'Alta visibilidade',
            ],
            [
                'id'   => 3,
                'cod'  => 'R-3',
                'nome' => 'Centro-Lagunar',
                'cor'  => '#8B5CF6',
                'eixo' => 'Praca do Pirulito ao Pontal da Barra',
                'centroide' => [-9.6780, -35.7500],
                'bairros' => [
                    ['nome' => 'Prado',             'lat' => -9.6701, 'lng' => -35.7456],
                    ['nome' => 'Trapiche da Barra', 'lat' => -9.6759, 'lng' => -35.7375],
                    ['nome' => 'Levada',            'lat' => -9.6685, 'lng' => -35.7437],
                    ['nome' => 'Vergel do Lago',    'lat' => -9.6735, 'lng' => -35.7522],
                    ['nome' => 'Ponta Grossa',      'lat' => -9.6810, 'lng' => -35.7466],
                    ['nome' => 'Pontal da Barra',   'lat' => -9.6868, 'lng' => -35.7634],
                ],
                'perfil_eleitoral' => 'Eleitorado popular e tradicional: pescadores e marisqueiras da Lagoa Mundau, populacao historica do Trapiche, Levada e Vergel do Lago. Classes populares e media-baixa.',
                'densidade'        => 'Media. Casarios antigos no entorno do Centro; bordas lagunares com ocupacao popular consolidada.',
                'importancia'      => 'Estrategica para o voto popular tradicional, pescadores (associacoes da Lagoa) e movimentos culturais. Voto operario e popular forte.',
                'liderancas'       => 'Colonia de pescadores Z-1, associacoes do Trapiche/Vergel, igrejas catolicas tradicionais (Bom Jesus dos Martirios), grupos de cultura popular.',
                'comportamento'    => 'Voto bairrista, ligado a candidatos com identificacao popular. Causas locais (limpeza da lagoa, comercio, transporte coletivo) movem decisao.',
                'observacoes'      => 'Bandeiras chave: drenagem do Vergel, valorizacao da pesca artesanal, Pontal da Barra (artesanato em renda filet), saneamento das bordas lagunares.',
                'tag_classe'       => 'classe-media-baixa',
                'prioridade'       => 'Voto popular tradicional',
            ],
            [
                'id'   => 4,
                'cod'  => 'R-4',
                'nome' => 'Parte Alta',
                'cor'  => '#F59E0B',
                'eixo' => 'Farol - Pinheiro - Bebedouro - Jacintinho',
                'centroide' => [-9.6430, -35.7430],
                'bairros' => [
                    ['nome' => 'Farol',             'lat' => -9.6534, 'lng' => -35.7390],
                    ['nome' => 'Pitanguinha',       'lat' => -9.6470, 'lng' => -35.7472],
                    ['nome' => 'Pinheiro',          'lat' => -9.6520, 'lng' => -35.7556],
                    ['nome' => 'Gruta de Lourdes',  'lat' => -9.6469, 'lng' => -35.7558],
                    ['nome' => 'Canaa',             'lat' => -9.6453, 'lng' => -35.7613],
                    ['nome' => 'Santo Amaro',       'lat' => -9.6428, 'lng' => -35.7595],
                    ['nome' => 'Jardim Petropolis', 'lat' => -9.6298, 'lng' => -35.7600],
                    ['nome' => 'Ouro Preto',        'lat' => -9.6311, 'lng' => -35.7541],
                    ['nome' => 'Bebedouro',         'lat' => -9.6395, 'lng' => -35.7448],
                    ['nome' => 'Bom Parto',         'lat' => -9.6361, 'lng' => -35.7378],
                    ['nome' => 'Cha da Jaqueira',   'lat' => -9.6298, 'lng' => -35.7350],
                    ['nome' => 'Cha de Bebedouro',  'lat' => -9.6362, 'lng' => -35.7424],
                    ['nome' => 'Mutange',           'lat' => -9.6171, 'lng' => -35.7373],
                    ['nome' => 'Fernao Velho',      'lat' => -9.5993, 'lng' => -35.7430],
                    ['nome' => 'Rio Novo',          'lat' => -9.6235, 'lng' => -35.7494],
                    ['nome' => 'Petropolis',        'lat' => -9.6398, 'lng' => -35.7517],
                    ['nome' => 'Santa Amelia',      'lat' => -9.6420, 'lng' => -35.7570],
                    ['nome' => 'Jacintinho',        'lat' => -9.6555, 'lng' => -35.7253],
                    ['nome' => 'Feitosa',           'lat' => -9.6573, 'lng' => -35.7325],
                    ['nome' => 'Barro Duro',        'lat' => -9.6553, 'lng' => -35.7202],
                    ['nome' => 'Serraria',          'lat' => -9.6306, 'lng' => -35.7340],
                    ['nome' => 'Sao Jorge',         'lat' => -9.6520, 'lng' => -35.7307],
                    ['nome' => 'Tabuleiro do Martins', 'lat' => -9.6056, 'lng' => -35.7654],
                    ['nome' => 'Clima Bom',         'lat' => -9.5961, 'lng' => -35.7536],
                    ['nome' => 'Santa Lucia',       'lat' => -9.6147, 'lng' => -35.7585],
                    ['nome' => 'Antares',           'lat' => -9.5934, 'lng' => -35.7600],
                ],
                'perfil_eleitoral' => 'Macrorregiao mais heterogenea da capital: classe media consolidada (Farol, Pinheiro, Gruta), familias atingidas pelo desastre Braskem (Bebedouro, Mutange, Pinheiro), redutos populares densissimos (Jacintinho, Feitosa), eixo Tabuleiro do Martins/Clima Bom/Santa Lucia (classe media emergente e conjuntos populares) e Antares (conjuntos habitacionais). Eleitorado de massa com forte poder de decisao.',
                'densidade'        => 'Muito alta no eixo Jacintinho/Feitosa (>70 mil habitantes em Jacintinho). Media nos bairros tradicionais. Reducao parcial em Bebedouro/Mutange por desocupacao Braskem.',
                'importancia'      => 'DECISIVA. Concentra simultaneamente voto formador de opiniao (Parte Alta tradicional), causa territorial Braskem e o maior reduto popular operario da capital. Quem articula essa regiao define a eleicao.',
                'liderancas'       => 'Conselhos de bairro (Pinheiro, Farol), categorias profissionais (OAB, CRM, CREA), movimentos sociais (Unidos pelas Vitimas da Braskem), pastores evangelicos (Assembleia, Universal, Batista), associacoes comunitarias do Jacintinho, agentes de saude.',
                'comportamento'    => 'Tripla logica: classe media exige debate qualificado (educacao, gestao); atingidos Braskem cobram entrega (indenizacao, requalificacao); popular do Jacintinho/Feitosa decide na ultima semana via porta-a-porta, cabos e entrega concreta.',
                'observacoes'      => 'Risco geologico (sal-gema) no eixo Bebedouro-Pinheiro-Mutange. Saude e seguranca sao pautas top no Jacintinho. Estrutura igrejeira pesa muito. Bairros do Farol/Pinheiro com historico Braskem - atencao ao passivo socio-ambiental.',
                'tag_classe'       => 'mista',
                'prioridade'       => 'Macrorregiao decisiva',
            ],
            [
                'id'   => 5,
                'cod'  => 'R-5',
                'nome' => 'Benedito Bentes',
                'cor'  => '#F97316',
                'eixo' => 'Benedito Bentes',
                'centroide' => [-9.5907, -35.7711],
                'bairros' => [
                    ['nome' => 'Benedito Bentes', 'lat' => -9.5907, 'lng' => -35.7711],
                ],
                'perfil_eleitoral' => 'Benedito Bentes e o maior bairro de Maceio em populacao - eleitorado massivo de classe popular vinda de conjuntos habitacionais (Cohab, MCMV) e ocupacoes regulamentadas.',
                'densidade'        => 'Altissima. Estima-se mais de 80 mil habitantes em Benedito Bentes.',
                'importancia'      => 'ESTRATEGICA. Mais votos por hectare que qualquer outra regiao. Eleitorado jovem, com presenca crescente de evangelicos e Igreja Universal.',
                'liderancas'       => 'Pastores em ascensao, lideres comunitarios de quadras, presidentes de conjunto, agentes do SUS, professores estaduais e municipais.',
                'comportamento'    => 'Voto disputado e fragmentado. Decisao influenciada por celebrities locais (pastores, lideres sociais, esportistas), entrega direta e visibilidade fisica.',
                'observacoes'      => 'Falta de equipamentos publicos (hospital, posto, escola tecnica) e seguranca sao pautas centrais. Vereadores locais com forte penetracao.',
                'tag_classe'       => 'classe-popular',
                'prioridade'       => 'Maior volume populacional',
            ],
            [
                'id'   => 6,
                'cod'  => 'R-6',
                'nome' => 'Isolada',
                'cor'  => '#EF4444',
                'eixo' => 'Cidade Universitaria (Federal) ao Novo Brasil',
                'centroide' => [-9.5800, -35.7700],
                'bairros' => [
                    ['nome' => 'Cidade Universitaria', 'lat' => -9.5563, 'lng' => -35.7886],
                    ['nome' => 'Santos Dumont',        'lat' => -9.6018, 'lng' => -35.7407],
                ],
                'perfil_eleitoral' => 'Macrorregiao geograficamente isolada do nucleo central, na zona oeste/norte. Eixo da UFAL (Cidade Universitaria) com populacao jovem flutuante (estudantes, conjuntos universitarios) e Santos Dumont com classe media emergente e conjuntos populares (Novo Brasil, Salvador Lyra).',
                'densidade'        => 'Media. Cidade Universitaria com perfil flutuante (estudantes); Santos Dumont com adensamento estavel de classe media e conjuntos.',
                'importancia'      => 'Alta. Voto jovem e em transito atento a mobilidade urbana. Cidade Universitaria e termometro de tendencias e movimentos progressistas. Conjuntos isolados decidem por entrega de infraestrutura.',
                'liderancas'       => 'Coletivos universitarios e DCEs, lideres de conjuntos (Novo Brasil, Salvador Lyra), igrejas pentecostais em fase de implantacao, comerciantes locais, agentes comunitarios.',
                'comportamento'    => 'Eleitorado de eleicao recente, ainda em formacao de identidade politica local. Discurso de futuro (educacao, tecnologia, transporte) ressoa entre jovens; conjuntos respondem a entrega concreta e seguranca.',
                'observacoes'      => 'Foco em mobilidade (corredor Norte-Sul), transporte coletivo, polo da UFAL/IFAL, regularizacao fundiaria dos conjuntos, equipamentos publicos. Isolamento geografico exige logistica propria de campanha.',
                'tag_classe'       => 'mista',
                'prioridade'       => 'Eixo isolado em crescimento',
            ],
        ];
    }
}
