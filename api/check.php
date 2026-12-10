<?php
declare(strict_types=1);

require __DIR__ . '/../lib/db.php';
require __DIR__ . '/../lib/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_out(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

$in     = read_json();
$step   = (int) ($in['step'] ?? 0);
$answer = trim((string) ($in['answer'] ?? ''));
$id     = (int) ($in['id'] ?? 0);

if (!in_array($step, [1, 2, 3], true) || $answer === '') {
    json_out(['ok' => false, 'error' => 'bad_request'], 400);
}

// Column names come from this whitelist only, never from user input.
$columns = [1 => 'teka_teki1', 2 => 'teka_teki2', 3 => 'teka_teki3'];
$maxLen  = [1 => 50, 2 => 50, 3 => 1];

$column  = $columns[$step];
$stored  = cut_text($answer, $maxLen[$step]);
$correct = is_correct($step, $answer);
$saved   = true;

try {
    $pdo = db();

    // Riddle 3 allows ONE guess only: if this row already has a guess, don't overwrite it.
    if ($step === 3 && $id > 0) {
        $stmt = $pdo->prepare('SELECT teka_teki3 FROM input_ultah WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $previous = $stmt->fetchColumn();
        if ($previous !== false && $previous !== null && $previous !== '') {
            json_out([
                'ok' => true, 'correct' => is_correct(3, (string) $previous),
                'id' => $id, 'saved' => true, 'locked' => true,
            ]);
        }
    }

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE input_ultah SET {$column} = :v, updated_at = now() WHERE id = :id");
        $stmt->bindValue(':v', $stored);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() === 0) {
            $id = 0; // unknown id: start a fresh row below
        }
    }

    if ($id <= 0) {
        $stmt = $pdo->prepare("INSERT INTO input_ultah ({$column}) VALUES (:v) RETURNING id");
        $stmt->bindValue(':v', $stored);
        $stmt->execute();
        $id = (int) $stmt->fetchColumn();
    }
} catch (Throwable $e) {
    // Never block the game because of a database hiccup.
    error_log('check.php: ' . $e->getMessage());
    $saved = false;
}

json_out(['ok' => true, 'correct' => $correct, 'id' => $id, 'saved' => $saved]);
