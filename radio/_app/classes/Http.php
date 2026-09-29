<?php
namespace Radio;

/** Helpers dos endpoints REST do rádio. */
class Http
{
    public static function json($data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function fail(string $msg, int $code = 400, array $extra = []): void
    {
        self::json(['ok' => false, 'message' => $msg] + $extra, $code);
    }

    public static function input(): array
    {
        $d = json_decode(file_get_contents('php://input') ?: '[]', true);
        return is_array($d) ? $d : $_POST;
    }

    public static function method(string $m): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== $m) self::fail('Método não permitido.', 405);
    }

    public static function ip(): string
    {
        return Ip::resolve($_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_CF_CONNECTING_IP'] ?? null);
    }

    public static function bearer(): ?string
    {
        $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+([a-f0-9]{64})/i', $h, $m)) return strtolower($m[1]);
        return null;
    }

    /** Token do aparelho: header (localStorage) ou cookie httpOnly. */
    public static function deviceToken(): ?string
    {
        $t = self::bearer();
        if ($t) return $t;
        $c = $_COOKIE[Auth::COOKIE] ?? '';
        return preg_match('/^[a-f0-9]{64}$/', $c) ? $c : null;
    }

    public static function setDeviceCookie(?string $token): void
    {
        setcookie(Auth::COOKIE, $token ?? '', [
            'expires'  => $token ? time() + 365 * 86400 : time() - 3600,
            'path'     => '/radio/',
            'secure'   => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }

    public static function requireDevice(): array
    {
        $u = Auth::fromToken(self::deviceToken(), 'device');
        if (!$u) self::fail('Usuário não encontrado.', 401);
        return $u;
    }

    public static function requireAdmin(): array
    {
        $u = Auth::fromToken(self::bearer(), 'admin');
        if (!$u) self::fail('Sessão do administrador expirada. Entre novamente.', 401);
        return $u;
    }

    public static function boot(): array
    {
        header('X-Content-Type-Options: nosniff');
        try {
            return require __DIR__ . '/../config/bootstrap.php';
        } catch (\Throwable $e) {
            error_log('[radio] boot: ' . $e->getMessage());
            self::fail('Serviço indisponível.', 503);
        }
        return [];
    }
}
