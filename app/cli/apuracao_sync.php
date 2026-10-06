<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/cli/apuracao_sync.php
 * --------------------------------------------------------------
 * Importa a apuracao do TSE por secao (boletim de urna) e por municipio (JSON).
 *   php app/cli/apuracao_sync.php            -> todas as secoes de Alagoas + municipios
 *   php app/cli/apuracao_sync.php --so-mun   -> so os JSON por municipio (rapido)
 *   php app/cli/apuracao_sync.php --pendentes -> municipios + so as secoes que ainda nao tem boletim gravado
 *   php app/cli/apuracao_sync.php --locais   -> endereco/bairro/coordenadas dos locais de votacao (mapa); --locais-csv=ARQ usa um CSV ja baixado
 * Fontes (eleicao 04/10/2026, ciclo ele2026, pleito 3220, eleicao estadual 6259):
 *   municipio: .../oficial/ele2026/6259/dados/al/al<mun5>-c<cargo4>-e006259-u.json
 *   secao    : .../oficial/ele2026/arquivo-urna/3220/dados/al/<mun5>/<zona4>/<secao4>/
 *                 p003220-al-m<mun5>-z<zona4>-s<secao4>-aux.json  (traz o hash)
 *              .../<hash>/o03220al<mun5><zona4><secao4>-bu.dat    (boletim de urna, BER)
 * Votos do boletim: tipo 1 nominal, 2 branco, 3 nulo, 4 legenda. A soma bate com o comparecimento.
 * --------------------------------------------------------------
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../../config/config.php';
require __DIR__ . '/../models/Database.php';

const BASE   = 'https://resultados.tse.jus.br/oficial/ele2026';
const CANDS  = [6 => ['num' => '5544', 'par' => 55], 7 => ['num' => '15444', 'par' => 15]];
$soMun = in_array('--so-mun', $argv, true);
$pdo = Database::getInstance();
$agora = date('Y-m-d H:i:s');

// ---------- 0) locais de votacao (endereco/bairro/coordenadas) ----------
//   --locais              baixa o zip do TSE (88 MB, todos os estados), le so Alagoas e apaga o temporario
//   --locais-csv=ARQUIVO  usa um CSV de Alagoas ja baixado
foreach ($argv as $a) {
    if ($a !== '--locais' && strpos($a, '--locais-csv=') !== 0) continue;
    $csv = null; $tmp = null;
    if (strpos($a, '--locais-csv=') === 0) { $csv = substr($a, 13); }
    else {
        $tmp = sys_get_temp_dir() . '/locais-' . getmypid();
        @mkdir($tmp);
        $zip = "$tmp/l.zip";
        $url = 'https://cdn.tse.jus.br/estatistica/sead/odsele/eleitorado_locais_votacao/eleitorado_local_votacao_2026.zip';
        echo "baixando $url ...\n";
        $ch = curl_init($url); $fp = fopen($zip, 'w');
        curl_setopt_array($ch, [CURLOPT_FILE => $fp, CURLOPT_TIMEOUT => 600, CURLOPT_USERAGENT => 'campanhamaceio/3.0']);
        curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch); fclose($fp);
        if ($code !== 200) { fwrite(STDERR, "download falhou ($code)\n"); exit(1); }
        $z = new ZipArchive(); $z->open($zip); $z->extractTo($tmp, ['eleitorado_local_votacao_2026_AL.csv']); $z->close();
        $csv = "$tmp/eleitorado_local_votacao_2026_AL.csv";
    }
    if (!is_file($csv)) { fwrite(STDERR, "CSV nao encontrado: $csv\n"); exit(1); }
    $fh = fopen($csv, 'r'); $cab = fgetcsv($fh, 0, ';'); $cab = array_map(fn($c) => trim($c, "\xEF\xBB\xBF\" "), $cab);
    $ix = array_flip($cab); $n = 0;
    $ins = $pdo->prepare("REPLACE INTO apuracao_locais (zona,secao,cd_municipio,nm_municipio,secao_principal,nr_local,nm_local,endereco,bairro,cep,lat,lng,qt_eleitores)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $u = fn($v) => trim(mb_convert_encoding((string)$v, 'UTF-8', 'ISO-8859-1'));
    $pdo->beginTransaction();
    while (($r = fgetcsv($fh, 0, ';')) !== false) {
        if (($r[$ix['SG_UF']] ?? '') !== 'AL') continue;
        $lat = (float)str_replace(',', '.', $r[$ix['NR_LATITUDE']]); $lng = (float)str_replace(',', '.', $r[$ix['NR_LONGITUDE']]);
        $ok = abs($lat) > 0.001 && abs($lat) < 90 && abs($lng) > 0.001;
        $ins->execute([(int)$r[$ix['NR_ZONA']], (int)$r[$ix['NR_SECAO']], (int)$r[$ix['CD_MUNICIPIO']], $u($r[$ix['NM_MUNICIPIO']]),
            (int)$r[$ix['NR_SECAO_PRINCIPAL']], (int)$r[$ix['NR_LOCAL_VOTACAO']], $u($r[$ix['NM_LOCAL_VOTACAO']]), $u($r[$ix['DS_ENDERECO']]),
            $u($r[$ix['NM_BAIRRO']]), $u($r[$ix['NR_CEP']]), $ok ? $lat : null, $ok ? $lng : null, (int)$r[$ix['QT_ELEITOR_SECAO']]]);
        $n++;
    }
    $pdo->commit(); fclose($fh);
    if ($tmp) { array_map('unlink', glob("$tmp/*")); @rmdir($tmp); }
    echo "locais de votacao gravados: $n secoes\n";
    exit(0);
}

