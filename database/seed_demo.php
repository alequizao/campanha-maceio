<?php
/**
 * database/seed_demo.php
 * --------------------------------------------------------------
 * Popula o banco com massa de dados para apresentacao ao cliente:
 *  - Bairros e zonas para Rio Largo, Marechal Deodoro e Messias
 *  - Coordenadores e liderancas adicionais
 *  - ~600 eleitores distribuidos pelas 6 cidades
 * Idempotente: pode ser re-executado sem duplicar registros.
 * --------------------------------------------------------------
 */

require __DIR__ . '/../config/config.php';
$dbConf = require __DIR__ . '/../config/database.php';

$dsn = "mysql:host={$dbConf['host']};dbname={$dbConf['database']};charset={$dbConf['charset']}";
$pdo = new PDO($dsn, $dbConf['username'], $dbConf['password'], $dbConf['options']);

function gerarTelefoneUnico(int $base, int &$offset, PDO $pdo): string
{
    static $stmt = null;
    if ($stmt === null) {
        $stmt = $pdo->prepare('SELECT 1 FROM eleitores WHERE telefone = ? LIMIT 1');
    }
    while (true) {
        $tel = (string)($base + $offset);
        $offset++;
        $stmt->execute([$tel]);
        if (!$stmt->fetch()) return $tel;
    }
}

mt_srand(20260509);

