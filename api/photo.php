<?php
declare(strict_types=1);

require __DIR__ . '/../lib/db.php';
require __DIR__ . '/../lib/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_out(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

$in    = read_json();
$id    = (int) ($in['id'] ?? 0);
$image = (string) ($in['image'] ?? '');

// Expect a data URL: data:image/jpeg;base64,xxxx
if (!preg_match('#^data:(image/(?:jpeg|png|webp));base64,(.+)$#s', $image, $m)) {
    json_out(['ok' => false, 'error' => 'invalid_image'], 400);
}

$binary = base64_decode($m[2], true);
if ($binary === false || $binary === '') {
    json_out(['ok' => false, 'error' => 'invalid_image'], 400);
}
if (strlen($binary) > MAX_PHOTO_BYTES) {
    json_out(['ok' => false, 'error' => 'too_large'], 413);
}

// Confirm the bytes really are an image and trust the detected type.
$info = @getimagesizefromstring($binary);
$allowed = ['image/jpeg', 'image/png', 'image/webp'];
if ($info === false || !in_array($info['mime'], $allowed, true)) {
    json_out(['ok' => false, 'error' => 'invalid_image'], 400);
}
$mime = $info['mime'];

try {
    $pdo = db();
    // Sent as hex and decoded by Postgres, so there is no driver quirk with binary parameters.
    $hex = bin2hex($binary);

    if ($id > 0) {
        $stmt = $pdo->prepare(
            "UPDATE input_ultah
                SET gambar = decode(:hex, 'hex'), gambar_mime = :mime, foto_dikirim = true, updated_at = now()
              WHERE id = :id"
        );
        $stmt->bindValue(':hex', $hex);
        $stmt->bindValue(':mime', $mime);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() === 0) {
            $id = 0;
        }
    }

    if ($id <= 0) {
        $stmt = $pdo->prepare(
            "INSERT INTO input_ultah (gambar, gambar_mime, foto_dikirim)
             VALUES (decode(:hex, 'hex'), :mime, true) RETURNING id"
        );
        $stmt->bindValue(':hex', $hex);
        $stmt->bindValue(':mime', $mime);
        $stmt->execute();
        $id = (int) $stmt->fetchColumn();
    }
} catch (Throwable $e) {
    error_log('photo.php: ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'server'], 500);
}

json_out(['ok' => true, 'id' => $id]);
