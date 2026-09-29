<?php
/**
 * database/seed_apresentacao.php
 * --------------------------------------------------------------
 * Popula o banco com massa de dados realista para APRESENTACAO:
 *  - 4 coordenadores novos (+ Alex ja existente = 5)
 *  - 20 fiscais (4 por coordenador), com endereco e lat/lng
 *  - ~350-450 eleitores (15 a 23 por fiscal, abaixo do limite de 25)
 *  - Zona/secao/local de votacao REAIS da base TSE (Maceio)
 *  - Vinculo coordenador <-> regioes (usuario_regioes)
 *  - Tags aplicadas a parte dos eleitores
 * Idempotente: pode ser re-executado sem duplicar registros.
 * Senha de todos os usuarios criados: 123456
 * --------------------------------------------------------------
 */

require __DIR__ . '/../config/config.php';
$dbConf = require __DIR__ . '/../config/database.php';

$dsn = "mysql:host={$dbConf['host']};dbname={$dbConf['database']};charset={$dbConf['charset']}";
$pdo = new PDO($dsn, $dbConf['username'], $dbConf['password'], $dbConf['options']);

mt_srand(20260706);

$SENHA_PLANA = '123456';
$senhaHash   = password_hash($SENHA_PLANA, PASSWORD_BCRYPT);

// Centro aproximado de cada regiao (para lat/lng dos fiscais)
$coordRegiao = [
    1 => [-9.6550, -35.7000], // Orla
    2 => [-9.6650, -35.7350], // Centro
    3 => [-9.6450, -35.7350], // Parte Alta
    4 => [-9.6300, -35.7550], // Bebedouro
    5 => [-9.6400, -35.7150], // Jacintinho
    6 => [-9.5600, -35.7700], // Benedito Bentes
    7 => [-9.5850, -35.7450], // Tabuleiro
    8 => [-9.5900, -35.6600], // Litoral Norte
];

