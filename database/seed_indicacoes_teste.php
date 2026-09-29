<?php
/**
 * database/seed_indicacoes_teste.php
 * --------------------------------------------------------------
 * Cria dados de TESTE: coordenadores, fiscais e eleitores, usando
 * os models do sistema (respeita senha/hash, senha_visivel, tokens,
 * vinculos e validacao TSE). Re-executavel (limpa o que ele criou).
 *
 * Uso:  php database/seed_indicacoes_teste.php
 * --------------------------------------------------------------
 */

require __DIR__ . '/../config/config.php';
spl_autoload_register(function ($class) {
    foreach ([APP_PATH.'/controllers/', APP_PATH.'/models/'] as $p) {
        if (file_exists($p.$class.'.php')) { require $p.$class.'.php'; return; }
    }
});
require_once MODEL_PATH . '/Geografia.php';

$db = Database::getInstance();
$um = new Usuario();
$em = new Eleitor();

// ---- Senha padrao de todos os usuarios de teste ----
$SENHA = '123456';

// ---- Estrutura de teste ----
$estrutura = [
    ['nome'=>'Ana Coordenadora',   'login'=>'ana.coord',   'tel'=>'82991000001', 'bairro'=>'Pajucara',
     'fiscais'=>[
        ['nome'=>'Diego Fiscal',  'login'=>'diego.fiscal',  'tel'=>'82992000001', 'n'=>4],
        ['nome'=>'Elaine Fiscal', 'login'=>'elaine.fiscal', 'tel'=>'82992000002', 'n'=>3],
        ['nome'=>'Fabio Fiscal',  'login'=>'fabio.fiscal',  'tel'=>'82992000003', 'n'=>2],
     ]],
    ['nome'=>'Bruno Coordenador',  'login'=>'bruno.coord',  'tel'=>'82991000002', 'bairro'=>'Farol',
     'fiscais'=>[
        ['nome'=>'Gabriela Fiscal','login'=>'gabriela.fiscal','tel'=>'82992000004','n'=>3],
        ['nome'=>'Hugo Fiscal',   'login'=>'hugo.fiscal',   'tel'=>'82992000005', 'n'=>2],
     ]],
    ['nome'=>'Carla Coordenadora', 'login'=>'carla.coord',  'tel'=>'82991000003', 'bairro'=>'Benedito Bentes',
     'fiscais'=>[
        ['nome'=>'Igor Fiscal',   'login'=>'igor.fiscal',   'tel'=>'82992000006', 'n'=>3],
        ['nome'=>'Joana Fiscal',  'login'=>'joana.fiscal',  'tel'=>'82992000007', 'n'=>2],
     ]],
];

// pools para variar eleitores
$zonaSecao = [[1,1],[2,1],[3,1],[33,46],[54,1]];
$bairros   = ['Pajucara','Jatiuca','Farol','Benedito Bentes','Jacintinho','Cruz das Almas','Tabuleiro do Martins','Centro'];
$status    = ['confirmado','confirmado','confirmado','indeciso','indeciso','nao_apto'];
$nomesE    = ['Jose Silva','Maria Souza','Antonio Lima','Francisca Santos','Joao Oliveira','Ana Pereira',
              'Carlos Costa','Sandra Alves','Paulo Rocha','Luiza Gomes','Marcos Dias','Rita Cardoso',
              'Pedro Martins','Vera Nunes','Lucas Araujo','Bia Ferreira','Rafael Melo','Clara Ramos',
              'Tiago Barbosa','Sonia Castro','Bruno Pinto','Aline Moura','Felipe Reis','Carmen Teixeira'];

// =====================================================================
// 1) Limpeza do que este seed cria (re-executavel)
// =====================================================================
$logins = [];
foreach ($estrutura as $c) {
    $logins[] = $c['login'];
    foreach ($c['fiscais'] as $f) $logins[] = $f['login'];
}
$in = implode(',', array_fill(0, count($logins), '?'));
// apaga eleitores desses fiscais
$db->prepare("DELETE FROM eleitores WHERE lideranca_id IN (SELECT id FROM usuarios WHERE email IN ($in))")
   ->execute($logins);
