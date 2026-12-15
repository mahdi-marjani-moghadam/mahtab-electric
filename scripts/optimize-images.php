<?php

declare(strict_types=1);

/*
 * Optimizes every raster image under public/wp-content/uploads in place.
 *
 * CLI:
 *   php scripts/optimize-images.php [--dry-run] [--limit=N] [--offset=N] [--dir=PATH] [--backup-dir=PATH]
 *
 * Web: uploaded behind a tiny public wrapper that defines IMAGE_OPTIMIZER_TOKEN.
 * Open with ?token=... to see the summary, then ?token=...&run=1 to process in batches.
 */

const OPTIMIZER_MAX_DIMENSION = 1200;
const OPTIMIZER_BANNER_MAX_WIDTH = 1920;
const OPTIMIZER_JPEG_QUALITY = 82;
const OPTIMIZER_WEBP_QUALITY = 80;
const OPTIMIZER_PNG_COMPRESSION = 9;
const OPTIMIZER_MIN_SAVING_RATIO = 0.95;
const OPTIMIZER_MIN_FILE_BYTES = 2048;
const OPTIMIZER_WEB_BATCH_SIZE = 40;
const OPTIMIZER_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

/**
 * @param  array<int, string>  $argv
 * @return array{dry-run: bool, offset: int, limit: ?int, dir: ?string, backup-dir: ?string}
 */
function optimizerCliOptions(array $argv): array
{
    $options = [
        'dry-run' => false,
        'offset' => 0,
        'limit' => null,
        'dir' => null,
        'backup-dir' => null,
    ];

    foreach (array_slice($argv, 1) as $argument) {
        if ($argument === '--dry-run') {
            $options['dry-run'] = true;

            continue;
        }

        if ($argument === '--help' || $argument === '-h') {
            fwrite(STDOUT, "Usage: php scripts/optimize-images.php [--dry-run] [--offset=N] [--limit=N] [--dir=PATH] [--backup-dir=PATH]\n");
            exit(0);
        }

        if (preg_match('/^--(offset|limit)=(\d+)$/', $argument, $matches) === 1) {
            $options[$matches[1]] = (int) $matches[2];

            continue;
        }

        if (preg_match('/^--(dir|backup-dir)=(.+)$/', $argument, $matches) === 1) {
            $options[$matches[1]] = $matches[2];

            continue;
        }

        fwrite(STDERR, "Unknown option: {$argument}\n");
        exit(1);
    }

    return $options;
}

function optimizerGdAvailable(): bool
{
    return extension_loaded('gd') && function_exists('imagecreatetruecolor');
}

function optimizerUnsupportedFormatReason(string $extension): ?string
{
    return match ($extension) {
        'jpg', 'jpeg' => function_exists('imagecreatefromjpeg') && function_exists('imagejpeg') ? null : 'JPEG GD support missing',
        'png' => function_exists('imagecreatefrompng') && function_exists('imagepng') ? null : 'PNG GD support missing',
        'webp' => function_exists('imagecreatefromwebp') && function_exists('imagewebp') ? null : 'WebP GD support missing',
        default => 'Unsupported format',
    };
}

/**
 * @return array<int, string>
 */
function optimizerListImages(string $uploadsDir): array
{
    $uploadsDir = rtrim($uploadsDir, DIRECTORY_SEPARATOR);

    if (! is_dir($uploadsDir)) {
        return [];
    }

    $files = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($uploadsDir, FilesystemIterator::SKIP_DOTS),
    );

    foreach ($iterator as $file) {
        /** @var SplFileInfo $file */
        if (! $file->isFile() || $file->isLink()) {
            continue;
        }

        if (! in_array(strtolower($file->getExtension()), OPTIMIZER_IMAGE_EXTENSIONS, true)) {
            continue;
        }

        $files[] = $file->getPathname();
    }

    sort($files, SORT_STRING);

    return $files;
}

function optimizerFormatBytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2).' MB';
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1).' KB';
    }

    return $bytes.' B';
}

/**
 * @return array{0: int, 1: int}
 */
function optimizerTargetSize(int $width, int $height): array
{
    if ($height < 1 || $width < 1) {
        return [$width, $height];
    }

    $scale = $width / $height >= 3.0
        ? min(1.0, OPTIMIZER_BANNER_MAX_WIDTH / $width)
        : min(1.0, OPTIMIZER_MAX_DIMENSION / max($width, $height));

    if ($scale >= 1.0) {
        return [$width, $height];
    }

    return [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];
}

