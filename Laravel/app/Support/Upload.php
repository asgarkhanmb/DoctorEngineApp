<?php
namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Uploads (port of AllowedUploadAttribute + FileSignature): extension, MIME, size and real content (magic bytes).
 * Files live in storage/app/uploads/<folder> and are served at /uploads/<folder>/<name>
 * (public/uploads is a link to that folder; it survives deploys because storage/ is kept).
 */
final class Upload
{
    public const IMAGE = 'image';
    public const VIDEO = 'video';
    public const AUDIO = 'audio';

    public const IMAGE_EXT = ['.jpg', '.jpeg', '.png', '.webp'];
    public const VIDEO_EXT = ['.mp4', '.webm', '.mov', '.m4v', '.ogg'];
    public const AUDIO_EXT = ['.webm', '.ogg', '.m4a', '.mp3'];

    public const MAX_IMAGE = 10 * 1024 * 1024;
    public const MAX_VIDEO = 1024 * 1024 * 1024;
    public const MAX_AUDIO = 16 * 1024 * 1024;

    public static function root(string $folder = ''): string
    {
        return storage_path('app/uploads' . ($folder !== '' ? '/' . trim($folder, '/') : ''));
    }

    public static function ext(UploadedFile $f): string
    {
        return '.' . strtolower(pathinfo($f->getClientOriginalName(), PATHINFO_EXTENSION));
    }

    public static function detectKind(UploadedFile $f): ?string
    {
        $ext = self::ext($f);
        if (in_array($ext, self::AUDIO_EXT, true) && str_starts_with(strtolower((string)$f->getClientMimeType()), 'audio/')) return self::AUDIO;
        if (in_array($ext, self::IMAGE_EXT, true)) return self::IMAGE;
        if (in_array($ext, self::VIDEO_EXT, true)) return self::VIDEO;
        return null;
    }

    /** null when the file is fine, otherwise the (translated) error. */
    public static function error(?UploadedFile $f, string $kind, ?int $maxBytes = null): ?string
    {
        if (!$f || !$f->isValid()) return L::t('Fayl boşdur.');
        [$exts, $mime, $max, $label] = match ($kind) {
            self::IMAGE => [self::IMAGE_EXT, 'image/', self::MAX_IMAGE, L::t('Şəkil')],
            self::AUDIO => [self::AUDIO_EXT, 'audio/', self::MAX_AUDIO, L::t('Səs')],
            default => [self::VIDEO_EXT, 'video/', self::MAX_VIDEO, L::t('Video')],
        };
        if ($maxBytes) $max = $maxBytes;
        $ext = self::ext($f);
        if (!in_array($ext, $exts, true)) return L::t('{0} formatı düzgün deyil. İcazə verilən: {1}', $label, implode(', ', $exts));
        $ct = (string)$f->getClientMimeType();
        if ($ct === '' || !str_starts_with(strtolower($ct), $mime)) return L::t('{0} faylı seçin.', $label);
        if ($f->getSize() === 0) return L::t('Fayl boşdur.');
        if ($f->getSize() > $max) return L::t('{0} ölçüsü maksimum {1} MB ola bilər.', $label, intdiv($max, 1024 * 1024));
        if (!self::signatureMatches($f->getRealPath(), $ext)) return L::t('Fayl həqiqi {0} deyil və ya zədələnib.', mb_strtolower($label));
        return null;
    }

    public static function signatureMatches(string $path, string $ext): bool
    {
        $h = @file_get_contents($path, false, null, 0, 16);
        if ($h === false || strlen($h) < 12) return false;
        $b = fn (int $i) => ord($h[$i]);
        $at = fn (int $o, string $s) => substr($h, $o, strlen($s)) === $s;
        return match ($ext) {
            '.jpg', '.jpeg' => $b(0) === 0xFF && $b(1) === 0xD8 && $b(2) === 0xFF,
            '.png' => $b(0) === 0x89 && $at(1, 'PNG'),
            '.webp' => $at(0, 'RIFF') && $at(8, 'WEBP'),
            '.mp4', '.mov', '.m4v', '.m4a' => $at(4, 'ftyp') || $at(4, 'moov') || $at(4, 'mdat') || $at(4, 'wide') || $at(4, 'free') || $at(4, 'skip'),
            '.mp3' => $at(0, 'ID3') || ($b(0) === 0xFF && ($b(1) & 0xE0) === 0xE0),
            '.webm' => $b(0) === 0x1A && $b(1) === 0x45 && $b(2) === 0xDF && $b(3) === 0xA3,
            '.ogg' => $at(0, 'OggS'),
            default => false,
        };
    }

    /** Saves under uploads/<folder> with a random name; returns the file name. */
    public static function save(UploadedFile $f, string $folder, ?string $prefix = null): string
    {
        $dir = self::root($folder);
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $name = ($prefix ?? '') . Str::uuid()->getHex() . self::ext($f);
        $f->move($dir, $name);
        return $name;
    }

    public static function delete(?string $folder, ?string $name): void
    {
        if (!$name) return;
        $p = self::root($folder) . '/' . basename($name);
        if (is_file($p)) @unlink($p);
    }

    /** Deletes a file given as "/uploads/x/y.jpg" or "uploads/x/y.jpg". */
    public static function deleteUrl(?string $url): void
    {
        if (!$url) return;
        $rel = preg_replace('#^/?uploads/#', '', parse_url($url, PHP_URL_PATH) ?? '');
        if ($rel === '' || str_contains($rel, '..')) return;
        $p = self::root() . '/' . $rel;
        if (is_file($p)) @unlink($p);
    }
}
