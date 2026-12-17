<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\App;

/**
 * Menyimpan foto profil pengguna sebagai berkas JPEG statis.
 * Gambar selalu dicitra ulang oleh GD sehingga metadata & isi asli file tidak dipertahankan.
 */
class AvatarService
{
    private const SIDE = 512;
    private const MIN_DIMENSION = 40;

    /**
     * Format yang diterima server. WebP ditambahkan hanya bila GD server mendukungnya,
     * sehingga foto hasil unduhan dari HP tetap bisa dipakai.
     */
    private static function supportedMimes(): array
    {
        $mimes = ['image/jpeg' => 'JPG', 'image/png' => 'PNG'];
        if (function_exists('imagetypes') && defined('IMG_WEBP') && (imagetypes() & IMG_WEBP)) {
            $mimes['image/webp'] = 'WEBP';
        }
        return $mimes;
    }

    /**
     * Lokasi relatif terhadap folder public/assets, disimpan di kolom users.avatar.
     */
    public static function relativePath(int $userId): string
    {
        return 'uploads/avatars/' . $userId . '.jpg';
    }

    public static function absolutePath(int $userId): string
    {
        return dirname(__DIR__, 2) . '/public/assets/' . self::relativePath($userId);
    }

    /**
     * URL foto profil yang sudah diberi penanda versi, atau null bila pengguna belum memasang foto.
     */
    public static function src(int $userId): ?string
    {
        $file = self::absolutePath($userId);
        if ($userId <= 0 || !is_file($file)) {
            return null;
        }

        $mtime = filemtime($file);

        return App::asset(self::relativePath($userId)) . '?v=' . ($mtime === false ? '0' : (string)$mtime);
    }

    /**
     * @return array{success: bool, message: string, path?: string|null}
     */
    public static function store(int $userId, ?array $file): array
    {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($file === null || $error === UPLOAD_ERR_NO_FILE) {
            return self::fail('Pilih file gambar terlebih dahulu.');
        }

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return self::fail('Gambar melebihi batas unggah server. Silakan pilih foto lain.');
        }

        if ($error !== UPLOAD_ERR_OK) {
            return self::fail('Pengunggahan gambar gagal. Silakan coba lagi.');
        }

        $tmpName = (string)($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return self::fail('File gambar tidak valid.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmpName);
        $supportedMimes = self::supportedMimes();
        if (!isset($supportedMimes[$mime])) {
            $supported = implode(' / ', $supportedMimes);
            return self::fail('Format gambar tidak didukung. Gunakan ' . $supported . '.');
        }

        $dimension = @getimagesize($tmpName);
        if ($dimension === false) {
            return self::fail('File tersebut bukan gambar yang dapat dibaca.');
        }

        if ((int)$dimension[0] < self::MIN_DIMENSION || (int)$dimension[1] < self::MIN_DIMENSION) {
            return self::fail('Gambar terlalu kecil. Minimal ' . self::MIN_DIMENSION . ' x ' . self::MIN_DIMENSION . ' piksel.');
        }

        if (!function_exists('imagejpeg') || !function_exists('imagecreatetruecolor')) {
            return self::fail('Server belum mengaktifkan ekstensi gambar (GD) untuk memproses foto profil.');
        }

        $raw = @file_get_contents($tmpName);
        $source = $raw === false ? false : @imagecreatefromstring($raw);
        if ($source === false) {
            return self::fail('Gambar rusak dan tidak dapat diproses.');
        }

        $width = (int)imagesx($source);
        $height = (int)imagesy($source);
        $crop = min($width, $height);
        $cropX = intdiv($width - $crop, 2);
        $cropY = intdiv($height - $crop, 2);

        $canvas = imagecreatetruecolor(self::SIDE, self::SIDE);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, $cropX, $cropY, self::SIDE, self::SIDE, $crop, $crop);
        imagedestroy($source);

        $dir = dirname(self::absolutePath($userId));
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            imagedestroy($canvas);
            return self::fail('Folder penyimpanan foto belum dapat dibuat di server.');
        }

        $staged = @tempnam($dir, 'avatar_');
        if ($staged === false || !imagejpeg($canvas, $staged, 88)) {
            imagedestroy($canvas);
            if (is_string($staged)) {
                @unlink($staged);
            }
            return self::fail('Foto gagal disimpan di server.');
        }
        imagedestroy($canvas);

        $target = self::absolutePath($userId);
        if (!@rename($staged, $target)) {
            @unlink($staged);
            return self::fail('Foto gagal disimpan di server.');
        }
        @chmod($target, 0644);

        return [
            'success' => true,
            'message' => 'Foto profil berhasil diperbarui.',
            'path'    => self::relativePath($userId),
        ];
    }

    /**
     * @return array{success: bool, message: string, path?: string|null}
     */
    public static function delete(int $userId): array
    {
        $target = self::absolutePath($userId);
        if (is_file($target) && !@unlink($target)) {
            return self::fail('Foto belum dapat dihapus dari server.');
        }

        return [
            'success' => true,
            'message' => 'Foto profil telah dihapus.',
            'path'    => null,
        ];
    }

    private static function fail(string $message): array
    {
        return ['success' => false, 'message' => $message];
    }
}
