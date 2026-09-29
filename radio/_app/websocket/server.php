<?php
/**
 * Rádio da campanha — servidor WebSocket (Ratchet).
 * Rodar: php _app/websocket/server.php  (em produção: systemd campanha-radio-ws)
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED); // Ratchet 0.4 + PHP 8.3 gera avisos de propriedade dinâmica
$config = require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/RadioServer.php';

use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;
use React\EventLoop\Loop;
use React\Socket\SocketServer;
use Radio\RadioServer;

$loop   = Loop::get();
$server = new RadioServer($config);
$loop->addPeriodicTimer(5.0, function () use ($server) { $server->tick(); });
$loop->addPeriodicTimer(2.0, function () use ($server) { $server->pollSignals(); });

$ws = new WsServer($server);
$ws->enableKeepAlive($loop, 30); // ping de protocolo mantém o proxy/Cloudflare acordado

$socket = new SocketServer($config['ws']['host'] . ':' . $config['ws']['port'], [], $loop);
new IoServer(new HttpServer($ws), $socket, $loop);

echo '[' . date('Y-m-d H:i:s') . "] Rádio WS ouvindo em {$config['ws']['host']}:{$config['ws']['port']}\n";
$loop->run();
