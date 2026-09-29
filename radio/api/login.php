<?php
/** POST {username} — entra no rádio só com o usuário cadastrado (sem senha). */
require __DIR__ . '/_boot.php';
use Radio\Http; use Radio\Auth;

Http::method('POST');
$ip = Http::ip();
$L = $RADIO['limits'];
if (Auth::hits('login_fail', $ip, 600) >= $L['login_fail_ip_10min'] || Auth::hits('login', $ip, 600) >= $L['login_total_ip_10min']) {
    Http::fail('Muitas tentativas. Aguarde 10 minutos e tente de novo.', 429);
}
Auth::hit('login', $ip);
$in = Http::input();
$username = mb_substr((string) ($in['username'] ?? ''), 0, 60);
$r = Auth::loginDevice($username, $ip, $_SERVER['HTTP_USER_AGENT'] ?? '');
if (!$r) {
    Auth::hit('login_fail', $ip);
    usleep(random_int(300000, 600000)); // freia quem tenta adivinhar usuários
    Http::fail('Usuário não encontrado.', 404);
}
Http::setDeviceCookie($r[0]);
Http::json(['ok' => true, 'token' => $r[0], 'user' => $r[1]]);
