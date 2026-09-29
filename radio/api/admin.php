<?php
/**
 * API do painel /radio/admin (sessão de administrador, 12 h, com senha).
 * POST ?action=login {username,password} | logout | password {current,new}
 * GET  ?action=list
 * POST ?action=user_save {id?, username, display_name}
 * POST ?action=user_block {id, blocked} | user_delete {id}
 * POST ?action=mute {id, minutes} (0 = tirar) | kick {id}
 * POST ?action=channel_save {id?, name, max_talk_seconds, is_restricted, members[]} | channel_delete {id}
 */
require __DIR__ . '/_boot.php';
use Radio\Http; use Radio\Auth; use Radio\Db;

$action = (string) ($_GET['action'] ?? 'list');
$in = $_SERVER['REQUEST_METHOD'] === 'POST' ? Http::input() : [];
if ($action !== 'list' && $_SERVER['REQUEST_METHOD'] !== 'POST') Http::fail('Método não permitido.', 405);
$ip = Http::ip();

function signal(string $kind, ?int $uid = null): void {
    Db::query('INSERT INTO signals (kind, user_id) VALUES (:k, :u)', ['k' => $kind, 'u' => $uid]);
}
function ids($v): array {
    return array_values(array_unique(array_filter(array_map('intval', is_array($v) ? $v : []), function ($x) { return $x > 0; })));
}
function logEv(int $admin, string $type, string $detail, ?int $ch = null): void {
    Db::query('INSERT INTO events (user_id, channel_id, type, detail) VALUES (:u, :c, :t, :d)', ['u' => $admin, 'c' => $ch, 't' => $type, 'd' => mb_substr($detail, 0, 255)]);
}

if ($action === 'login') {
    if (Auth::hits('admin_fail', $ip, 900) >= $RADIO['limits']['admin_fail_ip_15min']) Http::fail('Muitas tentativas. Aguarde 15 minutos.', 429);
    $r = Auth::loginAdmin((string) ($in['username'] ?? ''), (string) ($in['password'] ?? ''), $ip, $_SERVER['HTTP_USER_AGENT'] ?? '');
    if (!$r) { Auth::hit('admin_fail', $ip); usleep(500000); Http::fail('Usuário ou senha incorretos.', 401); }
    Http::json(['ok' => true, 'token' => $r[0], 'user' => $r[1]]);
}

$me = Http::requireAdmin();

