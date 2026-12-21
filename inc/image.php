<?php
if (!defined('HD')) { exit; }

const UPLOAD_MAX_BYTES = 12582912;     // 12 MB per image
const UPLOAD_MAX_PIXELS = 60000000;    // 60 megapixels (decompression-bomb guard)

function upload_error_text(int $code): string
{
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'حجم الصورة أكبر من المسموح به في إعدادات الاستضافة.';
        case UPLOAD_ERR_PARTIAL:
            return 'لم يكتمل رفع الصورة. أعد المحاولة.';
        case UPLOAD_ERR_NO_FILE:
            return 'لم يتم اختيار ملف.';
        default:
            return 'تعذر رفع الصورة (رمز الخطأ ' . $code . ').';
    }
}

/** Make sure a sub-folder of uploads exists and cannot run scripts. */
function ensure_upload_dir(string $sub): string
{
    $dir = rtrim(UPLOAD_DIR, '/\\') . '/' . $sub;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

/** Resize a GD image so that its longest side is at most $max. */
function gd_fit($im, int $max)
{
    $w = imagesx($im);
    $h = imagesy($im);
    $m = max($w, $h);
    if ($m <= $max) {
        return $im;
    }
    $r = $max / $m;
    $nw = max(1, (int)round($w * $r));
    $nh = max(1, (int)round($h * $r));
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $clear = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefill($dst, 0, 0, $clear);
    imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagedestroy($im);
    return $dst;
}

/** Write a GD image as WebP (preferred) or JPEG. Returns the extension used. */
function gd_save_photo($im, string $pathNoExt, int $quality = 82): string
{
    if (function_exists('imagewebp')) {
        imagealphablending($im, false);
        imagesavealpha($im, true);
        if (@imagewebp($im, $pathNoExt . '.webp', $quality)) {
            @chmod($pathNoExt . '.webp', 0644);
            return 'webp';
        }
    }
    // JPEG has no alpha: flatten onto white.
    $w = imagesx($im);
    $h = imagesy($im);
    $flat = imagecreatetruecolor($w, $h);
    $white = imagecolorallocate($flat, 255, 255, 255);
    imagefill($flat, 0, 0, $white);
    imagealphablending($flat, true);
    imagecopy($flat, $im, 0, 0, 0, 0, $w, $h);
    imagejpeg($flat, $pathNoExt . '.jpg', $quality);
    imagedestroy($flat);
    @chmod($pathNoExt . '.jpg', 0644);
    return 'jpg';
}

/**
 * Validate and store one uploaded image.
 * Returns array('file' => 'projects/abc.webp', 'thumb' => 'projects/abc-t.webp').
 * Throws RuntimeException with an Arabic message on failure.
 */
function process_photo(array $f, string $sub = 'projects'): array
{
    $info = validate_image_upload($f);
    $dir = ensure_upload_dir($sub);
    if (!is_dir($dir) || !is_writable($dir)) {
        throw new RuntimeException('مجلد الرفع غير قابل للكتابة. اضبط صلاحيات مجلد uploads.');
    }
    $name = rand_hex(10);

    if (!function_exists('imagecreatefromstring')) {
        // No GD on the server: store the validated original as-is.
        $ext = $info['ext'];
        $dest = $dir . '/' . $name . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $dest)) {
            throw new RuntimeException('تعذر حفظ الصورة.');
        }
        @chmod($dest, 0644);
        return array('file' => $sub . '/' . $name . '.' . $ext, 'thumb' => $sub . '/' . $name . '.' . $ext);
    }

    @ini_set('memory_limit', '384M');
    $data = file_get_contents($f['tmp_name']);
    $im = $data === false ? false : @imagecreatefromstring($data);
    unset($data);
    if (!$im) {
        throw new RuntimeException('ملف الصورة تالف أو غير مدعوم.');
    }
    if (function_exists('imagepalettetotruecolor')) {
        imagepalettetotruecolor($im);
    }
    $im = gd_apply_orientation($im, $f['tmp_name'], $info['type']);

    $big = gd_fit($im, 1800);
    $ext = gd_save_photo($big, $dir . '/' . $name, 82);
    $thumb = gd_fit(gd_clone($big), 640);
    $thumbExt = gd_save_photo($thumb, $dir . '/' . $name . '-t', 78);
    imagedestroy($thumb);
    imagedestroy($big);
    return array(
        'file' => $sub . '/' . $name . '.' . $ext,
        'thumb' => $sub . '/' . $name . '-t.' . $thumbExt,
    );
}