function optimizerPngHasAlpha(string $path): bool
{
    $handle = @fopen($path, 'rb');

    if ($handle === false) {
        return false;
    }

    $header = fread($handle, 26);
    fclose($handle);

    if (! is_string($header) || strlen($header) < 26) {
        return false;
    }

    $colorType = ord($header[25]);

    return $colorType === 4 || $colorType === 6;
}

function optimizerWebpIsAnimated(string $path): bool
{
    $handle = @fopen($path, 'rb');

    if ($handle === false) {
        return false;
    }

    $header = fread($handle, 64);
    fclose($handle);

    return is_string($header) && (str_contains($header, 'ANIM') || str_contains($header, 'ANMF'));
}

function optimizerApplyExifOrientation(GdImage $image, string $path): GdImage
{
    if (! function_exists('exif_read_data')) {
        return $image;
    }

    $exif = @exif_read_data($path);
    $orientation = (int) ($exif['Orientation'] ?? 1);

    switch ($orientation) {
        case 2:
            imageflip($image, IMG_FLIP_HORIZONTAL);
            break;
        case 3:
            $rotated = imagerotate($image, 180, 0);
            if ($rotated instanceof GdImage) {
                $image = $rotated;
            }
            break;
        case 4:
            imageflip($image, IMG_FLIP_VERTICAL);
            break;
        case 5:
            $rotated = imagerotate($image, -90, 0);
            if ($rotated instanceof GdImage) {
                imageflip($rotated, IMG_FLIP_HORIZONTAL);
                $image = $rotated;
            }
            break;
        case 6:
            $rotated = imagerotate($image, -90, 0);
            if ($rotated instanceof GdImage) {
                $image = $rotated;
            }
            break;
        case 7:
            $rotated = imagerotate($image, 90, 0);
            if ($rotated instanceof GdImage) {
                imageflip($rotated, IMG_FLIP_HORIZONTAL);
                $image = $rotated;
            }
            break;
        case 8:
            $rotated = imagerotate($image, 90, 0);
            if ($rotated instanceof GdImage) {
                $image = $rotated;
            }
            break;
    }

    return $image;
}

function optimizerLoadImage(string $path, string $extension): ?GdImage
{
    $image = match ($extension) {
        'jpg', 'jpeg' => @imagecreatefromjpeg($path),
        'png' => @imagecreatefrompng($path),
        'webp' => @imagecreatefromwebp($path),
        default => false,
    };

    if (! $image instanceof GdImage) {
        return null;
    }

    if ($extension === 'png' || $extension === 'webp') {
        imagealphablending($image, false);
        imagesavealpha($image, true);
    }

    if ($extension === 'jpg' || $extension === 'jpeg') {
        $image = optimizerApplyExifOrientation($image, $path);
    }

    return $image;
}

function optimizerResize(GdImage $source, int $width, int $height): GdImage
{
    $target = imagecreatetruecolor($width, $height);
    imagealphablending($target, false);
    imagesavealpha($target, true);
    imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
    imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

    return $target;
}

/**
 * @return array{path: string, status: string, reason: string, origSize: int, newSize: int, origDims: string, newDims: string, error: bool}
 */