$pdo->beginTransaction();
try {
    // ---------------------------------------------------------------
    // Pools de referencia
    // ---------------------------------------------------------------
    // bairros por regiao
    $bairrosPorRegiao = [];
    foreach ($pdo->query('SELECT nome, regiao_id FROM bairros WHERE cidade = "Maceio"') as $b) {
        $bairrosPorRegiao[(int)$b['regiao_id']][] = $b['nome'];
    }

    // secoes reais do TSE em Maceio (zona sem zero a esquerda, como o app grava)
    $secoesTse = $pdo->query(
        "SELECT nr_zona, nr_secao, nm_local_votacao
         FROM tse_secoes WHERE nm_municipio = 'MACEIÓ'"
    )->fetchAll();
    if (!$secoesTse) {
        throw new Exception('Base TSE de Maceio vazia - importe tse_secoes antes.');
    }

    // ---------------------------------------------------------------
    // 1. Coordenadores (Alex id=2 ja existe) + vinculo com regioes
    // ---------------------------------------------------------------
    $coordenadoresPlan = [
        // nome, email, telefone, regioes
        ['Roberto Tavares',    'roberto@politica.com',  '82988110001', [2, 3]],
        ['Fernanda Ribeiro',   'fernanda@politica.com', '82988110002', [4, 5]],
        ['Ricardo Albuquerque','ricardo@politica.com',  '82988110003', [6, 7]],
        ['Luciana Cavalcante', 'luciana@politica.com',  '82988110004', [8]],
    ];

    $checkEmail = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
    $insertUser = $pdo->prepare(
        'INSERT INTO usuarios
         (nome, email, senha, senha_visivel, tipo, delegado_id, telefone,
          logradouro, numero, bairro, cidade, estado, latitude, longitude, ativo, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "Maceio", "AL", ?, ?, 1, ?)'
    );
    $checkRegiao  = $pdo->prepare('SELECT 1 FROM usuario_regioes WHERE usuario_id = ? AND regiao_id = ?');
    $insertRegiao = $pdo->prepare('INSERT INTO usuario_regioes (usuario_id, regiao_id) VALUES (?, ?)');

    $vincularRegioes = function (int $userId, array $regioes) use ($checkRegiao, $insertRegiao) {
        foreach ($regioes as $r) {
            $checkRegiao->execute([$userId, $r]);
            if (!$checkRegiao->fetch()) $insertRegiao->execute([$userId, $r]);
        }
    };

    // [coordId => regioes]
    $coords = [2 => [1]]; // Alex fica com RA-1 Orla
    $vincularRegioes(2, [1]);

    foreach ($coordenadoresPlan as $c) {
        [$nome, $email, $tel, $regioes] = $c;
        $checkEmail->execute([$email]);
        $row = $checkEmail->fetch();
        if ($row) {
            $id = (int)$row['id'];
        } else {
            $rg = $regioes[0];
            $created = date('Y-m-d H:i:s', strtotime('-' . mt_rand(100, 130) . ' days'));
            $insertUser->execute([
                $nome, $email, $senhaHash, $SENHA_PLANA, 'coordenador', null, $tel,
                'Rua ' . chr(65 + mt_rand(0, 25)), (string)mt_rand(10, 999),
                $bairrosPorRegiao[$rg][0],
                $coordRegiao[$rg][0] + mt_rand(-80, 80) / 10000,
                $coordRegiao[$rg][1] + mt_rand(-80, 80) / 10000,
                $created,
            ]);
            $id = (int)$pdo->lastInsertId();
        }
        $coords[$id] = $regioes;
        $vincularRegioes($id, $regioes);
    }

    // ---------------------------------------------------------------
    // 2. Fiscais - 4 por coordenador
    // ---------------------------------------------------------------
    $nomesFiscais = [
        'Carlos Mendes','Patricia Souza','Eduardo Barros','Fabiana Lima',
        'Marcos Vasconcelos','Juliana Pereira','Bruno Rocha','Camila Andrade',
        'Andre Macedo','Renata Vieira','Diego Nascimento','Beatriz Lopes',
        'Tatiana Fonseca','Henrique Sampaio','Vanessa Oliveira','Gustavo Pinto',
        'Daniel Barbosa','Cintia Almeida','Rogerio Cunha','Adriana Moreira',
    ];

    $fiscais = []; // [fiscalId => regiaoId]
    $idx = 0;
    foreach ($coords as $coordId => $regioes) {
        for ($f = 0; $f < 4; $f++) {
            $nome  = $nomesFiscais[$idx];
            $email = strtolower(strtok($nome, ' ')) . '.fiscal' . ($idx + 1) . '@politica.com';
            $idx++;

            $checkEmail->execute([$email]);
            $row = $checkEmail->fetch();
            $rg  = $regioes[$f % count($regioes)];
            if ($row) {
                $fiscais[(int)$row['id']] = $rg;
                continue;
            }
            $bairro  = $bairrosPorRegiao[$rg][array_rand($bairrosPorRegiao[$rg])];
            $created = date('Y-m-d H:i:s', strtotime('-' . mt_rand(60, 100) . ' days'));
            $insertUser->execute([
                $nome, $email, $senhaHash, $SENHA_PLANA, 'fiscal', $coordId,
                '8298' . str_pad((string)mt_rand(7000000, 7999999), 7, '0', STR_PAD_LEFT),
                'Rua ' . chr(65 + mt_rand(0, 25)), (string)mt_rand(10, 1999), $bairro,
                $coordRegiao[$rg][0] + mt_rand(-120, 120) / 10000,
                $coordRegiao[$rg][1] + mt_rand(-120, 120) / 10000,
                $created,
            ]);
            $fiscais[(int)$pdo->lastInsertId()] = $rg;
        }
    }

    // ---------------------------------------------------------------
    // 3. Eleitores - 15 a 23 por fiscal (limite do sistema = 25)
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
        'Pediu mais informacoes do candidato',
        null, null, null, null, null,
    ];
    // ~55% confirmado, ~32% indeciso, ~13% nao_apto
    $statusOptions = [
        'confirmado','confirmado','confirmado','confirmado','confirmado','confirmado',
        'indeciso','indeciso','indeciso','indeciso',
        'nao_apto','nao_apto',
    ];

    $insertEleitor = $pdo->prepare(
        'INSERT INTO eleitores
         (nome, telefone, cpf, endereco, bairro, cidade, zona_eleitoral, secao,
          local_votacao, lideranca_id, status, estadual, federal, observacoes, created_at)
         VALUES (?, ?, ?, ?, ?, "Maceio", ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $countLid = $pdo->prepare('SELECT COUNT(*) t FROM eleitores WHERE lideranca_id = ?');
    $checkTel = $pdo->prepare('SELECT 1 FROM eleitores WHERE telefone = ? LIMIT 1');

    $telBase = 82991000000;
    $telOff  = 0;
    $novoTelefone = function () use ($checkTel, $telBase, &$telOff) {
        while (true) {
            $t = (string)($telBase + $telOff);
            $telOff++;
            $checkTel->execute([$t]);
            if (!$checkTel->fetch()) return $t;
        }
    };

    $tagIds = array_column($pdo->query('SELECT id FROM tags')->fetchAll(), 'id');
    $insertTag = $pdo->prepare('INSERT IGNORE INTO tags_eleitor (eleitor_id, tag_id) VALUES (?, ?)');

    $totalInseridos = 0;
    foreach ($fiscais as $fiscalId => $rg) {
        $countLid->execute([$fiscalId]);
        $alvo = mt_rand(15, 23);
        $adicionar = max(0, $alvo - (int)$countLid->fetch()['t']);

        for ($i = 0; $i < $adicionar; $i++) {
            // 75% dos eleitores no bairro da regiao do fiscal, 25% em qualquer bairro
            if (mt_rand(1, 100) <= 75) {
                $bairro = $bairrosPorRegiao[$rg][array_rand($bairrosPorRegiao[$rg])];
            } else {
                $rgAlt  = array_rand($bairrosPorRegiao);
                $bairro = $bairrosPorRegiao[$rgAlt][array_rand($bairrosPorRegiao[$rgAlt])];
            }

            $sec = $secoesTse[array_rand($secoesTse)];

            $nome = $primeiros[array_rand($primeiros)] . ' '
                  . $sobrenomes[array_rand($sobrenomes)] . ' '
                  . $sobrenomes[array_rand($sobrenomes)];
            $cpf = sprintf('%03d.%03d.%03d-%02d',
                mt_rand(100, 999), mt_rand(100, 999), mt_rand(100, 999), mt_rand(10, 99));

            // cadastros concentrados nos ultimos 90 dias, com ritmo crescente
            $diasAtras = (int)floor(90 * (1 - sqrt(mt_rand(0, 1000) / 1000)));
            $created   = date('Y-m-d H:i:s', strtotime("-{$diasAtras} days -" . mt_rand(0, 600) . ' minutes'));

            $insertEleitor->execute([
                $nome,
                $novoTelefone(),
                $cpf,
                'Rua ' . chr(65 + mt_rand(0, 25)) . ', ' . mt_rand(10, 1999),
                $bairro,
                (string)(int)$sec['nr_zona'],
                (string)(int)$sec['nr_secao'],
                $sec['nm_local_votacao'],
                $fiscalId,
                $statusOptions[array_rand($statusOptions)],
                mt_rand(1, 100) <= 60 ? 1 : 0,
                mt_rand(1, 100) <= 45 ? 1 : 0,
                $observacoesPool[array_rand($observacoesPool)],
                $created,
            ]);
            $eleitorId = (int)$pdo->lastInsertId();
            $totalInseridos++;

            // ~25% dos eleitores recebem uma tag
            if ($tagIds && mt_rand(1, 100) <= 25) {
                $insertTag->execute([$eleitorId, $tagIds[array_rand($tagIds)]]);
            }
        }
    }

    $pdo->commit();

    echo "OK - Seed de apresentacao concluido\n";
    echo "Eleitores inseridos nesta execucao: $totalInseridos\n\n";
    foreach ($pdo->query('SELECT tipo, COUNT(*) qtd FROM usuarios WHERE ativo = 1 GROUP BY tipo') as $r) {
        echo "Usuarios [{$r['tipo']}]: {$r['qtd']}\n";
    }
    echo "Total eleitores: " . $pdo->query('SELECT COUNT(*) t FROM eleitores')->fetch()['t'] . "\n";
    echo "\nEleitores por status:\n";
    foreach ($pdo->query('SELECT status, COUNT(*) qtd FROM eleitores GROUP BY status ORDER BY qtd DESC') as $r) {
        echo "  {$r['status']}: {$r['qtd']}\n";
    }
    echo "\nEleitores por zona:\n";
    foreach ($pdo->query('SELECT zona_eleitoral, COUNT(*) qtd FROM eleitores GROUP BY zona_eleitoral ORDER BY qtd DESC') as $r) {
        echo "  Zona {$r['zona_eleitoral']}: {$r['qtd']}\n";
    }
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'ERRO: ' . $e->getMessage() . "\n");
    exit(1);
}
