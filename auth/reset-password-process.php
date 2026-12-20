<?php

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../pages/login.php");

    exit;
}

$token =
    trim($_POST["token"] ?? "");

$password =
    $_POST["password"] ?? "";

$passwordConfirmation =
    $_POST["password_confirmation"] ?? "";

if ($token === "") {
    die("Token reset password tidak ditemukan.");
}

if ($password === "") {
    die("Password wajib diisi.");
}

if (strlen($password) < 8) {
    die(
        "Password harus memiliki minimal 8 karakter."
    );
}

if ($password !== $passwordConfirmation) {
    die(
        "Konfirmasi password tidak cocok."
    );
}

$stmt = $pdo->prepare(
    "SELECT id
     FROM users
     WHERE reset_token = ?
     AND reset_expires_at > UTC_TIMESTAMP()
     LIMIT 1"
);

$stmt->execute([
    $token
]);

$user = $stmt->fetch();

if (!$user) {
    die(
        "Token reset password sudah kadaluarsa " .
        "atau tidak valid."
    );
}

$hashedPassword =
    password_hash(
        $password,
        PASSWORD_DEFAULT
    );

$stmt = $pdo->prepare(
    "UPDATE users
     SET password = ?,
         reset_token = NULL,
         reset_expires_at = NULL,
         updated_at = NOW()
     WHERE id = ?"
);

$stmt->execute([
    $hashedPassword,
    $user["id"]
]);

?>

<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Password Berhasil Diubah | Panganara
    </title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;

            margin: 0;

            display: flex;

            align-items: center;

            justify-content: center;

            padding: 24px;

            background: #f7f2e8;

            color: #292d28;

            font-family: Arial, sans-serif;
        }

        .success-card {
            width: 100%;

            max-width: 480px;

            padding: 45px;

            text-align: center;

            background: #fffdf8;

            border: 1px solid #ded6c8;

            border-radius: 18px;

            box-shadow:
                0 20px 60px rgba(70, 55, 35, 0.08);
        }

        .success-icon {
            width: 58px;

            height: 58px;

            margin: 0 auto 22px;

            display: flex;

            align-items: center;

            justify-content: center;

            border-radius: 50%;

            background: #e8f2eb;

            color: #438c60;

            font-size: 27px;

            font-weight: 700;
        }

        h1 {
            margin: 0;

            font-size: 30px;

            letter-spacing: -1px;
        }

        p {
            margin: 15px 0 28px;

            color: #77766f;

            line-height: 1.7;
        }

        .login-button {
            display: inline-flex;

            align-items: center;

            justify-content: center;

            min-width: 170px;

            height: 48px;

            padding: 0 22px;

            border-radius: 9px;

            background: #8b6848;

            color: white;

            text-decoration: none;

            font-size: 14px;

            font-weight: 700;
        }

        .login-button:hover {
            background: #705239;
        }

    </style>

</head>

<body>

    <div class="success-card">

        <div class="success-icon">
            ✓
        </div>

        <h1>
            Password berhasil diubah
        </h1>

        <p>

            Password akun Panganara kamu sudah berhasil
            diperbarui. Sekarang kamu bisa masuk
            menggunakan password baru.

        </p>

        <a
            href="../pages/login.php"
            class="login-button"
        >
            Kembali ke Login
        </a>

    </div>

</body>

</html>