$pdo->beginTransaction();
try {
    $senhaHash = password_hash('123456', PASSWORD_BCRYPT);

    // ---------------------------------------------------------------
    // 1. Bairros das novas cidades
    // ---------------------------------------------------------------
    $bairrosNovos = [
        // Rio Largo (Zona da Mata - regiao 5)
        ['Centro',             'Rio Largo',         5],
        ['Tabuleiro do Pinto', 'Rio Largo',         5],
        ['Gustavo Paiva',      'Rio Largo',         5],
        ['Cooperativa',        'Rio Largo',         5],
        ['Bom Jardim',         'Rio Largo',         5],
        ['Vila Sao Jorge',     'Rio Largo',         5],
        ['Pau Amarelo',        'Rio Largo',         5],
        // Marechal Deodoro (Litoral Sul - regiao 2)
        ['Centro',             'Marechal Deodoro',  2],
        ['Massagueira',        'Marechal Deodoro',  2],
        ['Praia do Frances',   'Marechal Deodoro',  2],
        ['Barra Nova',         'Marechal Deodoro',  2],
        ['Carro Quebrado',     'Marechal Deodoro',  2],
        ['Saude',              'Marechal Deodoro',  2],
        ['Poeira',             'Marechal Deodoro',  2],
        // Messias (Zona da Mata - regiao 5)
        ['Centro',             'Messias',           5],
        ['Boa Vista',          'Messias',           5],
        ['Sao Jose',           'Messias',           5],
        ['Vila Nova',          'Messias',           5],
        ['Alto da Boa Vista',  'Messias',           5],
    ];

    $checkBairro  = $pdo->prepare('SELECT id FROM bairros WHERE nome = ? AND cidade = ? LIMIT 1');
    $insertBairro = $pdo->prepare('INSERT INTO bairros (nome, cidade, regiao_id) VALUES (?, ?, ?)');
    foreach ($bairrosNovos as $b) {
        $checkBairro->execute([$b[0], $b[1]]);
        if (!$checkBairro->fetch()) {
            $insertBairro->execute($b);
        }
    }

    // ---------------------------------------------------------------
    // 2. Zonas eleitorais das novas cidades (numeros TRE-AL)
    // ---------------------------------------------------------------
    $zonasNovas = [
        ['014', 'Rio Largo'],
        ['040', 'Rio Largo'],
        ['015', 'Marechal Deodoro'],
        ['069', 'Messias'],
    ];
    $checkZona  = $pdo->prepare('SELECT 1 FROM zonas WHERE numero = ? AND cidade = ? LIMIT 1');
    $insertZona = $pdo->prepare('INSERT INTO zonas (numero, cidade) VALUES (?, ?)');
    foreach ($zonasNovas as $z) {
        $checkZona->execute($z);
        if (!$checkZona->fetch()) $insertZona->execute($z);
    }

    // ---------------------------------------------------------------
    // 3. Coordenadores
    // ---------------------------------------------------------------
    $coordenadores = [
        ['Roberto Tavares',     'roberto.coord@politica.com',   '82988880100'],
        ['Fernanda Ribeiro',    'fernanda.coord@politica.com',  '82988880101'],
        ['Ricardo Albuquerque', 'ricardo.coord@politica.com',   '82988880102'],
        ['Luciana Cavalcante',  'luciana.coord@politica.com',   '82988880103'],
        ['Marcelo Wanderley',   'marcelo.coord@politica.com',   '82988880104'],
    ];

    $checkEmail = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
    $insertUser = $pdo->prepare(
        "INSERT INTO usuarios (nome, email, senha, tipo, coordenador_id, telefone, ativo)
         VALUES (?, ?, ?, ?, ?, ?, 1)"
    );

    $coordIds = [2]; // Gil ja existe (id=2)
    foreach ($coordenadores as $c) {
        $checkEmail->execute([$c[1]]);
        $row = $checkEmail->fetch();
        if ($row) { $coordIds[] = (int)$row['id']; continue; }
        $insertUser->execute([$c[0], $c[1], $senhaHash, 'coordenador', null, $c[2]]);
        $coordIds[] = (int)$pdo->lastInsertId();
    }

    // ---------------------------------------------------------------
    // 4. Liderancas
    // ---------------------------------------------------------------
    $liderancasPlan = [
        // Vinculadas ao coord index 0 (Gil) - Gil ja tem Maria e Joao
        ['Carlos Mendes',      'carlos.lid@politica.com',     '82977770100', 0],
        ['Patricia Souza',     'patricia.lid@politica.com',   '82977770101', 0],
        ['Eduardo Barros',     'eduardo.lid@politica.com',    '82977770102', 0],
        // Roberto (idx 1)
        ['Fabiana Lima',       'fabiana.lid@politica.com',    '82977770103', 1],
        ['Marcos Vasconcelos', 'marcos.lid@politica.com',     '82977770104', 1],
        ['Juliana Pereira',    'juliana.lid@politica.com',    '82977770105', 1],
        ['Bruno Rocha',        'bruno.lid@politica.com',      '82977770106', 1],
        ['Camila Andrade',     'camila.lid@politica.com',     '82977770107', 1],
        // Fernanda (idx 2)
        ['Andre Macedo',       'andre.lid@politica.com',      '82977770108', 2],
        ['Renata Vieira',      'renata.lid@politica.com',     '82977770109', 2],
        ['Diego Nascimento',   'diego.lid@politica.com',      '82977770110', 2],
        ['Beatriz Lopes',      'beatriz.lid@politica.com',    '82977770111', 2],
        ['Felipe Queiroz',     'felipe.lid@politica.com',     '82977770112', 2],
        // Ricardo (idx 3)
        ['Tatiana Fonseca',    'tatiana.lid@politica.com',    '82977770113', 3],
        ['Henrique Rocha',     'henrique.lid@politica.com',   '82977770114', 3],
        ['Vanessa Oliveira',   'vanessa.lid@politica.com',    '82977770115', 3],
        ['Gustavo Pinto',      'gustavo.lid@politica.com',    '82977770116', 3],
        ['Mariana Castro',     'mariana.lid@politica.com',    '82977770117', 3],
        // Luciana (idx 4)
        ['Daniel Barbosa',     'daniel.lid@politica.com',     '82977770118', 4],
        ['Cintia Almeida',     'cintia.lid@politica.com',     '82977770119', 4],
        ['Rogerio Cunha',      'rogerio.lid@politica.com',    '82977770120', 4],
        ['Adriana Moreira',    'adriana.lid@politica.com',    '82977770121', 4],
        ['Vinicius Teixeira',  'vinicius.lid@politica.com',   '82977770122', 4],
        // Marcelo (idx 5)
        ['Sandra Magalhaes',   'sandra.lid@politica.com',     '82977770123', 5],
        ['Leonardo Brito',     'leonardo.lid@politica.com',   '82977770124', 5],
        ['Aline Cardoso',      'aline.lid@politica.com',      '82977770125', 5],
        ['Thiago Ramalho',     'thiago.lid@politica.com',     '82977770126', 5],
        ['Priscila Bezerra',   'priscila.lid@politica.com',   '82977770127', 5],
    ];

    $liderancaIds = [3, 4]; // Maria(3) e Joao(4) ja existem (vinculadas ao Gil)
    foreach ($liderancasPlan as $l) {
        $checkEmail->execute([$l[1]]);
        $row = $checkEmail->fetch();
        if ($row) { $liderancaIds[] = (int)$row['id']; continue; }
        $coordId = $coordIds[$l[3]];
        $insertUser->execute([$l[0], $l[1], $senhaHash, 'lideranca', $coordId, $l[2]]);
        $liderancaIds[] = (int)$pdo->lastInsertId();
    }

    // ---------------------------------------------------------------
    // 5. Eleitores - distribuidos com pesos por cidade
    // ---------------------------------------------------------------
    $primeiros = [
        'Joao','Maria','Jose','Ana','Antonio','Francisca','Carlos','Paulo','Pedro','Lucas',
        'Mateus','Lucia','Marcia','Helena','Sandra','Patricia','Aldo','Edson','Renato','Sergio',
        'Tania','Cristina','Beatriz','Mariana','Fernanda','Camila','Larissa','Bruno','Felipe','Rafael',
        'Roberto','Daniel','Gustavo','Diego','Andre','Marcos','Eduardo','Vinicius','Henrique','Thiago',
        'Cleber','Wellington','Fabricio','Adriano','Iara','Daniela','Eliane','Rosana','Vera','Ivete',
        'Aparecida','Jonas','Otavio','Rita','Luciene','Solange','Marlene','Joana','Catarina','Ediana',
    ];
    $sobrenomes = [
        'Silva','Santos','Oliveira','Souza','Lima','Pereira','Costa','Rodrigues','Almeida','Nascimento',
        'Ferreira','Carvalho','Gomes','Martins','Araujo','Barbosa','Ribeiro','Alves','Cavalcante','Dias',
        'Mendes','Barros','Cardoso','Tavares','Macedo','Wanderley','Vasconcelos','Albuquerque','Bezerra','Vieira',
        'Moreira','Ramos','Marinho','Maciel','Lopes','Andrade','Correia','Sampaio','Pacheco','Bandeira',
    ];

    $bairrosPool = [];
    foreach ($pdo->query('SELECT nome, cidade FROM bairros')->fetchAll() as $b) {
        $bairrosPool[$b['cidade']][] = $b['nome'];
    }
    $zonasPool = [];
    foreach ($pdo->query('SELECT numero, cidade FROM zonas')->fetchAll() as $z) {
        $zonasPool[$z['cidade']][] = $z['numero'];
    }

    // Pesos de distribuicao por cidade (soma = 100)
    $cidadesPesos = [
        'Maceio'              => 32,
        'Arapiraca'           => 18,
        'Palmeira dos Indios' => 10,
        'Rio Largo'           => 16,
        'Marechal Deodoro'    => 14,
        'Messias'             => 10,
    ];

    // Distribuicao de status: maior parte confirmado/indeciso
    $statusOptions = [
        'confirmado','confirmado','confirmado','confirmado','confirmado',
        'indeciso','indeciso','indeciso','indeciso',
        'nao_apoia','nao_apoia',
    ];

    $observacoesPool = [
        'Apoiador desde a campanha anterior',
        'Aguardando reuniao de bairro',
        'Indicacao de cabo eleitoral',
        'Familia com 3 votos garantidos',
        'Comerciante local - influenciador',
        'Lideranca religiosa do bairro',
        'Participa do grupo de WhatsApp',
        'Recebeu material de campanha',
        'Compareceu ao comicio',
        'Indicado por liderança comunitária',
        'Voto consciente confirmado',
        'Pediu mais informacoes do candidato',
        null, null, null, null,
    ];

    $insertEleitor = $pdo->prepare(
        "INSERT INTO eleitores
         (nome, telefone, cpf, endereco, bairro, cidade, zona_eleitoral, secao,
          lideranca_id, status, observacoes, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $countLid = $pdo->prepare('SELECT COUNT(*) AS qtd FROM eleitores WHERE lideranca_id = ?');

    $telBase   = 82900000000;
    $telOffset = 0;

    $alvoLideranca = 22; // bem abaixo do limite de 30
    $totalInseridos = 0;

    foreach ($liderancaIds as $lidId) {
        $countLid->execute([$lidId]);
        $atual = (int)$countLid->fetch()['qtd'];
        $adicionar = max(0, $alvoLideranca - $atual);

        for ($i = 0; $i < $adicionar; $i++) {
            $rand = mt_rand(1, 100);
            $acc = 0; $cidade = 'Maceio';
            foreach ($cidadesPesos as $c => $p) {
                $acc += $p;
                if ($rand <= $acc) { $cidade = $c; break; }
            }

            $bairro = $bairrosPool[$cidade][array_rand($bairrosPool[$cidade])];
            $zona   = isset($zonasPool[$cidade])
                      ? $zonasPool[$cidade][array_rand($zonasPool[$cidade])]
                      : null;
            $secao  = str_pad((string)mt_rand(1, 999), 4, '0', STR_PAD_LEFT);

            $nome = $primeiros[array_rand($primeiros)] . ' '
                  . $sobrenomes[array_rand($sobrenomes)] . ' '
                  . $sobrenomes[array_rand($sobrenomes)];

            $tel = gerarTelefoneUnico($telBase, $telOffset, $pdo);
            $cpf = sprintf('%03d.%03d.%03d-%02d',
                mt_rand(0, 999), mt_rand(0, 999), mt_rand(0, 999), mt_rand(0, 99));
            $endereco = 'Rua ' . chr(65 + mt_rand(0, 25)) . ', ' . mt_rand(10, 1999);
            $status   = $statusOptions[array_rand($statusOptions)];
            $obs      = $observacoesPool[array_rand($observacoesPool)];
            $created  = date('Y-m-d H:i:s', strtotime('-' . mt_rand(0, 200) . ' days'));

            $insertEleitor->execute([
                $nome, $tel, $cpf, $endereco,
                $bairro, $cidade, $zona, $secao,
                $lidId, $status, $obs, $created,
            ]);
            $totalInseridos++;
        }
    }

    $pdo->commit();

    echo "OK - Seed concluido com sucesso\n";
    echo "Eleitores inseridos nesta execucao: $totalInseridos\n\n";

    foreach ($pdo->query("SELECT tipo, COUNT(*) AS qtd FROM usuarios GROUP BY tipo") as $r) {
        echo "Usuarios [{$r['tipo']}]: {$r['qtd']}\n";
    }
    echo "Total bairros: "
        . $pdo->query('SELECT COUNT(*) AS t FROM bairros')->fetch()['t'] . "\n";
    echo "Total zonas: "
        . $pdo->query('SELECT COUNT(*) AS t FROM zonas')->fetch()['t'] . "\n";
    echo "Total eleitores: "
        . $pdo->query('SELECT COUNT(*) AS t FROM eleitores')->fetch()['t'] . "\n";

    echo "\nEleitores por cidade:\n";
    foreach ($pdo->query("SELECT cidade, COUNT(*) AS qtd FROM eleitores GROUP BY cidade ORDER BY qtd DESC") as $r) {
        echo "  {$r['cidade']}: {$r['qtd']}\n";
    }
    echo "\nEleitores por status:\n";
    foreach ($pdo->query("SELECT status, COUNT(*) AS qtd FROM eleitores GROUP BY status ORDER BY qtd DESC") as $r) {
        echo "  {$r['status']}: {$r['qtd']}\n";
    }

} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "ERRO: " . $e->getMessage() . "\n");
    exit(1);
}