// ---------- BER minimo ----------
function ber(string $b): array {
    $o = []; $i = 0; $n = strlen($b);
    while ($i < $n) {
        $t = ord($b[$i++]); $cls = $t >> 6; $cons = ($t >> 5) & 1; $tag = $t & 0x1f;
        if ($tag === 0x1f) { $tag = 0; do { $x = ord($b[$i++]); $tag = ($tag << 7) | ($x & 0x7f); } while ($x & 0x80); }
        $l = ord($b[$i++]);
        if ($l & 0x80) { $k = $l & 0x7f; $l = 0; for ($j = 0; $j < $k; $j++) $l = ($l << 8) | ord($b[$i++]); }
        $o[] = [$cls, $cons, $tag, substr($b, $i, $l)]; $i += $l;
    }
    return $o;
}
function ival(string $v): int { $r = 0; for ($i = 0, $n = strlen($v); $i < $n; $i++) $r = ($r << 8) | ord($v[$i]); return $r; }

/** Decodifica um bu.dat. Devolve [cargo => [aptos,comparecimento,nominais,legenda,brancos,nulos,cand,partido]] da eleicao 6259. */
function lerBu(string $dat): ?array {
    $env = ber($dat);                       // envelope
    if (!$env) return null;
    $payload = null;
    foreach (ber($env[0][3]) as $x) if ($x[0] === 0 && $x[2] === 4) $payload = $x[3];
    if ($payload === null) return null;
    $raiz = ber($payload);
    foreach (ber($raiz[0][3]) as $it) {
        if (!($it[1] && $it[2] === 16)) continue;
        foreach (ber($it[3]) as $e) {
            if (!($e[1] && $e[2] === 16)) continue;
            $f = ber($e[3]);
            if (!$f || $f[0][2] !== 2 || ival($f[0][3]) !== 6259) continue;
            $aptos = ival($f[1][3]); $out = [];
            foreach ($f as $x) if ($x[1] && $x[2] === 16) { $res = $x; break; }
            foreach (ber($res[3]) as $rv) {
                $g = ber($rv[3]); $comp = ival($g[1][3]);
                foreach ($g as $x) if ($x[1] && $x[2] === 16) { $tot = $x; break; }
                foreach (ber($tot[3]) as $tc) {
                    $h = ber($tc[3]); $cargo = ival($h[0][3]);
                    if (!isset(CANDS[$cargo])) continue;
                    foreach ($h as $x) if ($x[1] && $x[2] === 16) { $lst = $x; break; }
                    $r = ['aptos' => $aptos, 'comp' => $comp, 'nom' => 0, 'leg' => 0, 'bra' => 0, 'nul' => 0, 'cand' => 0, 'par' => 0];
                    foreach (ber($lst[3]) as $vv) {
                        $d = [];
                        foreach (ber($vv[3]) as $x) $d[$x[0] . ':' . $x[2]] = $x[3];
                        $tipo = ival($d['2:1']); $q = ival($d['2:2']); $pa = $cd = null;
                        if (isset($d['2:3'])) { $ii = ber($d['2:3']); $pa = ival($ii[0][3]); $cd = (string)ival($ii[1][3]); }
                        if ($tipo === 1) {
                            $r['nom'] += $q;
                            if ($cd === CANDS[$cargo]['num']) $r['cand'] = $q;
                            if ($pa === CANDS[$cargo]['par']) $r['par'] += $q;
                        } elseif ($tipo === 2) $r['bra'] += $q;
                        elseif ($tipo === 3) $r['nul'] += $q;
                        elseif ($tipo === 4) { $r['leg'] += $q; if ($pa === CANDS[$cargo]['par']) $r['par'] += $q; }
                    }
                    $out[$cargo] = $r;
                }
            }
            return $out;
        }
    }
    return null;
}

