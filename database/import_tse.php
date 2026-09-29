<?php
/**
 * import_tse.php
 * --------------------------------------------------------------
 * Importa o CSV "perfil_eleitor_secao_ATUAL_AL.csv" do TSE para a
 * tabela tse_secoes, agregando por (zona, secao) e guardando o
 * total de eleitores + local de votacao.
 *
 * Uso:
 *   php database/import_tse.php /caminho/para/perfil_eleitor_secao_ATUAL_AL.csv
 * --------------------------------------------------------------
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Execute via CLI.\n"); exit(1);
}
if (empty($argv[1]) || !is_file($argv[1])) {
    fwrite(STDERR, "Uso: php database/import_tse.php <caminho_csv>\n");
    exit(1);
}

$csvPath = $argv[1];

require __DIR__ . '/../config/config.php';
require APP_PATH . '/models/Database.php';
$dbCfg = require CONFIG_PATH . '/database.php';

$dsn = "mysql:host={$dbCfg['host']};dbname={$dbCfg['database']};charset={$dbCfg['charset']}";
$pdo = new PDO($dsn, $dbCfg['username'], $dbCfg['password'], $dbCfg['options']);

echo "Lendo: $csvPath\n";
$fh = fopen($csvPath, 'r');
if (!$fh) { fwrite(STDERR, "Falha ao abrir o CSV.\n"); exit(1); }

// 1a linha = cabecalho
$header = fgetcsv($fh, 0, ';');
if (!$header) { fwrite(STDERR, "CSV vazio.\n"); exit(1); }

// Mapa de indices das colunas que interessam
$idx = [];
foreach ($header as $i => $col) {
    $idx[trim($col, "\xEF\xBB\xBF \"")] = $i;
}
$req = ['CD_MUNICIPIO','NM_MUNICIPIO','NR_ZONA','NR_SECAO',
        'NR_LOCAL_VOTACAO','NM_LOCAL_VOTACAO','QT_ELEITORES'];
foreach ($req as $r) {
    if (!isset($idx[$r])) {
        fwrite(STDERR, "Coluna obrigatoria ausente no CSV: $r\n"); exit(1);
    }
}

// Agrega em memoria por (zona, secao)
$secoes = []; // chave => ['cd_municipio','nm_municipio','nr_zona','nr_secao','nr_local_votacao','nm_local_votacao','total']
$lidas = 0;
while (($row = fgetcsv($fh, 0, ';')) !== false) {
    if (count($row) < count($header)) continue;
    $zona  = (int)$row[$idx['NR_ZONA']];
    $secao = (int)$row[$idx['NR_SECAO']];
    if ($zona <= 0 || $secao <= 0) continue;

    $chave = $zona . '-' . $secao;
    $qt    = (int)$row[$idx['QT_ELEITORES']];

    if (!isset($secoes[$chave])) {
        $secoes[$chave] = [
            'cd_municipio'    => (int)$row[$idx['CD_MUNICIPIO']],
            'nm_municipio'    => mb_convert_encoding($row[$idx['NM_MUNICIPIO']], 'UTF-8', 'ISO-8859-1'),
            'nr_zona'         => $zona,
            'nr_secao'        => $secao,
            'nr_local_votacao'=> (int)$row[$idx['NR_LOCAL_VOTACAO']],
            'nm_local_votacao'=> mb_convert_encoding($row[$idx['NM_LOCAL_VOTACAO']], 'UTF-8', 'ISO-8859-1'),
            'total_eleitores' => 0,
        ];
    }
    $secoes[$chave]['total_eleitores'] += $qt;

    $lidas++;
    if ($lidas % 100000 === 0) {
        fprintf(STDERR, "  %d linhas processadas... (%d secoes)\n", $lidas, count($secoes));
    }
}
fclose($fh);

echo "\nTotal lido: $lidas linhas | Secoes unicas: " . count($secoes) . "\n";
echo "Gravando no banco...\n";

$pdo->exec('TRUNCATE TABLE tse_secoes');

$pdo->beginTransaction();
$stmt = $pdo->prepare(
    'INSERT INTO tse_secoes
      (cd_municipio, nm_municipio, nr_zona, nr_secao,
       nr_local_votacao, nm_local_votacao, total_eleitores)
     VALUES
      (:cd, :nm, :z, :s, :nl, :nml, :tot)'
);
$gravadas = 0;
foreach ($secoes as $r) {
    $stmt->execute([
        ':cd'  => $r['cd_municipio'],
        ':nm'  => $r['nm_municipio'],
        ':z'   => $r['nr_zona'],
        ':s'   => $r['nr_secao'],
        ':nl'  => $r['nr_local_votacao'] ?: null,
        ':nml' => $r['nm_local_votacao'] ?: null,
        ':tot' => $r['total_eleitores'],
    ]);
    $gravadas++;
    if ($gravadas % 5000 === 0) {
        $pdo->commit();
        $pdo->beginTransaction();
        fprintf(STDERR, "  %d secoes gravadas...\n", $gravadas);
    }
}
$pdo->commit();

echo "OK. $gravadas secoes gravadas em tse_secoes.\n";
