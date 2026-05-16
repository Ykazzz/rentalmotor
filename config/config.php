<?php
declare(strict_types=1);

const APP_NAME = 'Rental Motor ABIL';

const DB_HOST = '127.0.0.1';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'abil_rental';

const ADMIN_REGISTRATION_KEY = 'admin123';

const STORAGE_BASE = __DIR__ . '/../storage';
const STORAGE_FOTO_KTP_DIR = STORAGE_BASE . '/foto ktp';
const STORAGE_KETERANGAN_KTP_DIR = STORAGE_BASE . '/keterangan ktp';
const STORAGE_NIK_KTP_DIR = STORAGE_BASE . '/nik ktp';
const STORAGE_NOMOR_WA_DIR = STORAGE_BASE . '/nomor wa';
const STORAGE_TIPE_MOTOR_DIR = STORAGE_BASE . '/tipe motor';
const STORAGE_PLAT_MOTOR_DIR = STORAGE_BASE . '/plat motor';

const WA_VERIFY_TOKEN = 'abil-wa-verify-token';
const WA_ACCESS_TOKEN = '';
const WA_PHONE_NUMBER_ID = '';
const WA_APP_SECRET = '';

ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_samesite', 'Lax');

if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}

date_default_timezone_set('Asia/Jakarta');

if (!function_exists('pegi_try_compress_image_to_jpeg')) {
    function pegi_try_compress_image_to_jpeg(string $srcAbs, string $destAbs, string $mime): bool
    {
        if (!function_exists('imagejpeg') || !function_exists('imagesx') || !function_exists('imagesy')) {
            return false;
        }

        $img = null;
        if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
            $img = @imagecreatefromjpeg($srcAbs);
        } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
            $img = @imagecreatefrompng($srcAbs);
        } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
            $img = @imagecreatefromwebp($srcAbs);
        }

        if (!$img) {
            return false;
        }

        if ($mime === 'image/jpeg' && function_exists('exif_read_data') && function_exists('imagerotate')) {
            $exif = @exif_read_data($srcAbs);
            $orientation = is_array($exif) ? (int)($exif['Orientation'] ?? 1) : 1;
            if ($orientation === 3) {
                $rot = @imagerotate($img, 180, 0);
                if ($rot) {
                    imagedestroy($img);
                    $img = $rot;
                }
            } elseif ($orientation === 6) {
                $rot = @imagerotate($img, -90, 0);
                if ($rot) {
                    imagedestroy($img);
                    $img = $rot;
                }
            } elseif ($orientation === 8) {
                $rot = @imagerotate($img, 90, 0);
                if ($rot) {
                    imagedestroy($img);
                    $img = $rot;
                }
            }
        }

        $w = (int)@imagesx($img);
        $h = (int)@imagesy($img);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($img);
            return false;
        }

        $maxW = 1600;
        $maxH = 1600;
        $scale = min($maxW / $w, $maxH / $h, 1);
        if ($scale < 1 && function_exists('imagescale')) {
            $nw = max(1, (int)floor($w * $scale));
            $nh = max(1, (int)floor($h * $scale));
            $scaled = @imagescale($img, $nw, $nh);
            if ($scaled) {
                imagedestroy($img);
                $img = $scaled;
                $w = $nw;
                $h = $nh;
            }
        }

        if ($mime === 'image/png' && function_exists('imagecreatetruecolor') && function_exists('imagecopy') && function_exists('imagefill') && function_exists('imagecolorallocate')) {
            $bg = @imagecreatetruecolor($w, $h);
            if ($bg) {
                $white = @imagecolorallocate($bg, 255, 255, 255);
                if (is_int($white)) {
                    @imagefill($bg, 0, 0, $white);
                    @imagecopy($bg, $img, 0, 0, 0, 0, $w, $h);
                    imagedestroy($img);
                    $img = $bg;
                } else {
                    imagedestroy($bg);
                }
            }
        }

        if (function_exists('imageinterlace')) {
            @imageinterlace($img, true);
        }

        $maxBytes = 550 * 1024;
        $qualityStart = 82;
        $minQuality = 45;

        $saveWithQuality = static function (int $q) use ($img, $destAbs): bool {
            return @imagejpeg($img, $destAbs, $q);
        };

        $tryReduce = static function () use (&$w, &$h, &$img): bool {
            if (!function_exists('imagescale')) {
                return false;
            }
            $nw = max(1, (int)floor($w * 0.85));
            $nh = max(1, (int)floor($h * 0.85));
            if ($nw >= $w && $nh >= $h) {
                return false;
            }
            $scaled = @imagescale($img, $nw, $nh);
            if (!$scaled) {
                return false;
            }
            imagedestroy($img);
            $img = $scaled;
            $w = $nw;
            $h = $nh;
            return true;
        };

        $attempts = 0;
        while (true) {
            for ($q = $qualityStart; $q >= $minQuality; $q -= 7) {
                if (!$saveWithQuality($q)) {
                    continue;
                }
                $size = @filesize($destAbs);
                if (is_int($size) && $size > 0 && $size <= $maxBytes) {
                    imagedestroy($img);
                    return true;
                }
            }

            $attempts++;
            if ($attempts >= 6 || $w <= 700 || $h <= 700) {
                break;
            }
            if (!$tryReduce()) {
                break;
            }
        }

        $ok = $saveWithQuality($minQuality);
        imagedestroy($img);
        return $ok && file_exists($destAbs);
    }
}
