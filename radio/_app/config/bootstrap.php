<?php
/**
 * Rádio da campanha — bootstrap (config + autoload + PDO).
 * Independente do sistema campanhamaceio.com: não inclui nada fora de radio/.
 * Adaptado do walkie-talkie alequizao.com/walkietalkie (cópia, não link).
 */
if (isset($GLOBALS['RADIO_CONFIG'])) {
    return $GLOBALS['RADIO_CONFIG'];
}

$env = [];
$envFile = __DIR__ . '/../.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$k, $v] = explode('=', $line, 2);
        $v = trim($v);
        if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) {
            $v = substr($v, 1, -1);
        }
        $env[trim($k)] = $v;
    }
}
$e = function (string $k, $d = null) use ($env) {
    return array_key_exists($k, $env) ? $env[$k] : $d;
};

$secret = (string) $e('APP_SECRET', '');
if (strlen($secret) < 32) {
    throw new RuntimeException('APP_SECRET ausente no .env do rádio.');
}

$ice = [
    ['urls' => 'stun:stun.l.google.com:19302'],
];
if ($e('TURN_URLS')) {
    $ice[] = [
        'urls'       => array_values(array_filter(array_map('trim', explode(',', $e('TURN_URLS'))))),
        'username'   => (string) $e('TURN_USER', ''),
        'credential' => (string) $e('TURN_PASS', ''),
    ];
}

$config = [
    'version'  => '1.0.0',
    'timezone' => $e('APP_TIMEZONE', 'America/Maceio'),
    'secret'   => $secret,
    'db' => [
        'host' => $e('DB_HOST', '127.0.0.1'),
        'port' => (int) $e('DB_PORT', 3306),
        'name' => $e('DB_DATABASE', 'radio'),
        'user' => $e('DB_USERNAME', 'radio'),
        'pass' => (string) $e('DB_PASSWORD', ''),
    ],
    'ws' => [
        'host'        => $e('WS_HOST', '127.0.0.1'),
        'port'        => (int) $e('WS_PORT', 3230),
        'path'        => $e('WS_PUBLIC_PATH', '/radio-ws'),
        'idle_timeout'=> 90,
        'max_msg'     => 64 * 1024,
    ],
    'ptt' => [
        'max_talk_seconds'   => (int) $e('PTT_MAX_TALK', 60),
        'attention_cooldown' => (int) $e('PTT_ATTENTION_COOLDOWN', 30),
        'talk_per_minute'    => 20,   // por aparelho
        'talk_per_minute_ip' => 90,   // por IP (redes 4G compartilham IP)
        'attention_per_min_ip' => 6,
    ],
    'limits' => [
        'login_fail_ip_10min'  => 10,  // tentativas erradas de usuário por IP
        'login_total_ip_10min' => 40,
        'admin_fail_ip_15min'  => 5,
        'ws_conn_per_ip'       => 20,  // conexões simultâneas por IP
        'ws_msgs_per_10s'      => 300, // mensagens por conexão (ICE vem em rajada)
        'max_per_channel'      => 30,  // WebRTC mesh: acima disso fica pesado
        'kick_minutes'         => 15,
    ],
    'ice_servers'  => $ice,
    'log_dir'      => __DIR__ . '/../storage/logs',
];

date_default_timezone_set($config['timezone']);

spl_autoload_register(function ($class) {
    if (strncmp($class, 'Radio\\', 6) !== 0) return;
    $file = __DIR__ . '/../classes/' . str_replace('\\', '/', substr($class, 6)) . '.php';
    if (is_file($file)) require $file;
});

Radio\Db::setConfig($config['db']);
Radio\Auth::setSecret($config['secret']);

$GLOBALS['RADIO_CONFIG'] = $config;
return $config;
