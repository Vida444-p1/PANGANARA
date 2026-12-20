<?php

function loadDotEnvIfPresent(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . ".env";
    if (!is_file($envFile) || !is_readable($envFile)) {
        return;
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === "" || strpos($trimmed, "#") === 0 || strpos($trimmed, "=") === false) {
            continue;
        }
        [$key, $val] = explode("=", $trimmed, 2);
        $key = trim($key);
        $val = trim($val);
        if ($key === "" || getenv($key) !== false) {
            continue;
        }
        $val = trim($val, "\"'");
        putenv("{$key}={$val}");
    }
}

loadDotEnvIfPresent();

$isDockerEnv = getenv("DB_HOST") !== false && getenv("DB_HOST") !== "";

$host = $isDockerEnv ? getenv("DB_HOST") : "127.0.0.1";
$port = getenv("DB_PORT") ?: "3306";
$dbname = getenv("DB_NAME") ?: "panganara";
$username = $isDockerEnv ? (getenv("DB_USER") ?: "panganara") : (getenv("XAMPP_DB_USER") ?: "root");
$password = $isDockerEnv
    ? (getenv("DB_PASS") !== false ? getenv("DB_PASS") : "panganara_secret")
    : (getenv("XAMPP_DB_PASS") !== false ? getenv("XAMPP_DB_PASS") : "");

function dbFail(string $message): void
{
    if (strpos($_SERVER["REQUEST_URI"] ?? "", "/api/") !== false || strpos($_SERVER["REQUEST_URI"] ?? "", "cek-label-process.php") !== false) {
        header("Content-Type: application/json; charset=UTF-8");
        http_response_code(500);
        echo json_encode(["success" => false, "message" => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
    die($message);
}

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );
} catch (PDOException $e) {
    // Jika berjalan di XAMPP lokal dan database belum dibuat, buat otomatis beserta tabelnya
    if (!$isDockerEnv && (int) $e->getCode() === 1049) {
        try {
            $bootstrap = new PDO(
                "mysql:host=$host;port=$port;charset=utf8mb4",
                $username,
                $password
            );
            $bootstrap->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $initSqlPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . "database" . DIRECTORY_SEPARATOR . "init.sql";
            if (is_file($initSqlPath)) {
                $sql = file_get_contents($initSqlPath);
                if ($sql !== false) {
                    $bootstrap->exec($sql);
                }
            } else {
                $bootstrap->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            }
            $pdo = new PDO(
                "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
                $username,
                $password
            );
        } catch (PDOException $inner) {
            dbFail("Koneksi database gagal. Pastikan MySQL di XAMPP sudah berjalan.");
        }
    } else {
        dbFail("Koneksi database gagal.");
    }
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
