<?php

session_start();

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Login | PANANGARA</title>

    <link
        rel="icon"
        type="image/png"
        href="../assets/favicon-panangaraku.png"
    >

    <link
        rel="stylesheet"
        href="../css/login.css?v=20261216b"
    >

</head>

<body>

    <header class="auth-topbar">

        <a href="../index.html" class="login-brand">
            <img src="../assets/logo-panangaraku.png" alt="Logo panangaraku" width="40" height="40" class="brand-logo-img">
            <span class="brand-lockup-text">
                <span class="brand-name">PANANGARA</span>
                <span class="brand-tagline">DATA KANDUNGAN PANGAN</span>
            </span>
        </a>

        <a
            href="../index.html"
            class="back-button"
        >
            ← Kembali
        </a>

    </header>

    <main class="login-page">

        <section class="login-container">

            <div class="login-intro">

                <p class="login-label">
                    SELAMAT DATANG
                </p>

                <h1>
                    Masuk ke<br>
                    Panganara.
                </h1>

                <p class="login-description">
                    Lanjutkan perjalananmu untuk memahami
                    informasi pangan dengan lebih baik.
                </p>

            </div>

            <div class="login-card">

                <?php

                $error =
                    $_GET["error"] ?? "";

                ?>

                <?php if ($error === "invalid"): ?>

                    <div class="login-error">
                        Email atau password salah.
                    </div>

                <?php elseif ($error === "empty"): ?>

                    <div class="login-error">
                        Email dan password wajib diisi.
                    </div>

                <?php elseif ($error === "unverified"): ?>

                    <div class="login-error">
                        Email kamu belum diverifikasi.
                    </div>

                <?php endif; ?>

                <form
                    action="../auth/login-process.php"
                    method="POST"
                >

                    <div class="form-group">

                        <label for="email">
                            Email
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="nama@email.com"
                            autocomplete="email"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="password">
                            Kata sandi
                        </label>

                        <div class="password-wrapper">

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Masukkan kata sandi"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                data-target="password"
                                aria-label="Tampilkan kata sandi"
                            >

                                <svg
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >

                                    <path
                                        d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"
                                    ></path>

                                    <circle
                                        cx="12"
                                        cy="12"
                                        r="2.8"
                                    ></circle>

                                </svg>

                            </button>

                        </div>

                    </div>

                    <button
                        type="submit"
                        class="submit-button"
                    >
                        Masuk
                    </button>

                    <div class="account-links">

                        <a href="forgot-password.php">
                            Lupa password?
                        </a>

                        <span>|</span>

                        <a href="register.php">
                            Buat akun
                        </a>

                    </div>

                </form>

            </div>

        </section>

    </main>

    <script src="../js/login.js?v=20261216b"></script>

</body>

</html>