function gd_clone($im)
{
    $w = imagesx($im);
    $h = imagesy($im);
    $c = imagecreatetruecolor($w, $h);
    imagealphablending($c, false);
    imagesavealpha($c, true);
    $clear = imagecolorallocatealpha($c, 0, 0, 0, 127);
    imagefill($c, 0, 0, $clear);
    imagecopy($c, $im, 0, 0, 0, 0, $w, $h);
    return $c;
}

function gd_apply_orientation($im, string $path, int $type)
{
    if ($type !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
        return $im;
    }
    $exif = @exif_read_data($path);
    $o = (int)($exif['Orientation'] ?? 1);
    $angle = 0;
    if ($o === 3) {
        $angle = 180;
    } elseif ($o === 6) {
        $angle = -90;
    } elseif ($o === 8) {
        $angle = 90;
    }
    if ($angle !== 0) {
        $rot = imagerotate($im, $angle, 0);
        if ($rot) {
            imagedestroy($im);
            return $rot;
        }
    }
    return $im;
}

/** Checks size, real MIME type, dimensions. Returns array('type' => IMAGETYPE_*, 'ext' => 'jpg|png|webp'). */
function validate_image_upload($f): array
{
    if (!is_array($f) || !isset($f['error'], $f['tmp_name'], $f['size'])) {
        throw new RuntimeException('طلب رفع غير صالح.');
    }
    if ((int)$f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_text((int)$f['error']));
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException('ملف غير صالح.');
    }
    if ((int)$f['size'] <= 0 || (int)$f['size'] > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('حجم الصورة يجب ألا يتجاوز 12 ميغابايت.');
    }
    $info = @getimagesize($f['tmp_name']);
    if (!$info) {
        throw new RuntimeException('الملف ليس صورة صالحة.');
    }
    $type = (int)$info[2];
    $map = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png');
    if (defined('IMAGETYPE_WEBP')) {
        $map[IMAGETYPE_WEBP] = 'webp';
    }
    if (!isset($map[$type])) {
        throw new RuntimeException('الصيغ المسموحة: JPG وPNG وWebP فقط.');
    }
    if ($info[0] < 1 || $info[1] < 1 || ($info[0] * $info[1]) > UPLOAD_MAX_PIXELS) {
        throw new RuntimeException('أبعاد الصورة كبيرة جداً.');
    }
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $fi ? (string)finfo_file($fi, $f['tmp_name']) : '';
        if ($fi) {
            finfo_close($fi);
        }
        if (!in_array($mime, array('image/jpeg', 'image/png', 'image/webp'), true)) {
            throw new RuntimeException('نوع الملف غير مسموح.');
        }
    }
    return array('type' => $type, 'ext' => $map[$type]);
}

/**
 * Logos and icons keep transparency, so they are stored as PNG.
 * Returns array('file' => 'site/xxx.png', 'alpha' => bool).
 */
function process_logo(array $f, int $maxSide = 900): array
{
    $info = validate_image_upload($f);
    $dir = ensure_upload_dir('site');
    if (!is_dir($dir) || !is_writable($dir)) {
        throw new RuntimeException('مجلد الرفع غير قابل للكتابة. اضبط صلاحيات مجلد uploads.');
    }
    if (!function_exists('imagecreatefromstring')) {
        throw new RuntimeException('مكتبة GD غير متوفرة على الاستضافة.');
    }
    @ini_set('memory_limit', '256M');
    $data = file_get_contents($f['tmp_name']);
    $im = $data === false ? false : @imagecreatefromstring($data);
    unset($data);
    if (!$im) {
        throw new RuntimeException('ملف الصورة تالف أو غير مدعوم.');
    }
    $hasAlpha = $info['type'] !== IMAGETYPE_JPEG;
    if (function_exists('imagepalettetotruecolor')) {
        imagepalettetotruecolor($im);
    }
    $im = gd_fit($im, $maxSide);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    $name = rand_hex(10) . '.png';
    $ok = imagepng($im, $dir . '/' . $name, 7);
    imagedestroy($im);
    if (!$ok) {
        throw new RuntimeException('تعذر حفظ الصورة.');
    }
    @chmod($dir . '/' . $name, 0644);
    return array('file' => 'site/' . $name, 'alpha' => $hasAlpha);
}

/** Delete a stored upload by its relative path, staying inside the uploads folder. */
function delete_upload(string $rel): void
{
    $rel = ltrim(str_replace('\\', '/', $rel), '/');
    if ($rel === '' || strpos($rel, '..') !== false) {
        return;
    }
    if (!preg_match('#^(projects|site)/[A-Za-z0-9._\-]+$#', $rel)) {
        return;
    }
    $p = rtrim(UPLOAD_DIR, '/\\') . '/' . $rel;
    if (is_file($p)) {
        @unlink($p);
    }
}
