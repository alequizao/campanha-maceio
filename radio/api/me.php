<?php
/** GET — quem é este aparelho (token do localStorage ou cookie httpOnly). */
require __DIR__ . '/_boot.php';
use Radio\Http; use Radio\Auth; use Radio\Db;

// Aparelho sem nenhuma identidade guardada: resposta normal (não é erro)
if (!Http::deviceToken()) Http::json(['ok' => false, 'anon' => true]);
$u = Http::requireDevice();
unset($u['session_id']);
// Selo de verificado (azul, estilo Instagram): o app desenha ao lado do nome.
$vf = array_column(Db::all("SELECT uuid FROM users WHERE verified = 1 AND role = 'user'"), 'uuid');
Http::json(['ok' => true, 'user' => $u, 'channels' => Auth::channelsFor($u), 'version' => $RADIO['version'], 'verificados' => $vf]);
