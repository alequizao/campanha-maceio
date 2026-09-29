<?php
/**
 * apps/pwa/gerar_icones.php
 * --------------------------------------------------------------
 * Gera o conjunto completo de icones PNG do PWA usando GD,
 * com a identidade visual de Alagoas (azul / vermelho / branco).
 * --------------------------------------------------------------
 * Saidas em /public/icons/ :
 *   icon-192.png   (Android)
 *   icon-512.png   (Android)
 *   icon-maskable-192.png
 *   icon-maskable-512.png
 *   apple-touch-icon.png       (180)
 *   favicon-32.png  /  favicon-16.png
 *   splash-iphone-*.png        (varios tamanhos iOS)
 * --------------------------------------------------------------
 */

$dest = dirname(__DIR__, 2) . '/public/icons';
if (!is_dir($dest)) mkdir($dest, 0755, true);

/**
 * Desenha o icone do app:
 * - Quadrado redondo com fundo azul (#0033A0)
 * - Faixa vermelha (#C8102E) na diagonal
 * - Letra "A" branca centralizada
 *
 * $maskable = true -> arte ocupa apenas 80% (safe-zone Android)
 */
function gerarIcone(int $size, string $arquivo, bool $maskable = false): void
{
    $img = imagecreatetruecolor($size, $size);
    imagesavealpha($img, true);

    $azul     = imagecolorallocate($img, 0x00, 0x33, 0xA0);
    $vermelho = imagecolorallocate($img, 0xC8, 0x10, 0x2E);
    $branco   = imagecolorallocate($img, 0xFF, 0xFF, 0xFF);
    $transp   = imagecolorallocatealpha($img, 0, 0, 0, 127);

    // fundo transparente
    imagefill($img, 0, 0, $transp);

    // Para icone NAO maskable - fundo arredondado (cantos suaves)
    // Para icone maskable - quadrado pleno (sistema corta)
    if ($maskable) {
        imagefilledrectangle($img, 0, 0, $size, $size, $azul);
    } else {
        // Quadrado com cantos arredondados (squircle)
        $r = (int)($size * 0.22);
        imagefilledrectangle($img, $r, 0, $size - $r, $size, $azul);
        imagefilledrectangle($img, 0, $r, $size, $size - $r, $azul);
        imagefilledellipse($img, $r,         $r,         $r * 2, $r * 2, $azul);
        imagefilledellipse($img, $size - $r, $r,         $r * 2, $r * 2, $azul);
        imagefilledellipse($img, $r,         $size - $r, $r * 2, $r * 2, $azul);
        imagefilledellipse($img, $size - $r, $size - $r, $r * 2, $r * 2, $azul);
    }

    // Escala da arte interna (safe zone para maskable)
    $scale = $maskable ? 0.62 : 0.78;
    $artSize = (int)($size * $scale);
    $offX = $offY = (int)(($size - $artSize) / 2);

    // Faixa vermelha diagonal
    $bandH = max(2, (int)($artSize * 0.18));
    $cx = $offX + $artSize / 2;
    $cy = $offY + $artSize / 2;
    $points = [
        $offX,            $cy - $bandH/2,
        $offX + $artSize, $cy - $bandH/2,
        $offX + $artSize, $cy + $bandH/2,
        $offX,            $cy + $bandH/2,
    ];
    // imagefilledpolygon assina diferente em PHP 8.1+ - usar versao compativel
    imagefilledpolygon($img, $points, count($points) / 2, $vermelho);

    // Letra "A" estilizada (triangulo + traco)
    $aSize = (int)($artSize * 0.55);
    $aLeft  = (int)($cx - $aSize / 2);
    $aRight = (int)($cx + $aSize / 2);
    $aTop   = (int)($cy - $aSize / 2);
    $aBot   = (int)($cy + $aSize / 2);
    $stroke = max(3, (int)($aSize * 0.16));

    // Hastes laterais do A (linhas grossas)
    for ($t = -$stroke; $t <= $stroke; $t++) {
        imageline($img, $aLeft + $t,  $aBot, $cx + $t,         $aTop, $branco);
        imageline($img, $aRight + $t, $aBot, $cx + $t,         $aTop, $branco);
    }
    // Travessa horizontal do A
    imagefilledrectangle(
        $img,
        (int)($cx - $aSize * 0.28),
        (int)($cy + $aSize * 0.04),
        (int)($cx + $aSize * 0.28),
        (int)($cy + $aSize * 0.04 + $stroke),
        $branco
    );

    imagepng($img, $arquivo, 9);
    imagedestroy($img);
    echo "  $arquivo (" . $size . "px)" . ($maskable ? ' [maskable]' : '') . "\n";
}