switch ($action) {
case 'logout':
    Auth::logout(Http::bearer());
    Http::json(['ok' => true]);

case 'password':
    $cur = (string) ($in['current'] ?? ''); $new = (string) ($in['new'] ?? '');
    $hash = (string) Db::value('SELECT password_hash FROM users WHERE id = :id', ['id' => $me['id']]);
    if (!password_verify($cur, $hash)) Http::fail('Senha atual incorreta.');
    if (mb_strlen($new) < 10) Http::fail('A nova senha precisa ter pelo menos 10 caracteres.');
    Db::query('UPDATE users SET password_hash = :h WHERE id = :id', ['h' => password_hash($new, PASSWORD_DEFAULT), 'id' => $me['id']]);
    Db::query("DELETE FROM sessions WHERE user_id = :id AND kind = 'admin' AND id <> :s", ['id' => $me['id'], 's' => $me['session_id']]);
    Http::json(['ok' => true]);

case 'list':
    $users = Db::all("SELECT id, username, display_name, verified, is_blocked, muted_until, kicked_until, avatar_color, online_channel_id, last_ip, last_login, last_seen, created_at
                      FROM users WHERE role = 'user' ORDER BY is_blocked, display_name");
    $channels = Db::all('SELECT id, name, is_general, is_restricted, max_talk_seconds FROM channels ORDER BY is_general DESC, sort_order, name');
    $members = Db::all('SELECT channel_id, user_id FROM channel_members');
    $now = time();
    foreach ($users as &$u) {
        $u['id'] = (int) $u['id']; $u['is_blocked'] = (int) $u['is_blocked']; $u['verified'] = (int) $u['verified'];
        $u['online_channel_id'] = $u['online_channel_id'] === null ? null : (int) $u['online_channel_id'];
        $u['muted'] = $u['muted_until'] && strtotime($u['muted_until']) > $now;
        $u['kicked'] = $u['kicked_until'] && strtotime($u['kicked_until']) > $now;
    }
    unset($u);
    foreach ($channels as &$c) foreach (['id', 'is_general', 'is_restricted', 'max_talk_seconds'] as $k) $c[$k] = (int) $c[$k];
    unset($c);
    $map = [];
    foreach ($members as $m) $map[(int) $m['channel_id']][] = (int) $m['user_id'];
    Http::json(['ok' => true, 'me' => ['id' => $me['id'], 'username' => $me['username'], 'display_name' => $me['display_name']],
        'users' => $users, 'channels' => $channels, 'members' => (object) $map, 'server_time' => date('Y-m-d H:i:s')]);

case 'user_save':
    $id = (int) ($in['id'] ?? 0);
    $username = Auth::normalizeUsername((string) ($in['username'] ?? ''));
    $name = Auth::cleanName((string) ($in['display_name'] ?? ''));
    if (mb_strlen($username) < 3 || mb_strlen($username) > 40) Http::fail('O usuário precisa ter de 3 a 40 caracteres (letras, números, espaço, ponto, _ ou -).');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 40) Http::fail('O nome de exibição precisa ter de 2 a 40 caracteres.');
    if (Db::value('SELECT id FROM users WHERE username = :u AND id <> :id', ['u' => $username, 'id' => $id])) Http::fail('Já existe alguém com esse usuário.');
    $vf = !empty($in['verified']) ? 1 : 0; // selo azul de verificado
    if ($id === 0) {
        $id = Db::insert("INSERT INTO users (uuid, username, display_name, verified, role, avatar_color) VALUES (:x, :u, :n, :v, 'user', :c)",
            ['x' => Auth::uuid4(), 'u' => $username, 'n' => $name, 'v' => $vf, 'c' => Auth::colorFor($name)]);
    } else {
        if (!Db::value("SELECT id FROM users WHERE id = :id AND role = 'user'", ['id' => $id])) Http::fail('Usuário não encontrado.', 404);
        Db::query('UPDATE users SET username = :u, display_name = :n, verified = :v WHERE id = :id', ['u' => $username, 'n' => $name, 'v' => $vf, 'id' => $id]);
        signal('user', $id);
    }
    logEv($me['id'], 'admin_user', "salvou usuário #$id ($username)");
    Http::json(['ok' => true, 'id' => $id, 'username' => $username]);

case 'stats': // uso do rádio no período: tempo online e falas (gravados pelo servidor de voz)
    $per = in_array($_GET['p'] ?? '', ['hoje', '7', '30', 'tudo'], true) ? $_GET['p'] : 'hoje';
    $ini = ['hoje' => date('Y-m-d 00:00:00'), '7' => date('Y-m-d 00:00:00', strtotime('-6 days')), '30' => date('Y-m-d 00:00:00', strtotime('-29 days')), 'tudo' => '2000-01-01 00:00:00'][$per];
    $st = [];
    try {
        // Conexão aberta conta até agora se deu sinal nos últimos 150 s; senão, até o último sinal.
        $fim = "COALESCE(o.ended_at, IF(o.last_at > (NOW() - INTERVAL 150 SECOND), NOW(), o.last_at))";
        foreach (Db::all("SELECT o.user_id, SUM(GREATEST(0, TIMESTAMPDIFF(SECOND, GREATEST(o.started_at, :i1), $fim))) AS seg,
                                 MAX(o.ended_at IS NULL AND o.last_at > (NOW() - INTERVAL 150 SECOND)) AS agora
                          FROM stat_online o WHERE $fim > :i2 GROUP BY o.user_id", ['i1' => $ini, 'i2' => $ini]) as $r)
            $st[(int) $r['user_id']] = ['on' => (int) $r['seg'], 'agora' => (int) $r['agora'], 'falas' => 0, 'fala_seg' => 0];
        foreach (Db::all("SELECT user_id, COUNT(*) AS n, SUM(COALESCE(seconds, TIMESTAMPDIFF(SECOND, started_at, NOW()))) AS seg
                          FROM stat_talks WHERE started_at >= :i GROUP BY user_id", ['i' => $ini]) as $r) {
            $k = (int) $r['user_id'];
            $st[$k] = ($st[$k] ?? ['on' => 0, 'agora' => 0]);
            $st[$k]['falas'] = (int) $r['n']; $st[$k]['fala_seg'] = (int) $r['seg'];
        }
        foreach (Db::all('SELECT user_id, MAX(COALESCE(ended_at, last_at)) AS visto FROM stat_online GROUP BY user_id') as $r)
            $st[(int) $r['user_id']]['visto'] = $r['visto'];
    } catch (\Throwable $e) { $st = []; }
    Http::json(['ok' => true, 'periodo' => $per, 'desde' => $ini, 'stats' => (object) $st]);

case 'user_block':
    $id = (int) ($in['id'] ?? 0); $b = !empty($in['blocked']) ? 1 : 0;
    Db::query("UPDATE users SET is_blocked = :b WHERE id = :id AND role = 'user'", ['b' => $b, 'id' => $id]);
    if ($b) Db::query("DELETE FROM sessions WHERE user_id = :id AND kind = 'device'", ['id' => $id]);
    signal('user', $id);
    logEv($me['id'], 'admin_block', ($b ? 'bloqueou' : 'desbloqueou') . " #$id");
    Http::json(['ok' => true]);

case 'user_delete':
    $id = (int) ($in['id'] ?? 0);
    signal('user', $id);
    if (Db::query("DELETE FROM users WHERE id = :id AND role = 'user'", ['id' => $id])->rowCount()) logEv($me['id'], 'admin_user', "excluiu #$id");
    Http::json(['ok' => true]);

case 'mute':
    $id = (int) ($in['id'] ?? 0); $min = max(0, min(1440, (int) ($in['minutes'] ?? 30)));
    Db::query("UPDATE users SET muted_until = " . ($min ? "DATE_ADD(NOW(), INTERVAL $min MINUTE)" : 'NULL') . " WHERE id = :id AND role = 'user'", ['id' => $id]);
    signal('user', $id);
    logEv($me['id'], 'admin_mute', $min ? "silenciou #$id por {$min} min" : "tirou silêncio #$id");
    Http::json(['ok' => true]);

case 'kick':
    $id = (int) ($in['id'] ?? 0); $min = (int) $RADIO['limits']['kick_minutes'];
    Db::query("UPDATE users SET kicked_until = DATE_ADD(NOW(), INTERVAL $min MINUTE) WHERE id = :id AND role = 'user'", ['id' => $id]);
    signal('user', $id);
    logEv($me['id'], 'admin_kick', "expulsou #$id por {$min} min");
    Http::json(['ok' => true, 'minutes' => $min]);

case 'unkick':
    $id = (int) ($in['id'] ?? 0);
    Db::query("UPDATE users SET kicked_until = NULL WHERE id = :id AND role = 'user'", ['id' => $id]);
    signal('user', $id);
    Http::json(['ok' => true]);

case 'channel_save':
    $id = (int) ($in['id'] ?? 0);
    $name = Auth::cleanName((string) ($in['name'] ?? ''));
    $max = max(10, min(300, (int) ($in['max_talk_seconds'] ?? 60)));
    $restricted = !empty($in['is_restricted']) ? 1 : 0;
    if (mb_strlen($name) < 2 || mb_strlen($name) > 40) Http::fail('O nome do canal precisa ter de 2 a 40 caracteres.');
    $general = 0;
    if ($id) {
        $g = Db::value('SELECT is_general FROM channels WHERE id = :id', ['id' => $id]);
        if ($g === null) Http::fail('Canal não encontrado.', 404);
        $general = (int) $g;
    }
    if ($general) $restricted = 0;
    if ($id === 0) {
        $id = Db::insert('INSERT INTO channels (name, max_talk_seconds, is_restricted, sort_order) VALUES (:n, :m, :r, 10)', ['n' => $name, 'm' => $max, 'r' => $restricted]);
    } else {
        Db::query('UPDATE channels SET name = :n, max_talk_seconds = :m, is_restricted = :r WHERE id = :id', ['n' => $name, 'm' => $max, 'r' => $restricted, 'id' => $id]);
    }
    if (!$general && array_key_exists('members', $in)) {
        Db::query('DELETE FROM channel_members WHERE channel_id = :c', ['c' => $id]);
        foreach (ids($in['members']) as $uid) {
            Db::query("INSERT IGNORE INTO channel_members (channel_id, user_id) SELECT :c, id FROM users WHERE id = :u AND role = 'user'", ['c' => $id, 'u' => $uid]);
        }
    }
    signal('channels');
    logEv($me['id'], 'admin_channel', "salvou canal #$id ($name)", $id);
    Http::json(['ok' => true, 'id' => $id]);

case 'channel_delete':
    $id = (int) ($in['id'] ?? 0);
    if ((int) Db::value('SELECT is_general FROM channels WHERE id = :id', ['id' => $id]) === 1) Http::fail('O canal Geral não pode ser excluído.');
    Db::query('DELETE FROM channels WHERE id = :id AND is_general = 0', ['id' => $id]);
    signal('channels');
    logEv($me['id'], 'admin_channel', "excluiu canal #$id");
    Http::json(['ok' => true]);

default:
    Http::fail('Ação inválida.', 404);
}