// apaga os usuarios de teste
$db->prepare("DELETE FROM usuarios WHERE email IN ($in)")->execute($logins);
echo "Limpeza concluida.\n";

// =====================================================================
// 2) Admin (indicador raiz)
// =====================================================================
$admin = $db->query("SELECT * FROM usuarios WHERE tipo='supervisao' ORDER BY id LIMIT 1")->fetch();
if (!$admin) { fwrite(STDERR, "Nenhum supervisao no banco.\n"); exit(1); }
$um->garantirToken((int)$admin['id']);

$ei = 0; // indice global de eleitores
$totC=0; $totF=0; $totE=0;

foreach ($estrutura as $c) {
    // ---- Coordenador (indicado pelo admin) ----
    $coordId = $um->criarIndicado([
        'nome'=>$c['nome'], 'login'=>$c['login'], 'senha'=>$SENHA,
        'telefone'=>$c['tel'], 'cidade'=>'Maceio', 'estado'=>'AL', 'bairro'=>$c['bairro'],
    ], $admin, 'coordenador');
    $um->garantirToken($coordId);
    $coordRow = $um->buscarPorId($coordId);
    $totC++;
    echo "Coordenador: {$c['nome']} (#$coordId)\n";

    foreach ($c['fiscais'] as $f) {
        // ---- Fiscal (indicado pelo coordenador) ----
        $fiscalId = $um->criarIndicado([
            'nome'=>$f['nome'], 'login'=>$f['login'], 'senha'=>$SENHA,
            'telefone'=>$f['tel'], 'cidade'=>'Maceio', 'estado'=>'AL',
        ], $coordRow, '');
        $um->garantirToken($fiscalId);
        $totF++;
        echo "   Fiscal: {$f['nome']} (#$fiscalId)\n";

        // ---- Eleitores do fiscal ----
        for ($k = 0; $k < $f['n']; $k++) {
            $zs  = $zonaSecao[$ei % count($zonaSecao)];
            $nm  = $nomesE[$ei % count($nomesE)] . ' ' . ($ei+1);
            $tel = '8293' . str_pad((string)($ei+1), 7, '0', STR_PAD_LEFT);
            try {
                $em->criar([
                    'nome'=>$nm, 'telefone'=>$tel,
                    'bairro'=>$bairros[$ei % count($bairros)], 'cidade'=>'Maceio',
                    'zona_eleitoral'=>(string)$zs[0], 'secao'=>(string)$zs[1],
                    'lideranca_id'=>$fiscalId,
                    'status'=>$status[$ei % count($status)],
                    'estadual'=>($ei % 2), 'federal'=>(($ei+1) % 2),
                    'observacoes'=>'Eleitor de teste',
                ]);
                $totE++;
            } catch (Exception $e) {
                echo "      [pulado] $nm: " . $e->getMessage() . "\n";
            }
            $ei++;
        }
    }
}

// =====================================================================
// 3) Mural de campanha (2 publicacoes de teste, autoria do admin)
// =====================================================================
$db->prepare("DELETE FROM publicacoes WHERE texto LIKE '[TESTE]%'")->execute();
$pm = new Publicacao();
$pm->criar([
    'autor_id'=>(int)$admin['id'],
    'texto'=>'[TESTE] Compartilhem nas redes! Juntos por uma Maceio melhor. #Campanha2026',
    'link_url'=>'https://www.instagram.com',
    'link_label'=>'Seguir no Instagram',
    'midia_tipo'=>'nenhum',
]);
$pm->criar([
    'autor_id'=>(int)$admin['id'],
    'texto'=>'[TESTE] Assista ao video da nossa proposta e compartilhe com seus contatos!',
    'link_url'=>'https://www.youtube.com',
    'link_label'=>'Assistir no YouTube',
    'midia_tipo'=>'nenhum',
]);

echo "\n==== RESUMO ====\n";
echo "Coordenadores: $totC | Fiscais: $totF | Eleitores: $totE | Publicacoes: 2\n";
echo "Senha de todos os usuarios de teste: $SENHA\n";
