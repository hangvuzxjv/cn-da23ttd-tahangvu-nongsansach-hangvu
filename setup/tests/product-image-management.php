<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function productImageAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$controller = new CatalogAdminController();
$controllerReflection = new ReflectionClass($controller);
$imageFileExists = $controllerReflection->getMethod('imageFileExists');
$imageFileExists->setAccessible(true);
$removeStoredImage = $controllerReflection->getMethod('removeStoredImage');
$removeStoredImage->setAccessible(true);
$storeUploadedFiles = $controllerReflection->getMethod('storeUploadedFiles');
$storeUploadedFiles->setAccessible(true);

productImageAssert(
    $imageFileExists->invoke($controller, '/public/images/no-image.svg') === true,
    'The shared missing-image asset should be recognized as an existing image.'
);
productImageAssert(
    $imageFileExists->invoke($controller, '/img/../index.php') === false,
    'Image existence checks must reject paths that escape the image directory.'
);
productImageAssert(
    $imageFileExists->invoke($controller, 'https://example.test/uploads/products/photo.jpg') === false,
    'Image existence checks should not treat an unverified remote URL as a local file.'
);

$outsideUpload = ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR
    . 'image-path-test-' . bin2hex(random_bytes(5)) . '.jpg';
$productImageDirectory = ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products';
$insideUpload = $productImageDirectory . DIRECTORY_SEPARATOR . bin2hex(random_bytes(20)) . '.jpg';
if (!is_dir(dirname($outsideUpload)) || !is_dir($productImageDirectory)) {
    throw new RuntimeException('Upload directories must exist to run product image cleanup tests.');
}
file_put_contents($outsideUpload, 'test');
file_put_contents($insideUpload, 'test');
try {
    if (!extension_loaded('gd') || !function_exists('imagecreatefromjpeg') || !function_exists('imagejpeg')) {
        ImageUploadService::resize($outsideUpload, 'image/jpeg', 'imagecreatefromjpeg');
        productImageAssert(file_get_contents($outsideUpload) === 'test', 'Without GD, the original image should remain untouched.');
    } else {
        $smallPath = tempnam(sys_get_temp_dir(), 'nss-small-image-');
        $largePath = tempnam(sys_get_temp_dir(), 'nss-large-image-');
        if ($smallPath === false || $largePath === false) {
            throw new RuntimeException('Unable to create temporary image test files.');
        }
        try {
            $smallImage = imagecreatetruecolor(800, 400);
            if ($smallImage === false || !imagejpeg($smallImage, $smallPath, 92)) {
                throw new RuntimeException('Unable to create the small JPEG test image.');
            }
            imagedestroy($smallImage);
            $smallHash = hash_file('sha256', $smallPath);
            ImageUploadService::resize($smallPath, 'image/jpeg', 'imagecreatefromjpeg');
            productImageAssert(hash_file('sha256', $smallPath) === $smallHash, 'Images within the display limit should not be recompressed.');

            $largeImage = imagecreatetruecolor(3200, 1600);
            if ($largeImage === false || !imagejpeg($largeImage, $largePath, 100)) {
                throw new RuntimeException('Unable to create the large JPEG test image.');
            }
            imagedestroy($largeImage);
            ImageUploadService::resize($largePath, 'image/jpeg', 'imagecreatefromjpeg');
            $largeDimensions = getimagesize($largePath);
            productImageAssert(
                is_array($largeDimensions)
                    && $largeDimensions[0] === 2560
                    && $largeDimensions[1] === 1280,
                'Oversized images should be reduced to the configured maximum without changing aspect ratio.'
            );
        } finally {
            if (is_file($smallPath)) {
                unlink($smallPath);
            }
            if (is_file($largePath)) {
                unlink($largePath);
            }
        }
    }
    $removeStoredImage->invoke($controller, '/uploads/products/../' . basename($outsideUpload));
    productImageAssert(is_file($outsideUpload), 'Cleanup must not delete files outside uploads/products.');
    $removeStoredImage->invoke($controller, '/uploads/products/' . basename($insideUpload));
    productImageAssert(!is_file($insideUpload), 'Cleanup should remove files inside uploads/products.');
} finally {
    if (is_file($outsideUpload)) {
        unlink($outsideUpload);
    }
    if (is_file($insideUpload)) {
        unlink($insideUpload);
    }
}

$previousImages = $_FILES['images'] ?? null;
$_FILES['images'] = [
    'name' => array_fill(0, 9, 'photo.jpg'),
    'tmp_name' => array_fill(0, 9, ''),
    'error' => array_fill(0, 9, UPLOAD_ERR_INI_SIZE),
    'size' => array_fill(0, 9, 0),
];
try {
    $storeUploadedFiles->invoke($controller, 0);
    throw new RuntimeException('The upload limit should reject more than 8 images.');
} catch (RuntimeException $exception) {
    productImageAssert(
        str_contains($exception->getMessage(), 'tối đa 8 ảnh'),
        'The upload limit should return a clear Vietnamese validation message.'
    );
} finally {
    if ($previousImages === null) {
        unset($_FILES['images']);
    } else {
        $_FILES['images'] = $previousImages;
    }
}

echo "PASS product image limits, safe paths, and shared fallback\n";