function optimizerProcessImage(string $path, string $uploadsDir, string $backupRoot, bool $dryRun): array
{
    $uploadsDir = rtrim($uploadsDir, DIRECTORY_SEPARATOR);
    $relative = str_replace(DIRECTORY_SEPARATOR, '/', ltrim(substr($path, strlen($uploadsDir)), DIRECTORY_SEPARATOR));
    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $originalSize = (int) (@filesize($path) ?: 0);

    $result = [
        'path' => $relative,
        'status' => 'skipped',
        'reason' => '',
        'origSize' => $originalSize,
        'newSize' => $originalSize,
        'origDims' => '',
        'newDims' => '',
        'error' => false,
    ];

    if ($originalSize < OPTIMIZER_MIN_FILE_BYTES) {
        $result['reason'] = 'too small';

        return $result;
    }

    $unsupportedReason = optimizerUnsupportedFormatReason($extension);
    if ($unsupportedReason !== null) {
        $result['status'] = 'error';
        $result['reason'] = $unsupportedReason;
        $result['error'] = true;

        return $result;
    }

    $info = @getimagesize($path);
    if ($info === false || $info[0] < 1 || $info[1] < 1) {
        $result['status'] = 'error';
        $result['reason'] = 'invalid image';
        $result['error'] = true;

        return $result;
    }

    if ($extension === 'webp' && optimizerWebpIsAnimated($path)) {
        $result['reason'] = 'animated webp';

        return $result;
    }

    $source = optimizerLoadImage($path, $extension);
    if (! $source instanceof GdImage) {
        $result['status'] = 'error';
        $result['reason'] = 'could not decode';
        $result['error'] = true;

        return $result;
    }

    $sourceWidth = imagesx($source);
    $sourceHeight = imagesy($source);
    $result['origDims'] = "{$sourceWidth}x{$sourceHeight}";

    $hasAlpha = false;
    if ($extension === 'png') {
        $hasAlpha = optimizerPngHasAlpha($path) || imagecolortransparent($source) >= 0;
    } elseif ($extension === 'webp') {
        $hasAlpha = true;
    }

    [$targetWidth, $targetHeight] = optimizerTargetSize($sourceWidth, $sourceHeight);
    $resized = $targetWidth !== $sourceWidth || $targetHeight !== $sourceHeight;

    if ($resized) {
        $source = optimizerResize($source, $targetWidth, $targetHeight);
    }

    $result['newDims'] = imagesx($source).'x'.imagesy($source);
    $temporaryPath = $path.'.opt-'.getmypid().'-'.bin2hex(random_bytes(4)).'.tmp';
    $written = false;

    if ($extension === 'jpg' || $extension === 'jpeg') {
        imageinterlace($source, true);
        $written = @imagejpeg($source, $temporaryPath, OPTIMIZER_JPEG_QUALITY);
    } elseif ($extension === 'webp') {
        imagealphablending($source, false);
        imagesavealpha($source, true);
        $written = @imagewebp($source, $temporaryPath, OPTIMIZER_WEBP_QUALITY);
    } elseif ($extension === 'png') {
        if (($resized || imageistruecolor($source)) && ! $hasAlpha) {
            imagetruecolortopalette($source, true, 256);
        } else {
            imagealphablending($source, false);
            imagesavealpha($source, true);
        }

        $written = @imagepng($source, $temporaryPath, OPTIMIZER_PNG_COMPRESSION);
    }

    if (! $written || ! is_file($temporaryPath)) {
        @unlink($temporaryPath);
        $result['status'] = 'error';
        $result['reason'] = 'encode failed';
        $result['error'] = true;

        return $result;
    }

    clearstatcache(true, $temporaryPath);
    $newSize = (int) filesize($temporaryPath);
    $result['newSize'] = $newSize;

    $isSmallEnough = $resized
        ? $newSize < $originalSize
        : $newSize < (int) floor($originalSize * OPTIMIZER_MIN_SAVING_RATIO);

    if (! $isSmallEnough) {
        @unlink($temporaryPath);
        $result['reason'] = 'not smaller';

        return $result;
    }

    if ($dryRun) {
        @unlink($temporaryPath);
        $result['status'] = 'would optimize';

        return $result;
    }

    $backupPath = rtrim($backupRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if (! is_file($backupPath)) {
        $backupDirectory = dirname($backupPath);
        if (! is_dir($backupDirectory) && ! @mkdir($backupDirectory, 0755, true) && ! is_dir($backupDirectory)) {
            @unlink($temporaryPath);
            $result['status'] = 'error';
            $result['reason'] = 'could not create backup directory';
            $result['error'] = true;

            return $result;
        }

        if (! @copy($path, $backupPath)) {
            @unlink($temporaryPath);
            $result['status'] = 'error';
            $result['reason'] = 'backup failed';
            $result['error'] = true;

            return $result;
        }
    }

    $permissions = @fileperms($path);
    if (! @rename($temporaryPath, $path)) {
        @unlink($temporaryPath);
        $result['status'] = 'error';
        $result['reason'] = 'replace failed';
        $result['error'] = true;

        return $result;
    }

    if ($permissions !== false) {
        @chmod($path, $permissions & 0777);
    }

    clearstatcache(true, $path);
    $result['status'] = 'optimized';

    return $result;
}

/**
 * @return array{files: int, before: int, after: int, saved: int}
 */
function optimizerBackupSummary(string $backupRoot, string $uploadsDir): array
{
    $summary = ['files' => 0, 'before' => 0, 'after' => 0, 'saved' => 0];

    if (! is_dir($backupRoot)) {
        return $summary;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($backupRoot, FilesystemIterator::SKIP_DOTS),
    );

    foreach ($iterator as $file) {
        /** @var SplFileInfo $file */
        if (! $file->isFile() || $file->isLink()) {
            continue;
        }

        $relative = ltrim(substr($file->getPathname(), strlen(rtrim($backupRoot, DIRECTORY_SEPARATOR))), DIRECTORY_SEPARATOR);
        $currentPath = rtrim($uploadsDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$relative;
        if (! is_file($currentPath)) {
            continue;
        }

        $before = (int) $file->getSize();
        $after = (int) (@filesize($currentPath) ?: 0);
        $summary['files']++;
        $summary['before'] += $before;
        $summary['after'] += $after;
    }

    $summary['saved'] = max(0, $summary['before'] - $summary['after']);

    return $summary;
}

function optimizerEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$isCli = PHP_SAPI === 'cli';
$options = $isCli
    ? optimizerCliOptions($argv)
    : ['dry-run' => false, 'offset' => max(0, (int) ($_GET['offset'] ?? 0)), 'limit' => OPTIMIZER_WEB_BATCH_SIZE, 'dir' => null, 'backup-dir' => null];

$token = '';
if (! $isCli) {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    header('X-Robots-Tag: noindex, nofollow');

    $expectedToken = defined('IMAGE_OPTIMIZER_TOKEN') ? (string) IMAGE_OPTIMIZER_TOKEN : '';
    $token = isset($_GET['token']) ? (string) $_GET['token'] : '';

    if ($expectedToken === '' || ! hash_equals($expectedToken, $token)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

@ini_set('memory_limit', '512M');
@set_time_limit(0);

$projectRoot = dirname(__DIR__);
$uploadsDir = $options['dir'] ?? $projectRoot.'/public/wp-content/uploads';
$backupRoot = $options['backup-dir'] ?? $projectRoot.'/storage/app/image-backups/uploads';
$runNow = $isCli || (($_GET['run'] ?? '') === '1');

if (! optimizerGdAvailable()) {
    $message = 'PHP GD extension is required.';
    if ($isCli) {
        fwrite(STDERR, $message."\n");
        exit(1);
    }

    http_response_code(500);
    exit('<p>'.optimizerEscape($message).'</p>');
}

$allFiles = optimizerListImages($uploadsDir);
$totalFiles = count($allFiles);
$totalBytes = 0;
foreach ($allFiles as $filePath) {
    $totalBytes += (int) (@filesize($filePath) ?: 0);
}
$formats = [
    'JPEG' => function_exists('imagecreatefromjpeg') && function_exists('imagejpeg'),
    'PNG' => function_exists('imagecreatefrompng') && function_exists('imagepng'),
    'WebP' => function_exists('imagecreatefromwebp') && function_exists('imagewebp'),
];

if (! $runNow) {
    $startUrl = '?'.http_build_query(['token' => $token, 'run' => 1, 'offset' => 0, 'limit' => OPTIMIZER_WEB_BATCH_SIZE]);
    $backupSummary = optimizerBackupSummary($backupRoot, $uploadsDir);
    ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>بهینه‌سازی تصاویر</title>
    <style>
        body { font-family: Tahoma, sans-serif; background: #f0f5fa; color: #131c34; margin: 0; padding: 24px; line-height: 1.9; }
        .box { max-width: 760px; margin: 0 auto; background: #fff; border: 1px solid #dbe3ec; border-radius: 16px; padding: 24px; }
        a.button { display: inline-block; background: #131c34; color: #fff; text-decoration: none; padding: 10px 22px; border-radius: 10px; margin-top: 12px; }
        code { direction: ltr; display: inline-block; background: #eef2f7; padding: 1px 6px; border-radius: 5px; }
        ul { padding-right: 20px; }
    </style>
</head>
<body>
<div class="box">
    <h1>بهینه‌سازی تصاویر آپلودها</h1>
    <ul>
        <li>تعداد تصاویر قابل بررسی: <strong><?= optimizerEscape($totalFiles) ?></strong></li>
        <li>حجم فعلی: <strong><?= optimizerEscape(optimizerFormatBytes($totalBytes)) ?></strong></li>
        <li>فرمت‌های فعال GD: <?= optimizerEscape(implode('، ', array_keys(array_filter($formats)))) ?></li>
        <li>حداکثر بعد تصاویر معمولی: <?= optimizerEscape(OPTIMIZER_MAX_DIMENSION) ?>px — بنرهای عریض تا <?= optimizerEscape(OPTIMIZER_BANNER_MAX_WIDTH) ?>px</li>
        <li>کیفیت JPEG: <?= optimizerEscape(OPTIMIZER_JPEG_QUALITY) ?> — کیفیت WebP: <?= optimizerEscape(OPTIMIZER_WEBP_QUALITY) ?></li>
    </ul>
    <p>فایل‌های اصلی قبل از تغییر در <code>storage/app/image-backups/uploads</code> نگهداری می‌شوند. مسیر و نام فایل‌ها تغییری نمی‌کند و فقط در صورت کاهش حجم، فایل جایگزین می‌شود.</p>
    <p>پردازش به صورت دسته‌ای (هر دسته <?= optimizerEscape(OPTIMIZER_WEB_BATCH_SIZE) ?> فایل) انجام می‌شود تا محدودیت زمان اجرای هاست مشکلی ایجاد نکند.</p>
    <?php if ($backupSummary['files'] > 0) { ?>
        <p>بهینه‌سازی قبلی: <?= optimizerEscape($backupSummary['files']) ?> فایل — از <?= optimizerEscape(optimizerFormatBytes($backupSummary['before'])) ?> به <?= optimizerEscape(optimizerFormatBytes($backupSummary['after'])) ?> (صرفه‌جویی <?= optimizerEscape(optimizerFormatBytes($backupSummary['saved'])) ?>)</p>
    <?php } ?>
    <a class="button" href="<?= optimizerEscape($startUrl) ?>" rel="nofollow">شروع بهینه‌سازی</a>
</div>
</body>
</html>
    <?php
    exit;
}

$limit = $isCli ? ($options['limit'] ?? $totalFiles) : OPTIMIZER_WEB_BATCH_SIZE;
if ($limit < 1) {
    $limit = $totalFiles;
}

$offset = $isCli ? max(0, $options['offset']) : max(0, (int) ($_GET['offset'] ?? 0));
$batch = array_slice($allFiles, $offset, $limit);
$dryRun = (bool) $options['dry-run'];

$results = [];
$totals = ['processed' => 0, 'optimized' => 0, 'skipped' => 0, 'errors' => 0, 'saved' => 0, 'orig' => 0, 'new' => 0];

foreach ($batch as $filePath) {
    $result = optimizerProcessImage($filePath, $uploadsDir, $backupRoot, $dryRun);
    $results[] = $result;
    $totals['processed']++;
    $totals['orig'] += $result['origSize'];
    $totals['new'] += $result['newSize'];

    if ($result['error']) {
        $totals['errors']++;
    } elseif ($result['status'] === 'optimized' || $result['status'] === 'would optimize') {
        $totals['optimized']++;
        $totals['saved'] += max(0, $result['origSize'] - $result['newSize']);
    } else {
        $totals['skipped']++;
    }
}

if ($isCli) {
    foreach ($results as $result) {
        if ($result['error']) {
            fwrite(STDERR, "[error] {$result['path']}: {$result['reason']}\n");
        } elseif ($result['status'] === 'optimized' || $result['status'] === 'would optimize') {
            $verb = $dryRun ? 'would optimize' : 'optimized';
            fwrite(STDOUT, sprintf(
                "[%s] %s | %s -> %s (%s -> %s)\n",
                $verb,
                $result['path'],
                optimizerFormatBytes($result['origSize']),
                optimizerFormatBytes($result['newSize']),
                $result['origDims'],
                $result['newDims'],
            ));
        }
    }

    fwrite(STDOUT, sprintf(
        "Done: %d processed, %d optimized, %d skipped, %d errors | %s -> %s (saved %s)%s\n",
        $totals['processed'],
        $totals['optimized'],
        $totals['skipped'],
        $totals['errors'],
        optimizerFormatBytes($totals['orig']),
        optimizerFormatBytes($totals['new']),
        optimizerFormatBytes($totals['saved']),
        $dryRun ? ' [dry-run]' : '',
    ));

    exit($totals['errors'] > 0 ? 1 : 0);
}

$nextOffset = $offset + count($batch);
$hasNext = $nextOffset < $totalFiles;
$nextUrl = '?'.http_build_query(['token' => $token, 'run' => 1, 'offset' => $nextOffset, 'limit' => OPTIMIZER_WEB_BATCH_SIZE]);
$backupSummary = optimizerBackupSummary($backupRoot, $uploadsDir);
$changedResults = array_values(array_filter(
    $results,
    fn (array $result): bool => $result['status'] === 'optimized' || $result['status'] === 'would optimize' || $result['error'],
));
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if ($hasNext) { ?>
        <meta http-equiv="refresh" content="2;url=<?= optimizerEscape($nextUrl) ?>">
    <?php } ?>
    <title>بهینه‌سازی تصاویر</title>
    <style>
        body { font-family: Tahoma, sans-serif; background: #f0f5fa; color: #131c34; margin: 0; padding: 24px; line-height: 1.8; }
        .box { max-width: 1100px; margin: 0 auto; background: #fff; border: 1px solid #dbe3ec; border-radius: 16px; padding: 24px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 13px; }
        th, td { border-bottom: 1px solid #e5ebf1; padding: 7px 8px; text-align: right; vertical-align: top; }
        th { background: #f5f8fb; }
        td.path { direction: ltr; text-align: left; word-break: break-all; }
        .ok { color: #166534; }
        .err { color: #b91c1c; }
        a.button { display: inline-block; background: #131c34; color: #fff; text-decoration: none; padding: 10px 22px; border-radius: 10px; margin-top: 12px; }
    </style>
</head>
<body>
<div class="box">
    <h1><?= $hasNext ? 'در حال بهینه‌سازی...' : 'بهینه‌سازی تصاویر تمام شد' ?></h1>
    <p>
        دسته <?= optimizerEscape($offset + 1) ?> تا <?= optimizerEscape(min($nextOffset, $totalFiles)) ?> از <?= optimizerEscape($totalFiles) ?> فایل —
        پردازش‌شده: <strong><?= optimizerEscape($totals['processed']) ?></strong> —
        بهینه‌شده: <strong class="ok"><?= optimizerEscape($totals['optimized']) ?></strong> —
        بدون تغییر: <?= optimizerEscape($totals['skipped']) ?> —
        خطا: <strong class="<?= $totals['errors'] > 0 ? 'err' : '' ?>"><?= optimizerEscape($totals['errors']) ?></strong>
    </p>
    <p>صرفه‌جویی این دسته: <strong class="ok"><?= optimizerEscape(optimizerFormatBytes($totals['saved'])) ?></strong> (<?= optimizerEscape(optimizerFormatBytes($totals['orig'])) ?> به <?= optimizerEscape(optimizerFormatBytes($totals['new'])) ?>)</p>

    <?php if ($backupSummary['files'] > 0) { ?>
        <p>مجموع صرفه‌جویی ثبت‌شده از ابتدا: <strong class="ok"><?= optimizerEscape(optimizerFormatBytes($backupSummary['saved'])) ?></strong> روی <?= optimizerEscape($backupSummary['files']) ?> فایل (<?= optimizerEscape(optimizerFormatBytes($backupSummary['before'])) ?> به <?= optimizerEscape(optimizerFormatBytes($backupSummary['after'])) ?>)</p>
    <?php } ?>

    <?php if ($changedResults !== []) { ?>
        <table>
            <thead>
            <tr>
                <th>فایل</th>
                <th>وضعیت</th>
                <th>حجم قبل</th>
                <th>حجم بعد</th>
                <th>ابعاد قبل</th>
                <th>ابعاد بعد</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($changedResults as $result) { ?>
                <tr>
                    <td class="path"><?= optimizerEscape($result['path']) ?></td>
                    <td class="<?= $result['error'] ? 'err' : 'ok' ?>"><?= optimizerEscape($result['error'] ? 'خطا: '.$result['reason'] : ($result['status'] === 'would optimize' ? 'آماده بهینه‌سازی' : 'بهینه شد')) ?></td>
                    <td><?= optimizerEscape(optimizerFormatBytes($result['origSize'])) ?></td>
                    <td><?= optimizerEscape(optimizerFormatBytes($result['newSize'])) ?></td>
                    <td dir="ltr"><?= optimizerEscape($result['origDims']) ?></td>
                    <td dir="ltr"><?= optimizerEscape($result['newDims']) ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    <?php } ?>

    <?php if ($hasNext) { ?>
        <p>صفحه بعدی به‌صورت خودکار باز می‌شود؛ اگر نشد روی دکمه زیر بزنید.</p>
        <a class="button" href="<?= optimizerEscape($nextUrl) ?>" rel="nofollow">ادامه</a>
    <?php } else { ?>
        <p>همه تصاویر بررسی شدند. فایل‌های اصلی در <code>storage/app/image-backups/uploads</code> نگهداری می‌شوند. این صفحه را ببندید و فایل اجرایی موقت را از سرور حذف کنید.</p>
    <?php } ?>
</div>
</body>
</html>
