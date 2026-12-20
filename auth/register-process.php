<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once "../config/database.php";
require_once "../config/app.php";
require_once "../vendor/autoload.php";

$mailConfig = require "../config/mail.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../pages/register.php");
    exit;
}

$name = trim($_POST["name"] ?? "");

$email = trim($_POST["email"] ?? "");

$password = $_POST["password"] ?? "";

$passwordConfirmation =
    $_POST["password_confirmation"] ?? "";

if (
    $name === "" ||
    $email === "" ||
    $password === "" ||
    $passwordConfirmation === ""
) {
    die("Semua data wajib diisi.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Format email tidak valid.");
}

if (strlen($password) < 8) {
    die("Password minimal 8 karakter.");
}

if ($password !== $passwordConfirmation) {
    die("Konfirmasi password tidak cocok.");
}

$stmt = $pdo->prepare(
    "SELECT id FROM users WHERE email = ? LIMIT 1"
);

$stmt->execute([$email]);

$existingUser = $stmt->fetch();

if ($existingUser) {
    die("Email tersebut sudah terdaftar.");
}

$hashedPassword =
    password_hash(
        $password,
        PASSWORD_DEFAULT
    );

$verificationToken =
    bin2hex(random_bytes(32));

$verificationExpires =
    date(
        "Y-m-d H:i:s",
        time() + (24 * 60 * 60)
    );

$stmt = $pdo->prepare(
    "INSERT INTO users
    (
        name,
        email,
        password,
        verification_token,
        verification_expires_at
    )
    VALUES (?, ?, ?, ?, ?)"
);

$stmt->execute([
    $name,
    $email,
    $hashedPassword,
    $verificationToken,
    $verificationExpires
]);

$verificationLink =
    appBaseUrl() . "/pages/verify-email.php?token="
    . urlencode($verificationToken);

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();

    $mail->Host =
        $mailConfig["host"];

    $mail->SMTPAuth = true;

    $mail->Username =
        $mailConfig["username"];

    $mail->Password =
        $mailConfig["password"];

    $mail->SMTPSecure =
        PHPMailer::ENCRYPTION_STARTTLS;

    $mail->Port =
        $mailConfig["port"];

    $mail->Timeout = 15;
    $mail->SMTPKeepAlive = false;

    $mail->CharSet = "UTF-8";

    $mail->setFrom(
        $mailConfig["from_email"],
        $mailConfig["from_name"]
    );

    $mail->addAddress(
        $email,
        $name
    );

    $mail->isHTML(true);

    $mail->Subject =
        "Verifikasi Akun Panganara";

    $mail->Body = "

        <div style='
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: auto;
            padding: 40px;
            background: #f8f3e8;
            color: #24302b;
        '>

            <h1>
                Selamat datang di Panganara.
            </h1>

            <p>
                Halo <strong>"
                . htmlspecialchars($name)
                . "</strong>,
            </p>

            <p>
                Terima kasih sudah membuat akun
                Panganara.
            </p>

            <p>
                Klik tombol di bawah untuk
                memverifikasi alamat email kamu.
            </p>

            <p style='margin: 30px 0;'>

                <a
                    href='"
                    . $verificationLink .
                    "'
                    style='
                        display: inline-block;
                        padding: 14px 24px;
                        background: #8b6848;
                        color: white;
                        text-decoration: none;
                        border-radius: 7px;
                        font-weight: bold;
                    '
                >
                    Verifikasi Email
                </a>

            </p>

            <p>
                Link ini berlaku selama
                <strong>24 jam</strong>.
            </p>

            <p style='
                color: #686b65;
                font-size: 13px;
            '>
                Jika kamu tidak membuat akun
                Panganara, abaikan email ini.
            </p>

        </div>

    ";

    $mail->AltBody =
        "Verifikasi akun Panganara melalui link berikut: "
        . $verificationLink;

    $mail->send();

    echo "

        <!DOCTYPE html>

        <html lang='id'>

        <head>

            <meta charset='UTF-8'>

            <title>
                Verifikasi Email | Panganara
            </title>

        </head>

        <body style='
            font-family: Arial, sans-serif;
            background: #f8f3e8;
            color: #24302b;
            text-align: center;
            padding: 100px 20px;
        '>

            <h1>
                Akun berhasil dibuat! 🎉
            </h1>

            <p>
                Kami sudah mengirim email verifikasi
                ke:
            </p>

            <p>
                <strong>"
                . htmlspecialchars($email)
                . "</strong>
            </p>

            <p>
                Silakan buka email tersebut dan
                klik tombol <strong>
                Verifikasi Email
                </strong>.
            </p>

        </body>

        </html>

    ";
} catch (Exception $e) {
    echo "
        <!DOCTYPE html>
        <html lang='id'>
        <head>
            <meta charset='UTF-8'>
            <title>Verifikasi Akun | Panganara</title>
        </head>
        <body style='font-family: Arial, sans-serif; background: #f8f3e8; color: #24302b; text-align: center; padding: 80px 20px;'>
            <h2>Akun berhasil dibuat!</h2>
            <p>Email verifikasi gagal dikirim otomatis (" . htmlspecialchars($mail->ErrorInfo) . ").</p>
            <p>Kamu tetap dapat memverifikasi akun secara langsung melalui tombol berikut:</p>
            <p style='margin: 28px 0;'>
                <a href='" . htmlspecialchars($verificationLink) . "' style='display: inline-block; padding: 14px 24px; background: #8b6848; color: white; text-decoration: none; border-radius: 7px; font-weight: bold;'>Verifikasi Email Sekarang</a>
            </p>
        </body>
        </html>
    ";
}
