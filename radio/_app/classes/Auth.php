<?php
namespace Radio;

/**
 * Identidade no rádio:
 *  - usuário comum: entra só com o "usuário" cadastrado pelo admin (sem senha);
 *    o aparelho fica lembrado por 1 ano (token opaco; no banco só o SHA-256).
 *  - administrador: usuário + senha, sessão de 12 h, só no painel /radio/admin.
 *  - o WebSocket recebe um "ticket" curto assinado (HMAC, 2 min) gerado pela API.
 */
class Auth
{
    public const COLORS = ['#2563EB', '#16A34A', '#DC2626', '#9333EA', '#EA580C', '#0891B2', '#DB2777', '#4F46E5', '#65A30D', '#B45309'];
    public const COOKIE = 'radio_dev';

    private static string $secret = '';

    public static function setSecret(string $s): void { self::$secret = $s; }

    public static function uuid4(): string
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }

    public static function colorFor(string $name): string
    {
        return self::COLORS[abs(crc32(mb_strtolower($name))) % count(self::COLORS)];
    }

    /** "João  Silva" -> "joao silva" (sem acento, minúsculo, só a-z 0-9 espaço . _ -). */
    public static function normalizeUsername(string $u): string
    {
        $u = trim(mb_strtolower($u, 'UTF-8'));
        $map = ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','å'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
                'ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n','ý'=>'y','ÿ'=>'y'];
        $u = strtr($u, $map);
        $u = preg_replace('/[^a-z0-9 ._-]/', '', $u);
        return trim(preg_replace('/\s+/', ' ', $u));
    }

    public static function cleanName(string $n): string
    {
        $n = strip_tags($n);
        $n = preg_replace('/[\x00-\x1F\x7F<>"]/u', '', $n);
        return trim(preg_replace('/\s+/u', ' ', $n));
    }

    // ------------------------------------------------------------ rate limit

    public static function hits(string $bucket, string $key, int $seconds): int
    {
        return (int) Db::value(
            'SELECT COUNT(*) FROM rate_hits WHERE bucket = :b AND k = :k AND created_at > (NOW() - INTERVAL :s SECOND)',
            ['b' => $bucket, 'k' => $key, 's' => $seconds]
        );
    }

    public static function hit(string $bucket, string $key): void
    {
        Db::query('INSERT INTO rate_hits (bucket, k) VALUES (:b, :k)', ['b' => $bucket, 'k' => $key]);
    }

    // ---------------------------------------------------------------- login

    private static function newSession(int $userId, string $kind, string $ip, string $ua, string $interval): string
    {
        $token = bin2hex(random_bytes(32));
        Db::query(
            "INSERT INTO sessions (user_id, kind, token_hash, user_agent, ip, expires_at)
             VALUES (:u, :k, :h, :ua, :ip, DATE_ADD(NOW(), INTERVAL $interval))",
            ['u' => $userId, 'k' => $kind, 'h' => hash('sha256', $token), 'ua' => mb_substr($ua, 0, 255), 'ip' => $ip]
        );
        Db::query('UPDATE users SET last_login = NOW(), last_ip = :ip WHERE id = :id', ['ip' => $ip, 'id' => $userId]);
        return $token;
    }

    /** Entrada no rádio só com o usuário. Admin/bloqueado/inexistente => null. */
    public static function loginDevice(string $username, string $ip, string $ua): ?array
    {
        $username = self::normalizeUsername($username);
        if ($username === '') return null;
        $u = Db::one("SELECT * FROM users WHERE username = :u AND role = 'user' AND is_blocked = 0 LIMIT 1", ['u' => $username]);
        if (!$u) return null;
        $token = self::newSession((int) $u['id'], 'device', $ip, $ua, '1 YEAR');
        Db::query("INSERT INTO events (user_id, type, detail) VALUES (:u, 'login', :ip)", ['u' => $u['id'], 'ip' => $ip]);
        return [$token, self::publicUser($u)];
    }

    public static function loginAdmin(string $username, string $password, string $ip, string $ua): ?array
    {
        $username = self::normalizeUsername($username);
        $u = $username === '' ? null : Db::one("SELECT * FROM users WHERE username = :u AND role = 'admin' AND is_blocked = 0 LIMIT 1", ['u' => $username]);
        $hash = $u['password_hash'] ?? '$2y$10$xx9BifqUSWUBfbnW4789FueM/0xUOzSJz5Oo4TpHMky7xge2OPO3a'; // tempo constante
        if (!password_verify($password, (string) $hash) || !$u || empty($u['password_hash'])) return null;
        $token = self::newSession((int) $u['id'], 'admin', $ip, $ua, '12 HOUR');
        Db::query("INSERT INTO events (user_id, type, detail) VALUES (:u, 'admin_login', :ip)", ['u' => $u['id'], 'ip' => $ip]);
        return [$token, self::publicUser($u)];
    }

    /** Usuário + id da sessão a partir do token (ou null). */
    public static function fromToken(?string $token, string $kind = 'device'): ?array
    {
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        $role = $kind === 'admin' ? 'admin' : 'user';
        $u = Db::one(
            "SELECT u.*, s.id AS session_id FROM sessions s JOIN users u ON u.id = s.user_id
             WHERE s.token_hash = :h AND s.kind = :k AND s.expires_at > NOW() AND u.is_blocked = 0 AND u.role = :r LIMIT 1",
            ['h' => hash('sha256', $token), 'k' => $kind, 'r' => $role]
        );
        if (!$u) return null;
        $p = self::publicUser($u);
        $p['session_id'] = (int) $u['session_id'];
        $p['muted_until'] = $u['muted_until'];
        $p['kicked_until'] = $u['kicked_until'];
        return $p;
    }

    public static function logout(?string $token): void
    {
        if (is_string($token) && $token !== '') {
            Db::query('DELETE FROM sessions WHERE token_hash = :h', ['h' => hash('sha256', $token)]);
        }
    }

    // --------------------------------------------------------------- ticket

    private static function b64(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
    private static function unb64(string $s): string { return (string) base64_decode(strtr($s, '-_', '+/')); }

    /** Ticket curto e assinado para autenticar o WebSocket. */
    public static function ticket(array $user, string $ip): string
    {
        $body = self::b64(json_encode(['u' => $user['id'], 's' => $user['session_id'], 'ip' => $ip, 'exp' => time() + 120]));
        return $body . '.' . self::b64(hash_hmac('sha256', $body, self::$secret, true));
    }

    /** @return array{u:int,s:int,ip:string}|null */
    public static function checkTicket(string $t): ?array
    {
        $p = explode('.', $t);
        if (count($p) !== 2) return null;
        $sig = self::b64(hash_hmac('sha256', $p[0], self::$secret, true));
        if (!hash_equals($sig, $p[1])) return null;
        $d = json_decode(self::unb64($p[0]), true);
        if (!is_array($d) || ($d['exp'] ?? 0) < time()) return null;
        return ['u' => (int) $d['u'], 's' => (int) $d['s'], 'ip' => (string) ($d['ip'] ?? '')];
    }

    /** Usuário atual de uma sessão de aparelho válida (usado pelo WS). */
    public static function userBySession(int $userId, int $sessionId): ?array
    {
        $u = Db::one(
            "SELECT u.* FROM sessions s JOIN users u ON u.id = s.user_id
             WHERE s.id = :s AND s.user_id = :u AND s.kind = 'device' AND s.expires_at > NOW()
               AND u.is_blocked = 0 AND u.role = 'user' LIMIT 1",
            ['s' => $sessionId, 'u' => $userId]
        );
        if (!$u) return null;
        $p = self::publicUser($u);
        $p['session_id'] = $sessionId;
        $p['muted_until'] = $u['muted_until'];
        $p['kicked_until'] = $u['kicked_until'];
        return $p;
    }

    public static function publicUser(array $u): array
    {
        return [
            'id'           => (int) $u['id'],
            'uuid'         => $u['uuid'],
            'username'     => $u['username'],
            'display_name' => $u['display_name'],
            'role'         => $u['role'],
            'avatar_color' => $u['avatar_color'],
        ];
    }

    /** Canais do usuário: todos os abertos + restritos em que é membro. */
    public static function channelsFor(array $user): array
    {
        $rows = Db::all(
            'SELECT c.id, c.name, c.is_general, c.max_talk_seconds FROM channels c
             LEFT JOIN channel_members m ON m.channel_id = c.id AND m.user_id = :u
             WHERE c.is_general = 1 OR c.is_restricted = 0 OR m.user_id IS NOT NULL
             ORDER BY c.is_general DESC, c.sort_order, c.name',
            ['u' => $user['id']]
        );
        return array_map(function ($r) {
            return ['id' => (int) $r['id'], 'name' => $r['name'], 'is_general' => (bool) $r['is_general'], 'max_talk_seconds' => (int) $r['max_talk_seconds']];
        }, $rows);
    }
}
