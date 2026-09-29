<?php
/**
 * database/seed_demo_grafico.php
 * --------------------------------------------------------------
 * Seed de demonstracao para deixar os graficos do dashboard
 * bem preenchidos. Cria:
 *   - 30 delegados
 *   - 30 fiscais por delegado (900 fiscais)
 *   - 30 eleitores por fiscal (27.000 eleitores)
 *
 * Distribuicao de status (variada para graficos coloridos):
 *   - 1/3 dos fiscais: 75-90% confirmados (Meta OK)
 *   - 1/3 dos fiscais: 50-69% confirmados (Atencao)
 *   - 1/3 dos fiscais: 30-49% confirmados (Critico)
 *
 * Zonas/secoes: usa apenas valores REAIS da tabela tse_secoes
 *               (nm_municipio = 'MACEIÓ').
 *
 * Idempotente: identifica registros de demo por sufixo no e-mail
 * (@maceio.demo) e pelo nome "(DEMO)" no eleitor. Para zerar antes
 * de re-executar, passe --reset:
 *
 *     php database/seed_demo_grafico.php --reset
 * --------------------------------------------------------------
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("Execute via CLI.\n");
}

require __DIR__ . '/../config/config.php';
$dbConf = require __DIR__ . '/../config/database.php';

$dsn = "mysql:host={$dbConf['host']};dbname={$dbConf['database']};charset={$dbConf['charset']}";
$pdo = new PDO($dsn, $dbConf['username'], $dbConf['password'], $dbConf['options']);
$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

$reset = in_array('--reset', $argv, true);

/* ------------------------------------------------------------------ */
/* RESET                                                              */
/* ------------------------------------------------------------------ */
if ($reset) {
    echo "[reset] removendo dados de demo...\n";
    $pdo->exec("DELETE FROM eleitores
                WHERE lideranca_id IN (SELECT id FROM usuarios WHERE email LIKE '%@maceio.demo')");
    $pdo->exec("DELETE FROM usuarios WHERE email LIKE '%@maceio.demo'");
    echo "[reset] ok\n";
}

/* ------------------------------------------------------------------ */
/* CONSTANTES                                                         */
/* ------------------------------------------------------------------ */
const QTD_DELEGADOS       = 30;
const QTD_FISCAIS_POR_DEL = 30;
const QTD_ELEITORES_POR_F = 30;

/* Faixa de % de confirmados por fiscal (para colorir graficos) */
$faixasConfirm = [
    ['min' => 75, 'max' => 90],  // verde
    ['min' => 50, 'max' => 69],  // amarelo
    ['min' => 30, 'max' => 49],  // vermelho
];

/* Senha unica para todos os usuarios de demo */
$senhaHash = password_hash('demo123', PASSWORD_DEFAULT);
echo "[seed] senha de todos os usuarios de demo: demo123\n";

/* ------------------------------------------------------------------ */
/* DICIONARIOS DE NOMES                                               */
/* ------------------------------------------------------------------ */
$nomesM = [
    'Joao','Pedro','Lucas','Carlos','Antonio','Marcos','Paulo','Ricardo','Andre','Felipe',
    'Diego','Bruno','Rafael','Gustavo','Eduardo','Thiago','Leonardo','Daniel','Marcelo','Fabio',
    'Roberto','Alexandre','Vinicius','Henrique','Gabriel','Mateus','Sergio','Fernando','Adriano','Cesar'
];
$nomesF = [
    'Maria','Ana','Joana','Luciana','Patricia','Fernanda','Camila','Juliana','Mariana','Aline',
    'Renata','Carla','Vanessa','Beatriz','Larissa','Bruna','Amanda','Tatiana','Roberta','Daniela',
    'Sandra','Cristina','Adriana','Monica','Luana','Priscila','Leticia','Gabriela','Isabela','Helena'
];
$sobrenomes = [
    'Silva','Santos','Oliveira','Souza','Pereira','Lima','Costa','Ferreira','Rodrigues','Almeida',
    'Nascimento','Carvalho','Gomes','Martins','Araujo','Ribeiro','Alves','Rocha','Barbosa','Pinto',
    'Moreira','Cavalcante','Cardoso','Reis','Teixeira','Mendes','Barros','Freitas','Correia','Vieira'
];

function nomeAleatorio(array $primeiros, array $sobrenomes): string {
    $p1 = $primeiros[array_rand($primeiros)];
    $s1 = $sobrenomes[array_rand($sobrenomes)];
    $s2 = $sobrenomes[array_rand($sobrenomes)];
    return "$p1 $s1 $s2";
}

/* ------------------------------------------------------------------ */
/* BUSCA DADOS DE REFERENCIA REAIS DE MACEIO                          */
/* ------------------------------------------------------------------ */
echo "[ref] buscando zonas/secoes reais de Maceio...\n";
$secoesReais = $pdo->query(
    "SELECT nr_zona, nr_secao FROM tse_secoes
     WHERE nm_municipio = 'MACEIÓ'
     ORDER BY nr_zona, nr_secao"
)->fetchAll(PDO::FETCH_ASSOC);

if (empty($secoesReais)) {
    fwrite(STDERR, "ERRO: tabela tse_secoes vazia para MACEIO. Importe a base TSE antes.\n");
    exit(1);
}
echo "[ref] " . count($secoesReais) . " (zona,secao) reais disponiveis\n";

$bairros = $pdo->query("SELECT nome FROM bairros WHERE cidade = 'Maceio'")
    ->fetchAll(PDO::FETCH_COLUMN);
if (empty($bairros)) {
    fwrite(STDERR, "ERRO: nenhum bairro cadastrado em Maceio.\n");
    exit(1);
}
echo "[ref] " . count($bairros) . " bairros disponiveis\n";

/* Pre-carrega map (zona,secao) => local de votacao para gravar em eleitores.local_votacao */
$mapaLocal = [];
$stmtLocal = $pdo->query(
    "SELECT nr_zona, nr_secao, nm_local_votacao FROM tse_secoes WHERE nm_municipio = 'MACEIÓ'"
);
foreach ($stmtLocal as $r) {
    $mapaLocal[(int)$r['nr_zona'] . '-' . (int)$r['nr_secao']] = $r['nm_local_votacao'];
}

/* ------------------------------------------------------------------ */
/* INSERE DELEGADOS                                                   */
/* ------------------------------------------------------------------ */
$pdo->beginTransaction();
echo "[ins] criando " . QTD_DELEGADOS . " delegados...\n";
$stmtDel = $pdo->prepare(
    "INSERT INTO usuarios (nome, email, senha, tipo, ativo, telefone, cidade, estado)
     VALUES (:n, :e, :s, 'delegado', 1, :tel, 'Maceio', 'AL')"
);

$delegadoIds = [];
for ($i = 1; $i <= QTD_DELEGADOS; $i++) {
    $nome = nomeAleatorio(array_merge($nomesM, $nomesF), $sobrenomes);
    $email = 'delegado.' . str_pad((string)$i, 2, '0', STR_PAD_LEFT) . '@maceio.demo';
    $tel  = '8298' . str_pad((string)(100000 + $i), 7, '0', STR_PAD_LEFT);
    $stmtDel->execute([':n' => $nome, ':e' => $email, ':s' => $senhaHash, ':tel' => $tel]);
    $delegadoIds[] = (int)$pdo->lastInsertId();
}
$pdo->commit();
echo "[ins] delegados ok\n";

/* ------------------------------------------------------------------ */
/* INSERE FISCAIS                                                     */
/* ------------------------------------------------------------------ */
$pdo->beginTransaction();
echo "[ins] criando " . (QTD_DELEGADOS * QTD_FISCAIS_POR_DEL) . " fiscais...\n";
$stmtFisc = $pdo->prepare(
    "INSERT INTO usuarios (nome, email, senha, tipo, delegado_id, ativo, telefone, cidade, estado)
     VALUES (:n, :e, :s, 'fiscal', :dl, 1, :tel, 'Maceio', 'AL')"
);

/* fiscalIds[i] => array com 30 ids dos fiscais do delegado i  */
$fiscalIds = [];
$fiscalCount = 0;
foreach ($delegadoIds as $idxDel => $delId) {
    $fiscalIds[$delId] = [];
    for ($f = 1; $f <= QTD_FISCAIS_POR_DEL; $f++) {
        $fiscalCount++;
        $nome  = nomeAleatorio(array_merge($nomesM, $nomesF), $sobrenomes);
        $email = sprintf('fiscal.%02d-%02d@maceio.demo', $idxDel + 1, $f);
        $tel   = '8297' . str_pad((string)$fiscalCount, 7, '0', STR_PAD_LEFT);
        $stmtFisc->execute([
            ':n' => $nome, ':e' => $email, ':s' => $senhaHash,
            ':dl' => $delId, ':tel' => $tel,
        ]);
        $fiscalIds[$delId][] = (int)$pdo->lastInsertId();
    }
}
$pdo->commit();
echo "[ins] fiscais ok ($fiscalCount)\n";

/* ------------------------------------------------------------------ */
/* INSERE ELEITORES                                                   */
/* ------------------------------------------------------------------ */
echo "[ins] criando " . (QTD_DELEGADOS * QTD_FISCAIS_POR_DEL * QTD_ELEITORES_POR_F) . " eleitores...\n";

/* Coleta TODOS os fiscalIds em ordem (mantem ordem por delegado) */
$todosFiscaisFlat = [];
foreach ($fiscalIds as $arr) foreach ($arr as $fid) $todosFiscaisFlat[] = $fid;

/*
 * Aleatoriza a faixa de confirmacao por fiscal mas garante 1/3 em cada faixa
 * (verde, amarelo, vermelho).
 */
$totalFisc = count($todosFiscaisFlat);
$faixaPorFiscal = [];
foreach ($todosFiscaisFlat as $idx => $fid) {
    $faixaPorFiscal[$fid] = $faixasConfirm[$idx % 3];
}
shuffle($todosFiscaisFlat); // embaralha a ordem de criacao

$sqlIns = "INSERT INTO eleitores
            (nome, telefone, telefone2, cpf, numero_titulo, endereco, bairro, cidade,
             zona_eleitoral, secao, local_votacao, lideranca_id, status, estadual, federal)
           VALUES ";

$placeholders = '(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
$BATCH = 500; // linhas por batch

$totalEleitores = QTD_DELEGADOS * QTD_FISCAIS_POR_DEL * QTD_ELEITORES_POR_F;
$telBase = 91000000; // gera 829XXXXXXXX
$telSeq  = 0;
$lote    = [];
$inseridos = 0;
$t0 = microtime(true);

$pdo->beginTransaction();
foreach ($todosFiscaisFlat as $fid) {
    $faixa = $faixaPorFiscal[$fid];
    $alvoConfirm = mt_rand($faixa['min'], $faixa['max']); // % desejado para este fiscal

    /* Define o split exato para os 30 eleitores deste fiscal */
    $qtdConf = (int)round((QTD_ELEITORES_POR_F * $alvoConfirm) / 100);
    $qtdNAA  = mt_rand(0, 3); // 0-3 nao aptos
    $qtdInd  = QTD_ELEITORES_POR_F - $qtdConf - $qtdNAA;
    if ($qtdInd < 0) { $qtdInd = 0; $qtdNAA = QTD_ELEITORES_POR_F - $qtdConf; }

    $statusList = array_merge(
        array_fill(0, $qtdConf, 'confirmado'),
        array_fill(0, $qtdInd,  'indeciso'),
        array_fill(0, $qtdNAA,  'nao_apto')
    );
    shuffle($statusList);

    for ($i = 0; $i < QTD_ELEITORES_POR_F; $i++) {
        $telSeq++;
        $telefone = '82' . str_pad((string)($telBase + $telSeq), 9, '0', STR_PAD_LEFT);

        $sec = $secoesReais[array_rand($secoesReais)];
        $z = (int)$sec['nr_zona'];
        $s = (int)$sec['nr_secao'];
        $local = $mapaLocal["$z-$s"] ?? null;

        $nome = nomeAleatorio(array_merge($nomesM, $nomesF), $sobrenomes) . ' (DEMO)';
        $bairro = $bairros[array_rand($bairros)];
        $tel2 = mt_rand(0, 100) < 25
            ? '82' . str_pad((string)(81000000 + $telSeq), 9, '0', STR_PAD_LEFT)
            : null;
        $cpf = mt_rand(0, 100) < 60 ? sprintf('%011d', mt_rand(100000000, 99999999999)) : null;
        $tit = mt_rand(0, 100) < 45 ? (string)mt_rand(100000000000, 999999999999) : null;
        $end = mt_rand(0, 100) < 50 ? 'Rua ' . $sobrenomes[array_rand($sobrenomes)] . ', ' . mt_rand(1, 999) : null;
        $est = mt_rand(0, 100) < 65 ? 1 : 0;
        $fed = mt_rand(0, 100) < 55 ? 1 : 0;

        $lote = array_merge($lote, [
            $nome, $telefone, $tel2, $cpf, $tit, $end, $bairro, 'Maceio',
            (string)$z, (string)$s, $local, $fid, $statusList[$i], $est, $fed
        ]);
        $inseridos++;

        if ($inseridos % $BATCH === 0) {
            $sql = $sqlIns . implode(',', array_fill(0, $BATCH, $placeholders));
            $pdo->prepare($sql)->execute($lote);
            $lote = [];

            if ($inseridos % 5000 === 0) {
                $pdo->commit();
                $pdo->beginTransaction();
                $pct = round(($inseridos / $totalEleitores) * 100);
                echo "[ins] $inseridos / $totalEleitores ($pct%) ...\n";
            }
        }
    }
}
/* sobras */
if (!empty($lote)) {
    $linhas = count($lote) / 15;
    $sql = $sqlIns . implode(',', array_fill(0, (int)$linhas, $placeholders));
    $pdo->prepare($sql)->execute($lote);
}
$pdo->commit();
$dt = round(microtime(true) - $t0, 1);
echo "[ins] eleitores ok ($inseridos em {$dt}s)\n";

/* ------------------------------------------------------------------ */
/* RESUMO FINAL                                                       */
/* ------------------------------------------------------------------ */
$totUsers = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE email LIKE '%@maceio.demo'")->fetchColumn();
$totEl    = $pdo->query("SELECT COUNT(*) FROM eleitores")->fetchColumn();
$porStatus = $pdo->query("SELECT status, COUNT(*) c FROM eleitores GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

echo "\n========================================\n";
echo "SEED CONCLUIDO\n";
echo "========================================\n";
echo "Usuarios de demo: $totUsers\n";
echo "Total eleitores:  $totEl\n";
echo "  Confirmados: " . ($porStatus['confirmado'] ?? 0) . "\n";
echo "  Indecisos:   " . ($porStatus['indeciso']   ?? 0) . "\n";
echo "  Nao aptos:   " . ($porStatus['nao_apto']   ?? 0) . "\n";
echo "========================================\n";
echo "Acessos de demo (senha: demo123):\n";
echo "  delegado.01@maceio.demo  (delegado)\n";
echo "  fiscal.01-01@maceio.demo (fiscal)\n";
echo "========================================\n";
