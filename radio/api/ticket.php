<?php
/** GET — ticket curto (2 min, HMAC) para autenticar o WebSocket. */
require __DIR__ . '/_boot.php';
use Radio\Http; use Radio\Auth;

$u = Http::requireDevice();
if (!empty($u['kicked_until']) && strtotime($u['kicked_until']) > time()) {
    Http::fail('Você foi desconectado pelo administrador. Tente de novo mais tarde.', 403, ['kicked_until' => $u['kicked_until']]);
}
$ip = Http::ip();
if (Auth::hits('ticket', (string) $u['id'], 60) >= 30) Http::fail('Muitas reconexões. Aguarde um minuto.', 429);
Auth::hit('ticket', (string) $u['id']);
Http::json(['ok' => true, 'ticket' => Auth::ticket($u, $ip)]);