// ---------- HTTP em paralelo ----------
function baixarLote(array $urls, int $paralelo = 24): array {
    $res = []; $mh = curl_multi_init(); $ativos = []; $fila = $urls; $feitos = 0;
    $abrir = function () use (&$fila, &$ativos, $mh) {
        $k = array_key_first($fila); if ($k === null) return false;
        $u = $fila[$k]; unset($fila[$k]);
        $ch = curl_init($u);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT => 'campanhamaceio/3.0', CURLOPT_ENCODING => '']);
        curl_multi_add_handle($mh, $ch); $ativos[(int)$ch] = [$k, $ch]; return true;
    };
    for ($i = 0; $i < $paralelo && $abrir(); $i++);
    while ($ativos) {
        curl_multi_exec($mh, $run); curl_multi_select($mh, 1.0);
        while ($inf = curl_multi_info_read($mh)) {
            $ch = $inf['handle']; [$k] = $ativos[(int)$ch];
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $res[$k] = $code === 200 ? curl_multi_getcontent($ch) : null;
            curl_multi_remove_handle($mh, $ch); curl_close($ch); unset($ativos[(int)$ch]); $feitos++;
            $abrir();
        }
    }
    curl_multi_close($mh);
    return $res;
}
function baixar1(string $u): ?string { return baixarLote(['x' => $u], 1)['x'] ?? null; }

