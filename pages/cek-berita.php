<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header(
        "Location: login.php"
    );

    exit;
}

$userName =
    $_SESSION["user_name"]
    ?? "Pengguna";

$userEmail =
    $_SESSION["user_email"]
    ?? "";

$nameParts =
    preg_split(
        '/\s+/',
        trim($userName)
    );

$initials = "";

foreach (
    array_slice(
        $nameParts,
        0,
        2
    )
    as $part
) {
    $initials .=
        strtoupper(
            substr(
                $part,
                0,
                1
            )
        );
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Cek Berita | PANANGARA</title>

    <link rel="icon" type="image/png" href="../assets/favicon-panangaraku.png">

    <link rel="stylesheet" href="../css/cek-berita.css?v=20261216b">

    <link rel="stylesheet" href="../css/feature-common.css?v=20261216b">

</head>

<body>

        <header class="feature-header">
        <a href="cek-label.php" class="header-brand"><img src="../assets/logo-panangaraku.png" alt="Logo panangaraku" width="40" height="40" class="brand-logo-img"><span class="brand-lockup-text"><span class="brand-name">PANANGARA</span><span class="brand-tagline">DATA KANDUNGAN PANGAN</span></span></a>
        <nav class="feature-nav">
            <a href="cek-label.php">Cek Label</a>
            <a href="cek-fakta.php">Cek Fakta</a>
            <a href="cek-berita.php" class="active">Cek Berita</a>
        </nav>
        <button type="button" class="profile-button" id="profileButton" aria-label="Buka profil">
            <span><?= htmlspecialchars($initials) ?></span>
        </button>
    </header>

    <aside class="profile-sidebar" id="profileSidebar">
        <div class="sidebar-header">
            <div>
                <span class="sidebar-label">AKUN</span>
                <h2>Profil</h2>
            </div>
            <button type="button" class="close-sidebar" id="closeSidebar" aria-label="Tutup profil">×</button>
        </div>
        <div class="sidebar-profile">
            <div class="large-initial"><?= htmlspecialchars($initials) ?></div>
            <h3><?= htmlspecialchars($userName) ?></h3>
            <p><?= htmlspecialchars($userEmail) ?></p>
        </div>
        <nav class="sidebar-menu" aria-label="Menu fitur">
            <a href="cek-label.php" class="sidebar-feature">
                <span>Cek Label</span>
                <small>Analisis kandungan pangan</small>
            </a>

            <a href="cek-fakta.php" class="sidebar-feature">
                <span>Cek Fakta</span>
                <small>Periksa informasi pangan</small>
            </a>

            <a href="cek-berita.php" class="sidebar-feature active">
                <span>Cek Berita</span>
                <small>Periksa berita pangan</small>
            </a>
            <a href="personalisasi.php" class="sidebar-feature">
                <span>Personalisasi</span>
                <small>Atur profil gizimu</small>
            </a>
        </nav>
        <a href="../auth/logout.php" class="logout-button">Keluar</a>
    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <main class="news-page">

        <section class="news-heading">

            <div>

                <p class="eyebrow">
                    INFORMASI TERKINI
                </p>

                <h1>
                    Cek Berita.
                </h1>

                <p class="heading-description">
                    Berita kesehatan, pangan, dan olahraga terbaru
                    dari detik.com.
                </p>

            </div>

            <div
                class="update-info"
                id="updateInfo"
            >
                Memuat berita...
            </div>

        </section>

        <div
            class="news-loading"
            id="newsLoading"
        >

            <div class="loading-spinner"></div>

            <p>
                Mengambil berita terbaru...
            </p>

        </div>

        <div
            class="news-error"
            id="newsError"
        >

            <h3>
                Berita belum dapat dimuat.
            </h3>

            <p>
                Silakan coba lagi beberapa saat.
            </p>

            <button
                id="retryButton"
                type="button"
            >
                Coba Lagi
            </button>

        </div>

        <section
            class="news-grid"
            id="newsGrid"
        ></section>

    </main>

    <script src="../js/cek-berita.js?v=20261216b"></script>

</body>

</html>
