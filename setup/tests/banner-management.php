<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$scr = $root . DIRECTORY_SEPARATOR . 'scr';

function bannerTestAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$bannerDirectory = $scr . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'banners';
foreach (range(1, 5) as $number) {
    $path = $bannerDirectory . DIRECTORY_SEPARATOR . 'banner-' . $number . '.svg';
    $contents = file_get_contents($path);
    bannerTestAssert(is_string($contents) && strlen($contents) < 60 * 1024, 'Banner SVG is missing or too large.');
    bannerTestAssert(
        str_starts_with(trim($contents), '<svg')
            && stripos($contents, '<script') === false
            && preg_match('/\s(?:href|xlink:href)\s*=\s*["\'](?!#)/i', $contents) !== 1,
        'Banner SVG must be local, script-free and valid.'
    );
}
foreach (['home-fresh', 'home-trace', 'home-flash-sale', 'home-welcome'] as $name) {
    $path = $bannerDirectory . DIRECTORY_SEPARATOR . $name . '.svg';
    $contents = file_get_contents($path);
    bannerTestAssert(
        is_string($contents) && strlen($contents) < 60 * 1024
            && str_starts_with(trim($contents), '<svg')
            && stripos($contents, '<text') === false
            && stripos($contents, '<script') === false
            && preg_match('/\s(?:href|xlink:href)\s*=\s*["\'](?!#)/i', $contents) !== 1,
        'Homepage banner art must be local, text-free and script-free.'
    );
}

$controller = file_get_contents($scr . '/backend/Controllers/AdminContentController.php');
$imageUpload = file_get_contents($scr . '/backend/Core/ImageUploadService.php');
$routes = file_get_contents($scr . '/backend/routes.php');
$storefront = file_get_contents($scr . '/backend/Controllers/StorefrontController.php');
$home = file_get_contents($scr . '/frontend/views/client/home.php');
$adminView = file_get_contents($scr . '/frontend/views/admin/banners.php');
$helpers = file_get_contents($scr . '/backend/Helpers/helpers.php');
$script = file_get_contents($scr . '/js/home-banners.js');
$migration = file_get_contents($root . '/setup/database/migrations/20261102_banners_management.sql');
require_once $scr . '/backend/Helpers/helpers.php';
bannerTestAssert(
    is_safe_banner_link('')
        && is_safe_banner_link('/san-pham?sort=popular')
        && is_safe_banner_link('https://example.test/offers')
        && !is_safe_banner_link('javascript:alert(1)')
        && !is_safe_banner_link('//attacker.example/path')
        && !is_safe_banner_link('/\\attacker.example')
        && !is_safe_banner_link('http://example.test'),
    'Banner links must allow internal paths and HTTPS only.'
);
bannerTestAssert(
    is_string($controller)
        && str_contains($controller, 'ImageUploadService::store($_FILES[\'image\'] ?? null, \'banners\')')
        && str_contains($controller, 'is_safe_banner_link($linkUrl)')
        && str_contains($controller, 'deleteBannerImage')
        && is_string($imageUpload)
        && str_contains($imageUpload, '8 * 1024 * 1024')
        && str_contains($imageUpload, 'finfo')
        && str_contains($imageUpload, 'is_uploaded_file')
        && str_contains($imageUpload, 'move_uploaded_file')
        && str_contains($imageUpload, 'random_bytes(20)')
        && str_contains($imageUpload, "'image/jpeg'")
        && str_contains($imageUpload, "'image/png'")
        && str_contains($imageUpload, "'image/webp'")
        && !str_contains($imageUpload, 'image/svg+xml'),
    'Banner uploads must reuse the shared JPG, PNG and WebP validation and clean up replaced files.'
);
bannerTestAssert(
    is_string($routes)
        && str_contains($routes, "['permission:content.view']")
        && str_contains($routes, "['permission:content.manage', 'csrf']"),
    'Banner routes must protect viewing and writing with content permissions and CSRF.'
);
bannerTestAssert(
    is_string($controller)
        && str_contains($controller, 'ORDER BY sort_order, id')
        && str_contains($controller, "UPDATE banners SET status = CASE WHEN status = 'active'")
        && str_contains($controller, 'DELETE FROM banners WHERE id = :id')
        && is_string($storefront)
        && str_contains($storefront, "WHERE status = 'active'")
        && str_contains($storefront, 'ORDER BY sort_order, id'),
    'Homepage banners must reflect admin status, deletion and sort order.'
);
bannerTestAssert(
    is_string($home)
        && str_contains($home, 'data-home-banner-slider')
        && str_contains($home, 'loading="lazy"')
        && str_contains($home, '/img/banners/home-fresh.svg')
        && str_contains($home, 'data-interval="5000"')
        && str_contains($home, "asset(\$imageUrl !== '' ? \$imageUrl : \$bannerArtwork")
        && str_contains($home, 'if ($showButton)')
        && str_contains($home, 'is_safe_banner_link($buttonLink)')
        && str_contains($home, 'if (!$banners)')
        && str_contains($home, 'if (count($banners) > 1)')
        && !str_contains($home, 'array_slice($banners')
        && is_string($adminView)
        && str_contains($adminView, '1920 × 800 px')
        && str_contains($adminView, 'Để trống nhãn hoặc liên kết để ẩn nút.')
        && is_string($helpers)
        && str_contains($helpers, 'function is_safe_banner_link')
        && str_contains($home, 'region-card--with-cover')
        && is_string($script)
        && str_contains($script, 'pointerenter')
        && str_contains($script, 'prefers-reduced-motion')
        && str_contains($script, 'visibilitychange')
        && str_contains($script, 'touchstart'),
    'Homepage banner carousel must support lazy loading, pause, reduced motion, tab visibility and touch.'
);
bannerTestAssert(
    is_string($migration)
        && substr_count($migration, '/img/banners/banner-') === 10
        && str_contains($migration, 'WHERE NOT EXISTS'),
    'Banner migration must seed five local banners without overwriting existing data.'
);

echo "PASS banner assets, validation, permissions and carousel contracts\n";
