<?php
/** POST {endpoint?} — "Sair": esquece este aparelho. */
require __DIR__ . '/_boot.php';
use Radio\Http; use Radio\Auth; use Radio\Db;

Http::method('POST');
$token = Http::deviceToken();
$u = Auth::fromToken($token, 'device');
$in = Http::input();
if ($u && !empty($in['endpoint']) && is_string($in['endpoint'])) {
    Db::query('DELETE FROM push_subscriptions WHERE endpoint_hash = :h AND user_id = :u', ['h' => hash('sha256', $in['endpoint']), 'u' => $u['id']]);
}
Auth::logout($token);
Http::setDeviceCookie(null);
Http::json(['ok' => true]);
