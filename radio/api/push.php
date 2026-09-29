<?php
/**
 * GET  /radio/api/push.php            -> chave pública VAPID
 * POST /radio/api/push.php            -> {endpoint, keys:{p256dh, auth}} inscreve o aparelho
 * POST /radio/api/push.php?action=off -> {endpoint} remove
 */
require __DIR__ . '/_boot.php';
use Radio\Http; use Radio\Push;

$u = Http::requireDevice();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    Http::json(['ok' => true, 'public_key' => Push::publicKey()]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') Http::fail('Método não permitido.', 405);
$in = Http::input();
$endpoint = trim((string) ($in['endpoint'] ?? ''));
if ($endpoint === '' || strlen($endpoint) > 500 || strncmp($endpoint, 'https://', 8) !== 0) Http::fail('Endpoint inválido.');
if (($_GET['action'] ?? '') === 'off') {
    Push::unsubscribe($endpoint);
    Http::json(['ok' => true]);
}
$p256dh = trim((string) ($in['keys']['p256dh'] ?? ''));
$auth   = trim((string) ($in['keys']['auth'] ?? ''));
if (strlen(Push::b64urlDecode($p256dh)) !== 65 || strlen(Push::b64urlDecode($auth)) < 16) Http::fail('Chaves inválidas.');
Push::subscribe((int) $u['id'], $endpoint, $p256dh, $auth, $_SERVER['HTTP_USER_AGENT'] ?? '');
Http::json(['ok' => true]);
