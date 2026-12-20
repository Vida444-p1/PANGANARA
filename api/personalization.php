<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

function respond(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION["user_id"])) {
    respond(["success" => false, "message" => "Sesi login sudah berakhir."], 401);
}

require_once "../config/database.php";
require_once "../config/profile.php";

$userId = (int) $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    respond(["success" => true, "profile" => loadUserProfile($pdo, $userId)]);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(["success" => false, "message" => "Method tidak diizinkan."], 405);
}

$input = json_decode(file_get_contents("php://input"), true);

if (!is_array($input)) {
    respond(["success" => false, "message" => "Data tidak valid."], 400);
}

try {
    $profile = saveUserProfile($pdo, $userId, $input);
} catch (PDOException $e) {
    respond([
        "success" => false,
        "message" => "Personalisasi belum dapat disimpan. Pastikan tabel user_profiles sudah dibuat (database/personalization.sql)."
    ], 500);
}

respond(["success" => true, "profile" => $profile]);
