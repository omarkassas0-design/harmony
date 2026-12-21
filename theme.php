<?php
define('HD', true);
require __DIR__ . '/inc/bootstrap.php';

function mix_hex(string $hex, string $to, float $ratio): string
{
    $a = array(hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)));
    $b = array(hexdec(substr($to, 1, 2)), hexdec(substr($to, 3, 2)), hexdec(substr($to, 5, 2)));
    $o = '#';
    for ($i = 0; $i < 3; $i++) {
        $o .= str_pad(dechex((int)round($a[$i] + ($b[$i] - $a[$i]) * $ratio)), 2, '0', STR_PAD_LEFT);
    }
    return $o;
}

$p = setting('color_primary');
$a = setting('color_accent');
if (!valid_hex_color($p)) {
    $p = '#5A1C1C';
}
if (!valid_hex_color($a)) {
    $a = '#8A7E52';
}

header('Content-Type: text/css; charset=utf-8');
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');
echo ':root{'
    . '--maroon:' . $p . ';'
    . '--maroon-deep:' . mix_hex($p, '#000000', 0.38) . ';'
    . '--maroon-soft:' . mix_hex($p, '#ffffff', 0.9) . ';'
    . '--olive:' . $a . ';'
    . '--olive-deep:' . mix_hex($a, '#000000', 0.32) . ';'
    . '--olive-light:' . mix_hex($a, '#ffffff', 0.5) . ';'
    . '}';
