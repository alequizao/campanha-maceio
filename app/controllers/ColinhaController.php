<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/ColinhaController.php
 * --------------------------------------------------------------
 * COLINHA DA CAMPANHA - pagina publica (sem login), feita para o
 * eleitor abrir pelo link do WhatsApp: os dois candidatos com foto e
 * numero, impressao (1 ou 8 por folha) e simulador de urna.
 * O eleitor ainda escolhe Senador (2), Governador e Presidente.
 * So leitura, nao grava nada. Dados do TSE (candidaturas deferidas).
 * --------------------------------------------------------------
 */

class ColinhaController extends Controller
{
    /** Candidatos da colinha, na ordem da urna (federal vem antes). */
    public const CANDIDATOS = [
        [
            'cargo'  => 'Deputada Federal',
            'cargo_urna' => 'DEPUTADO FEDERAL',
            'nome'   => 'SAMYRA DO BASTO',
            'numero' => '5544',
            'sigla'  => 'PSD',
            'partido'=> 'Partido Social Democrático',
            'foto'   => 'samyra.jpg',
            'logo'   => 'psd.jpg',
        ],
        [
            'cargo'  => 'Deputado Estadual',
            'cargo_urna' => 'DEPUTADO ESTADUAL',
            'nome'   => 'ANDRÉ SILVA',
            'numero' => '15444',
            'sigla'  => 'MDB',
            'partido'=> 'Movimento Democrático Brasileiro',
            'foto'   => 'andre.jpg',
            'logo'   => 'mdb.jpg',
        ],
    ];

    /** Votos que o eleitor escolhe (depois dos deputados, na ordem da urna). */
    public const OPCIONAIS = [
        ['k' => 's1',   'cargo' => 5, 'rot' => 'Senador (1ª vaga)', 'urna' => 'SENADOR',     'dig' => 3],
        ['k' => 's2',   'cargo' => 5, 'rot' => 'Senador (2ª vaga)', 'urna' => 'SENADOR',     'dig' => 3],
        ['k' => 'gov',  'cargo' => 3, 'rot' => 'Governador',        'urna' => 'GOVERNADOR',  'dig' => 2],
        ['k' => 'pres', 'cargo' => 1, 'rot' => 'Presidente',        'urna' => 'PRESIDENTE',  'dig' => 2],
    ];

    public function index(): void
    {
        $this->view('colinha/index', [
            'candidatos' => self::CANDIDATOS,
            'opcionais'  => self::OPCIONAIS,
            'lista'      => $this->majoritarios(),
            'logado'     => !empty($_SESSION['usuario']),
        ], true);
    }

    /**
     * Senadores e governadores de AL + presidentes, da base do TSE que a
     * colinha do alequizao.com sincroniza todo dia (banco "colinha").
     * Guarda uma copia em storage/ por 1 h; se o banco falhar, usa a copia.
     */
    private function majoritarios(): array
    {
        $arq = BASE_PATH . '/storage/colinha-majoritarios.json';
        $velho = is_file($arq) ? json_decode((string)file_get_contents($arq), true) : null;
        if (is_array($velho) && filemtime($arq) > time() - 3600) return $velho;
        try {
            $pdo = new PDO('mysql:host=127.0.0.1;dbname=colinha;charset=utf8mb4', 'colinha', 'colinha', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 3]);
            $st = $pdo->query("SELECT cargo, nome, num, sigla, sq, fem FROM candidatos
                WHERE fora IS NULL AND (cargo = 1 OR (uf = 'AL' AND cargo IN (3, 5))) ORDER BY cargo, nome");
            $l = [1 => [], 3 => [], 5 => []];
            foreach ($st as $c) {
                $l[(int)$c['cargo']][] = ['nome' => $c['nome'], 'num' => $c['num'], 'sigla' => $c['sigla'],
                    'sq' => (string)$c['sq'], 'fem' => (int)$c['fem']];
            }
            if ($l[1] && $l[3] && $l[5]) { @file_put_contents($arq, json_encode($l, JSON_UNESCAPED_UNICODE)); return $l; }
        } catch (Throwable $e) {
            error_log('colinha majoritarios: ' . $e->getMessage());
        }
        return is_array($velho) ? $velho : [1 => [], 3 => [], 5 => []];
    }
}
