<?php
declare(strict_types=1);

require __DIR__ . '/../lib/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_out(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

$in   = read_json();
$id   = (int) ($in['id'] ?? 0);
$note = trim((string) ($in['note'] ?? ''));

// Drop control characters but keep line breaks, then limit to 300 characters.
$clean = preg_replace('/[^\P{C}\n]+/u', '', $note);
$note  = cut_text(is_string($clean) ? $clean : $note, 300);

if ($note === '') {
    json_out(['ok' => false, 'error' => 'empty_note'], 400);
}

try {
    $pdo = db();

    if ($id > 0) {
        $stmt = $pdo->prepare('UPDATE input_ultah SET catatan = :n, updated_at = now() WHERE id = :id');
        $stmt->bindValue(':n', $note);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() === 0) {
            $id = 0;
        }
    }

    if ($id <= 0) {
        $stmt = $pdo->prepare('INSERT INTO input_ultah (catatan) VALUES (:n) RETURNING id');
        $stmt->bindValue(':n', $note);
        $stmt->execute();
        $id = (int) $stmt->fetchColumn();
    }
} catch (Throwable $e) {
    error_log('note.php: ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'server'], 500);
}

json_out(['ok' => true, 'id' => $id]);