/**
 * Splash screen iOS - logo centralizada em fundo branco (com listra azul/vermelha embaixo)
 */
function gerarSplash(int $w, int $h, string $arquivo): void
{
    $img = imagecreatetruecolor($w, $h);
    $branco   = imagecolorallocate($img, 0xFF, 0xFF, 0xFF);
    $azul     = imagecolorallocate($img, 0x00, 0x33, 0xA0);
    $vermelho = imagecolorallocate($img, 0xC8, 0x10, 0x2E);

    imagefill($img, 0, 0, $branco);

    // Logo no centro
    $iconSize = (int)(min($w, $h) * 0.28);
    $cx = (int)(($w - $iconSize) / 2);
    $cy = (int)(($h - $iconSize) / 2);

    // Quadrado azul arredondado
    $r = (int)($iconSize * 0.22);
    imagefilledrectangle($img, $cx + $r,            $cy,                $cx + $iconSize - $r, $cy + $iconSize,      $azul);
    imagefilledrectangle($img, $cx,                 $cy + $r,           $cx + $iconSize,      $cy + $iconSize - $r, $azul);
    imagefilledellipse($img, $cx + $r,             $cy + $r,             $r * 2, $r * 2, $azul);
    imagefilledellipse($img, $cx + $iconSize - $r, $cy + $r,             $r * 2, $r * 2, $azul);
    imagefilledellipse($img, $cx + $r,             $cy + $iconSize - $r, $r * 2, $r * 2, $azul);
    imagefilledellipse($img, $cx + $iconSize - $r, $cy + $iconSize - $r, $r * 2, $r * 2, $azul);

    // Faixa vermelha
    $bandH = max(4, (int)($iconSize * 0.14));
    imagefilledrectangle(
        $img,
        $cx,
        (int)($cy + $iconSize / 2 - $bandH / 2),
        $cx + $iconSize,
        (int)($cy + $iconSize / 2 + $bandH / 2),
        $vermelho
    );

    // Listra inferior fina (rodape de marca)
    $stripeY = (int)($h - $h * 0.04);
    imagefilledrectangle($img, 0, $stripeY, $w / 2, $h, $azul);
    imagefilledrectangle($img, $w / 2, $stripeY, $w, $h, $vermelho);

    imagepng($img, $arquivo, 9);
    imagedestroy($img);
    echo "  $arquivo ({$w}x{$h})\n";
}

echo "Gerando icones em $dest/\n";

gerarIcone(192,  "$dest/icon-192.png");
gerarIcone(512,  "$dest/icon-512.png");
gerarIcone(192,  "$dest/icon-maskable-192.png", true);
gerarIcone(512,  "$dest/icon-maskable-512.png", true);
gerarIcone(180,  "$dest/apple-touch-icon.png");
gerarIcone(167,  "$dest/apple-touch-icon-167.png");
gerarIcone(152,  "$dest/apple-touch-icon-152.png");
gerarIcone(120,  "$dest/apple-touch-icon-120.png");
gerarIcone(32,   "$dest/favicon-32.png");
gerarIcone(16,   "$dest/favicon-16.png");

echo "Gerando splashes iOS\n";
// iPhone 14/15 Pro Max
gerarSplash(1290, 2796, "$dest/splash-1290x2796.png");
// iPhone 14/15 Pro
gerarSplash(1179, 2556, "$dest/splash-1179x2556.png");
// iPhone X/XS/11 Pro/12/13
gerarSplash(1170, 2532, "$dest/splash-1170x2532.png");
// iPhone 8 Plus
gerarSplash(1242, 2208, "$dest/splash-1242x2208.png");
// iPhone 8/SE
gerarSplash( 750, 1334, "$dest/splash-750x1334.png");
// iPad Pro 11"
gerarSplash(1668, 2388, "$dest/splash-1668x2388.png");

echo "OK - icones gerados.\n";
