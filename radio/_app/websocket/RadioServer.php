<?php
namespace Radio;

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;

/**
 * Servidor WebSocket do Rádio da campanha (campanhamaceio.com/radio).
 * Adaptado do WalkieTalkieServer (alequizao.com/walkietalkie), com:
 *   - vários canais (Geral + canais criados pelo admin);
 *   - fila FIFO por canal mantida em memória (1 fala por vez);
 *   - "Chamar atenção" (alerta + prioridade na fila por 60 s);
 *   - relay de sinalização WebRTC (mesh) restrito ao mesmo canal.
 *
 * Cliente -> servidor: auth{token,channel_id?}, heartbeat, join_channel{channel_id},
 *   request_talk, stop_talk, request_attention, webrtc_offer|answer|ice|renegotiate{target,...}
 * Servidor -> cliente: connected, auth_ok, auth_error, channel_joined, channels_update,
 *   presence, user_online, user_offline, queue_update, talk_start, talk_stop, talk_queued,
 *   talk_timeout, attention_request, attention_cooldown, session_replaced, kicked,
 *   heartbeat_ack, error, webrtc_*
 */
class RadioServer implements MessageComponentInterface
{
    private \SplObjectStorage $clients;
    /** @var array<string, ConnectionInterface> uuid => conexão */
    private array $byUuid = [];
    private array $config;

    /** channel_id => ['uuid'=>..., 'user'=>[...], 'since'=>ts] */
    private array $speakers = [];
    /** channel_id => lista de uuids aguardando (FIFO; prioridade vai à frente) */
    private array $queues = [];
    /** uuid => timestamp do último "chamar atenção" */
    private array $attentionAt = [];
    /** uuid => [timestamps de request_talk] */
    private array $talkHits = [];
    private int $lastRevalidate = 0;
    private int $lastStat = 0; // estatísticas: último "ainda online" gravado
    private int $lastSignal = 0;
    /** ip => conexões abertas */
    private array $perIp = [];
    /** ip => [timestamps] de request_talk / atenção */
    private array $ipTalk = [];
    private array $ipAttn = [];
    private int $lastHousekeeping = 0;

    private const HANDLERS = [
        'auth'               => 'handleAuth',
        'heartbeat'          => 'handleHeartbeat',
        'join_channel'       => 'handleJoin',
        'request_talk'       => 'handleRequestTalk',
        'stop_talk'          => 'handleStopTalk',
        'request_attention'  => 'handleAttention',
        'webrtc_offer'       => 'relayWebRTC',
        'webrtc_answer'      => 'relayWebRTC',
        'webrtc_ice'         => 'relayWebRTC',
        'webrtc_renegotiate' => 'relayWebRTC',
    ];

    public function __construct(array $config)
    {
        $this->clients = new \SplObjectStorage();
        $this->config = $config;
        $this->log("Servidor iniciado em {$config['ws']['host']}:{$config['ws']['port']}");
        $this->statFechaSobras();
    }

    // ------------------------------------------------------ Estatísticas (2026-09-28)
    // Tempo online (stat_online) e cada fala (stat_talks) para /radio/usuarios.
    // Nunca pode atrapalhar o rádio: todo acesso ao banco é protegido por try/catch.

    /** Linhas que ficaram abertas por queda do servidor: online fecha no último sinal; fala sem fim vira 0 s. */
    private function statFechaSobras(): void
    {
        try {
            Db::query('UPDATE stat_online SET ended_at = last_at WHERE ended_at IS NULL AND last_at < (NOW() - INTERVAL 150 SECOND)');
            Db::query('UPDATE stat_talks SET ended_at = started_at, seconds = 0 WHERE ended_at IS NULL AND started_at < (NOW() - INTERVAL 10 MINUTE)');
        } catch (\Throwable $e) { $this->log('Stat sobras: ' . $e->getMessage()); }
    }

    private function statOnlineAbre(ConnectionInterface $conn): void
    {
        try {
            $conn->r->stat_id = Db::insert('INSERT INTO stat_online (user_id, started_at, last_at) VALUES (:u, NOW(), NOW())', ['u' => $conn->r->user['id']]);
        } catch (\Throwable $e) { $this->log('Stat online: ' . $e->getMessage()); }
    }

