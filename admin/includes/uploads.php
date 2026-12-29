<?php
/**
 * Bella Tavola - Safe image uploads for dishes
 * File: admin/includes/uploads.php
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/config.php';

const IMAGE_MIN_WIDTH     = 400;    // pixels
const IMAGE_MAX_DIMENSION = 6000;   // pixels (width or height)

/**
 * Validates and stores an uploaded dish photo.
 *
 * Returns:
 *   ['ok' => true,  'filename' => null,         'error' => '']   no file was chosen
 *   ['ok' => true,  'filename' => 'dish-x.jpg', 'error' => '']   saved
 *   ['ok' => false, 'filename' => null,         'error' => '...'] rejected
 */
function process_dish_image_upload(?array $file): array
{
    $fail = static fn(string $message): array => ['ok' => false, 'filename' => null, 'error' => $message];
    $maxMb = (string) round(MAX_UPLOAD_SIZE / 1048576, 1);

    if ($file === null || !isset($file['error'])) {
        return ['ok' => true, 'filename' => null, 'error' => ''];
    }

    switch ($file['error']) {
        case UPLOAD_ERR_NO_FILE:
            return ['ok' => true, 'filename' => null, 'error' => ''];
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return $fail('The image is too large. The maximum size is ' . $maxMb . ' MB.');
        default:
            return $fail('The image could not be uploaded. Please try again.');
    }

    $tmp = (string) ($file['tmp_name'] ?? '');

    // Must be a genuine HTTP upload, not a path someone made up
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return $fail('The image could not be uploaded. Please try again.');
    }

    if ((int) ($file['size'] ?? 0) > MAX_UPLOAD_SIZE) {
        return $fail('The image is too large. The maximum size is ' . $maxMb . ' MB.');
    }

    // Read the real content of the file (the file name and the browser's
    // reported type can both be faked, the content cannot)
    $info = @getimagesize($tmp);

    if ($info === false || !in_array($info['mime'], ALLOWED_IMAGE_TYPES, true)) {
        return $fail('Please upload a JPG, PNG or WebP image.');
    }

    // Second opinion on the type, when the extension is available
    if (class_exists('finfo')) {
        $detected = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);

        if ($detected !== $info['mime']) {
            return $fail('Please upload a JPG, PNG or WebP image.');
        }
    }

    [$width, $height] = $info;

    if ($width < IMAGE_MIN_WIDTH) {
        return $fail('The image is too small. It should be at least ' . IMAGE_MIN_WIDTH . ' pixels wide.');
    }
    if ($width > IMAGE_MAX_DIMENSION || $height > IMAGE_MAX_DIMENSION) {
        return $fail('The image dimensions are too large. Please resize it to under ' . IMAGE_MAX_DIMENSION . ' pixels.');
    }

    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $filename   = 'dish-' . bin2hex(random_bytes(8)) . '.' . $extensions[$info['mime']];

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        error_log('Upload folder could not be created: ' . UPLOAD_DIR);
        return $fail('The server could not store the image. Please contact the developer.');
    }

    if (!move_uploaded_file($tmp, UPLOAD_DIR . $filename)) {
        error_log('move_uploaded_file failed for ' . $filename);
        return $fail('The server could not store the image. Please contact the developer.');
    }

    @chmod(UPLOAD_DIR . $filename, 0644);

    return ['ok' => true, 'filename' => $filename, 'error' => ''];
}

/**
 * Deletes a photo that WE uploaded (names like dish-1a2b3c4d5e6f7a8b.jpg).
 * Photos that came with the site, such as margherita.jpg, are never touched.
 */
function delete_uploaded_dish_image(?string $filename): void
{
    if ($filename === null || $filename === '') {
        return;
    }

    $safe = basename($filename);

    if (preg_match('/^dish-[a-f0-9]{16}\.(jpg|png|webp)$/', $safe) !== 1) {
        return;
    }

    $path = UPLOAD_DIR . $safe;

    if (is_file($path)) {
        @unlink($path);
    }
}