<?php
declare(strict_types=1);

namespace Service;

/** Réduit les photos avant leur stockage dans la petite base de données. */
final class ImageOptimizer
{
    public const MAX_BYTES = 122880;

    /** @return array{mime_type:string, content:string} */
    public static function optimize(string $content, bool $profile = false): array
    {
        $info = @getimagesizefromstring($content);
        if ($info === false || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            throw new \InvalidArgumentException('Le fichier image est invalide.');
        }
        $maxSide = $profile ? 512 : 1280;
        // Garder les petits fichiers intacts, notamment les GIF animés.
        if (strlen($content) <= self::MAX_BYTES && max($info[0], $info[1]) <= $maxSide) {
            return ['mime_type' => $info['mime'], 'content' => $content];
        }
        if ($info['mime'] === 'image/gif') {
            throw new \InvalidArgumentException('Cette animation est trop volumineuse. Choisissez une photo JPG, PNG ou WebP.');
        }
        if ($info[0] * $info[1] > 20000000) {
            throw new \InvalidArgumentException('Cette photo est trop grande. Réduisez-la à 20 mégapixels maximum.');
        }
        // GD/WebP is optional for images that already fit the storage budget.
        // When it is unavailable, keep a valid profile image that fits the
        // upload limit. The earlier 20-megapixel guard still limits dimensions.
        if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring')) {
            if ($profile && strlen($content) <= 2 * 1024 * 1024) {
                return ['mime_type' => $info['mime'], 'content' => $content];
            }
            throw new \RuntimeException('La photo est valide mais trop grande pour être optimisée sur ce serveur. Activez GD avec WebP ou choisissez une image plus petite.');
        }
        $source = @imagecreatefromstring($content);
        if ($source === false) {
            throw new \InvalidArgumentException('Le fichier image ne peut pas être lu.');
        }
        try {
            // Réduire progressivement la résolution si une photo très détaillée
            // ne tient pas dans le budget, sans descendre sous une qualité de 72.
            do {
                $ratio = min(1, $maxSide / max($info[0], $info[1]));
                $width = max(1, (int) round($info[0] * $ratio));
                $height = max(1, (int) round($info[1] * $ratio));
                $scaled = imagecreatetruecolor($width, $height);
                imagealphablending($scaled, false);
                imagesavealpha($scaled, true);
                imagefill($scaled, 0, 0, imagecolorallocatealpha($scaled, 0, 0, 0, 127));
                imagecopyresampled($scaled, $source, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
                try {
                    foreach ([82, 72] as $quality) {
                        ob_start();
                        try {
                            $ok = imagewebp($scaled, null, $quality);
                            $encoded = ob_get_contents();
                        } finally {
                            ob_end_clean();
                        }
                        if (!$ok || !$encoded || @getimagesizefromstring($encoded) === false) {
                            throw new \RuntimeException('La compression de cette photo a échoué.');
                        }
                        if (strlen($encoded) <= self::MAX_BYTES) {
                            return ['mime_type' => 'image/webp', 'content' => $encoded];
                        }
                    }
                } finally {
                    imagedestroy($scaled);
                }
                $maxSide = (int) floor($maxSide * 0.8);
            } while ($maxSide >= 256);
        } finally {
            imagedestroy($source);
        }
        throw new \InvalidArgumentException('Cette photo reste trop volumineuse après compression. Choisissez une autre image.');
    }
}
