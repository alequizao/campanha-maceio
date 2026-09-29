<?php
namespace Radio;

/**
 * IP real do cliente. O site passa pela Cloudflare: só confiamos em
 * CF-Connecting-IP quando quem conectou no Apache é um IP da Cloudflare
 * (senão qualquer um forjaria o header acessando o servidor direto).
 */
class Ip
{
    private const CF = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    public static function inCidr(string $ip, string $cidr): bool
    {
        [$net, $bits] = explode('/', $cidr);
        $a = @inet_pton($ip); $b = @inet_pton($net);
        if ($a === false || $b === false || strlen($a) !== strlen($b)) return false;
        $bits = (int) $bits;
        $bytes = intdiv($bits, 8); $rest = $bits % 8;
        if (strncmp($a, $b, $bytes) !== 0) return false;
        if ($rest === 0) return true;
        $mask = chr((0xff << (8 - $rest)) & 0xff);
        return (($a[$bytes] & $mask) === ($b[$bytes] & $mask));
    }

    public static function isCloudflare(string $ip): bool
    {
        foreach (self::CF as $c) if (self::inCidr($ip, $c)) return true;
        return false;
    }

    /** $peer = quem conectou no Apache; $cf = header CF-Connecting-IP. */
    public static function resolve(string $peer, ?string $cf): string
    {
        $peer = trim($peer);
        if ($cf && self::isCloudflare($peer) && filter_var(trim($cf), FILTER_VALIDATE_IP)) return trim($cf);
        return filter_var($peer, FILTER_VALIDATE_IP) ? $peer : '0.0.0.0';
    }
}
