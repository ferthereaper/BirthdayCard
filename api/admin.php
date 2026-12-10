<?php
declare(strict_types=1);

require __DIR__ . '/../lib/db.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: private, no-store');

$adminKey = env('ADMIN_KEY');
$given    = (string) ($_GET['key'] ?? '');

if ($adminKey === null || !hash_equals($adminKey, $given)) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

try {
    $pdo = db();

    // /api/admin.php?key=...&photo=ID  -> returns the image itself
    if (isset($_GET['photo'])) {
        $stmt = $pdo->prepare("SELECT gambar_mime, encode(gambar, 'base64') AS b64 FROM input_ultah WHERE id = :id");
        $stmt->bindValue(':id', (int) $_GET['photo'], PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row || empty($row['b64'])) {
            http_response_code(404);
            echo 'No photo';
            exit;
        }
        $mime = in_array($row['gambar_mime'], ['image/jpeg', 'image/png', 'image/webp'], true)
            ? $row['gambar_mime']
            : 'application/octet-stream';
        header('Content-Type: ' . $mime);
        echo base64_decode(str_replace("\n", '', $row['b64']));
        exit;
    }

    $rows = $pdo->query(
        "SELECT id, teka_teki1, teka_teki2, teka_teki3, catatan, foto_dikirim, created_at, updated_at,
                (gambar IS NOT NULL) AS has_photo
           FROM input_ultah
          ORDER BY id DESC
          LIMIT 50"
    )->fetchAll();
} catch (Throwable $e) {
    error_log('admin.php: ' . $e->getMessage());
    http_response_code(500);
    echo 'Database error. Check the Vercel function logs.';
    exit;
}

function h(mixed $v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
}

header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Birthday card · responses</title>
  <style>
    body { font-family: system-ui, sans-serif; background: #faf3e0; color: #5c4d42; margin: 0; padding: 24px; }
    h1 { font-weight: 500; }
    table { border-collapse: collapse; width: 100%; background: #fff; }
    th, td { padding: 10px 12px; border-bottom: 1px solid #e6dfc8; text-align: left; vertical-align: top; }
    th { background: #f4c2c2; }
    img { max-width: 160px; border-radius: 8px; display: block; }
    .wrap { overflow-x: auto; }
  </style>
</head>
<body>
  <h1>Birthday card · responses</h1>
  <div class="wrap">
  <table>
    <tr>
      <th>#</th><th>Riddle 1</th><th>Riddle 2</th><th>Riddle 3</th><th>Note</th><th>Photo sent</th><th>Started</th><th>Last update</th>
    </tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['id']) ?></td>
        <td><?= h($r['teka_teki1']) ?></td>
        <td><?= h($r['teka_teki2']) ?></td>
        <td><?= h($r['teka_teki3']) ?></td>
        <td style="max-width:280px;white-space:pre-wrap"><?= h($r['catatan']) ?></td>
        <td>
          <?php if ($r['has_photo']): ?>
            <a href="?key=<?= urlencode($given) ?>&photo=<?= (int) $r['id'] ?>" target="_blank" rel="noopener">
              <img src="?key=<?= urlencode($given) ?>&photo=<?= (int) $r['id'] ?>" alt="Photo">
            </a>
          <?php else: ?>
            —
          <?php endif; ?>
        </td>
        <td><?= h($r['created_at']) ?></td>
        <td><?= h($r['updated_at']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
      <tr><td colspan="8">Nothing yet.</td></tr>
    <?php endif; ?>
  </table>
  </div>
</body>
</html>
