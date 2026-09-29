<?php
/** Cria/atualiza um administrador do rádio: php _app/bin/create-admin.php <login> <senha> [nome] */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../config/bootstrap.php';
use Radio\Db; use Radio\Auth;
[$_, $login, $pass] = $argv + [null, '', ''];
$name = $argv[3] ?? 'Administrador';
$login = Auth::normalizeUsername((string) $login);
if (strlen($login) < 3 || strlen((string) $pass) < 8) { fwrite(STDERR, "uso: create-admin.php <login> <senha(8+)> [nome]\n"); exit(1); }
$h = password_hash($pass, PASSWORD_DEFAULT);
$id = Db::value('SELECT id FROM users WHERE username = :u', ['u' => $login]);
if ($id) {
    Db::query("UPDATE users SET password_hash = :h, role = 'admin', is_blocked = 0 WHERE id = :id", ['h' => $h, 'id' => $id]);
    Db::query('DELETE FROM sessions WHERE user_id = :id', ['id' => $id]);
    echo "Admin #$id atualizado.\n";
} else {
    $id = Db::insert("INSERT INTO users (uuid, username, display_name, password_hash, role, avatar_color) VALUES (:x, :u, :n, :h, 'admin', '#2563EB')",
        ['x' => Auth::uuid4(), 'u' => $login, 'n' => $name, 'h' => $h]);
    echo "Admin #$id criado.\n";
}