    private function statOnlineFecha(ConnectionInterface $conn): void
    {
        if (empty($conn->r->stat_id)) return;
        try {
            Db::query('UPDATE stat_online SET ended_at = NOW(), last_at = NOW() WHERE id = :id AND ended_at IS NULL', ['id' => $conn->r->stat_id]);
        } catch (\Throwable $e) { $this->log('Stat online fim: ' . $e->getMessage()); }
        $conn->r->stat_id = 0;
    }

    private function statFalaAbre(int $chId, ConnectionInterface $c): ?int
    {
        try {
            return Db::insert('INSERT INTO stat_talks (user_id, channel_id, started_at) VALUES (:u, :c, NOW())', ['u' => $c->r->user['id'], 'c' => $chId]);
        } catch (\Throwable $e) { $this->log('Stat fala: ' . $e->getMessage()); return null; }
    }

    private function statFalaFecha(?array $sp, bool $timeout): void
    {
        if (empty($sp['stat'])) return;
        try {
            Db::query('UPDATE stat_talks SET ended_at = NOW(), seconds = GREATEST(0, TIMESTAMPDIFF(SECOND, started_at, NOW())), timeout = :t WHERE id = :id AND ended_at IS NULL',
                ['t' => $timeout ? 1 : 0, 'id' => $sp['stat']]);
        } catch (\Throwable $e) { $this->log('Stat fala fim: ' . $e->getMessage()); }
    }

    private function log(string $msg): void
    {
        echo '[' . date('Y-m-d H:i:s') . "] $msg\n";
    }

    // ------------------------------------------------------------------ Ratchet

    public function onOpen(ConnectionInterface $conn)
    {
        $ip = $this->connIp($conn);
        $conn->r = (object) [
            'auth' => false, 'user' => null, 'session_id' => 0, 'channel_id' => null, 'ip' => $ip,
            'channels' => [], 'last_hb' => time(), 'connected_at' => time(), 'replaced' => false,
            'msg_win' => time(), 'msg_count' => 0,
        ];
        $this->clients->attach($conn);
        $this->perIp[$ip] = ($this->perIp[$ip] ?? 0) + 1;
        if ($this->perIp[$ip] > $this->config['limits']['ws_conn_per_ip']) {
            $this->send($conn, ['type' => 'error', 'message' => 'Muitas conexões deste endereço. Tente mais tarde.']);
            $this->log("Limite de conexões por IP: $ip");
            $conn->close();
            return;
        }
        $this->send($conn, ['type' => 'connected', 'ice_servers' => $this->config['ice_servers']]);
    }

