<?php

session_start();

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../pages/login.php");

    exit;
}

$email =
    trim($_POST["email"] ?? "");

$password =
    $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    header(
        "Location: ../pages/login.php?error=empty"
    );

    exit;
}

$stmt = $pdo->prepare(
    "SELECT *
     FROM users
     WHERE email = ?
     LIMIT 1"
);

$stmt->execute([
    $email
]);

$user = $stmt->fetch();

if (!$user) {
    header(
        "Location: ../pages/login.php?error=invalid"
    );

    exit;
}

if (!password_verify(
    $password,
    $user["password"]
)) {
    header(
        "Location: ../pages/login.php?error=invalid"
    );

    exit;
}

if ($user["email_verified_at"] === null) {
    header(
        "Location: ../pages/login.php?error=unverified"
    );

    exit;
}

session_regenerate_id(true);

$_SESSION["user_id"] =
    $user["id"];

$_SESSION["user_name"] =
    $user["name"];

$_SESSION["user_email"] =
    $user["email"];

header(
    "Location: ../pages/cek-label.php"
);

exit;
