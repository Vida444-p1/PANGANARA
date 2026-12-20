<?php

$dataRoot = "/data";
$method = $_SERVER["REQUEST_METHOD"] ?? "GET";
$uriPath = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH) ?: "/";
$uriPath = trim($uriPath, "/");

function sendJson(int $code, array $payload): void
{
    http_response_code($code);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($uriPath === "" && $method === "GET") {
    $buckets = array_values(array_filter(scandir($dataRoot) ?: [], function ($item) use ($dataRoot) {
        return $item !== "." && $item !== ".." && is_dir($dataRoot . "/" . $item);
    }));

    header("Content-Type: text/html; charset=UTF-8");
    echo "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><title>Panganara Storage</title>";
    echo "<style>body{font-family:system-ui,sans-serif;background:#f8f3e8;color:#24302b;padding:40px;max-width:800px;margin:auto;}";
    echo "h1{margin-top:0;} .card{background:#fffdf8;border:1px solid #ded6c8;border-radius:12px;padding:20px;margin-top:16px;}";
    echo "code{background:#efe7d6;padding:2px 6px;border-radius:4px;}</style></head><body>";
    echo "<h1>Panganara Object Storage</h1><p>Status: <strong>Online</strong></p>";
    foreach ($buckets as $bucket) {
        $bucketDir = $dataRoot . "/" . $bucket;
        $files = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($bucketDir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile()) {
                $rel = ltrim(str_replace($bucketDir, "", $file->getPathname()), "/");
                $files[] = $rel . " (" . $file->getSize() . " bytes)";
            }
        }
        echo "<div class='card'><h3>Bucket: <code>" . htmlspecialchars($bucket) . "</code> (" . count($files) . " objek)</h3><ul>";
        foreach (array_slice($files, 0, 50) as $f) {
            echo "<li><code>" . htmlspecialchars($f) . "</code></li>";
        }
        echo "</ul></div>";
    }
    if (!$buckets) {
        echo "<div class='card'>Belum ada bucket yang dibuat.</div>";
    }
    echo "</body></html>";
    exit;
}

$parts = explode("/", $uriPath, 2);
$bucket = preg_replace('/[^a-zA-Z0-9._-]/', "", $parts[0] ?? "");
$objectKey = $parts[1] ?? "";

if ($bucket === "") {
    sendJson(400, ["error" => "Bucket required"]);
}

// Prevent path traversal
$objectKey = str_replace(["..", "\\"], ["", "/"], $objectKey);
$objectKey = ltrim($objectKey, "/");
$bucketPath = $dataRoot . "/" . $bucket;

if ($objectKey === "") {
    if ($method === "HEAD") {
        http_response_code(is_dir($bucketPath) ? 200 : 404);
        exit;
    }
    if ($method === "PUT") {
        if (!is_dir($bucketPath)) {
            mkdir($bucketPath, 0775, true);
        }
        sendJson(200, ["ok" => true, "bucket" => $bucket]);
    }
    sendJson(405, ["error" => "Method not allowed"]);
}

$targetFile = $bucketPath . "/" . $objectKey;

if ($method === "PUT") {
    $dir = dirname($targetFile);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $body = file_get_contents("php://input");
    if (file_put_contents($targetFile, $body) === false) {
        sendJson(500, ["error" => "Failed to write object"]);
    }
    sendJson(200, ["ok" => true, "key" => $objectKey, "bytes" => strlen($body)]);
}

if ($method === "GET" || $method === "HEAD") {
    if (!is_file($targetFile)) {
        http_response_code(404);
        exit;
    }
    $ext = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
    $mime = $ext === "json" ? "application/json; charset=UTF-8" : (mime_content_type($targetFile) ?: "application/octet-stream");
    header("Content-Type: " . $mime);
    header("Content-Length: " . filesize($targetFile));
    if ($method === "GET") {
        readfile($targetFile);
    }
    exit;
}

if ($method === "DELETE") {
    if (is_file($targetFile)) {
        unlink($targetFile);
    }
    sendJson(200, ["ok" => true]);
}

sendJson(405, ["error" => "Method not allowed"]);
