<?php
declare(strict_types=1);

/**
 * Reads an environment variable (Vercel > Project Settings > Environment Variables).
 */
function env(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
    }
    return ($value === null || $value === '') ? $default : (string) $value;
}

/**
 * One PDO connection per request, to Supabase Postgres.
 * The password is NEVER stored in code: set DB_PASSWORD in Vercel.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;sslmode=require',
        env('DB_HOST', 'aws-0-ap-south-1.pooler.supabase.com'),
        env('DB_PORT', '5432'),
        env('DB_NAME', 'postgres')
    );

    $pdo = new PDO(
        $dsn,
        env('DB_USER', 'postgres.tgvrtslypkscehvkacwp'),
        env('DB_PASSWORD', ''),
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 8,
        ]
    );

    return $pdo;
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Reads and decodes a JSON request body.
 */
function read_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/**
 * Cuts text to at most $max characters (works with or without mbstring).
 */
function cut_text(string $text, int $max): string
{
    return function_exists('mb_substr') ? mb_substr($text, 0, $max, 'UTF-8') : substr($text, 0, $max);
}