    public function onMessage(ConnectionInterface $from, $msg)
    {
        if (strlen($msg) > $this->config['ws']['max_msg']) { $from->close(); return; }
        $now = time();
        if ($now - $from->r->msg_win >= 10) { $from->r->msg_win = $now; $from->r->msg_count = 0; }
        if (++$from->r->msg_count > $this->config['limits']['ws_msgs_per_10s']) {
            $this->log('Flood de mensagens: ' . ($from->r->user['username'] ?? $from->r->ip));
            $from->close();
            return;
        }
        $data = json_decode($msg, true);
        if (!is_array($data) || empty($data['type']) || !is_string($data['type'])) return;
        $type = $data['type'];
        if (!isset(self::HANDLERS[$type])) { $this->sendError($from, 'Tipo desconhecido.'); return; }
        if (!$from->r->auth && $type !== 'auth') { $this->sendError($from, 'Autentique-se primeiro.'); return; }
        try {
            $this->{self::HANDLERS[$type]}($from, $data);
        } catch (\Throwable $e) {
            $this->log("ERRO $type: " . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
            $this->sendError($from, 'Erro interno do servidor.');
        }
    }

    public function onClose(ConnectionInterface $conn)
    {
        $this->clients->detach($conn);
        if (!empty($conn->r->ip) && isset($this->perIp[$conn->r->ip])) {
            if (--$this->perIp[$conn->r->ip] <= 0) unset($this->perIp[$conn->r->ip]);
        }
        if (empty($conn->r->auth)) return;
        $this->statOnlineFecha($conn);
        $user = $conn->r->user;
        if (($this->byUuid[$user['uuid']] ?? null) === $conn) unset($this->byUuid[$user['uuid']]);
        $this->leaveChannel($conn);
        if (!$conn->r->replaced) {
            try { Db::query('UPDATE users SET last_seen = NOW(), online_channel_id = NULL WHERE id = :id', ['id' => $user['id']]); } catch (\Throwable $e) {}
        }
        $this->broadcastPresence();
        $this->log("Saiu: {$user['username']} (" . count($this->byUuid) . ' online)');
    }

    public function onError(ConnectionInterface $conn, \Exception $e)
    {
        $this->log('Erro de conexão: ' . $e->getMessage());
        $conn->close();
    }

    // ---------------------------------------------------------------- Handlers

    private function handleAuth(ConnectionInterface $conn, array $data): void
    {
        if ($conn->r->auth) return;
        $t = Auth::checkTicket(is_string($data['ticket'] ?? null) ? $data['ticket'] : '');
        $user = $t ? Auth::userBySession($t['u'], $t['s']) : null;
        if (!$user) {
            $this->send($conn, ['type' => 'auth_error', 'message' => 'Usuário não encontrado.']);
            $conn->close();
            return;
        }
        if ($this->until($user['kicked_until']) > 0) {
            $this->send($conn, ['type' => 'kicked', 'message' => 'Você foi desconectado pelo administrador.', 'until' => $user['kicked_until']]);
            $conn->close();
            return;
        }
        $uuid = $user['uuid'];
        // Mesma conta em outro aparelho/aba: a conexão antiga cai.
        if (isset($this->byUuid[$uuid]) && $this->byUuid[$uuid] !== $conn) {
            $old = $this->byUuid[$uuid];
            $old->r->replaced = true;
            $this->send($old, ['type' => 'session_replaced', 'message' => 'Seu rádio foi aberto em outro aparelho/aba.']);
            $this->leaveChannel($old);
            $old->close();
        }
        $conn->r->auth = true;
        $conn->r->user = $user;
        $conn->r->session_id = $t['s'];
        $conn->r->last_hb = time();
        $this->byUuid[$uuid] = $conn;

        $channels = Auth::channelsFor($user);
        $conn->r->channels = array_column($channels, null, 'id');

        Db::query('UPDATE users SET last_seen = NOW(), last_ip = :ip WHERE id = :id', ['id' => $user['id'], 'ip' => $conn->r->ip]);
        $this->statOnlineAbre($conn);

        $want = (int) ($data['channel_id'] ?? 0);
        $chId = isset($conn->r->channels[$want]) ? $want : $this->defaultChannel($conn);

        $this->send($conn, [
            'type'     => 'auth_ok',
            'user'     => $user,
            'channels' => $this->channelsWithCounts($conn),
            'config'   => [
                'attention_cooldown' => $this->config['ptt']['attention_cooldown'],
                'max_talk_seconds'   => $this->config['ptt']['max_talk_seconds'],
            ],
        ]);
        $this->log("Entrou: {$user['username']} (" . count($this->byUuid) . ' online)');
        if ($chId) $this->joinChannel($conn, $chId);
    }

    private function handleHeartbeat(ConnectionInterface $conn, array $data): void
    {
        $conn->r->last_hb = time();
        $this->send($conn, ['type' => 'heartbeat_ack', 'ts' => time()]);
    }

    private function handleJoin(ConnectionInterface $conn, array $data): void
    {
        $chId = (int) ($data['channel_id'] ?? 0);
        // Relê permissões do banco (o admin pode ter mudado agora)
        $conn->r->channels = array_column(Auth::channelsFor($conn->r->user), null, 'id');
        if (!isset($conn->r->channels[$chId])) {
            $this->sendError($conn, 'Você não tem acesso a este canal.');
            $this->send($conn, ['type' => 'channels_update', 'channels' => $this->channelsWithCounts($conn)]);
            return;
        }
        if ($conn->r->channel_id === $chId) return;
        if (count($this->onlineIn($chId)) >= $this->config['limits']['max_per_channel']) {
            $this->sendError($conn, 'Canal cheio no momento. Tente outro canal.');
            return;
        }
        $this->joinChannel($conn, $chId);
    }

    private function handleRequestTalk(ConnectionInterface $conn, array $data): void
    {
        $chId = $conn->r->channel_id;
        if (!$chId) return;
        $uuid = $conn->r->user['uuid'];

        if (($m = $this->until($conn->r->user['muted_until'] ?? null)) > 0) {
            $this->send($conn, ['type' => 'muted', 'remaining' => $m, 'message' => 'Você foi silenciado pelo administrador.']);
            return;
        }
        // Anti-flood (por aparelho e por IP)
        $now = time();
        $ip = $conn->r->ip;
        $ipHits = array_filter($this->ipTalk[$ip] ?? [], function ($t) use ($now) { return $t > $now - 60; });
        if (count($ipHits) >= $this->config['ptt']['talk_per_minute_ip']) {
            $this->sendError($conn, 'Muitas transmissões deste endereço. Aguarde um pouco.');
            return;
        }
        $ipHits[] = $now;
        $this->ipTalk[$ip] = array_values($ipHits);
        $hits = array_filter($this->talkHits[$uuid] ?? [], function ($t) use ($now) { return $t > $now - 60; });
        if (count($hits) >= $this->config['ptt']['talk_per_minute']) {
            $this->sendError($conn, 'Muitas transmissões seguidas. Aguarde um pouco.');
            return;
        }
        $hits[] = $now;
        $this->talkHits[$uuid] = array_values($hits);

        $sp = $this->speakers[$chId] ?? null;
        if (!$sp) {
            $this->startTalk($chId, $conn);
            return;
        }
        if ($sp['uuid'] === $uuid) return;

        $q = $this->queues[$chId] ?? [];
        if (!in_array($uuid, $q, true)) {
            $priority = ($now - ($this->attentionAt[$uuid] ?? 0)) <= 60;
            if ($priority) {
                // Vai à frente, mas atrás de outros prioritários que já estavam lá
                $pos = 0;
                foreach ($q as $i => $u) {
                    if (($now - ($this->attentionAt[$u] ?? 0)) <= 60) $pos = $i + 1;
                }
                array_splice($q, $pos, 0, [$uuid]);
            } else {
                $q[] = $uuid;
            }
            $this->queues[$chId] = $q;
        }
        $this->send($conn, ['type' => 'talk_queued', 'position' => array_search($uuid, $this->queues[$chId], true) + 1]);
        $this->broadcastQueue($chId);
    }

    private function handleStopTalk(ConnectionInterface $conn, array $data): void
    {
        $chId = $conn->r->channel_id;
        if (!$chId) return;
        $this->releaseUser($chId, $conn->r->user['uuid']);
    }

    private function handleAttention(ConnectionInterface $conn, array $data): void
    {
        $chId = $conn->r->channel_id;
        if (!$chId) return;
        $user = $conn->r->user;
        if (($m = $this->until($user['muted_until'] ?? null)) > 0) {
            $this->send($conn, ['type' => 'muted', 'remaining' => $m, 'message' => 'Você foi silenciado pelo administrador.']);
            return;
        }
        $now = time(); $ip = $conn->r->ip;
        $ipHits = array_filter($this->ipAttn[$ip] ?? [], function ($t) use ($now) { return $t > $now - 60; });
        if (count($ipHits) >= $this->config['ptt']['attention_per_min_ip']) {
            $this->sendError($conn, 'Muitos alertas deste endereço. Aguarde um minuto.');
            return;
        }
        $cd = (int) $this->config['ptt']['attention_cooldown'];
        $elapsed = time() - ($this->attentionAt[$user['uuid']] ?? 0);
        if ($elapsed < $cd) {
            $this->send($conn, ['type' => 'attention_cooldown', 'remaining' => $cd - $elapsed]);
            return;
        }
        $this->attentionAt[$user['uuid']] = time();
        $ipHits[] = $now;
        $this->ipAttn[$ip] = array_values($ipHits);

        // Se já estava na fila, sobe para a frente
        $q = $this->queues[$chId] ?? [];
        if (($i = array_search($user['uuid'], $q, true)) !== false) {
            array_splice($q, $i, 1);
            array_unshift($q, $user['uuid']);
            $this->queues[$chId] = $q;
            $this->broadcastQueue($chId);
        }
        $this->broadcastToChannel($chId, [
            'type' => 'attention_request',
            'user' => $this->pub($user),
            'channel' => $conn->r->channels[$chId]['name'] ?? '',
            'ts' => time(),
        ]);
        try {
            Db::query("INSERT INTO events (user_id, channel_id, type) VALUES (:u, :c, 'attention')", ['u' => $user['id'], 'c' => $chId]);
        } catch (\Throwable $e) {}
        $this->pushAttention($chId, $user, $conn->r->channels[$chId] ?? []);
    }

    /**
     * Web Push do "Chamar atenção" para quem tem acesso ao canal e NÃO está
     * com o rádio aberto (quem está conectado já recebeu pelo WebSocket).
     */
    private function pushAttention(int $chId, array $from, array $channel): void
    {
        try {
            $general = !(int) Db::value('SELECT is_restricted FROM channels WHERE id = :c', ['c' => $chId]);
            $sql = $general
                ? 'SELECT DISTINCT p.user_id, u.uuid FROM push_subscriptions p JOIN users u ON u.id = p.user_id
                   WHERE u.is_blocked = 0 AND u.role = \'user\' AND u.id <> :me'
                : 'SELECT DISTINCT p.user_id, u.uuid FROM push_subscriptions p JOIN users u ON u.id = p.user_id
                   LEFT JOIN channel_members m ON m.user_id = u.id AND m.channel_id = :c
                   WHERE u.is_blocked = 0 AND u.role = \'user\' AND u.id <> :me AND m.user_id IS NOT NULL';
            $params = ['me' => $from['id']];
            if (!$general) $params['c'] = $chId;
            foreach (Db::all($sql . ' LIMIT 300', $params) as $row) {
                if (isset($this->byUuid[$row['uuid']])) continue;
                Push::queueForUser((int) $row['user_id'], [
                    'title' => '⚠️ ' . $from['display_name'] . ' chamou atenção',
                    'body'  => 'Canal ' . ($channel['name'] ?? '') . ' — toque para abrir o rádio',
                    'tag'   => 'attention',
                    'kind'  => 'attention',
                    'channel_id' => $chId,
                ]);
            }
        } catch (\Throwable $e) {
            $this->log('Push atenção: ' . $e->getMessage());
        }
    }

    private function relayWebRTC(ConnectionInterface $from, array $data): void
    {
        $target = $data['target'] ?? null;
        if (!is_string($target) || !isset($this->byUuid[$target])) return;
        $to = $this->byUuid[$target];
        if (!$to->r->auth || !$from->r->channel_id || $to->r->channel_id !== $from->r->channel_id) return;
        $payload = ['type' => $data['type'], 'from' => $from->r->user['uuid']];
        if (isset($data['sdp'])) $payload['sdp'] = $data['sdp'];
        if (isset($data['candidate'])) $payload['candidate'] = $data['candidate'];
        $this->send($to, $payload);
    }

    // ----------------------------------------------------------- Canais / fila

    private function defaultChannel(ConnectionInterface $conn): ?int
    {
        foreach ($conn->r->channels as $id => $c) {
            if (!empty($c['is_general'])) return (int) $id;
        }
        $k = array_key_first($conn->r->channels);
        return $k === null ? null : (int) $k;
    }

    private function joinChannel(ConnectionInterface $conn, int $chId): void
    {
        $this->leaveChannel($conn);
        $conn->r->channel_id = $chId;
        $ch = $conn->r->channels[$chId];

        $this->send($conn, [
            'type'    => 'channel_joined',
            'channel' => $ch,
            'online'  => $this->onlineIn($chId),
            'state'   => $this->queueState($chId),
        ]);
        $this->broadcastToChannel($chId, ['type' => 'user_online', 'user' => $this->pub($conn->r->user)], $conn);
        $this->broadcastPresence();
        try { Db::query('UPDATE users SET online_channel_id = :c WHERE id = :id', ['c' => $chId, 'id' => $conn->r->user['id']]); } catch (\Throwable $e) {}
    }

    /** Tira a conexão do canal atual (fila, fala e presença). */
    private function leaveChannel(ConnectionInterface $conn): void
    {
        $chId = $conn->r->channel_id;
        if (!$chId) return;
        $uuid = $conn->r->user['uuid'];
        $conn->r->channel_id = null;
        $this->releaseUser($chId, $uuid);
        $this->broadcastToChannel($chId, ['type' => 'user_offline', 'user' => $this->pub($conn->r->user)], $conn);
    }

    private function startTalk(int $chId, ConnectionInterface $conn): void
    {
        $this->speakers[$chId] = ['uuid' => $conn->r->user['uuid'], 'user' => $this->pub($conn->r->user), 'since' => time(), 'stat' => $this->statFalaAbre($chId, $conn)];
        $this->broadcastToChannel($chId, ['type' => 'talk_start', 'user' => $this->pub($conn->r->user)]);
        $this->broadcastQueue($chId);
    }

    /** Solta a fala (ou sai da fila) e passa a vez ao próximo. */
    private function releaseUser(int $chId, string $uuid, bool $timeout = false): void
    {
        $q = $this->queues[$chId] ?? [];
        if (($i = array_search($uuid, $q, true)) !== false) {
            array_splice($q, $i, 1);
            $this->queues[$chId] = $q;
            $changed = true;
        }
        $sp = $this->speakers[$chId] ?? null;
        if ($sp && $sp['uuid'] === $uuid) {
            unset($this->speakers[$chId]);
            $this->statFalaFecha($sp, $timeout);
            if ($timeout) {
                $this->broadcastToChannel($chId, ['type' => 'talk_timeout', 'user' => $sp['user'], 'message' => 'Tempo máximo de transmissão atingido']);
            }
            $this->broadcastToChannel($chId, ['type' => 'talk_stop', 'user' => $sp['user']]);
            $this->promoteNext($chId);
            $this->broadcastQueue($chId);
            return;
        }
        if (!empty($changed)) $this->broadcastQueue($chId);
    }

    private function promoteNext(int $chId): void
    {
        $q = $this->queues[$chId] ?? [];
        while ($q) {
            $next = array_shift($q);
            $c = $this->byUuid[$next] ?? null;
            if ($c && $c->r->channel_id === $chId) {
                $this->queues[$chId] = $q;
                $this->speakers[$chId] = ['uuid' => $next, 'user' => $this->pub($c->r->user), 'since' => time(), 'stat' => $this->statFalaAbre($chId, $c)];
                $this->broadcastToChannel($chId, ['type' => 'talk_start', 'user' => $this->pub($c->r->user)]);
                return;
            }
        }
        $this->queues[$chId] = [];
    }

    private function queueState(int $chId): array
    {
        $sp = $this->speakers[$chId] ?? null;
        $queue = [];
        foreach ($this->queues[$chId] ?? [] as $u) {
            if (isset($this->byUuid[$u])) $queue[] = $this->pub($this->byUuid[$u]->r->user);
        }
        return [
            'speaker' => $sp ? $sp['user'] : null,
            'speaker_since' => $sp ? $sp['since'] : null,
            'queue' => $queue,
            'server_time' => time(),
        ];
    }

    private function broadcastQueue(int $chId): void
    {
        $this->broadcastToChannel($chId, ['type' => 'queue_update', 'state' => $this->queueState($chId)]);
    }

    private function onlineIn(int $chId): array
    {
        $list = [];
        foreach ($this->byUuid as $c) {
            if ($c->r->channel_id === $chId) $list[] = $this->pub($c->r->user);
        }
        return $list;
    }

    private function channelsWithCounts(ConnectionInterface $conn): array
    {
        $counts = $this->counts();
        $out = [];
        foreach ($conn->r->channels as $id => $c) {
            $c['online'] = $counts[$id] ?? 0;
            $out[] = $c;
        }
        return $out;
    }

    private function counts(): array
    {
        $counts = [];
        foreach ($this->byUuid as $c) {
            if ($c->r->channel_id) $counts[$c->r->channel_id] = ($counts[$c->r->channel_id] ?? 0) + 1;
        }
        return $counts;
    }

    /** Contagem de gente por canal (para os seletores de canal). */
    private function broadcastPresence(): void
    {
        $payload = json_encode(['type' => 'presence', 'counts' => (object) $this->counts(), 'total' => count($this->byUuid)]);
        foreach ($this->byUuid as $c) $c->send($payload);
    }

    // ------------------------------------------------------------------ Envio

    private function pub(array $u): array
    {
        return [
            'id' => $u['id'], 'uuid' => $u['uuid'], 'display_name' => $u['display_name'],
            'username' => $u['username'], 'avatar_color' => $u['avatar_color'],
        ];
    }

    private function send(ConnectionInterface $c, array $msg): void
    {
        $c->send(json_encode($msg, JSON_UNESCAPED_UNICODE));
    }

    private function sendError(ConnectionInterface $c, string $m): void
    {
        $this->send($c, ['type' => 'error', 'message' => $m]);
    }

    private function broadcastToChannel(int $chId, array $msg, ?ConnectionInterface $except = null): void
    {
        $payload = json_encode($msg, JSON_UNESCAPED_UNICODE);
        foreach ($this->byUuid as $c) {
            if ($c === $except || $c->r->channel_id !== $chId) continue;
            $c->send($payload);
        }
    }

    // ------------------------------------------------------------------- Tick

    /** Chamado a cada 5 s pelo loop. */
    public function tick(): void
    {
        $now = time();
        $idle = $this->config['ws']['idle_timeout'];

        foreach ($this->clients as $c) {
            if (!empty($c->r->auth)) {
                if ($now - $c->r->last_hb > $idle) { $this->log('Heartbeat perdido: ' . $c->r->user['username']); $c->close(); }
            } elseif ($now - $c->r->connected_at > 30) {
                $c->close();
            }
        }

        // Tempo máximo de fala
        foreach ($this->speakers as $chId => $sp) {
            $c = $this->byUuid[$sp['uuid']] ?? null;
            $limit = 0;
            if ($c && isset($c->r->channels[$chId])) $limit = (int) $c->r->channels[$chId]['max_talk_seconds'];
            if ($limit <= 0) $limit = $this->config['ptt']['max_talk_seconds'];
            if (!$c || $c->r->channel_id !== $chId || $now - $sp['since'] > $limit) {
                $this->releaseUser((int) $chId, $sp['uuid'], true);
            }
        }

        // A cada 60 s: estatística "ainda online" (se o servidor cair, o tempo fecha no último sinal)
        if ($now - $this->lastStat >= 60) {
            $this->lastStat = $now;
            $ids = [];
            foreach ($this->clients as $c) if (!empty($c->r->auth) && !empty($c->r->stat_id)) $ids[] = (int) $c->r->stat_id;
            try {
                if ($ids) Db::query('UPDATE stat_online SET last_at = NOW() WHERE id IN (' . implode(',', $ids) . ')');
            } catch (\Throwable $e) { $this->log('Stat tick: ' . $e->getMessage()); }
            $this->statFechaSobras();
        }

        // A cada 30 s: usuário desativado, sessão apagada ou canal retirado pelo admin
        if ($now - $this->lastRevalidate >= 30) {
            $this->lastRevalidate = $now;
            $this->revalidate();
        }

        if ($now - $this->lastHousekeeping >= 3600) {
            $this->lastHousekeeping = $now;
            try {
                Db::query('DELETE FROM sessions WHERE expires_at < NOW()');
                Db::query('DELETE FROM rate_hits WHERE created_at < (NOW() - INTERVAL 1 DAY)');
                Db::query('DELETE FROM events WHERE created_at < (NOW() - INTERVAL 180 DAY)');
            } catch (\Throwable $e) {
                $this->log('Housekeeping: ' . $e->getMessage());
            }
            foreach ($this->talkHits as $u => $h) if (!isset($this->byUuid[$u])) unset($this->talkHits[$u]);
            $this->ipTalk = []; $this->ipAttn = [];
        }
    }

    /** Segundos até uma data (0 se já passou/nula). */
    private function until(?string $dt): int
    {
        if (!$dt) return 0;
        $t = strtotime($dt);
        return $t && $t > time() ? $t - time() : 0;
    }

    private function connIp(ConnectionInterface $conn): string
    {
        $req = $conn->httpRequest ?? null;
        $peer = '127.0.0.1';
        $cf = null;
        if ($req) {
            // O Apache (proxy) acrescenta o IP de quem conectou nele no fim do X-Forwarded-For
            $xff = array_map('trim', explode(',', $req->getHeaderLine('X-Forwarded-For')));
            $last = end($xff);
            if ($last) $peer = $last;
            $cf = $req->getHeaderLine('CF-Connecting-IP') ?: null;
        }
        return Ip::resolve($peer, $cf);
    }

    /** Relê o usuário no banco; derruba se bloqueado/apagado/expulso. Retorna false se caiu. */
    private function recheckUser(ConnectionInterface $c): bool
    {
        $user = Auth::userBySession((int) $c->r->user['id'], (int) $c->r->session_id);
        if (!$user) {
            $this->send($c, ['type' => 'auth_error', 'message' => 'Usuário não encontrado.']);
            $c->close();
            return false;
        }
        if ($this->until($user['kicked_until']) > 0) {
            $this->send($c, ['type' => 'kicked', 'message' => 'Você foi desconectado pelo administrador.', 'until' => $user['kicked_until']]);
            $c->close();
            return false;
        }
        $wasMuted = $this->until($c->r->user['muted_until'] ?? null) > 0;
        $c->r->user = $user;
        $mute = $this->until($user['muted_until']);
        if ($mute > 0 && !$wasMuted) {
            $this->send($c, ['type' => 'muted', 'remaining' => $mute, 'message' => 'Você foi silenciado pelo administrador.']);
            if ($c->r->channel_id) $this->releaseUser($c->r->channel_id, $user['uuid']);
        } elseif ($mute === 0 && $wasMuted) {
            $this->send($c, ['type' => 'unmuted']);
        }
        return true;
    }

    /** Avisos do painel do admin (tabela signals), checados a cada 2 s. */
    public function pollSignals(): void
    {
        try {
            if ($this->lastSignal === 0) {
                $this->lastSignal = (int) Db::value('SELECT COALESCE(MAX(id), 0) FROM signals');
                return;
            }
            $rows = Db::all('SELECT id, kind, user_id FROM signals WHERE id > :id ORDER BY id LIMIT 200', ['id' => $this->lastSignal]);
            if (!$rows) return;
            $channels = false;
            foreach ($rows as $r) {
                $this->lastSignal = (int) $r['id'];
                if ($r['kind'] === 'channels') { $channels = true; continue; }
                if ($r['kind'] === 'user' && $r['user_id']) {
                    foreach ($this->byUuid as $c) {
                        if ((int) $c->r->user['id'] === (int) $r['user_id']) $this->recheckUser($c);
                    }
                }
            }
            if ($channels) $this->revalidate();
            if (random_int(1, 50) === 1) Db::query('DELETE FROM signals WHERE created_at < (NOW() - INTERVAL 1 DAY)');
        } catch (\Throwable $e) {
            $this->log('Sinais: ' . $e->getMessage());
        }
    }

    private function revalidate(): void
    {
        foreach ($this->byUuid as $uuid => $c) {
            try {
                if (!$this->recheckUser($c)) continue;
                $user = $c->r->user;
                $channels = array_column(Auth::channelsFor($user), null, 'id');
                $changed = array_keys($channels) !== array_keys($c->r->channels)
                    || array_column($channels, 'name') !== array_column($c->r->channels, 'name');
                $c->r->channels = $channels;
                if ($changed) {
                    $this->send($c, ['type' => 'channels_update', 'channels' => $this->channelsWithCounts($c)]);
                }
                if ($c->r->channel_id && !isset($channels[$c->r->channel_id])) {
                    $this->sendError($c, 'Você foi removido deste canal.');
                    $def = $this->defaultChannel($c);
                    if ($def) $this->joinChannel($c, $def); else $this->leaveChannel($c);
                }
            } catch (\Throwable $e) {
                $this->log('Revalidação: ' . $e->getMessage());
                return; // banco fora: tenta de novo no próximo ciclo
            }
        }
    }
}
