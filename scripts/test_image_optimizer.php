<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/Service/ImageOptimizer.php';
function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
function png(int $width, int $height): string {
    $image = imagecreatetruecolor($width, $height);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    imagefilledrectangle($image, 10, 10, 100, 100, imagecolorallocate($image, 200, 20, 30));
    ob_start(); imagepng($image); $content = ob_get_clean(); imagedestroy($image);
    return $content;
}
$small = png(160, 120);
check(Service\ImageOptimizer::optimize($small)['content'] === $small, 'Small image must remain unchanged');
$large = png(2400, 1600);
$result = Service\ImageOptimizer::optimize($large);
$size = getimagesizefromstring($result['content']);
check($result['mime_type'] === 'image/webp' && $size[0] === 1280 && $size[1] === 853, 'Web image dimensions and format');
check(strlen($result['content']) <= Service\ImageOptimizer::MAX_BYTES, 'Maximum byte budget');
$decoded = imagecreatefromstring($result['content']);
check((imagecolorat($decoded, 0, 0) >> 24) === 127, 'Transparency must survive');
$profile = Service\ImageOptimizer::optimize($large, true);
check(getimagesizefromstring($profile['content'])[0] === 512, 'Profile photo size');
check(Service\ImageOptimizer::optimize($result['content']) === $result, 'Optimization must be idempotent');
try { Service\ImageOptimizer::optimize('not an image'); throw new RuntimeException('Invalid image accepted'); } catch (InvalidArgumentException $expected) {}
echo "Image optimizer: size, format, transparency, profile, idempotence and invalid input OK.\n";
