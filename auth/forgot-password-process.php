<?php

require_once "../config/database.php";
require_once "../config/app.php";
require_once "../vendor/autoload.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../pages/forgot-password.php");
    exit;
}

$email = trim($_POST["email"] ?? "");

if ($email === "") {
    die("Email wajib diisi.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Format email tidak valid.");
}

$stmt = $pdo->prepare(
    "SELECT id, name, email
     FROM users
     WHERE email = ?
     LIMIT 1"
);

$stmt->execute([$email]);

$user = $stmt->fetch();

if (!$user) {
    die(
        "Email tidak ditemukan. " .
        "Pastikan email yang digunakan sudah terdaftar."
    );
}

$resetToken =
    bin2hex(random_bytes(32));

$stmt = $pdo->prepare(
    "UPDATE users
     SET reset_token = ?,
         reset_expires_at =
             DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR)
     WHERE id = ?"
);

$stmt->execute([
    $resetToken,
    $user["id"]
]);

$resetLink =
    appBaseUrl() . "/pages/reset-password.php?token="
    . urlencode($resetToken);

$mailConfig =
    require "../config/mail.php";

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
        "Panganara"
    );

    $mail->addAddress(
        $user["email"],
        $user["name"]
    );

    $mail->isHTML(true);

    $mail->Subject =
        "Reset Password Panganara";

    $mail->Body = "

        <div style=\"
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: auto;
            color: #292d28;
        \">

            <h2>
                Reset Password Panganara
            </h2>

            <p>
                Halo "
                . htmlspecialchars($user["name"])
                . ",
            </p>

            <p>
                Kami menerima permintaan untuk
                mengatur ulang password akun Panganara kamu.
            </p>

            <p>
                Klik tombol berikut untuk membuat
                password baru:
            </p>

            <p style=\"margin: 30px 0;\">

                <a
                    href=\""
                    . htmlspecialchars($resetLink)
                    . "\"
                    style=\"
                        display: inline-block;
                        padding: 14px 22px;
                        background: #8b6848;
                        color: white;
                        text-decoration: none;
                        border-radius: 8px;
                        font-weight: bold;
                    \"
                >
                    Reset Password
                </a>

            </p>

            <p>
                Link ini berlaku selama
                <strong>1 jam</strong>.
            </p>

            <p>
                Jika kamu tidak meminta reset password,
                abaikan email ini.
            </p>

            <p>
                Panganara.
            </p>

        </div>

    ";

    $mail->AltBody =
        "Halo "
        . $user["name"]
        . ",\n\n"
        . "Gunakan link berikut untuk reset password Panganara:\n\n"
        . $resetLink
        . "\n\n"
        . "Link berlaku selama 1 jam.";

    $mail->send();

    echo "

        <div style=\"
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 100px auto;
            text-align: center;
        \">

            <h2>
                Email reset password sudah dikirim.
            </h2>

            <p>
                Silakan cek inbox atau folder spam
                email kamu.
            </p>

            <a
                href=\"../pages/login.php\"
                style=\"
                    display: inline-block;
                    margin-top: 20px;
                    padding: 12px 20px;
                    background: #8b6848;
                    color: white;
                    text-decoration: none;
                    border-radius: 8px;
                \"
            >
                Kembali ke Login
            </a>

        </div>

    ";
} catch (Exception $e) {
    die(
        "Email gagal dikirim. " .
        "Silakan coba lagi."
    );
}
