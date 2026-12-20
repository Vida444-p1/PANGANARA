<?php

function storageConfig(): array
{
    $endpoint = getenv("STORAGE_ENDPOINT");
    return [
        "mode" => ($endpoint !== false && trim($endpoint) !== "") ? "http" : "local",
        "endpoint" => rtrim($endpoint ?: "", "/"),
        "bucket" => getenv("STORAGE_BUCKET") ?: "panganara",
        "access_key" => getenv("STORAGE_ACCESS_KEY") ?: "",
        "secret_key" => getenv("STORAGE_SECRET_KEY") ?: "",
        "region" => getenv("STORAGE_REGION") ?: "us-east-1",
        "local_root" => dirname(__DIR__) . DIRECTORY_SEPARATOR . "storage" . DIRECTORY_SEPARATOR . "data"
    ];
}

function storageReady(): bool
{
    $cfg = storageConfig();
    if ($cfg["mode"] === "local") {
        return true;
    }
    return $cfg["endpoint"] !== "" && $cfg["access_key"] !== "" && $cfg["secret_key"] !== "";
}

function storageLocalPath(string $objectKey): string
{
    $cfg = storageConfig();
    $cleanKey = str_replace(["..", "\\"], ["", "/"], $objectKey);
    $cleanKey = ltrim($cleanKey, "/");
    return $cfg["local_root"] . DIRECTORY_SEPARATOR . $cfg["bucket"] . DIRECTORY_SEPARATOR . str_replace("/", DIRECTORY_SEPARATOR, $cleanKey);
}

function storageRequest(string $method, string $path, string $body = "", string $contentType = ""): array
{
    $cfg = storageConfig();
    if ($cfg["mode"] !== "http" || !storageReady()) {
        return ["ok" => false, "status" => 0, "body" => ""];
    }

    $parsed = parse_url($cfg["endpoint"]);
    $host = ($parsed["host"] ?? "storage") . (isset($parsed["port"]) ? ":" . $parsed["port"] : "");
    $amzDate = gmdate("Ymd\THis\Z");
    $dateStamp = gmdate("Ymd");
    $payloadHash = hash("sha256", $body);

    $canonicalUri = "/" . ltrim($path, "/");
    $headersToSign = [
        "host" => $host,
        "x-amz-content-sha256" => $payloadHash,
        "x-amz-date" => $amzDate
    ];

    if ($contentType !== "") {
        $headersToSign["content-type"] = $contentType;
    }

    ksort($headersToSign);
    $canonicalHeaders = "";
    $signedHeadersList = [];
    foreach ($headersToSign as $k => $v) {
        $canonicalHeaders .= $k . ":" . trim($v) . "\n";
        $signedHeadersList[] = $k;
    }
    $signedHeaders = implode(";", $signedHeadersList);

    $canonicalRequest = implode("\n", [
        $method,
        $canonicalUri,
        "",
        $canonicalHeaders,
        $signedHeaders,
        $payloadHash
    ]);

    $credentialScope = "{$dateStamp}/{$cfg['region']}/s3/aws4_request";
    $stringToSign = implode("\n", [
        "AWS4-HMAC-SHA256",
        $amzDate,
        $credentialScope,
        hash("sha256", $canonicalRequest)
    ]);

    $kDate = hash_hmac("sha256", $dateStamp, "AWS4" . $cfg["secret_key"], true);
    $kRegion = hash_hmac("sha256", $cfg["region"], $kDate, true);
    $kService = hash_hmac("sha256", "s3", $kRegion, true);
    $kSigning = hash_hmac("sha256", "aws4_request", $kService, true);
    $signature = hash_hmac("sha256", $stringToSign, $kSigning);

    $authorization = "AWS4-HMAC-SHA256 Credential={$cfg['access_key']}/{$credentialScope}, SignedHeaders={$signedHeaders}, Signature={$signature}";

    $curlHeaders = [
        "Host: {$host}",
        "x-amz-content-sha256: {$payloadHash}",
        "x-amz-date: {$amzDate}",
        "Authorization: {$authorization}"
    ];

    if ($contentType !== "") {
        $curlHeaders[] = "Content-Type: {$contentType}";
    }

    $ch = curl_init($cfg["endpoint"] . $canonicalUri);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $curlHeaders,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 3
    ]);

    if ($method === "PUT" || $method === "POST") {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $responseBody = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        "ok" => $responseBody !== false && $status >= 200 && $status < 300,
        "status" => $status,
        "body" => $responseBody === false ? "" : $responseBody
    ];
}

function storageEnsureBucket(): bool
{
    $cfg = storageConfig();
    if ($cfg["mode"] === "local") {
        $bucketDir = $cfg["local_root"] . DIRECTORY_SEPARATOR . $cfg["bucket"];
        return is_dir($bucketDir) || mkdir($bucketDir, 0775, true);
    }

    $head = storageRequest("HEAD", "/" . $cfg["bucket"]);
    if ($head["ok"]) {
        return true;
    }

    $create = storageRequest("PUT", "/" . $cfg["bucket"]);
    return $create["ok"] || $create["status"] === 409;
}

function storagePutObject(string $objectKey, string $content, string $contentType = "application/json"): bool
{
    $cfg = storageConfig();
    if ($cfg["mode"] === "local") {
        $target = storageLocalPath($objectKey);
        $dir = dirname($target);
        if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
            return false;
        }
        return file_put_contents($target, $content) !== false;
    }

    if (!storageReady() || !storageEnsureBucket()) {
        return false;
    }

    $key = ltrim($objectKey, "/");
    $res = storageRequest("PUT", "/{$cfg['bucket']}/{$key}", $content, $contentType);
    return $res["ok"];
}

function storageGetObject(string $objectKey): ?string
{
    $cfg = storageConfig();
    if ($cfg["mode"] === "local") {
        $target = storageLocalPath($objectKey);
        if (!is_file($target)) {
            return null;
        }
        $content = file_get_contents($target);
        return $content === false ? null : $content;
    }

    if (!storageReady()) {
        return null;
    }

    $key = ltrim($objectKey, "/");
    $res = storageRequest("GET", "/{$cfg['bucket']}/{$key}");
    return $res["ok"] ? $res["body"] : null;
}
