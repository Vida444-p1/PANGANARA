<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Buat Akun | Panganara
    </title>

    <link
        rel="icon"
        type="image/png"
        href="../assets/favicon-panangaraku.png">

    <link
        rel="stylesheet"
        href="../css/login.css?v=20261216b">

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
            href="login.php"
            class="back-button"
        >
            ← Kembali
        </a>

    </header>

    <main class="login-page">

        <section class="login-container">

            <div class="login-intro">

                <p class="login-label">
                    BUAT AKUN
                </p>

                <h1>
                    Mulai di
                    <br>
                    Panganara.
                </h1>

                <p class="login-description">

                    Buat akun untuk mulai memahami
                    informasi pangan dengan lebih baik.

                </p>

            </div>

            <div class="login-card">

                <form
                    action="../auth/register-process.php"
                    method="POST"
                >

                    <div class="form-group">

                        <label for="name">
                            Nama
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            autocomplete="name"
                            required>

                    </div>

                    <div class="form-group">

                        <label for="email">
                            Email
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            autocomplete="email"
                            required>

                    </div>

                    <div
                        class="form-group password-strength-wrapper"
                    >

                        <label for="password">
                            Kata sandi
                        </label>

                        <div class="password-wrapper">

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="password-strength-input"
                                autocomplete="new-password"
                                minlength="8"
                                required>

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
                                        d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z">
                                    </path>

                                    <circle
                                        cx="12"
                                        cy="12"
                                        r="2.8">
                                    </circle>

                                </svg>

                            </button>

                        </div>

                        <div class="password-strength">

                            <div class="strength-bars">

                                <span class="strength-bar"></span>

                                <span class="strength-bar"></span>

                                <span class="strength-bar"></span>

                                <span class="strength-bar"></span>

                            </div>

                            <span class="strength-text">
                                Minimal 8 karakter
                            </span>

                        </div>

                    </div>

                    <div class="form-group">

                        <label for="password_confirmation">
                            Konfirmasi kata sandi
                        </label>

                        <div class="password-wrapper">

                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                autocomplete="new-password"
                                minlength="8"
                                required>

                            <button
                                type="button"
                                class="toggle-password"
                                data-target="password_confirmation"
                                aria-label="Tampilkan kata sandi"
                            >

                                <svg
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >

                                    <path
                                        d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z">
                                    </path>

                                    <circle
                                        cx="12"
                                        cy="12"
                                        r="2.8">
                                    </circle>

                                </svg>

                            </button>

                        </div>

                    </div>

                    <button
                        type="submit"
                        class="submit-button"
                    >
                        Buat akun
                    </button>

                    <div class="account-links">

                        <span>
                            Sudah punya akun?
                        </span>

                        <a href="login.php">
                            Masuk
                        </a>

                    </div>

                </form>

            </div>

        </section>

    </main>

    <script src="../js/login.js?v=20261216b"></script>

</body>

</html>
