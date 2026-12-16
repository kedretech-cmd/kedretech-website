<?php
$size = max(48, min(1024, (int)($_GET['size'] ?? 512)));
$maskable = !empty($_GET['maskable']);
$logoPath = __DIR__ . '/../assets/img/logo-mark.png';
$img = imagecreatetruecolor($size, $size);
$bg = imagecolorallocate($img, 15, 39, 51);
imagefill($img, 0, 0, $bg);
$logo = imagecreatefrompng($logoPath);
imagealphablending($img, true);
$pad = $maskable ? 0.22 : 0.12;
$h = (int)($size * (1 - 2 * $pad));
$w = (int)(imagesx($logo) * $h / imagesy($logo));
imagecopyresampled($img, $logo, (int)(($size - $w) / 2), (int)(($size - $h) / 2), 0, 0, $w, $h, imagesx($logo), imagesy($logo));
header('Content-Type: image/png');
header('Cache-Control: public, max-age=31536000, immutable');
imagepng($img);
