<?php
/**
 * Worker de push (CLI, descartável): php bin/push-send.php <user_id> <payload_base64url>
 * Chamado pelo servidor WS em processo separado para não travar o áudio.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../config/bootstrap.php';

use Radio\Push;

$userId  = (int) ($argv[1] ?? 0);
$payload = json_decode(Push::b64urlDecode((string) ($argv[2] ?? '')), true);
if ($userId <= 0 || !is_array($payload)) { fwrite(STDERR, "uso: push-send.php <user_id> <payload>\n"); exit(1); }
try {
    $n = Push::sendToUser($userId, $payload);
    echo '[' . date('Y-m-d H:i:s') . "] push user=$userId entregues=$n\n";
} catch (\Throwable $e) {
    fwrite(STDERR, 'push: ' . $e->getMessage() . "\n");
    exit(1);
}