// ---------- 1) municipios (JSON) ----------
$cs = json_decode((string)baixar1(BASE . '/arquivo-urna/3220/config/al/al-p003220-cs.json'), true);
if (!$cs) { fwrite(STDERR, "Nao consegui ler a lista de secoes do TSE.\n"); exit(1); }
$munis = []; $secoes = []; $agreg = [];
foreach ($cs['abr'][0]['mu'] as $m) {
    $munis[(int)$m['cd']] = $m['nm'];
    foreach ($m['zon'] as $z) foreach ($z['sec'] as $s) { if (!empty($s['nsp'])) $agreg[] = [(int)$m['cd'], (int)$z['cd'], (int)$s['ns'], (int)$s['nsp']]; } 
    foreach ($m['zon'] as $z) foreach ($z['sec'] as $s) $secoes[] = [(int)$m['cd'], (int)$z['cd'], (int)$s['ns'], trim(($s['da'] ?? '') . ' ' . ($s['ha'] ?? ''))];
}
// secoes agregadas (nsp): os eleitores votam na urna da secao principal, que e quem tem boletim proprio
$pdo->exec("CREATE TABLE IF NOT EXISTS apuracao_agregadas (cd_municipio INT NOT NULL, zona INT NOT NULL, secao INT NOT NULL, principal INT NOT NULL, PRIMARY KEY (zona, secao)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$insA = $pdo->prepare("REPLACE INTO apuracao_agregadas (cd_municipio,zona,secao,principal) VALUES (?,?,?,?)");
foreach ($agreg as $a) $insA->execute($a);
echo count($agreg) . " secoes agregadas gravadas\n";
echo count($munis) . " municipios, " . count($secoes) . " secoes na lista do TSE\n";

$urls = [];
foreach ($munis as $cd => $nm) foreach (CANDS as $cargo => $_) {
    $urls["$cargo:$cd"] = sprintf('%s/6259/dados/al/al%05d-c%04d-e006259-u.json', BASE, $cd, $cargo);
}
$json = baixarLote($urls);
$ins = $pdo->prepare("REPLACE INTO apuracao_municipios (cd_municipio,nm_municipio,cargo,votos_cand,pct_validos,votos_validos,comparecimento,eleitores,secoes_total,secoes_apur,situacao,atualizado_tse,baixado_em)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
$nMun = 0; $falhaMun = [];
foreach ($json as $k => $txt) {
    [$cargo, $cd] = array_map('intval', explode(':', $k));
    $d = $txt ? json_decode($txt, true) : null;
    if (!$d || empty($d['carg'][0]['agr'])) { $falhaMun[] = $k; continue; }
    $vc = 0; $pc = '0'; $st = 'Sem votos';
    foreach ($d['carg'][0]['agr'] as $a) foreach ($a['par'] as $p) foreach ($p['cand'] as $c) {
        if ($c['n'] === CANDS[$cargo]['num']) { $vc = (int)$c['vap']; $pc = $c['pvap']; $st = $c['st']; }
    }
    $ins->execute([$cd, $munis[$cd], $cargo, $vc, (float)str_replace(',', '.', $pc), (int)$d['v']['vv'], (int)$d['e']['c'], (int)$d['e']['te'],
        (int)$d['s']['ts'], (int)$d['s']['st'], $st, $d['dt'] . ' ' . $d['ht'], $agora]);
    $nMun++;
}
echo "municipios gravados: $nMun (falhas: " . count($falhaMun) . ")\n";
if ($soMun) exit(0);

// ---------- 2) secoes (aux -> hash -> BU) ----------
// --pendentes: so busca o que ainda nao esta no banco (use quando o TSE publicar boletins que faltavam).
$pendentes = in_array('--pendentes', $argv, true);
$jaTem = [];
foreach ($pdo->query("SELECT zona, secao FROM apuracao_secoes WHERE cargo = 6") as $r) $jaTem[$r['zona'] . ':' . $r['secao']] = 1;
$setAgr = []; foreach ($agreg as [$mu, $zo, $se]) $setAgr["$mu:$zo:$se"] = 1;
$aux = []; $info = [];
foreach ($secoes as [$mu, $zo, $se, $hr]) {
    if (isset($setAgr["$mu:$zo:$se"])) continue;                 // agregada: nao tem BU proprio
    if ($pendentes && isset($jaTem["$zo:$se"])) continue;        // ja importada
    $k = "$mu:$zo:$se"; $info[$k] = [$mu, $zo, $se, $hr];
    $aux[$k] = sprintf('%s/arquivo-urna/3220/dados/al/%05d/%04d/%04d/p003220-al-m%05d-z%04d-s%04d-aux.json', BASE, $mu, $zo, $se, $mu, $zo, $se);
}
echo count($aux) . ($pendentes ? " secoes pendentes para buscar\n" : " secoes para buscar\n");
$insS = $pdo->prepare("REPLACE INTO apuracao_secoes (cd_municipio,nm_municipio,zona,secao,cargo,aptos,comparecimento,votos_nominais,votos_legenda,brancos,nulos,votos_cand,votos_partido,hash_bu,recebido_em,baixado_em)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

/** Baixa aux + BU das chaves e grava. Devolve [ok, falhas[k => motivo]]. */
function processar(array $chaves, array $aux, array $info, array $munis, PDO $pdo, PDOStatement $insS, string $agora): array {
    $falhas = []; $ok = 0;
    $r1 = baixarLote(array_intersect_key($aux, array_flip($chaves)));
    $buUrls = []; $hashes = [];
    foreach ($chaves as $k) {
        $txt = $r1[$k] ?? null; $d = $txt ? json_decode($txt, true) : null;
        $h = $d['hashes'][0]['hash'] ?? null;
        if (!$h) { $falhas[$k] = 'sem aux/hash (TSE ainda nao publicou)'; continue; }
        [$mu, $zo, $se] = $info[$k]; $hashes[$k] = $h;
        $buUrls[$k] = sprintf('%s/arquivo-urna/3220/dados/al/%05d/%04d/%04d/%s/o03220al%05d%04d%04d-bu.dat', BASE, $mu, $zo, $se, $h, $mu, $zo, $se);
    }
    $r2 = baixarLote($buUrls);
    $pdo->beginTransaction();
    foreach ($buUrls as $k => $_) {
        $dat = $r2[$k] ?? null; $bu = $dat ? lerBu($dat) : null;
        if (!$bu) { $falhas[$k] = 'sem BU/leitura'; continue; }
        [$mu, $zo, $se, $hr] = $info[$k];
        foreach ($bu as $cargo => $v) {
            $insS->execute([$mu, $munis[$mu], $zo, $se, $cargo, $v['aptos'], $v['comp'], $v['nom'], $v['leg'], $v['bra'], $v['nul'], $v['cand'], $v['par'], $hashes[$k], $hr, $agora]);
        }
        $ok++;
    }
    $pdo->commit();
    return [$ok, $falhas];
}

$ok = 0; $falhas = []; $lotes = array_chunk(array_keys($aux), 400);
foreach ($lotes as $n => $chaves) {
    [$o, $f] = processar($chaves, $aux, $info, $munis, $pdo, $insS, $agora);
    $ok += $o; $falhas += $f;
    printf("lote %d/%d - secoes gravadas: %d  falhas: %d\n", $n + 1, count($lotes), $ok, count($falhas));
}
// 2a tentativa para o que falhou (o TSE as vezes responde vazio de forma momentanea)
if ($falhas) {
    [$o, $f2] = processar(array_keys($falhas), $aux, $info, $munis, $pdo, $insS, $agora);
    $ok += $o; $falhas = $f2;
    echo "2a tentativa: recuperadas $o, ainda faltam " . count($falhas) . "\n";
}

// ---------- 3) lista de pendentes (secoes que existem no TSE mas ainda sem boletim) ----------
$pdo->exec("CREATE TABLE IF NOT EXISTS apuracao_pendentes (cd_municipio INT NOT NULL, nm_municipio VARCHAR(120) NOT NULL, zona INT NOT NULL, secao INT NOT NULL, motivo VARCHAR(80) NOT NULL, verificado_em DATETIME NOT NULL, PRIMARY KEY (zona, secao)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$tem = [];
foreach ($pdo->query("SELECT zona, secao FROM apuracao_secoes WHERE cargo = 6") as $r) $tem[$r['zona'] . ':' . $r['secao']] = 1;
$pdo->exec("DELETE FROM apuracao_pendentes");
$insP = $pdo->prepare("INSERT INTO apuracao_pendentes (cd_municipio,nm_municipio,zona,secao,motivo,verificado_em) VALUES (?,?,?,?,?,?)");
$nPend = 0;
foreach ($secoes as [$mu, $zo, $se]) {
    if (isset($setAgr["$mu:$zo:$se"]) || isset($tem["$zo:$se"])) continue;
    $insP->execute([$mu, $munis[$mu], $zo, $se, $falhas["$mu:$zo:$se"] ?? 'sem boletim publicado', $agora]); $nPend++;
}
echo "PRONTO: $ok secoes gravadas nesta rodada, $nPend ainda sem boletim\n";
