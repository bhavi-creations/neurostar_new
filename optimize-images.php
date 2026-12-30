<?php
/**
 * optimize-images.php
 * Run from the website's main folder:   php optimize-images.php
 * - Makes a small WebP copy next to every PNG and JPG in assets/img and admin/uploads/photos
 *   (cath-lab.png gets cath-lab.png.webp). The original pictures are not changed or deleted.
 * - Makes assets/img/favicon.png from the brain symbol in the logo.
 * - Runs only from the command line. It can be run again after new blog pictures are uploaded.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
if (!function_exists('imagewebp')) {
    fwrite(STDERR, "Turn on the PHP gd extension with WebP support, then run again.\n");
    exit(1);
}
$root = __DIR__;
$maxWidth = 1600;
$before = $after = $made = 0;
foreach (['assets/img', 'admin/uploads/photos'] as $dir) {
    if (!is_dir("$root/$dir")) {
        echo "Not found: $dir\n";
        continue;
    }
    $all = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS));
    foreach ($all as $f) {
        $path = $f->getPathname();
        if (!preg_match('/\.(png|jpe?g)$/i', $path) || basename($path) === 'favicon.png') {
            continue;
        }
        $copy = $path . '.webp';
        if (is_file($copy) && filemtime($copy) >= filemtime($path)) {
            continue;
        }
        $img = @imagecreatefromstring(file_get_contents($path));
        if (!$img) {
            echo "Skipped, not a readable picture: $path\n";
            continue;
        }
        imagepalettetotruecolor($img);
        if (imagesx($img) > $maxWidth) {
            $img = imagescale($img, $maxWidth);
        }
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagewebp($img, $copy, 80);
        clearstatcache();
        if (filesize($copy) >= filesize($path)) {
            unlink($copy);
            continue;
        }
        $before += filesize($path);
        $after += filesize($copy);
        $made++;
    }
}
printf("%d copies made. Before %d KB, after %d KB.\n", $made, $before / 1024, $after / 1024);

$logo = "$root/assets/img/111_11.png";
if (is_file($logo) && ($src = imagecreatefrompng($logo)) && imagesx($src) === 300) {
    imagepalettetotruecolor($src);
    $icon = imagecreatetruecolor(96, 96);
    imagealphablending($icon, false);
    imagesavealpha($icon, true);
    imagefill($icon, 0, 0, imagecolorallocatealpha($icon, 255, 255, 255, 127));
    imagecopyresampled($icon, $src, 0, 0, 11, 13, 96, 96, 62, 62);
    imagepng($icon, "$root/assets/img/favicon.png");
    echo "favicon.png made.\n";
} else {
    echo "Logo not found in the expected size. Make assets/img/favicon.png (96 x 96) from the brain symbol by hand.\n";
}
